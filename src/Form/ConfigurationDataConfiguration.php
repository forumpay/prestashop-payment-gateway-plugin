<?php

declare(strict_types=1);

namespace ForumPay\PaymentGateway\PrestaShopModule\Form;

use ForumPay\PaymentGateway\PrestaShopModule\Model\Configuration as ForumPayConfiguration;
use PrestaShop\PrestaShop\Adapter\Configuration as ConfigurationAdapter;
use PrestaShop\PrestaShop\Core\Configuration\DataConfigurationInterface;
use PrestaShop\PrestaShop\Core\ConfigurationInterface;

final class ConfigurationDataConfiguration implements DataConfigurationInterface
{
    public const FORUMPAY_TITLE = 'FORUMPAY_TITLE';
    public const FORUMPAY_DESCRIPTION = 'FORUMPAY_DESCRIPTION';
    public const FORUMPAY_API_URL = 'FORUMPAY_API_URL';
    public const FORUMPAY_API_USER = 'FORUMPAY_API_USER';
    public const FORUMPAY_API_KEY = 'FORUMPAY_API_KEY';
    public const API_SECRET_MASK = '******';
    public const API_ENV_PRODUCTION = 'https://api.forumpay.com/pay/v2/';
    public const API_ENV_SANDBOX = 'https://sandbox.api.forumpay.com/pay/v2/';
    public const FORUMPAY_POS_ID = 'FORUMPAY_POS_ID';
    public const FORUMPAY_WEBHOOK_URL = 'FORUMPAY_WEBHOOK_URL';
    public const FORUMPAY_API_URL_OVERRIDE = 'FORUMPAY_API_URL_OVERRIDE';
    public const FORUMPAY_INITIAL_ORDER_STATUS = 'FORUMPAY_INITIAL_ORDER_STATUS';
    public const FORUMPAY_CANCELLED_ORDER_STATUS = 'FORUMPAY_CANCELLED_ORDER_STATUS';
    public const FORUMPAY_SUCCESS_ORDER_STATUS = 'FORUMPAY_SUCCESS_ORDER_STATUS';
    public const FORUMPAY_LOG_DEBUG = 'FORUMPAY_LOG_DEBUG';
    public const FORUMPAY_ACCEPT_ZERO_CONFIRMATIONS = 'FORUMPAY_ACCEPT_ZERO_CONFIRMATIONS';
    public const FORUMPAY_CONFIG_ENABLED = 'FORUMPAY_CONFIG_ENABLED';
    public const FORUMPAY_ACCEPT_UNDERPAYMENT = 'FORUMPAY_ACCEPT_UNDERPAYMENT';
    public const FORUMPAY_ACCEPT_UNDERPAYMENT_THRESHOLD = 'FORUMPAY_ACCEPT_UNDERPAYMENT_THRESHOLD';
    public const FORUMPAY_ACCEPT_UNDERPAYMENT_MODIFY_ORDER_TOTAL = 'FORUMPAY_ACCEPT_UNDERPAYMENT_MODIFY_ORDER_TOTAL';
    public const FORUMPAY_ACCEPT_UNDERPAYMENT_MODIFY_ORDER_TOTAL_DESCRIPTION = 'FORUMPAY_ACCEPT_UNDERPAYMENT_MODIFY_ORDER_TOTAL_DESCRIPTION';
    public const FORUMPAY_ACCEPT_OVERPAYMENT = 'FORUMPAY_ACCEPT_OVERPAYMENT';
    public const FORUMPAY_ACCEPT_OVERPAYMENT_THRESHOLD = 'FORUMPAY_ACCEPT_OVERPAYMENT_THRESHOLD';
    public const FORUMPAY_ACCEPT_OVERPAYMENT_MODIFY_ORDER_TOTAL = 'FORUMPAY_ACCEPT_OVERPAYMENT_MODIFY_ORDER_TOTAL';
    public const FORUMPAY_ACCEPT_OVERPAYMENT_MODIFY_ORDER_TOTAL_DESCRIPTION = 'FORUMPAY_ACCEPT_OVERPAYMENT_MODIFY_ORDER_TOTAL_DESCRIPTION';
    public const FORUMPAY_ACCEPT_LATE_PAYMENT = 'FORUMPAY_ACCEPT_LATE_PAYMENT';
    public const FORUMPAY_INSTALLATION_ID = 'FORUMPAY_INSTALLATION_ID';
    public const FORUMPAY_NETWORK_PROCESSING_FEE_PAID_BY = 'FORUMPAY_NETWORK_PROCESSING_FEE_PAID_BY';

