<?php

declare(strict_types=1);

define('FORUMPAY_VERSION', '2.5.0');

use PrestaShop\PrestaShop\Core\Payment\PaymentOption;

/**
 * ForumPay Crypto Payments class
 */
class ForumPay extends PaymentModule
{
    /**
     * Default constructor
     */
    public function __construct()
    {
        $this->name = 'forumpay';
        $this->author = 'ForumPay';
        $this->tab = 'payments_gateways';
        $this->version = FORUMPAY_VERSION;
        $this->need_instance = 0;
        $this->bootstrap = true;
        parent::__construct();

        $this->displayName = $this->trans('ForumPay', [], 'Modules.ForumPay.Admin');
        $this->description = $this->trans(
            'Pay with crypto.',
            [],
            'Modules.ForumPay.Admin'
        );

        $this->ps_versions_compliancy = ['min' => '8.1.0', 'max' => '8.99.99'];
    }

    /**
     * ForumPay installation method
     *
     * @return bool
     */
    public function install()
    {
        if (!parent::install()
            || !$this->registerHook('paymentOptions')
            || !$this->registerHook('displayAdminOrderMain')
            || !$this->registerHook('displayAdminAfterHeader')
            || !$this->registerHook('displayOrderConfirmation')
            || !$this->registerHook('displayOrderDetail')
        ) {
            return false;
        }

        $tableName = _DB_PREFIX_ . 'forumpay_checkout_transactions';

        $sql = "CREATE TABLE $tableName (
            `id` INT NOT NULL AUTO_INCREMENT,
            `order_id` INT NOT NULL,
            `payment_id` VARCHAR(255) NOT NULL,
            `data` TEXT NOT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)
        )";

        $indexOrderSql = "CREATE INDEX idx_order_id ON $tableName (`order_id`)";
        $indexPaymentSql = "CREATE INDEX idx_payment_id ON $tableName (`payment_id`)";

        $dbUpdated = Db::getInstance()->Execute($sql)
            && Db::getInstance()->execute($indexOrderSql)
            && Db::getInstance()->execute($indexPaymentSql);

        if (!$dbUpdated) {
            return false;
        }

        Db::getInstance()->execute(
            'ALTER TABLE `' . _DB_PREFIX_ . 'orders`
             ADD COLUMN IF NOT EXISTS `total_forumpay_fee` decimal(20,6) NOT NULL DEFAULT 0'
        );
        Db::getInstance()->execute(
            'ALTER TABLE `' . _DB_PREFIX_ . 'order_invoice`
             ADD COLUMN IF NOT EXISTS `total_forumpay_fee` decimal(20,6) NOT NULL DEFAULT 0'
        );

        \Configuration::updateValue('FORUMPAY_ACCEPT_ZERO_CONFIRMATIONS', true);
        \Configuration::updateValue('FORUMPAY_TITLE', 'Pay with Crypto');
        \Configuration::updateValue('FORUMPAY_DESCRIPTION', 'Pay with Crypto (by ForumPay)');
        \Configuration::updateValue('FORUMPAY_API_URL', 'https://api.forumpay.com/pay/v2/');
        \Configuration::updateValue('FORUMPAY_INITIAL_ORDER_STATUS', 3);
        \Configuration::updateValue('FORUMPAY_CANCELLED_ORDER_STATUS', 6);
        \Configuration::updateValue('FORUMPAY_SUCCESS_ORDER_STATUS', 2);
        \Configuration::updateValue('FORUMPAY_CONFIG_ENABLED', 1);
        \Configuration::updateValue('FORUMPAY_ACCEPT_UNDERPAYMENT', 0);
        \Configuration::updateValue('FORUMPAY_ACCEPT_UNDERPAYMENT_THRESHOLD', 0);
        \Configuration::updateValue('FORUMPAY_ACCEPT_UNDERPAYMENT_MODIFY_ORDER_TOTAL', 0);
        \Configuration::updateValue('FORUMPAY_ACCEPT_UNDERPAYMENT_MODIFY_ORDER_TOTAL_DESCRIPTION', 'Underpayment Fee');
        \Configuration::updateValue('FORUMPAY_ACCEPT_OVERPAYMENT', 0);
        \Configuration::updateValue('FORUMPAY_ACCEPT_OVERPAYMENT_MODIFY_ORDER_TOTAL', 0);
        \Configuration::updateValue('FORUMPAY_ACCEPT_OVERPAYMENT_MODIFY_ORDER_TOTAL_DESCRIPTION', 'Overpayment Fee');
        \Configuration::updateValue('FORUMPAY_ACCEPT_LATE_PAYMENT', 0);

        \Configuration::updateValue('forumpay_last_webhook_check', time());

        if (!\Configuration::get('FORUMPAY_INSTALLATION_ID')) {
            $installationId = bin2hex(random_bytes(16));
            \Configuration::updateValue('FORUMPAY_INSTALLATION_ID', $installationId);
        }

        return true;
    }

    /**
     * Get configuration page
     *
     * @return void
     */
    public function getContent()
    {
        $route = $this->get('router')->generate('forumpay_configuration_form');
        Tools::redirectAdmin($route);
    }

    public function hookPaymentOptions($params)
    {
        if (!\Configuration::get('FORUMPAY_CONFIG_ENABLED')) {
            return;
        }
        $paymentOption = new PaymentOption();
        $template = $this->context->smarty->createTemplate(
            'module:forumpay/views/templates/hook/payment_option.twig'
        );
        $template->assign([
            'description' => \Configuration::get('FORUMPAY_DESCRIPTION'),
        ]);

        $paymentOption
            ->setCallToActionText($this->l(\Configuration::get('FORUMPAY_TITLE')))
            ->setAction($this->context->link->getModuleLink($this->name, 'redirect', [], true))
            ->setAdditionalInformation($template->fetch());

        return [$paymentOption];
    }

    /**
     * @param $params
     * @return false|string
     * @throws SmartyException
     */
    public function hookDisplayAdminOrderMain($params)
    {
        $orderId = (int) $params['id_order'];
        $tableName = _DB_PREFIX_ . 'forumpay_checkout_transactions';
        $sql = "SELECT `payment_id` FROM $tableName WHERE `order_id` = " . $orderId;
        $paymentId = \Db::getInstance()->getValue($sql);

        if (!$paymentId) {
            return '';
        }

        $order = new \Order($orderId);
        $forumpayFee = (float) \Db::getInstance()->getValue(
            'SELECT `total_forumpay_fee` FROM `' . _DB_PREFIX_ . 'orders` WHERE `id_order` = ' . $orderId
        );

        $feeLabel = '';
        $feeAmount = '';
        if ($forumpayFee != 0.0) {
            $currency = new \Currency($order->id_currency);
            if ($forumpayFee > 0) {
                $feeLabel = \Configuration::get('FORUMPAY_ACCEPT_OVERPAYMENT_MODIFY_ORDER_TOTAL_DESCRIPTION');
                $feeAmount = '+' . \Tools::displayPrice($forumpayFee, $currency);
            } else {
                $feeLabel = \Configuration::get('FORUMPAY_ACCEPT_UNDERPAYMENT_MODIFY_ORDER_TOTAL_DESCRIPTION');
                $feeAmount = \Tools::displayPrice($forumpayFee, $currency);
            }
        }

        $template = $this->context->smarty->createTemplate(
            'module:forumpay/views/templates/admin/custom_content.html.twig'
        );

        $template->assign([
            'paymentId' => $paymentId,
            'adminDialog' => '/modules/forumpay/views/js/admin/dialog.js',
            'orderEdit' => '/modules/forumpay/views/js/admin/order_edit.js',
            'feeLabel' => $feeLabel,
            'feeAmount' => $feeAmount,
        ]);

        return $template->fetch();
    }

    /**
     * @param $params
     *
     * @return string
     *
     * @throws \Exception
     */
    public function hookDisplayAdminAfterHeader($params): string
    {
        $now = time();
        $lastRun = Configuration::get('forumpay_last_webhook_check');

        if (!$lastRun || ($now - $lastRun) > 15 * 60) {
            $sql = new \DbQuery();

            $sql->select('o.id_order, o.date_upd, o.payment, fct.data')
                ->from('orders', 'o')
                ->leftJoin('forumpay_checkout_transactions', 'fct', 'o.id_order = fct.order_id')
                ->where('o.payment = "ForumPay"')
                ->where('o.date_upd < "' . pSQL(date('Y-m-d H:i:s', strtotime('-15 minutes'))) . '"')
                ->orderBy('o.date_upd DESC');

            $row = \Db::getInstance()->getRow($sql);

            $hasWebhookError = false;

            if ($row && !empty($row['data'])) {
                $data = json_decode($row['data'], true);

                if (!isset($data['payment_forumpay_webhook_used']) || !$data['payment_forumpay_webhook_used']) {
                    $hasWebhookError = true;
                }
            }
            
            Configuration::updateValue('forumpay_has_webhook_error', $hasWebhookError);
            Configuration::updateValue('forumpay_last_webhook_check', $now);
        }

        if (Configuration::get('forumpay_has_webhook_error')) {
            $this->context->smarty->assign([
                'warningMessage' => $this->l('Some orders have not received a webhook notification for more than 15 minutes. Please check your ForumPay settings and webhook configuration.'),
            ]);
            return $this->fetch('module:forumpay/views/templates/admin/warning_message.html.twig');
        }

        return '';
    }

    public function hookDisplayOrderConfirmation($params): string
    {
        $order = $params['order'] ?? null;
        if (!($order instanceof \Order)) {
            return '';
        }

        return $this->renderFrontFeeTemplate((int) $order->id);
    }

    public function hookDisplayOrderDetail($params): string
    {
        $order = $params['order'] ?? null;
        if (!($order instanceof \Order)) {
            return '';
        }

        return $this->renderFrontFeeTemplate((int) $order->id);
    }

    private function renderFrontFeeTemplate(int $orderId): string
    {
        $fee = (float) \Db::getInstance()->getValue(
            'SELECT `total_forumpay_fee` FROM `' . _DB_PREFIX_ . 'orders` WHERE `id_order` = ' . $orderId
        );

        if ($fee == 0.0) {
            return '';
        }

        $order = new \Order($orderId);
        $currency = new \Currency($order->id_currency);

        if ($fee > 0) {
            $label = \Configuration::get('FORUMPAY_ACCEPT_OVERPAYMENT_MODIFY_ORDER_TOTAL_DESCRIPTION');
            $amount = '+' . \Tools::displayPrice($fee, $currency);
        } else {
            $label = \Configuration::get('FORUMPAY_ACCEPT_UNDERPAYMENT_MODIFY_ORDER_TOTAL_DESCRIPTION');
            $amount = \Tools::displayPrice($fee, $currency);
        }

        $this->context->smarty->assign([
            'forumpay_fee_label' => $label,
            'forumpay_fee_amount' => $amount,
            'forumpay_front_js' => $this->_path . 'views/js/front/fee_display.js',
        ]);

        return $this->display(__FILE__, 'fee_display.tpl');
    }

    public function uninstall(): bool
    {
        if (!parent::uninstall()) {
            return false;
        }
        $tableName = _DB_PREFIX_ . 'forumpay_checkout_transactions';
        $sql = "DROP TABLE $tableName";
        $dbUpdated = Db::getInstance()->execute($sql);
        if (!$dbUpdated) {
            return false;
        }

        Db::getInstance()->execute(
            'ALTER TABLE `' . _DB_PREFIX_ . 'orders`
             DROP COLUMN IF EXISTS `total_forumpay_fee`'
        );
        Db::getInstance()->execute(
            'ALTER TABLE `' . _DB_PREFIX_ . 'order_invoice`
             DROP COLUMN IF EXISTS `total_forumpay_fee`'
        );

        return true;
    }
}
