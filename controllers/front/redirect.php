<?php

use ForumPay\PaymentGateway\PrestaShopModule\Model\Configuration;
use PrestaShop\PrestaShop\Adapter\Configuration as ConfigurationAdapter;

class ForumPayRedirectModuleFrontController extends \ModuleFrontController
{
    /**
     * @var Configuration
     */
    private Configuration $forumPayConfig;

    public function initContent(): void
    {
        $this->forumPayConfig = new Configuration(
            new ConfigurationAdapter(),
            $this->context
        );

        if (!\Configuration::get('FORUMPAY_CONFIG_ENABLED')) {
            \Tools::redirect($this->context->link->getPageLink('cart', true));
        }

        parent::initContent();

        $this->context->controller->addJS($this->module->getPathUri() . '/js/forumpay_widget.js');
        $this->context->controller->addJS($this->module->getPathUri() . '/js/forumpay.js');

        $this->context->controller->addCSS($this->module->getPathUri() . '/css/forumpay.css');
        $this->context->controller->addCSS($this->module->getPathUri() . '/css/forumpay_widget.css');

        $orderId = $this->createNewOrder();

        $order = new \Order($orderId);
        $customer = new \Customer($order->id_customer);
        $address = new \Address($order->id_address_delivery);
        $country = new \Country($address->id_country);

        $currency = new \Currency($order->id_currency);

        $this->context->smarty->assign([
            'apiBase' => $this->context->shop->getBaseURL() . 'module/forumpay/rest?ajax',
            'returnUrl' => $this->getReturnUrl($orderId),
            'cancelUrl' => $this->context->link->getPageLink('cart', true),
            'forumPayApiUrl' => $this->getForumPayApiUrl(),
            'payerFirstName' => $customer->firstname,
            'payerLastName' => $customer->lastname,
            'payerDateOfBirth' => $customer->birthday === '0000-00-00' ? '' : $customer->birthday,
            'payerCountry' => $country->iso_code,
            'payerEmail' => $customer->email,
            'payerCompany' => $address->company,
            'invoiceAmount' => number_format((float) $order->total_paid, 2, '.', ''),
            'invoiceCurrency' => $currency->iso_code,
        ]);

        $this->setTemplate('module:forumpay/views/templates/hook/payment.twig');
    }

    /**
     * @return string
     */
    private function createNewOrder(): string
    {
        $cart = $this->context->cart;
        $cartId = $cart->id;

        if ($cartId) {
            $forumpay = new \ForumPay();
            $amount = number_format($cart->getOrderTotal(true, \Cart::BOTH), 2);

            $newOrderStatus = (int) \Configuration::get('FORUMPAY_INITIAL_ORDER_STATUS');
            $forumpay->validateOrder(
                $cartId,
                $newOrderStatus,
                $amount,
                $forumpay->displayName,
                null,
                [],
                null,
                false,
                $cart->secure_key
            );

            $order = new Order((int) \Order::getOrderByCartId($cartId));
            $this->context->cookie->ForumPayOrderId = $order->id;

            return $order->id;
        }

        return $this->context->cookie->ForumPayOrderId;
    }

    /**
     * @return string
     */
    private function getForumPayApiUrl(): string
    {
        $parsed_url = parse_url($this->forumPayConfig->getApiUrl());
        $protocol = isset($parsed_url['scheme']) ? $parsed_url['scheme'] : null;
        $host = isset($parsed_url['host']) ? $parsed_url['host'] : null;
        $forumPayApiUrl = '';

        if ($protocol && $host) {
            $forumPayApiUrl = $protocol . '://' . $host;
        }

        return $forumPayApiUrl;
    }

    /**
     * @param string $orderId
     *
     * @return string
     */
    private function getReturnUrl(string $orderId): string
    {
        return $this->context->link->getPageLink(
            'order-confirmation',
            true,
            null,
            [
                'id_cart' => $this->context->cart->id,
                'id_module' => $this->module->id,
                'id_order' => $orderId,
                'key' => $this->context->customer->secure_key,
                'action' => 'details',
            ]
        );
    }
}