    /**
     * @var ConfigurationInterface
     */
    private $configuration;

    public function __construct(ConfigurationInterface $configuration)
    {
        $this->configuration = $configuration;
    }

    private function credentialGuard(): ForumPayConfiguration
    {
        /** @var ConfigurationAdapter $adapter */
        $adapter = $this->configuration;

        return new ForumPayConfiguration($adapter, \Context::getContext());
    }

    public function getConfiguration(): array
    {
        $return = [];

        $return['title'] = $this->configuration->get(static::FORUMPAY_TITLE);
        $return['description'] = $this->configuration->get(static::FORUMPAY_DESCRIPTION);
        $storedApiUrl = $this->configuration->get(static::FORUMPAY_API_URL);
        $return['api_url'] = (is_string($storedApiUrl) && $storedApiUrl !== '')
            ? $storedApiUrl
            : static::API_ENV_PRODUCTION;
        $storedUser = $this->configuration->get(static::FORUMPAY_API_USER);
        $storedSecret = $this->configuration->get(static::FORUMPAY_API_KEY);
        $return['api_user'] = (is_string($storedUser) && $storedUser !== '') ? $storedUser : '';
        $return['api_key'] = (is_string($storedSecret) && $storedSecret !== '')
            ? static::API_SECRET_MASK
            : '';
        $return['pos_id'] = $this->configuration->get(static::FORUMPAY_POS_ID);
        $return['initial_order_status'] = $this->configuration->get(static::FORUMPAY_INITIAL_ORDER_STATUS);
        $return['cancelled_order_status'] = $this->configuration->get(static::FORUMPAY_CANCELLED_ORDER_STATUS);
        $return['success_order_status'] = $this->configuration->get(static::FORUMPAY_SUCCESS_ORDER_STATUS);
        $return['api_url_override'] = $this->configuration->get(static::FORUMPAY_API_URL_OVERRIDE);
        $return['webhook_url'] = $this->configuration->get(static::FORUMPAY_WEBHOOK_URL);
        $return['forumpay_log_debug'] = (bool) $this->configuration->get(static::FORUMPAY_LOG_DEBUG);
        $return['accept_zero_confirmations'] = (bool) $this->configuration->get(
            static::FORUMPAY_ACCEPT_ZERO_CONFIRMATIONS
        );
        $return['enabled'] = (bool) $this->configuration->get(static::FORUMPAY_CONFIG_ENABLED);
        $return['accept_underpayment'] = (bool) $this->configuration->get(static::FORUMPAY_ACCEPT_UNDERPAYMENT);
        $return['accept_underpayment_threshold'] = $this->configuration->get(static::FORUMPAY_ACCEPT_UNDERPAYMENT_THRESHOLD);
        $return['accept_underpayment_modify_order_total'] = (bool) $this->configuration->get(static::FORUMPAY_ACCEPT_UNDERPAYMENT_MODIFY_ORDER_TOTAL);
        $return['accept_underpayment_modify_order_total_description'] = $this->configuration->get(static::FORUMPAY_ACCEPT_UNDERPAYMENT_MODIFY_ORDER_TOTAL_DESCRIPTION);
        $return['accept_overpayment'] = (bool) $this->configuration->get(static::FORUMPAY_ACCEPT_OVERPAYMENT);
        $return['accept_overpayment_threshold'] = $this->configuration->get(static::FORUMPAY_ACCEPT_OVERPAYMENT_THRESHOLD);
        $return['accept_overpayment_modify_order_total'] = (bool) $this->configuration->get(static::FORUMPAY_ACCEPT_OVERPAYMENT_MODIFY_ORDER_TOTAL);
        $return['accept_overpayment_modify_order_total_description'] = $this->configuration->get(static::FORUMPAY_ACCEPT_OVERPAYMENT_MODIFY_ORDER_TOTAL_DESCRIPTION);
        $return['accept_late_payment'] = (bool) $this->configuration->get(static::FORUMPAY_ACCEPT_LATE_PAYMENT);
        $return['network_processing_fee_paid_by'] = $this->configuration->get(static::FORUMPAY_NETWORK_PROCESSING_FEE_PAID_BY);

        if (!\Configuration::get('FORUMPAY_INSTALLATION_ID')) {
            $installationId = bin2hex(random_bytes(16));
            \Configuration::updateValue('FORUMPAY_INSTALLATION_ID', $installationId);
        }

        $return['installation_id'] = $this->configuration->get(static::FORUMPAY_INSTALLATION_ID);

        return $return;
    }

