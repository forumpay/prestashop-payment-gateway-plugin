<?php

namespace ForumPay\PaymentGateway\PrestaShopModule\Model;

use ForumPay\PaymentGateway\PHPClient\Http\Exception\ApiExceptionInterface;
use ForumPay\PaymentGateway\PHPClient\Http\Exception\InvalidApiResponseException;
use ForumPay\PaymentGateway\PHPClient\Http\Exception\InvalidResponseStatusCodeException;
use ForumPay\PaymentGateway\PrestaShopModule\Exception\ForumPayException;
use ForumPay\PaymentGateway\PrestaShopModule\Exception\ForumPayHttpException;
use ForumPay\PaymentGateway\PrestaShopModule\Logger\ForumPayLogger;
use ForumPay\PaymentGateway\PrestaShopModule\Model\Data\WebhookPingResponse;
use ForumPay\PaymentGateway\PrestaShopModule\Model\Payment\ApiKeyPermissionsEvaluator;
use ForumPay\PaymentGateway\PrestaShopModule\Model\Payment\ForumPay;

/**
 * Test API credentials: Ping for connectivity, then /Me for permissions.
 */
class TestCredentials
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

    public function execute(Request $request): ?\ForumPay\PaymentGateway\PrestaShopModule\Model\Data\TestCredentials
    {
        try {
            $this->logger->info('TestCredentials entrypoint called.');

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

            $permissions = null;
            try {
                $permissions = $this->forumPay
                    ->getMe($apiEnv, $apiKey, $apiSecret, $apiUrlOverride)
                    ->getApiPermissions();
            } catch (ApiExceptionInterface $e) {
                $this->logger->logApiException($e);
            }
            $permissionsStatus = ApiKeyPermissionsEvaluator::evaluate($permissions);
            $this->logger->debug('GetMe permissions evaluated.', [
                'permissionsStatus' => $permissionsStatus,
                'permissions' => $permissions,
            ]);

            $this->logger->info('TestCredentials entrypoint finished.');

            $webhookPing = WebhookPingResponse::fromArray($response->getWebhookResult());
            $webhookSuccess = $webhookPing
                ? $webhookPing->resolveSuccess(hash('sha256', $this->forumPay->getInstanceIdentifier()))
                : null;

            return new \ForumPay\PaymentGateway\PrestaShopModule\Model\Data\TestCredentials(
                'OK',
                $webhookSuccess,
                $webhookPing,
                $permissionsStatus,
                $permissions
            );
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
