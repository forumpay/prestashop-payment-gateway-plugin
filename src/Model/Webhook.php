<?php

namespace ForumPay\PaymentGateway\PrestaShopModule\Model;

use ForumPay\PaymentGateway\PHPClient\Http\Exception\ApiExceptionInterface;
use ForumPay\PaymentGateway\PHPClient\Response\CheckPaymentResponse;
use ForumPay\PaymentGateway\PrestaShopModule\Exception\ApiHttpException;
use ForumPay\PaymentGateway\PrestaShopModule\Logger\ForumPayLogger;
use ForumPay\PaymentGateway\PrestaShopModule\Model\Data\WebhookTest;
use ForumPay\PaymentGateway\PrestaShopModule\Model\Payment\ForumPay;

class Webhook
{
    /**
     * ForumPay payment model
     *
     * @var ForumPay
     */
    private ForumPay $forumPay;

    /**
     * @var ForumPayLogger
     */
    private ForumPayLogger $logger;

    /**
     * Constructor
     *
     * @param ForumPay $forumPay
     * @param ForumPayLogger $logger
     */
    public function __construct(
        ForumPay $forumPay,
        ForumPayLogger $logger
    ) {
        $this->forumPay = $forumPay;
        $this->logger = $logger;
    }

    /**
     * @param Request $request
     * @return WebhookTest|null
     * @throws ApiHttpException
     */
    public function execute(Request $request): ?WebhookTest
    {
        try {
            if ($request->get('webhook_test')) {
                return new WebhookTest(hash('sha256', $this->forumPay->getInstanceIdentifier()));
            }

            $paymentId = $request->getRequired('payment_id');

            $this->logger->info('Webhook entrypoint called.', ['paymentId' => $paymentId]);

            /* @var CheckPaymentResponse $response */
            $this->forumPay->checkPayment($paymentId, true);

            $this->logger->info('Webhook entrypoint finished.');

            return null;
        } catch (ApiExceptionInterface $e) {
            $this->logger->logApiException($e);
            throw new ApiHttpException($e, 6050);
        } catch (\Exception $e) {
            $this->logger->critical($e->getMessage(), $e->getTrace());
            throw new \Exception($e->getMessage(), 6100, $e);
        }
    }
}
