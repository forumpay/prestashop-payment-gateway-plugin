<?php

namespace ForumPay\PaymentGateway\PrestaShopModule\Model;

use ForumPay\PaymentGateway\PHPClient\Http\Exception\ApiExceptionInterface;
use ForumPay\PaymentGateway\PHPClient\Http\Exception\InvalidApiResponseException;
use ForumPay\PaymentGateway\PHPClient\Http\Exception\InvalidResponseStatusCodeException;
use ForumPay\PaymentGateway\PrestaShopModule\Exception\ForumPayException;
use ForumPay\PaymentGateway\PrestaShopModule\Exception\ForumPayHttpException;
use ForumPay\PaymentGateway\PrestaShopModule\Logger\ForumPayLogger;
use ForumPay\PaymentGateway\PrestaShopModule\Model\Data\WebhookPingResponse;
use ForumPay\PaymentGateway\PrestaShopModule\Model\Payment\ForumPay;

class Ping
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

    public function execute(Request $request): ?\ForumPay\PaymentGateway\PrestaShopModule\Model\Data\Ping
    {
        try {
            $this->logger->info('Ping entrypoint called.');

            try {
                $apiEnv = $request->getRequired('apiEnv');
                $apiUrlOverride = $request->getRequired('apiUrlOverride');
                $webhookUrl = $request->getRequired('webhookUrl');
            } catch (\InvalidArgumentException $e) {
                $this->logger->error($e->getMessage(), $e->getTrace());
                throw new ForumPayException('There has been an error, check logs for more.');
            }

            $apiKey = (string) $request->get('apiKey', '');
            $apiSecret = (string) $request->get('apiSecret', '');

            $response = $this->forumPay->ping($apiEnv, $apiKey, $apiSecret, $apiUrlOverride, $webhookUrl);

            $this->logger->debug('Ping response.', ['response' => $response->toArray()]);
            $this->logger->info('Ping entrypoint finished.');

            $webhookPingResult = $response->getWebhookResult();

            if ($webhookPingResult) {
                $webhookPing = new WebhookPingResponse(
                    $webhookPingResult['status'],
                    $webhookPingResult['duration'],
                    $webhookPingResult['webhook_url'],
                    $webhookPingResult['response_code'],
                    json_decode($webhookPingResult['response_body'])->message ?? $webhookPingResult['response_body'],
                );

                $webhookSuccess = $webhookPingResult['status'] === 'ok'
                    && hash('sha256', $this->forumPay->getInstanceIdentifier()) === $webhookPing->getResponseBody();

                return new \ForumPay\PaymentGateway\PrestaShopModule\Model\Data\Ping(
                    'OK',
                    $webhookSuccess ? 'OK' : 'FAILED',
                    $webhookPing
                );
            }

            return new \ForumPay\PaymentGateway\PrestaShopModule\Model\Data\Ping('OK');
        } catch (ForumPayException $e) {
            $this->logger->error($e->getMessage(), $e->getTrace());
            throw $e;
        } catch (InvalidApiResponseException $e) {
            $this->logger->logApiException($e);
            throw new ForumPayHttpException($e->getMessage(), (int) 0);
        } catch (InvalidResponseStatusCodeException $e) {
            $this->logger->logApiException($e);
            throw new ForumPayHttpException($e->getMessage(), $e->getResponseStatusCode() ?? 500);
        } catch (ApiExceptionInterface $e) {
            $this->logger->logApiException($e);
            throw new ForumPayHttpException($e->getMessage(), $e->getCode() ?? 500);
        } catch (\Exception $e) {
            $this->logger->critical($e->getMessage(), $e->getTrace());
            throw new \Exception($e->getMessage(), 500, $e);
        }
    }
}