    public function updateConfiguration(array $configuration): array
    {
        $errors = [];

        if (!$this->validateConfiguration($configuration)) {
            $errors[] = 'Invalid configuration';

            return $errors;
        }

        $postedUser = trim((string) ($configuration['api_user'] ?? ''));
        $guard = $this->credentialGuard();
        $postedSecret = $guard->normalizePostedSecret((string) ($configuration['api_key'] ?? ''));
        $postedApiEnv = (string) ($configuration['api_url'] ?? '');
        $postedOverride = (string) ($configuration['api_url_override'] ?? '');

        if ($postedUser === '') {
            return ['API User is required.'];
        }

        if ($guard->requiresExplicitCredentials($postedApiEnv, $postedOverride) && $postedSecret === '') {
            return [
                'Enter your API Secret to change the API environment.',
            ];
        }

        if ($postedOverride !== '' && false === filter_var($postedOverride, FILTER_VALIDATE_URL)) {
            return [
                sprintf(
                    '%s %s',
                    static::FORUMPAY_API_URL_OVERRIDE,
                    'Custom environment URL must be valid URL.'
                ),
            ];
        }

        $this->configuration->set(static::FORUMPAY_TITLE, $configuration['title']);
        $this->configuration->set(static::FORUMPAY_DESCRIPTION, $configuration['description']);
        $this->configuration->set(static::FORUMPAY_API_URL, $configuration['api_url']);

        $this->setApiUser($errors, $configuration);
        $this->setApiKey($errors, $configuration);
        if ($errors !== []) {
            return $errors;
        }
        $this->setPosIdField($errors, $configuration);
        $this->setWebhookUrlField($errors, $configuration);
        $this->setApiUrlOverrideField($errors, $configuration);

        $this->configuration->set(static::FORUMPAY_INITIAL_ORDER_STATUS, $configuration['initial_order_status']);
        $this->configuration->set(static::FORUMPAY_CANCELLED_ORDER_STATUS, $configuration['cancelled_order_status']);
        $this->configuration->set(static::FORUMPAY_SUCCESS_ORDER_STATUS, $configuration['success_order_status']);

        $this->configuration->set(static::FORUMPAY_LOG_DEBUG, $configuration['forumpay_log_debug']);
        $this->configuration->set(
            static::FORUMPAY_ACCEPT_ZERO_CONFIRMATIONS,
            $configuration['accept_zero_confirmations']
        );
        $this->configuration->set(static::FORUMPAY_CONFIG_ENABLED, $configuration['enabled']);

        $this->configuration->set(static::FORUMPAY_ACCEPT_UNDERPAYMENT, $configuration['accept_underpayment']);
        $this->setAcceptUnderpaymentThresholdField($errors, $configuration);
        $this->configuration->set(static::FORUMPAY_ACCEPT_UNDERPAYMENT_MODIFY_ORDER_TOTAL, $configuration['accept_underpayment_modify_order_total']);
        $this->configuration->set(static::FORUMPAY_ACCEPT_UNDERPAYMENT_MODIFY_ORDER_TOTAL_DESCRIPTION, $configuration['accept_underpayment_modify_order_total_description']);

        $this->configuration->set(static::FORUMPAY_ACCEPT_OVERPAYMENT, $configuration['accept_overpayment']);
        $this->setAcceptOverpaymentThresholdField($errors, $configuration);
        $this->configuration->set(static::FORUMPAY_ACCEPT_OVERPAYMENT_MODIFY_ORDER_TOTAL, $configuration['accept_overpayment_modify_order_total']);
        $this->configuration->set(static::FORUMPAY_ACCEPT_OVERPAYMENT_MODIFY_ORDER_TOTAL_DESCRIPTION, $configuration['accept_overpayment_modify_order_total_description']);

        $this->configuration->set(static::FORUMPAY_ACCEPT_LATE_PAYMENT, $configuration['accept_late_payment']);
        $this->configuration->set(static::FORUMPAY_NETWORK_PROCESSING_FEE_PAID_BY, $configuration['network_processing_fee_paid_by']);

        if (!$configuration['installation_id']) {
            $this->configuration->set(static::FORUMPAY_INSTALLATION_ID, bin2hex(random_bytes(16)));
        }

        return $errors;
    }

