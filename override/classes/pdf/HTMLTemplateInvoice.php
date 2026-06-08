<?php

class HTMLTemplateInvoice extends HTMLTemplateInvoiceCore
{
    public function getContent()
    {
        $html = parent::getContent();

        $fee = (float) \Db::getInstance()->getValue(
            'SELECT `total_forumpay_fee` FROM `' . _DB_PREFIX_ . 'orders`
             WHERE `id_order` = ' . (int) $this->order->id
        );

        if ($fee == 0) {
            return $html;
        }

        $label = $fee > 0
            ? \Configuration::get('FORUMPAY_ACCEPT_OVERPAYMENT_MODIFY_ORDER_TOTAL_DESCRIPTION')
            : \Configuration::get('FORUMPAY_ACCEPT_UNDERPAYMENT_MODIFY_ORDER_TOTAL_DESCRIPTION');

        $currency = new \Currency($this->order->id_currency);
        $formattedAmount = \Tools::displayPrice($fee, $currency);

        $feeRow = '<tr>'
            . '<td class="grey" width="50%">' . htmlspecialchars($label) . '</td>'
            . '<td class="white" width="50%">' . $formattedAmount . '</td>'
            . '</tr>';

        $html = preg_replace(
            '/(<table id="total-tab"[^>]*>(?:(?!<\/table>).)*?)(<tr class="bold">)/s',
            '$1' . $feeRow . '$2',
            $html,
            1
        );

        return $html;
    }
}
