<?php

namespace ForumPay\PaymentGateway\PrestaShopModule\Model\Payment;

use ForumPay\PaymentGateway\PrestaShopModule\Exception\OrderAlreadyConfirmedException;
use ForumPay\PaymentGateway\PrestaShopModule\Model\CheckoutTransactions;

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
     * Get currency customer used when creating order
     *
     * @return string
     */
    public function getOrderCurrency(): string
    {
        return \Context::getContext()->currency->iso_code;
    }

    /**
     * Get order total by order id from db
     *
     * @return string
     */
    public function getOrderTotal(): string
    {
        $orderId = $this->getOrderId();

        $order = new \Order($orderId);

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
}