    /**
     * Ensure the parameters passed are valid.
     *
     * @return bool Returns true if no exception are thrown
     */
    public function validateConfiguration(array $configuration): bool
    {
        // api_user / api_key omitted: empty password posts may omit keys; required checks are below.
        return isset(
            $configuration['title'],
            $configuration['description'],
            $configuration['api_url'],
            $configuration['pos_id'],
            $configuration['initial_order_status'],
            $configuration['cancelled_order_status'],
            $configuration['success_order_status'],
            $configuration['forumpay_log_debug'],
            $configuration['accept_zero_confirmations'],
            $configuration['enabled'],
            $configuration['accept_underpayment'],
            $configuration['accept_underpayment_threshold'],
            $configuration['accept_underpayment_modify_order_total'],
            $configuration['accept_underpayment_modify_order_total_description'],
            $configuration['accept_overpayment'],
            $configuration['accept_overpayment_threshold'],
            $configuration['accept_overpayment_modify_order_total'],
            $configuration['accept_overpayment_modify_order_total_description'],
            $configuration['accept_late_payment'],
            $configuration['network_processing_fee_paid_by'],
        );
    }

    /**
     * Validate and set POS ID
     *
     * @param array $errors
     * @param array $configuration
     *
     * @return void
     */
    private function setPosIdField(array &$errors, array &$configuration): void
    {
        $posId = $configuration['pos_id'];

        if (1 === preg_match('/^[A-Za-z0-9._-]+$/', $posId)) {
            $this->configuration->set(static::FORUMPAY_POS_ID, $posId);
        } else {
            $errors[] = sprintf(
                '%s %s',
                static::FORUMPAY_POS_ID,
                'POS ID field includes invalid characters. Allowed are: A-Za-z0-9._-'
            );
        }
    }

    /**
     * Validate and set API url override
     *
     * @param array $errors
     * @param array $configuration
     *
     * @return void
     */
    public function setApiUrlOverrideField(array &$errors, array &$configuration): void
    {
        $apiUrlOverride = $configuration['api_url_override'];
        if (empty($apiUrlOverride)) {
            $this->configuration->set(static::FORUMPAY_API_URL_OVERRIDE, '');
            return;
        }
        if (false === filter_var($apiUrlOverride, FILTER_VALIDATE_URL)) {
            $errors[] = sprintf(
                '%s %s',
                static::FORUMPAY_API_URL_OVERRIDE,
                'Custom environment URL must be valid URL.'
            );
        } else {
            $this->configuration->set(static::FORUMPAY_API_URL_OVERRIDE, $apiUrlOverride);
        }
    }

