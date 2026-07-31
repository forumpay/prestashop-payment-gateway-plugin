<?php

namespace ForumPay\PaymentGateway\PrestaShopModule\Model\Payment;

use ForumPay\PaymentGateway\PrestaShopModule\Exception\ForumPayHttpException;
use ForumPay\PaymentGateway\PrestaShopModule\Exception\OrderAlreadyConfirmedException;
use ForumPay\PaymentGateway\PrestaShopModule\Model\CheckoutTransactions;
use ForumPay\PaymentGateway\PrestaShopModule\Model\Request;

/**
 * Manages internal states of the order and provides
 * and interface for dealing with PrestaShop internal
 */
class OrderManager
{
    private CheckoutTransactions $checkoutTransactions;

    public function __construct(CheckoutTransactions $checkoutTransactions)
    {
        $this->checkoutTransactions = $checkoutTransactions;
    }

    /**
     * Get currency for the given order
     *
     * @param string|null $orderId
     *
     * @return string
     */
    public function getOrderCurrency(?string $orderId = null): string
    {
        if ($orderId === null || $orderId === '') {
            $orderId = $this->getOrderId();
        }

        $order = new \Order((int) $orderId);
        $currency = new \Currency((int) $order->id_currency);

        return $currency->iso_code;
    }

    /**
     * Get order total by order id from db
     *
     * @param string|null $orderId
     *
     * @return string
     */
    public function getOrderTotal(?string $orderId = null): string
    {
        if ($orderId === null || $orderId === '') {
            $orderId = $this->getOrderId();
        }

        $order = new \Order((int) $orderId);

        return number_format($order->total_paid, 2, '.', '');
    }

    /**
     * Get customer IP address that was used when order is created
     *
     * @return string
     */
    public function getOrderCustomerIpAddress(): string
    {
        return \Tools::getRemoteAddr();
    }

    /**
     * Get customer email address that was used when order is created
     *
     * @return string
     */
    public function getOrderCustomerEmail(): string
    {
        return \Context::getContext()->customer->email;
    }

    /**
     * Get customer ID if registered customer or construct one for guests
     *
     * @return int
     */
    public function getOrderCustomerId(): int
    {
        return (int) \Context::getContext()->customer->id;
    }

    /**
     * Update order with new status
     *
     * @param string $orderId
     * @param string $newStatus
     * @param string|null $amountPaid
     * @param string $confirmedTime
     * @param string $overPayFeeDescription
     * @param string $underPayFeeDescription
     *
     * @throws OrderAlreadyConfirmedException
     */
    public function updateOrderStatus(
        string $orderId,
        string $newStatus,
        ?string $amountPaid = null,
        string $confirmedTime = '',
        string $overPayFeeDescription = '',
        string $underPayFeeDescription = ''
    ): void {
        $newStatus = strtolower($newStatus);
        $order = new \Order($orderId);
        $orderTotal = $order->getTotalPaid();
        $amountPaid = floatval($amountPaid);
        $orderInvoice = \OrderInvoice::getInvoiceByNumber($order->invoice_number);

        if ($newStatus === 'confirmed') {
            if ((int) $order->current_state === (int) \Configuration::get('FORUMPAY_SUCCESS_ORDER_STATUS')) {
                return;
            }

            if (($amountPaid > $orderTotal && !empty($overPayFeeDescription)) || ($amountPaid > 0 && $amountPaid < $orderTotal && !empty($underPayFeeDescription))) {
                $adjustment = round($amountPaid - $orderTotal, 2);

                \Db::getInstance()->update(
                    'orders',
                    ['total_forumpay_fee' => $adjustment],
                    'id_order = ' . (int) $order->id
                );

                $order->total_paid += $adjustment;
                $order->total_paid_real += $adjustment;
                $order->total_paid_tax_incl += $adjustment;
                $order->total_paid_tax_excl += $adjustment;
                $order->save();

                if ($orderInvoice) {
                    \Db::getInstance()->update(
                        'order_invoice',
                        ['total_forumpay_fee' => $adjustment],
                        'id_order_invoice = ' . (int) $orderInvoice->id
                    );
                    $orderInvoice->total_paid = $order->total_paid;
                    $orderInvoice->total_paid_tax_incl = $order->total_paid_tax_incl;
                    $orderInvoice->total_paid_tax_excl = $order->total_paid_tax_excl;
                    $orderInvoice->total_shipping_tax_excl = $order->total_shipping_tax_excl;
                    $orderInvoice->total_shipping_tax_incl = $order->total_shipping_tax_incl;
                    $orderInvoice->save();
                }

                $orderPayments = \OrderPayment::getByOrderReference($order->reference);
                if (!empty($orderPayments)) {
                    $orderPayments[0]->amount = $order->total_paid;
                    $orderPayments[0]->save();
                }
            }

            $newHistory = new \OrderHistory();
            $newHistory->id_order = (int) $orderId;
            $newHistory->changeIdOrderState(
                (int) \Configuration::get('FORUMPAY_SUCCESS_ORDER_STATUS'),
                $order
            );
        } elseif ($newStatus === 'cancelled') {
            if ((int) $order->current_state === (int) \Configuration::get('FORUMPAY_SUCCESS_ORDER_STATUS')) {
                throw new OrderAlreadyConfirmedException();
            }
            $newHistory = new \OrderHistory();
            $newHistory->id_order = (int) $orderId;
            $newHistory->changeIdOrderState(
                (int) \Configuration::get('FORUMPAY_CANCELLED_ORDER_STATUS'),
                $order
            );
        }
    }

