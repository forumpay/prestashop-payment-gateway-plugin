<?php

use ForumPay\PaymentGateway\PrestaShopModule\Exception\ApiHttpException;
use ForumPay\PaymentGateway\PrestaShopModule\Exception\ForumPayException;
use ForumPay\PaymentGateway\PrestaShopModule\Exception\ForumPayHttpException;
use ForumPay\PaymentGateway\PrestaShopModule\Logger\ForumPayLogger;
use ForumPay\PaymentGateway\PrestaShopModule\Logger\PrivateTokenMasker;
use ForumPay\PaymentGateway\PrestaShopModule\Model\CancelPayment;
use ForumPay\PaymentGateway\PrestaShopModule\Model\CheckoutTransactions;
use ForumPay\PaymentGateway\PrestaShopModule\Model\CheckPayment;
use ForumPay\PaymentGateway\PrestaShopModule\Model\Configuration;
use ForumPay\PaymentGateway\PrestaShopModule\Model\GetCurrencyList;
use ForumPay\PaymentGateway\PrestaShopModule\Model\GetCurrencyRate;
use ForumPay\PaymentGateway\PrestaShopModule\Model\GetCurrencyRates;
use ForumPay\PaymentGateway\PrestaShopModule\Model\GetWalletApps;
use ForumPay\PaymentGateway\PrestaShopModule\Model\Payment\ForumPay;
use ForumPay\PaymentGateway\PrestaShopModule\Model\Payment\OrderManager;
use ForumPay\PaymentGateway\PrestaShopModule\Model\Request;
use ForumPay\PaymentGateway\PrestaShopModule\Model\TestCredentials;
use ForumPay\PaymentGateway\PrestaShopModule\Model\Response;
use ForumPay\PaymentGateway\PrestaShopModule\Model\StartPayment;
use ForumPay\PaymentGateway\PrestaShopModule\Model\Webhook;
use ForumPay\PaymentGateway\PrestaShopModule\Model\RestoreCart;

class ForumpayRestModuleFrontController extends \ModuleFrontController
{
    /**
     * ForumPay payment model
     *
     * @var ForumPay
     */
    private ForumPay $forumPay;

    /**
     * @var OrderManager
     */
    private OrderManager $orderManager;

    /**
     * @var ForumPayLogger
     */
    private ForumPayLogger $logger;

    /** @var bool If set to true, will be redirected to authentication page */
    public $auth = false;

    /** @var bool */
    public $ajax;

    public function init()
    {
        parent::init();

        $configuration = new Configuration(
            $this->get('prestashop.adapter.legacy.configuration'),
            $this->context
        );

        $this->logger = (new ForumPayLogger())
            ->addParser(new PrivateTokenMasker())
            ->setLogDebug((bool) \Configuration::get('FORUMPAY_LOG_DEBUG'));

        $this->orderManager = new OrderManager(
            new CheckoutTransactions()
        );

        $this->forumPay = new ForumPay(
            $configuration,
            $this->orderManager,
            $this->logger
        );

        $this->initRoutes();
    }

    protected function initRoutes()
    {
        $this->routes = [
            'currencies' => new GetCurrencyList($this->forumPay, $this->logger),
            'getRate' => new GetCurrencyRate($this->forumPay, $this->logger),
            'getRates' => new GetCurrencyRates($this->forumPay, $this->logger),
            'startPayment' => new StartPayment($this->forumPay, $this->logger),
            'checkPayment' => new CheckPayment($this->forumPay, $this->logger),
            'cancelPayment' => new CancelPayment($this->forumPay, $this->logger),
            'testCredentials' => new TestCredentials($this->forumPay, $this->logger),
            'webhook' => new Webhook($this->forumPay, $this->logger),
            'restoreCart' => new RestoreCart($this->forumPay, $this->logger),
            'syncPayment' => new CheckPayment($this->forumPay, $this->logger),
            'getWalletApps' => new GetWalletApps($this->forumPay, $this->logger),
        ];
    }

    /**
     * Execute HTTP request and return serialized response
     *
     * @return string|null
     */
    public function displayAjax(): ?string
    {
        try {
            $request = new Request();

            $route = $request->getRequired('act');

            if (array_key_exists($route, $this->routes)) {
                $this->assertRouteAccess($route, $request);

                $service = $this->routes[$route];
                $response = $service->execute(new Request());
                if ($response !== null) {
                    echo $this->serializeResponse($response);
                    exit;
                }
            }
        } catch (ApiHttpException $e) {
            $response = new Response();
            $response->setHttpResponseCode($e->getHttpCode());

            $this->serializeError($e);
        } catch (ForumPayHttpException $e) {
            $response = new Response();
            $response->setHttpResponseCode($e->getHttpCode());

            $this->serializeError($e);
        } catch (ForumPayException $e) {
            $response = new Response();
            $response->setHttpResponseCode(ForumPayHttpException::HTTP_BAD_REQUEST);

            $this->serializeError(
                new ForumPayHttpException(
                    $e->getMessage(),
                    $e->getCode(),
                    ForumPayHttpException::HTTP_BAD_REQUEST
                )
            );
        } catch (\Exception $e) {
            $response = new Response();
            $response->setHttpResponseCode(ForumPayHttpException::HTTP_INTERNAL_ERROR);

            $this->serializeError(
                new ForumPayHttpException(
                    $e->getMessage(),
                    (int) $e->getCode(),
                    ForumPayHttpException::HTTP_INTERNAL_ERROR,
                )
            );
        } catch (\Throwable $e) {
            $this->logger->critical($e->getMessage(), $e->getTrace());

            $response = new Response();
            $response->setHttpResponseCode(ForumPayHttpException::HTTP_INTERNAL_ERROR);

            $this->serializeError(
                new ForumPayHttpException(
                    'There has been an error, check logs for more.',
                    0,
                    ForumPayHttpException::HTTP_INTERNAL_ERROR,
                )
            );
        }

        return null;
    }

    private function assertRouteAccess(string $route, Request $request): void
    {
        if (in_array($route, ['webhook', 'restoreCart'], true)) {
            return;
        }

        if (in_array($route, ['testCredentials', 'syncPayment'], true)) {
            if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
                throw new ForumPayHttpException(
                    'Method not allowed.',
                    4005,
                    ForumPayHttpException::HTTP_METHOD_NOT_ALLOWED
                );
            }

            $this->orderManager->validateAdminAccess();
            return;
        }

        $orderId = $this->orderManager->resolveOrderId($request);
        $this->orderManager->validateOrderAccess($orderId);

        if (in_array($route, ['checkPayment', 'cancelPayment'], true)) {
            $paymentId = $request->get('payment_id');
            if ($paymentId !== null && $paymentId !== '') {
                $this->orderManager->validatePaymentBelongsToOrder($orderId, (string) $paymentId);
            }
        }
    }

    /**
     * @param $response
     *
     * @return false|string
     */
    private function serializeResponse($response)
    {
        return json_encode($response->toArray());
    }

    /**
     * @param ForumPayHttpException $e
     */
    private function serializeError(ForumPayHttpException $e): void
    {
        echo json_encode([
            'code' => $e->getCode(),
            'message' => $e->getMessage(),
        ]);
    }
}