    /**
     * Validate and set Webhook url
     *
     * @param array $errors
     * @param array $configuration
     *
     * @return void
     */
    public function setWebhookUrlField(array &$errors, array &$configuration): void
    {
        $webhookUrl = $configuration['webhook_url'];
        if (empty($webhookUrl)) {
            $this->configuration->set(static::FORUMPAY_WEBHOOK_URL, '');
            return;
        }
        if (false === filter_var($webhookUrl, FILTER_VALIDATE_URL)) {
            $errors[] = sprintf(
                '%s %s',
                static::FORUMPAY_WEBHOOK_URL,
                'Webhook URL must be valid URL.'
            );
        } else {
            $this->configuration->set(static::FORUMPAY_WEBHOOK_URL, $webhookUrl);
        }
    }

    private function setApiUser(array &$errors, array $configuration): void
    {
        $posted = trim((string) ($configuration['api_user'] ?? ''));

        if ($posted !== '') {
            $this->configuration->set(static::FORUMPAY_API_USER, $posted);
            return;
        }

        $errors[] = 'API User is required.';
    }

    private function setApiKey(array &$errors, array $configuration): void
    {
        $raw = trim((string) ($configuration['api_key'] ?? ''));
        $existing = $this->configuration->get(static::FORUMPAY_API_KEY);
        $hasExisting = is_string($existing) && $existing !== '';

        if ($raw === static::API_SECRET_MASK) {
            if ($hasExisting) {
                return;
            }
            $errors[] = 'API Key is required.';
            return;
        }

        if ($raw !== '') {
            $this->configuration->set(static::FORUMPAY_API_KEY, $raw);
            return;
        }

        $errors[] = 'API Key is required.';
    }

    /**
     * Validate and set underpayment threshold
     *
     * @param array $errors
     * @param array $configuration
     *
     * @return void
     */
    public function setAcceptUnderpaymentThresholdField(array &$errors, array &$configuration): void
    {
        if (!$configuration['accept_underpayment']) {
            return;
        }

        $acceptUnderpaymentThreshold = trim($configuration['accept_underpayment_threshold']);

        if ($acceptUnderpaymentThreshold === '') {
            $this->configuration->set(static::FORUMPAY_ACCEPT_UNDERPAYMENT_THRESHOLD, $acceptUnderpaymentThreshold);
            return;
        }

        if (!is_numeric($acceptUnderpaymentThreshold) ||
            (float) $acceptUnderpaymentThreshold < 0.01 ||
            (float) $acceptUnderpaymentThreshold > 99.99
        ) {
            $errors[] = sprintf(
                '%s %s',
                static::FORUMPAY_ACCEPT_UNDERPAYMENT_THRESHOLD,
                'Please enter a value between 0 and 100 or leave blank to accept any underpayment amount.'
            );
            return;
        }

        $this->configuration->set(static::FORUMPAY_ACCEPT_UNDERPAYMENT_THRESHOLD, $acceptUnderpaymentThreshold);
    }

    /**
     * Validate and set overpayment threshold
     *
     * @param array $errors
     * @param array $configuration
     *
     * @return void
     */
    public function setAcceptOverpaymentThresholdField(array &$errors, array &$configuration): void
    {
        if (!$configuration['accept_overpayment']) {
            return;
        }

        $acceptOverpaymentThreshold = trim($configuration['accept_overpayment_threshold']);

        if ($acceptOverpaymentThreshold === '') {
            $this->configuration->set(static::FORUMPAY_ACCEPT_OVERPAYMENT_THRESHOLD, $acceptOverpaymentThreshold);
            return;
        }

        if (!is_numeric($acceptOverpaymentThreshold) ||
            (float) $acceptOverpaymentThreshold < 0.01 ||
            (float) $acceptOverpaymentThreshold > 99.99
        ) {
            $errors[] = sprintf(
                '%s %s',
                static::FORUMPAY_ACCEPT_OVERPAYMENT_THRESHOLD,
                'Please enter a value between 0 and 100 or leave blank to accept any overpayment amount.'
            );
            return;
        }

        $this->configuration->set(static::FORUMPAY_ACCEPT_OVERPAYMENT_THRESHOLD, $acceptOverpaymentThreshold);
    }
}
