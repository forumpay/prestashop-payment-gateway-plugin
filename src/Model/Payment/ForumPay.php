<?php

namespace ForumPay\PaymentGateway\PrestaShopModule\Model\Payment;

use ForumPay\PaymentGateway\PHPClient\Http\Exception\ApiExceptionInterface;
use ForumPay\PaymentGateway\PHPClient\PaymentGatewayApi;
use ForumPay\PaymentGateway\PHPClient\PaymentGatewayApiInterface;
use ForumPay\PaymentGateway\PHPClient\Response\CheckPaymentResponse;
use ForumPay\PaymentGateway\PHPClient\Response\GetCurrencyListResponse;
use ForumPay\PaymentGateway\PHPClient\Response\GetRateResponse;
use ForumPay\PaymentGateway\PHPClient\Response\GetRatesResponse;
use ForumPay\PaymentGateway\PHPClient\Response\MeResponse;
use ForumPay\PaymentGateway\PHPClient\Response\GetWalletAppsResponse;
use ForumPay\PaymentGateway\PHPClient\Response\GetTransactions\TransactionInvoice;
use ForumPay\PaymentGateway\PHPClient\Response\PingResponse;
use ForumPay\PaymentGateway\PHPClient\Response\RequestKycResponse;
use ForumPay\PaymentGateway\PHPClient\Response\StartPaymentResponse;
use ForumPay\PaymentGateway\PrestaShopModule\Exception\ForumPayException;
use ForumPay\PaymentGateway\PrestaShopModule\Exception\OrderAlreadyConfirmedException;
use ForumPay\PaymentGateway\PrestaShopModule\Exception\TransactionDetailsMissingException;
use ForumPay\PaymentGateway\PrestaShopModule\Model\UrlValidator;
use ForumPay\PaymentGateway\PrestaShopModule\Model\Configuration;
use ForumPay\PaymentGateway\PrestaShopModule\Model\Data\Payer\Payer;
use Psr\Log\LoggerInterface;

/**
 * ForumPay payment method model
 */
class ForumPay
{
    /**
     * @var PaymentGatewayApiInterface|null
     */
    private ?PaymentGatewayApiInterface $apiClient = null;

    /**
     * @var Configuration
     */
    private Configuration $configuration;

    /**
     * @var OrderManager
     */
    private OrderManager $orderManager;

    /**
     * @var LoggerInterface
     */
    private LoggerInterface $psrLogger;

    public function __construct(
        Configuration $configuration,
        OrderManager $orderManager,
        LoggerInterface $psrLogger
    ) {
        $this->configuration = $configuration;
        $this->orderManager = $orderManager;
        $this->psrLogger = $psrLogger;
    }

    /**
     * Get instance identifier
     *
     * @return string
     */
    public function getInstanceIdentifier(): string
    {
        return sprintf(
            '%s-%s-%s',
            'forumpay-prestashop',
            $this->configuration->getPluginVersion(),
            $this->configuration->getPrestaShopVersion(),
        );
    }

    /**
     * Ping api to check configuration
     *
     * @param string $apiEnv
     * @param string $apiKey
     * @param string $apiSecret
     * @param string $apiUrlOverride
     * @param string $webhookUrl
     *
     * @return PingResponse
     * @throws ApiExceptionInterface
     */
    public function ping(
        string $apiEnv,
        string $apiKey,
        string $apiSecret,
        string $apiUrlOverride,
        string $webhookUrl
    ): PingResponse
    {
        $webhookUrl = trim($webhookUrl);
        if ($webhookUrl !== '' && ($error = UrlValidator::webhookUrlError($webhookUrl)) !== null) {
            throw new ForumPayException(
                $error,
                UrlValidator::INVALID_URL_ERROR_CODE
            );
        }

        return $this->credentialedApiClient(
            $apiEnv,
            $apiUrlOverride,
            $apiKey,
            $apiSecret
        )->ping($webhookUrl);
    }

