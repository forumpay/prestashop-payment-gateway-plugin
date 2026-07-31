<?php

namespace ForumPay\PaymentGateway\PrestaShopModule\Model\Payment;

use ForumPay\PaymentGateway\PHPClient\Http\Exception\ApiExceptionInterface;
use ForumPay\PaymentGateway\PHPClient\PaymentGatewayApi;
use ForumPay\PaymentGateway\PHPClient\PaymentGatewayApiInterface;
use ForumPay\PaymentGateway\PHPClient\Response\CheckPaymentResponse;
use ForumPay\PaymentGateway\PHPClient\Response\GetCurrencyListResponse;
use ForumPay\PaymentGateway\PHPClient\Response\GetRateResponse;
use ForumPay\PaymentGateway\PHPClient\Response\GetRatesResponse;
use ForumPay\PaymentGateway\PHPClient\Response\GetWalletAppsResponse;
use ForumPay\PaymentGateway\PHPClient\Response\GetTransactions\TransactionInvoice;
use ForumPay\PaymentGateway\PHPClient\Response\PingResponse;
use ForumPay\PaymentGateway\PHPClient\Response\RequestKycResponse;
use ForumPay\PaymentGateway\PHPClient\Response\StartPaymentResponse;
use ForumPay\PaymentGateway\PrestaShopModule\Exception\ForumPayException;
use ForumPay\PaymentGateway\PrestaShopModule\Exception\OrderAlreadyConfirmedException;
use ForumPay\PaymentGateway\PrestaShopModule\Exception\TransactionDetailsMissingException;
use ForumPay\PaymentGateway\PrestaShopModule\Model\Configuration;
use ForumPay\PaymentGateway\PrestaShopModule\Model\Data\Payer\Payer;
use Psr\Log\LoggerInterface;

/**
 * ForumPay payment method model
 */
class ForumPay
{
    /**
     * @var PaymentGatewayApiInterface
     */
    private PaymentGatewayApiInterface $apiClient;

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
        $this->apiClient = new PaymentGatewayApi(
            $configuration->getApiUrl(),
            $configuration->getMerchantApiUser(),
            $configuration->getMerchantApiSecret(),
            sprintf(
                'fp-pgw[%s] PS %s on PHP %s',
                $configuration->getPluginVersion(),
                $configuration->getPrestaShopVersion(),
                phpversion()
            ),
            $configuration->getStoreLocale(),
            null,
            $psrLogger
        );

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
        $apiUrl = trim(empty($apiUrlOverride) ? $apiEnv : $apiUrlOverride);
        if ($apiUrl === '' || filter_var($apiUrl, FILTER_VALIDATE_URL) === false) {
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
        )->ping($webhookUrl);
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

        return $this->apiClient->getCurrencyList($currency);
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
        return $this->apiClient->getRate(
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
        return $this->apiClient->getRates(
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
        return $this->apiClient->requestKyc($this->orderManager->getOrderCustomerEmail());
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
        $response = $this->apiClient->startPayment(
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

        $response = $this->apiClient->checkPayment(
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
        $this->apiClient->cancelPayment(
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
            $existingPayments = $this->apiClient->getTransactions(null, null, $orderId);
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
            $existingPayments = $this->apiClient->getTransactions(null, null, $orderId);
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
        return $this->apiClient->getWalletApps();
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
