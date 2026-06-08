<?php

namespace ForumPay\PaymentGateway\PrestaShopModule\Model;

use ForumPay\PaymentGateway\PrestaShopModule\Form\ConfigurationDataConfiguration;
use PrestaShop\PrestaShop\Adapter\Configuration as ConfigurationAdapter;

class Configuration
{
    private ConfigurationAdapter $configuration;
    private \Context $context;

    public function __construct(
        ConfigurationAdapter $configuration,
        \Context $context
    ) {
        $this->configuration = $configuration;
        $this->context = $context;
    }

    /**
     * Get api url from settings
     *
     * @return mixed|string
     */
    public function getApiUrl()
    {
        $apiUrlOverride = $this->configuration->get(ConfigurationDataConfiguration::FORUMPAY_API_URL_OVERRIDE, null);

        return $apiUrlOverride ?? $this->configuration->get(ConfigurationDataConfiguration::FORUMPAY_API_URL, null);
    }

    /**
     * Get Api key from settings
     *
     * @return mixed|string
     */
    public function getMerchantApiUser()
    {
        return $this->configuration->get(ConfigurationDataConfiguration::FORUMPAY_API_USER, null);
    }

    /**
     * Get Api secret from settings
     *
     * @return mixed|string
     */
    public function getMerchantApiSecret()
    {
        return $this->configuration->get(ConfigurationDataConfiguration::FORUMPAY_API_KEY, null);
    }

    /**
     * Get default store locale
     *
     * @return mixed
     */
    public function getStoreLocale()
    {
        return $this->context->currentLocale->getCode();
    }

    /**
     * Get WordPress installation version if possible
     *
     * @return string
     */
    public function getPrestaShopVersion(): string
    {
        return defined('_PS_VERSION_') ? _PS_VERSION_ : 'PS - no version';
    }

    /**
     * Get current ForumPay gateway installation version
     *
     * @return string
     */
    public function getPluginVersion(): string
    {
        $module = \Module::getInstanceByName('forumpay');
        return $module->version;
    }

    /**
     * Return POS ID from settings
     *
     * @return mixed|string
     */
    public function getPosId()
    {
        return $this->configuration->get(ConfigurationDataConfiguration::FORUMPAY_POS_ID, null);
    }

    /**
     *  Returns url to Webhook api depending.
     *
     * @return string|null
     */
    public function getWebhookUrl()
    {
        return $this->configuration->get(ConfigurationDataConfiguration::FORUMPAY_WEBHOOK_URL, null);
    }

    /**
     * Return weather or not zero confirmation is checked in settings
     *
     * @return bool
     */
    public function isAcceptZeroConfirmations(): bool
    {
        return $this->configuration->get(ConfigurationDataConfiguration::FORUMPAY_ACCEPT_ZERO_CONFIRMATIONS, false);
    }

    /**
     * If set to true, confirms to automatically accept payments that are less than the total order amount
     *
     * @return bool
     */
    public function getAcceptUnderpayment(): bool
    {
        return $this->configuration->get(ConfigurationDataConfiguration::FORUMPAY_ACCEPT_UNDERPAYMENT, false);
    }

    /**
     * Returns maximum percentage of the order total that can be underpaid
     *
     * @return int|string
     */
    public function getAcceptUnderpaymentThreshold()
    {
        return $this->configuration->get(ConfigurationDataConfiguration::FORUMPAY_ACCEPT_UNDERPAYMENT_THRESHOLD, '');
    }

    /**
     * If set to true, returns modified order total with underpayments as a separate and negative fee
     *
     * @return bool
     */
    public function getAcceptUnderpaymentModifyOrderTotal(): bool
    {
        return $this->configuration->get(ConfigurationDataConfiguration::FORUMPAY_ACCEPT_UNDERPAYMENT_MODIFY_ORDER_TOTAL, false);
    }

    /**
     * Returns a description for the underpayment fee
     *
     * @return string
     */
    public function getAcceptUnderpaymentModifyOrderTotalDescription(): string
    {
        return $this->configuration->get(ConfigurationDataConfiguration::FORUMPAY_ACCEPT_UNDERPAYMENT_MODIFY_ORDER_TOTAL_DESCRIPTION, '');
    }

    /**
     * If set to true, confirms to automatically accept payments that exceed the total order amount
     *
     * @return bool
     */
    public function getAcceptOverpayment(): bool
    {
        return $this->configuration->get(ConfigurationDataConfiguration::FORUMPAY_ACCEPT_OVERPAYMENT, false);
    }

    /**
     * Returns maximum percentage of the order total that can be overpaid
     *
     * @return int|string
     */
    public function getAcceptOverpaymentThreshold()
    {
        return $this->configuration->get(ConfigurationDataConfiguration::FORUMPAY_ACCEPT_OVERPAYMENT_THRESHOLD, '');
    }

    /**
     * If set to true, returns modified order total with overpayments as a separate and positive fee
     *
     * @return bool
     */
    public function getAcceptOverpaymentModifyOrderTotal(): bool
    {
        return $this->configuration->get(ConfigurationDataConfiguration::FORUMPAY_ACCEPT_OVERPAYMENT_MODIFY_ORDER_TOTAL, false);
    }

    /**
     * Returns a description for the overpayment fee
     *
     * @return string
     */
    public function getAcceptOverpaymentModifyOrderTotalDescription(): string
    {
        return $this->configuration->get(ConfigurationDataConfiguration::FORUMPAY_ACCEPT_OVERPAYMENT_MODIFY_ORDER_TOTAL_DESCRIPTION, '');
    }

    /**
     * If set to true, confirms to automatically accept the payment if transaction was received late and either the paid amount is similar to requested or accepting it is allowed by the other Auto-Accept conditions
     *
     * @return bool
     */
    public function getAcceptLatePayment(): bool
    {
        return $this->configuration->get(ConfigurationDataConfiguration::FORUMPAY_ACCEPT_LATE_PAYMENT, false);
    }

    /**
     * Returns who pays the network processing fee
     *
     * @return string
     */
    public function getNetworkProcessingFeePaidBy(): string
    {
        return $this->configuration->get(ConfigurationDataConfiguration::FORUMPAY_NETWORK_PROCESSING_FEE_PAID_BY, 'payer');
    }

    /**
     * Returns a value for the installation id
     *
     * @return string
     */
    public function getInstallationId(): string
    {
        return $this->configuration->get(ConfigurationDataConfiguration::FORUMPAY_INSTALLATION_ID, '');
    }
}