    /**
     * Fetch the authenticated API key profile, including permissions.
     *
     * @param string $apiEnv
     * @param string $apiKey
     * @param string $apiSecret
     * @param string $apiUrlOverride
     *
     * @return MeResponse
     * @throws ApiExceptionInterface
     */
    public function getMe(
        string $apiEnv,
        string $apiKey,
        string $apiSecret,
        string $apiUrlOverride
    ): MeResponse
    {
        return $this->credentialedApiClient(
            $apiEnv,
            $apiUrlOverride,
            $apiKey,
            $apiSecret
        )->getMe();
    }

    /**
     * Return the list of all available currencies as defined on merchant account
     *
     * @param string $orderId
     *
     * @return GetCurrencyListResponse
     *
     * @throws ApiExceptionInterface
     * @throws \Exception
     */
    public function getCryptoCurrencyList(string $orderId): GetCurrencyListResponse
    {
        $currency = $this->orderManager->getOrderCurrency($orderId);

        if (empty($currency)) {
            throw new \Exception('Store currency could not be determined');
        }

        return $this->getApiClient()->getCurrencyList($currency);
    }

    /**
     * Get rate for a requested currency
     *
     * @param string $orderId
     * @param string $currency
     *
     * @return GetRateResponse
     *
     * @throws \Exception
     */
    public function getRate(string $orderId, string $currency): GetRateResponse
    {
        return $this->getApiClient()->getRate(
            $this->configuration->getPosId(),
            $this->orderManager->getOrderCurrency($orderId),
            $this->orderManager->getOrderTotal($orderId),
            $currency,
            $this->configuration->isAcceptZeroConfirmations() ? 'true' : 'false',
            null,
            null,
            null
        );
    }

    /**
     * Get rates for multiple currencies
     *
     * @param string $orderId
     * @param string $currencies Comma-separated list of currency codes
     *
     * @return GetRatesResponse
     *
     * @throws \Exception
     */
    public function getRates(string $orderId, string $currencies): GetRatesResponse
    {
        return $this->getApiClient()->getRates(
            $this->configuration->getPosId(),
            $this->orderManager->getOrderCurrency($orderId),
            $this->orderManager->getOrderTotal($orderId),
            $currencies,
            $this->configuration->isAcceptZeroConfirmations() ? 'true' : 'false',
            null,
            null,
            null
        );
    }

    /**
     * @return RequestKycResponse
     * @throws ApiExceptionInterface
     */
    public function requestKyc(): RequestKycResponse
    {
        return $this->getApiClient()->requestKyc($this->orderManager->getOrderCustomerEmail());
    }

    /**
     * Initiate a start payment and crate order on ForumPay
     *
     * @param string $currency
     * @param string $paymentId
     * @param string|null $kycPin
     * @param Payer|null $payer
     * @return StartPaymentResponse
     *
     * @throws ApiExceptionInterface
     */
    public function startPayment(
        string $currency,
        string $paymentId,
        ?string $kycPin,
        ?Payer $payer
    ): StartPaymentResponse {
        $response = $this->getApiClient()->startPayment(
            $this->configuration->getPosId(),
            $this->orderManager->getOrderCurrency(),
            $paymentId,
            $this->orderManager->getOrderTotal(),
            $currency,
            $this->orderManager->getOrderId(),
            $this->configuration->isAcceptZeroConfirmations() ? 'true' : 'false',
            $this->orderManager->getOrderCustomerIpAddress(),
            $this->orderManager->getOrderCustomerEmail(),
            $this->orderManager->getOrderCustomerId() . '_' . $this->configuration->getInstallationId(),
            $this->configuration->getAcceptUnderpayment() ? 'true' : 'false',
            $this->calculateMinimumOrderValue($this->configuration->getAcceptUnderpayment(), $this->configuration->getAcceptUnderpaymentThreshold()),
            $this->configuration->getAcceptOverpayment() ? 'true' : 'false',
            null,
            null,
            null,
            null,
            null,
            $kycPin,
            $this->configuration->getAcceptLatePayment() ? 'true' : 'false',
            $this->configuration->getWebhookUrl(),
            null,
            null,
            $this->calculateMaximumOrderValue($this->configuration->getAcceptOverpayment(), $this->configuration->getAcceptOverpaymentThreshold()),
            $payer ? $payer->toArray() : null,
            $this->configuration->getNetworkProcessingFeePaidBy(),
        );

        $orderId = \Context::getContext()->cookie->ForumPayOrderId;
        $this->orderManager->saveOrderMetaData(
            $orderId,
            $response->getPaymentId(),
            $response->toArray()
        );

        $this->cancelAllPayments($orderId, $response->getPaymentId());

        return $response;
    }