    /**
     * Save metadata to order
     *
     * @param string $orderId
     * @param string $paymentId
     * @param array $data
     * @param bool $update
     *
     * @return bool
     *
     * @throws \Exception
     */
    public function saveOrderMetaData(string $orderId, string $paymentId, array $data, bool $update = false): bool
    {
        return $update
                ? $this->checkoutTransactions->update($orderId, $paymentId, $data)
                : $this->checkoutTransactions->insert($orderId, $paymentId, $data);
    }

    /**
     * Fetch metadata from order
     *
     * @param string $paymentId
     *
     * @return array|null
     * @throws \Exception
     */
    public function getOrderMetaData(string $paymentId): ?array
    {
        return $this->checkoutTransactions->getData($paymentId);
    }

    /**
     * @param string $paymentId
     *
     * @return int|false
     */
    public function getOrderIdByPaymentId(string $paymentId)
    {
        return $this->checkoutTransactions->getOrderId($paymentId);
    }

    /**
     *
     * @return string|false
     */
    public function getOrderId()
    {
        return \Context::getContext()->cookie->ForumPayOrderId;
    }

    public function validateAdminAccess(): void
    {
        if ($this->isAdminLoggedIn()) {
            return;
        }

        throw new ForumPayHttpException(
            'Access denied. Admin privileges required.',
            4003,
            ForumPayHttpException::HTTP_FORBIDDEN
        );
    }

    /**
     * Validate that the current session owns the given order.
     *
     * @throws ForumPayHttpException
     */
    public function validateOrderAccess(string $orderId): void
    {
        if (!$this->hasValidForumPayOrderCookie($orderId)) {
            throw $this->accessDeniedOrder();
        }

        $order = new \Order((int) $orderId);
        if (!\Validate::isLoadedObject($order)) {
            throw $this->accessDeniedOrder();
        }

        $orderCustomer = new \Customer((int) $order->id_customer);
        if (!\Validate::isLoadedObject($orderCustomer)) {
            throw $this->accessDeniedOrder();
        }

        if (!$orderCustomer->isGuest()) {
            if (!$this->isCustomerLoggedIn()) {
                throw $this->accessDeniedOrder();
            }

            if ((int) $order->id_customer !== $this->getAuthenticatedCustomerId()) {
                throw $this->accessDeniedOrder();
            }

            return;
        }

        if (!$this->hasValidGuestSession($order)) {
            throw $this->accessDeniedOrder();
        }
    }

