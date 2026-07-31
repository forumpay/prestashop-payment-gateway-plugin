<?php

use ForumPay\PaymentGateway\PrestaShopModule\Exception\ForumPayHttpException;
use ForumPay\PaymentGateway\PrestaShopModule\Model\CheckoutTransactions;
use ForumPay\PaymentGateway\PrestaShopModule\Model\Configuration;
use ForumPay\PaymentGateway\PrestaShopModule\Model\Payment\OrderManager;
use PrestaShop\PrestaShop\Adapter\Configuration as ConfigurationAdapter;

class ForumPayRedirectModuleFrontController extends \ModuleFrontController
{
    /**
     * @var Configuration
     */
    private Configuration $forumPayConfig;

    /**
     * @var OrderManager
     */
    private OrderManager $orderManager;

    public function initContent(): void
    {
        $this->forumPayConfig = new Configuration(
            new ConfigurationAdapter(),
            $this->context
        );
        $this->orderManager = new OrderManager(new CheckoutTransactions());

        if (!\Configuration::get('FORUMPAY_CONFIG_ENABLED')) {
            \Tools::redirect($this->context->link->getPageLink('cart', true));
        }

        $customerBeforeOrder = $this->context->customer;
        $wasLogged = $customerBeforeOrder && $customerBeforeOrder->isLogged();

        $cart = $this->context->cart;
        if (!$cart || !$cart->id) {
            \Tools::redirect($this->context->link->getPageLink('cart', true));
            return;
        }

        if ($this->orderManager->isCustomerLoggedIn()) {
            if ((int) $cart->id_customer !== $this->orderManager->getAuthenticatedCustomerId()) {
                \Tools::redirect($this->context->link->getPageLink('cart', true));
                return;
            }
        }

        $this->context->controller->addJS($this->module->getPathUri() . '/js/forumpay_widget.js');
        $this->context->controller->addJS($this->module->getPathUri() . '/js/forumpay.js');

        $this->context->controller->addCSS($this->module->getPathUri() . '/css/forumpay.css');
        $this->context->controller->addCSS($this->module->getPathUri() . '/css/forumpay_widget.css');

        $orderId = $this->createNewOrder($customerBeforeOrder, $wasLogged);

        if ($orderId) {
            try {
                $this->orderManager->validateOrderAccess((string) $orderId);
            } catch (ForumPayHttpException $e) {
                \Tools::redirect($this->context->link->getPageLink('cart', true));
                return;
            }
        }

        $this->resetCartAfterOrder();

        parent::initContent();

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
            'orderId' => $orderId,
        ]);

        $this->setTemplate('module:forumpay/views/templates/hook/payment.twig');
    }

    /**
     * @param \Customer $customerBeforeOrder
     * @param bool $wasLogged
     *
     * @return string
     */
    private function createNewOrder(\Customer $customerBeforeOrder, bool $wasLogged): string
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

            $this->restoreCustomerSession($customerBeforeOrder, $wasLogged);

            $order = new Order((int) \Order::getOrderByCartId($cartId));
            $this->context->cookie->ForumPayOrderId = $order->id;

            return $order->id;
        }

        return $this->context->cookie->ForumPayOrderId;
    }

    /**
     * Restore customer context and cookie after validateOrder().
     *
     * @param \Customer $customerBeforeOrder
     * @param bool $wasLogged
     */
    private function restoreCustomerSession(\Customer $customerBeforeOrder, bool $wasLogged): void
    {
        if (!$wasLogged || !(int) $customerBeforeOrder->id) {
            return;
        }

        $customerBeforeOrder->logged = true;
        $this->context->customer = $customerBeforeOrder;

        $this->context->cookie->id_customer = (int) $customerBeforeOrder->id;
        $this->context->cookie->customer_firstname = $customerBeforeOrder->firstname;
        $this->context->cookie->customer_lastname = $customerBeforeOrder->lastname;
        $this->context->cookie->passwd = $customerBeforeOrder->passwd;
        $this->context->cookie->logged = 1;
        $this->context->cookie->email = $customerBeforeOrder->email;
        $this->context->cookie->is_guest = $customerBeforeOrder->isGuest();

        if (!$this->context->cookie->isSessionAlive()) {
            $this->context->cookie->registerSession(new \CustomerSession());
        }

        $this->context->cookie->write();
    }

    /**
     * Clear ordered cart from cookie and context.
     */
    private function resetCartAfterOrder(): void
    {
        $cart = $this->context->cart;
        if (!\Validate::isLoadedObject($cart) || !$cart->orderExists()) {
            return;
        }

        unset($this->context->cookie->id_cart, $this->context->cookie->checkedTOS);
        $this->context->cookie->check_cgv = false;

        $newCart = new \Cart();
        $newCart->id_lang = (int) $this->context->cookie->id_lang;
        $newCart->id_currency = (int) $this->context->cookie->id_currency;
        $newCart->id_guest = (int) $this->context->cookie->id_guest;
        $newCart->id_shop_group = (int) $this->context->shop->id_shop_group;
        $newCart->id_shop = $this->context->shop->id;

        if ($this->context->cookie->id_customer) {
            $newCart->id_customer = (int) $this->context->cookie->id_customer;
            $newCart->id_address_delivery = (int) \Address::getFirstCustomerAddressId($newCart->id_customer);
            $newCart->id_address_invoice = (int) $newCart->id_address_delivery;
        }

        $this->context->cart = $newCart;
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
        $order = new \Order((int) $orderId);
        $orderCustomer = new \Customer((int) $order->id_customer);

        return $this->context->link->getPageLink(
            'order-confirmation',
            true,
            null,
            [
                'id_cart' => (int) $order->id_cart,
                'id_module' => $this->module->id,
                'id_order' => $orderId,
                'key' => $orderCustomer->secure_key,
                'action' => 'details',
            ]
        );
    }
}