    /**
     * Get detailed payment information for ForumPay
     *
     * @param string $paymentId
     * @param bool $webhookUsed
     *
     * @return CheckPaymentResponse
     *
     * @throws ForumPayException
     * @throws TransactionDetailsMissingException
     * @throws ApiExceptionInterface
     * @throws \Exception
     */
    public function checkPayment(string $paymentId, bool $webhookUsed = false): CheckPaymentResponse
    {
        $meta = $this->orderManager->getOrderMetaData($paymentId);
        if ($meta === null) {
            throw new TransactionDetailsMissingException(
                sprintf('Transaction details not found for payment ID "%s".', $paymentId)
            );
        }
        $cryptoCurrency = $meta['currency'];
        $address = $meta['address'];

        $response = $this->getApiClient()->checkPayment(
            $this->configuration->getPosId(),
            $cryptoCurrency,
            $paymentId,
            $address
        );

        $orderId = $this->orderManager->getOrderIdByPaymentId($paymentId);

        if (strtolower($response->getStatus()) === 'cancelled') {
            try {
                $this->orderManager->updateOrderStatus($orderId, $response->getStatus());
            } catch (OrderAlreadyConfirmedException $e) {
                return $response;
            }
            if (!$this->checkAllPaymentsAreCanceled($orderId)) {
                return $response;
            } else {
                $this->restoreCart($orderId);
            }
        }

        $updatedData = array_merge($meta, $response->toArray(), $webhookUsed ? ['payment_forumpay_webhook_used' => $webhookUsed] : []);

        $this->orderManager->saveOrderMetaData(
            $orderId,
            $paymentId,
            $updatedData,
            true
        );

        $this->orderManager->updateOrderStatus(
            $orderId,
            $response->getStatus(),
            $response->getInvoiceAmount(),
            $response->getConfirmedTime() ?? '',
            ($this->configuration->getAcceptOverpayment() && $this->configuration->getAcceptOverpaymentModifyOrderTotal())
                ? $this->configuration->getAcceptOverpaymentModifyOrderTotalDescription()
                : '',
            ($this->configuration->getAcceptUnderpayment() && $this->configuration->getAcceptUnderpaymentModifyOrderTotal())
                ? $this->configuration->getAcceptUnderpaymentModifyOrderTotalDescription()
                : '',
        );

        return $response;
    }

    /**
     * Get the current PrestaShop order state ID for a given payment ID
     *
     * @param string $paymentId
     *
     * @return int|null
     */
    public function getOrderCurrentState(string $paymentId): ?int
    {
        $orderId = $this->orderManager->getOrderIdByPaymentId($paymentId);
        if (!$orderId) {
            return null;
        }
        $order = new \Order($orderId);
        $state = (int) $order->current_state;
        return $state > 0 ? $state : null;
    }

    /**
     * Cancel give payment on ForumPay
     *
     * @param string $paymentId
     * @param string $reason
     * @param string $description
     *
     * @throws ApiExceptionInterface
     * @throws TransactionDetailsMissingException
     */
    public function cancelPaymentByPaymentId(
        string $paymentId,
        string $reason = '',
        string $description = ''
    ): void {
        $meta = $this->orderManager->getOrderMetaData($paymentId);
        if ($meta === null) {
            throw new TransactionDetailsMissingException(
                sprintf('Transaction details not found for payment ID "%s".', $paymentId)
            );
        }
        $currency = $meta['currency'];
        $address = $meta['address'];
        $this->cancelPayment($paymentId, $currency, $address, $reason, $description);
    }

