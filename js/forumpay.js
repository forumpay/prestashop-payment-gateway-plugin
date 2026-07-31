/**
 * Copyright since 2007 PrestaShop SA and Contributors
 * PrestaShop is an International Registered Trademark & Property of PrestaShop SA
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the Academic Free License version 3.0
 * that is bundled with this package in the file LICENSE.md.
 * It is also available through the world-wide-web at this URL:
 * https://opensource.org/licenses/AFL-3.0
 * If you did not receive a copy of the license and are unable to
 * obtain it through the world-wide-web, please send an email
 * to license@prestashop.com so we can send you a copy immediately.
 *
 * @author    PrestaShop SA and Contributors <contact@prestashop.com>
 * @copyright Since 2007 PrestaShop SA and Contributors
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License version 3.0
 */
const forumPayData = function (field) {
  const element = document.getElementById(field);
  return element ? element.getAttribute('data') : null;
}

const initPlugin = function () {
  const orderId = forumPayData('forumpay-orderid');
  const config = {
    baseUrl: forumPayData('forumpay-apibase'),

    restGetCryptoCurrenciesUri: {
      'path': '',
      'params': {
        'act': 'currencies',
        'orderId': orderId,
      },
    },
    restGetRateUri: {
      'path': '',
      'params': {
        'act': 'getRate',
        'orderId': orderId,
      },
    },
    restGetRatesUri: {
      'path': '',
      'params': {
        'act': 'getRates',
        'orderId': orderId,
      },
    },
    restStartPaymentUri: {
      'path': '',
      'params': {
        'act': 'startPayment',
        'orderId': orderId,
      },
    },
    restCheckPaymentUri: {
      'path': '',
      'params': {
        'act': 'checkPayment',
        'orderId': orderId,
      },
    },
    restCancelPaymentUri: {
      'path': '',
      'params': {
        'act': 'cancelPayment',
        'orderId': orderId,
      },
    },
    restRestoreCart: {
      'path': '',
      'params': {
        'act': 'restoreCart'
      }
    },
    restGetWalletAppsUri: {
      'path': '',
      'params': {
        'act': 'getWalletApps',
        'orderId': orderId,
      }
    },
    successResultUrl: forumPayData('forumpay-returnurl'),
    errorResultUrl: forumPayData('forumpay-cancelurl'),
    forumPayApiUrl: forumPayData('forumpay-forumpayapiurl'),
    invoiceAmount: forumPayData('forumpay-invoiceamount'),
    invoiceCurrency: forumPayData('forumpay-invoicecurrency'),
    payer: {
      'payer_type': '',
      'payer_first_name': forumPayData('forumpay-payerfirstname'),
      'payer_last_name': forumPayData('forumpay-payerlastname'),
      'payer_country_of_residence': forumPayData('forumpay-payercountry'),
      'payer_email': forumPayData('forumpay-payeremail'),
      'payer_date_of_birth': forumPayData('forumpay-payerdateofbirth'),
      'payer_country_of_birth': '',
      'payer_company': forumPayData('forumpay-payercompany'),
      'payer_date_of_incorporation': '',
      'payer_country_of_incorporation': forumPayData('forumpay-payercountry'),
    },
    messageReceiver: function (name, data) {
    },
    showStartPaymentButton: false,
  }
  window.forumPayPaymentGatewayWidget = new ForumPayPaymentGatewayWidget(config);
  window.forumPayPaymentGatewayWidget.init();
}

initPlugin();