    /**
     * Check if the storefront cookie has an active registered customer session.
     */
    public function isCustomerLoggedIn(): bool
    {
        $cookie = \Context::getContext()->cookie;

        if (!(int) $cookie->id_customer || !(int) $cookie->logged) {
            return false;
        }

        if (!$cookie->isSessionAlive()) {
            return false;
        }

        $customer = new \Customer((int) $cookie->id_customer);
        if (!\Validate::isLoadedObject($customer) || !(int) $customer->active || $customer->isGuest()) {
            return false;
        }

        $customer->passwd = $cookie->passwd;
        $customer->logged = true;

        return \Customer::checkPassword((int) $customer->id, $customer->passwd);
    }

    /**
     * Get authenticated customer ID from the storefront cookie.
     *
     * @return int
     */
    public function getAuthenticatedCustomerId(): int
    {
        if (!$this->isCustomerLoggedIn()) {
            return 0;
        }

        return (int) \Context::getContext()->cookie->id_customer;
    }

    public function validatePaymentBelongsToOrder(string $orderId, string $paymentId): void
    {
        $storedOrderId = $this->checkoutTransactions->getOrderId($paymentId);
        if ($storedOrderId === false || (string) $storedOrderId !== (string) $orderId) {
            throw $this->accessDeniedOrder();
        }
    }

    public function resolveOrderId(Request $request): string
    {
        $requestOrderId = $request->get('orderId');
        $cookieOrderId = $this->getCookieOrderId();

        $hasRequestOrderId = $requestOrderId !== null && $requestOrderId !== '';

        if ($hasRequestOrderId && $cookieOrderId !== null) {
            if ((string) $requestOrderId !== $cookieOrderId) {
                throw $this->accessDeniedOrder();
            }

            return (string) $requestOrderId;
        }

        if ($hasRequestOrderId) {
            return (string) $requestOrderId;
        }

        if ($cookieOrderId !== null) {
            return $cookieOrderId;
        }

        throw $this->accessDeniedOrder();
    }

    /**
     * @return string|null
     */
    private function getCookieOrderId(): ?string
    {
        $cookieOrderId = $this->getOrderId();

        if ($cookieOrderId === false || $cookieOrderId === null || $cookieOrderId === '') {
            return null;
        }

        return (string) $cookieOrderId;
    }

    /**
     * Check if ForumPayOrderId cookie matches the given order ID.
     *
     * @param string $orderId
     *
     * @return bool
     */
    private function hasValidForumPayOrderCookie(string $orderId): bool
    {
        $cookieOrderId = $this->getCookieOrderId();

        return $cookieOrderId !== null && $cookieOrderId === (string) $orderId;
    }

    /**
     * Validate guest cookie against the order.
     *
     * @param \Order $order
     *
     * @return bool
     */
    private function hasValidGuestSession(\Order $order): bool
    {
        $cookie = \Context::getContext()->cookie;

        if (!(int) $cookie->id_guest) {
            return false;
        }

        if ((int) $cookie->id_customer > 0 && (int) $cookie->id_customer !== (int) $order->id_customer) {
            return false;
        }

        if (!empty($cookie->session_id)) {
            return $cookie->isSessionAlive();
        }

        return true;
    }

    /**
     * Checks if the current request is from a logged-in back-office employee.
     * In front controllers, Context::$employee is not populated;
     * the psAdmin cookie is read directly.
     */
    private function isAdminLoggedIn(): bool
    {
        $employee = \Context::getContext()->employee;
        if ($employee && $employee->id && $employee->isLoggedBack()) {
            return true;
        }

        $adminCookie = new \Cookie('psAdmin', '', (int) \Configuration::get('PS_COOKIE_LIFETIME_BO'));
        if (!$adminCookie->id_employee) {
            return false;
        }

        $employee = new \Employee((int) $adminCookie->id_employee);
        if (!\Validate::isLoadedObject($employee) || !$employee->active) {
            return false;
        }

        return $adminCookie->isSessionAlive();
    }

    private function accessDeniedOrder(): ForumPayHttpException
    {
        return new ForumPayHttpException(
            'Access denied. You do not have permission to access this order.',
            4003,
            ForumPayHttpException::HTTP_FORBIDDEN
        );
    }
}