    /**
     * Cancel give payment on ForumPay
     *
     * @param string $paymentId
     * @param string $currency
     * @param string $address
     * @param string $reason
     * @param string $description
     *
     * @throws ApiExceptionInterface
     */
    public function cancelPayment(
        string $paymentId,
        string $currency,
        string $address,
        string $reason = '',
        string $description = ''
    ): void {
        $this->getApiClient()->cancelPayment(
            $this->configuration->getPosId(),
            $currency,
            $paymentId,
            $address,
            $reason,
            substr($description, 0, 255),
        );
    }

    /**
     * Restores cart to the previous state.
     *
     * @param string|null $orderId
     *
     * @return void
     */
    public function restoreCart(string $orderId = null): void
    {
        if ($orderId === null) {
            $orderId = $this->orderManager->getOrderId();
        }
        $oldCartId = \Cart::getCartIdByOrderId($orderId);
        $oldCart = new \Cart($oldCartId);

        $dup = $oldCart->duplicate();
        $newCart = new \Cart($dup['cart']->id);
        \Context::getContext()->cart->delete();
        \Context::getContext()->cart = $newCart;
        \Context::getContext()->cookie->id_cart = $newCart->id;
    }

    /**
     * Cancel all except existingPayment on ForumPay
     *
     * @param string $orderId
     * @param string $existingPaymentId
     *
     * @throws ApiExceptionInterface
     */
    private function cancelAllPayments(string $orderId, string $existingPaymentId): void
    {
        try {
            $existingPayments = $this->getApiClient()->getTransactions(null, null, $orderId);
        } catch (\Exception $e) {
            throw $e;
        }

        /** @var TransactionInvoice $existingPayment */
        foreach ($existingPayments->getInvoices() as $existingPayment) {
            if (
                $existingPayment->getPaymentId() === $existingPaymentId
                || strtolower($existingPayment->getStatus()) !== 'waiting'
            ) {
                // newly created
                continue;
            }

            $this->cancelPayment(
                $existingPayment->getPaymentId(),
                $existingPayment->getCurrency(),
                $existingPayment->getAddress()
            );
        }
    }

    /**
     * Check if all payments for a given order are canceled on ForumPay
     *
     * @param string $orderId
     *
     * @return bool
     *
     * @throws ApiExceptionInterface
     */
    private function checkAllPaymentsAreCanceled(string $orderId): bool
    {
        try {
            $existingPayments = $this->getApiClient()->getTransactions(null, null, $orderId);
        } catch (\Exception $e) {
            throw $e;
        }

        /** @var TransactionInvoice $existingPayment */
        foreach ($existingPayments->getInvoices() as $existingPayment) {
            if (
                strtolower($existingPayment->getStatus()) !== 'cancelled'
                && $existingPayment->getPosId() === \Configuration::get('FORUMPAY_POS_ID')
            ) {
                return false;
            }
        }

        return true;
    }

    /**
     * Calculate Minimum Order Value
     *
     * @param bool $acceptUnderpayment
     * @param int|string $acceptUnderpaymentThreshold
     *
     * @return string
     */
    private function calculateMinimumOrderValue(bool $acceptUnderpayment, $acceptUnderpaymentThreshold): string
    {
        if (!$acceptUnderpayment) {
            return '';
        }

        if ($acceptUnderpayment === '') {
            return '';
        }

        $maximumMissingValuePercentage = $acceptUnderpaymentThreshold;
        $total = $this->orderManager->getOrderTotal();
        $percentage = floatval($maximumMissingValuePercentage);
        $minimumOrderValue = (1 - $percentage / 100) * $total;

        return (string) round($minimumOrderValue, 2);
    }

    /**
     * Calculate Maximum Order Value
     *
     * @param bool $acceptOverpayment
     * @param int|string $acceptOverpaymentThreshold
     *
     * @return string
     */
    private function calculateMaximumOrderValue(bool $acceptOverpayment, $acceptOverpaymentThreshold): string
    {
        if (!$acceptOverpayment) {
            return '';
        }

        if ($acceptOverpaymentThreshold === '') {
            return '';
        }

        $maximumAddedValuePercentage = $acceptOverpaymentThreshold;
        $total = $this->orderManager->getOrderTotal();
        $percentage = floatval($maximumAddedValuePercentage);
        $maximumOrderValue = (1 + $percentage / 100) * $total;

        return (string) round($maximumOrderValue, 2);
    }

    /**
     * Get wallet apps from ForumPay
     *
     * @return GetWalletAppsResponse
     */
    public function getWalletApps(): GetWalletAppsResponse
    {
        return $this->getApiClient()->getWalletApps();
    }

    /**
     * Build an API client for credentials submitted on the settings form.
     *
     * @param string $apiEnv
     * @param string $apiUrlOverride
     * @param string $apiKey
     * @param string $apiSecret
     *
     * @return PaymentGatewayApiInterface
     *
     * @throws ForumPayException
     */
    private function credentialedApiClient(
        string $apiEnv,
        string $apiUrlOverride,
        string $apiKey,
        string $apiSecret
    ): PaymentGatewayApiInterface
    {
        $apiUrlOverride = trim($apiUrlOverride);
        if ($apiUrlOverride !== '' && ($error = UrlValidator::apiUrlError($apiUrlOverride)) !== null) {
            throw new ForumPayException(
                $error,
                UrlValidator::INVALID_URL_ERROR_CODE
            );
        }

        $apiUrl = $apiUrlOverride !== '' ? $apiUrlOverride : trim($apiEnv);
        if (!UrlValidator::isAllowedApiUrl($apiUrl)) {
            throw new ForumPayException('Invalid API environment URL.');
        }

        $credentials = $this->configuration->resolveCredentials(
            $apiEnv,
            $apiUrlOverride,
            $apiKey,
            $apiSecret
        );

        return $this->initApiClient(
            $apiUrl,
            $credentials['apiUser'],
            $credentials['apiSecret']
        );
    }

    /**
     * Create the API client from the saved settings on first use, so a saved custom environment URL that
     * is no longer allowed (e.g. http:// saved before HTTPS was required) fails the request with a clear
     * error instead of a fatal error on every plugin request.
     *
     * @return PaymentGatewayApiInterface
     * @throws ForumPayException
     */
    private function getApiClient(): PaymentGatewayApiInterface
    {
        if ($this->apiClient !== null) {
            return $this->apiClient;
        }

        $apiUrlOverride = trim((string) $this->configuration->getApiUrlOverride());
        if ($apiUrlOverride !== '' && ($error = UrlValidator::apiUrlError($apiUrlOverride)) !== null) {
            throw new ForumPayException(
                $error,
                UrlValidator::INVALID_URL_ERROR_CODE
            );
        }

        $this->apiClient = $this->initApiClient(
            trim((string) $this->configuration->getApiUrl()),
            (string) $this->configuration->getMerchantApiUser(),
            (string) $this->configuration->getMerchantApiSecret()
        );

        return $this->apiClient;
    }

    /**
     * Initialize Api Client
     *
     * @param string $apiUrl
     * @param string $apiUser
     * @param string $apiSecret
     *
     * @return PaymentGatewayApiInterface
     */
    private function initApiClient(string $apiUrl, string $apiUser, string $apiSecret): PaymentGatewayApiInterface
    {
        return new PaymentGatewayApi(
            $apiUrl,
            $apiUser,
            $apiSecret,
            sprintf(
                'fp-pgw[%s] PS %s on PHP %s',
                $this->configuration->getPluginVersion(),
                $this->configuration->getPrestaShopVersion(),
                phpversion()
            ),
            $this->configuration->getStoreLocale(),
            null,
            $this->psrLogger
        );
    }
}
