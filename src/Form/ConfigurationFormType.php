<?php

declare(strict_types=1);

namespace ForumPay\PaymentGateway\PrestaShopModule\Form;

use PrestaShopBundle\Form\Admin\Type\TranslatorAwareType;
use Symfony\Component\Form\Extension\Core\Type\ButtonType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use PrestaShopBundle\Form\Admin\Type\SwitchType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints as Assert;

class ConfigurationFormType extends TranslatorAwareType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $orderStatuses = $this->getOrderStatuses();
        $builder
            ->add('enabled', SwitchType::class, [
                'label' => $this->trans('Enabled', 'Modules.ForumPay.Admin'),
                'help' => $this->trans('Enable ForumPay Crypto Payments Module', 'Modules.ForumPay.Admin'),
                'required' => false,
            ])
            ->add('title', TextType::class, [
                'label' => $this->trans('Title:', 'Modules.ForumPay.Admin'),
                'empty_data' => 'ForumPay',
                'help' => $this->trans(
                    'This controls the title which the user sees during checkout.',
                    'Modules.ForumPay.Admin'
                ),
            ])
            ->add('description', TextType::class, [
                'label' => $this->trans('Description:', 'Modules.ForumPay.Admin'),
                'empty_data' => 'Pay with Crypto (by ForumPay)',
                'help' => $this->trans(
                    'This controls the description which the user sees during checkout.',
                    'Modules.ForumPay.Admin'
                ),
            ])
            ->add('api_url', ChoiceType::class, [
                'label' => $this->trans('Environment:', 'Modules.ForumPay.Admin'),
                'empty_data' => ConfigurationDataConfiguration::API_ENV_PRODUCTION,
                'choices' => [
                    'Production' => ConfigurationDataConfiguration::API_ENV_PRODUCTION,
                    'Sandbox' => ConfigurationDataConfiguration::API_ENV_SANDBOX,
                ],
                'help' => $this->trans('ForumPay environment.', 'Modules.ForumPay.Admin'),
            ])
            ->add('api_user', TextType::class, [
                'label' => $this->trans('API User:', 'Modules.ForumPay.Admin'),
                'help' => $this->trans(
                    'You can generate API key in your ForumPay Account.',
                    'Modules.ForumPay.Admin'
                ),
                'required' => true,
                'empty_data' => '',
                'attr' => [
                    'autocomplete' => 'off',
                ],
            ])
            ->add('api_key', MaskedPasswordType::class, [
                'label' => $this->trans('API Key:', 'Modules.ForumPay.Admin'),
                'help' => $this->trans(
                    'You can generate API secret in your ForumPay Account.',
                    'Modules.ForumPay.Admin'
                ),
                'attr' => [
                    'autocomplete' => 'new-password',
                ],
                'required' => true,
                'empty_data' => '',
                'always_empty' => false,
            ])
            ->add('pos_id', TextType::class, [
                'label' => $this->trans('POS ID:', 'Modules.ForumPay.Admin'),
                'help' => $this->trans(
                    'Enter your webshop identifier (POS ID). Special characters not allowed. Allowed are: [A-Za-z0-9._-] Eg prestashop-3, prestashop-3', 'Modules.ForumPay.Admin'
                ),
            ])
            ->add('initial_order_status', ChoiceType::class, [
                'label' => $this->trans('Initial Order Status:', 'Modules.ForumPay.Admin'),
                'choices' => $orderStatuses,
                'help' => $this->trans('Order status assigned to a newly created order.', 'Modules.ForumPay.Admin'),
            ])
            ->add('cancelled_order_status', ChoiceType::class, [
                'label' => $this->trans('Canceled Order Status:', 'Modules.ForumPay.Admin'),
                'choices' => $orderStatuses,
                'help' => $this->trans('Order status assigned to cancelled order.', 'Modules.ForumPay.Admin'),
            ])
            ->add('success_order_status', ChoiceType::class, [
                'label' => $this->trans('Success Order Status:', 'Modules.ForumPay.Admin'),
                'choices' => $orderStatuses,
                'help' => $this->trans('Order status assigned to successful orders.', 'Modules.ForumPay.Admin'),
            ])
            ->add('webhook_url', TextType::class, [
                'label' => $this->trans('Webhook URL:', 'Modules.ForumPay.Admin'),
                'help' => $this->trans(
                    'Optional: This HTTPS URL should point to the endpoint that will handle the webhook events. Typically, it should be: %url% This URL will override the default setting for your Webhook URL on your ForumPay Account. Ensure that the URL is publicly accessible and can handle the incoming webhook events securely.',
                    'Modules.ForumPay.Admin',
                    [
                        '%url%' =>  \Context::getContext()->link->getBaseLink() . 'module/forumpay/rest?ajax&act=webhook',
                    ]
                ),
                'help_attr' => [
                    'html' => true,
                ],
                'required' => false,
            ])
            ->add('api_url_override', TextType::class, [
                'label' => $this->trans('Custom environment URL:', 'Modules.ForumPay.Admin'),
                'help' => $this->trans(
                    'Optional: HTTPS URL to the API server. This value will override the default setting. Only used for debugging.',
                    'Modules.ForumPay.Admin'
                ),
                'required' => false,
            ])
            ->add('api_test', CustomButtonType::class, [
                'label' => $this->trans('Test API Credentials', 'Modules.ForumPay.Admin'),
                'help' => $this->trans('Click the button to check credentials and connection to ForumPay server. No order will be created.', 'Modules.ForumPay.Admin'),
            ])
            ->add('forumpay_log_debug', SwitchType::class, [
                'label' => $this->trans('Debug', 'Modules.ForumPay.Admin'),
                'help' => $this->trans('Enable debug log level.', 'Modules.ForumPay.Admin'),
                'required' => false,
            ])
            ->add('accept_zero_confirmations', SwitchType::class, [
                'label' => $this->trans('Accept Zero Confirmations', 'Modules.ForumPay.Admin'),
                'help' => $this->trans('Enable Accept Zero Confirmations.', 'Modules.ForumPay.Admin'),
                'required' => false,
            ])
            ->add('accept_underpayment', SwitchType::class, [
                'label' => $this->trans('Auto-Accept Underpayments', 'Modules.ForumPay.Admin'),
                'help' => $this->trans('Enable this option to automatically accept payments that are slightly less than the total order amount.', 'Modules.ForumPay.Admin'),
                'required' => false,
            ])
            ->add('accept_underpayment_threshold', TextType::class, [
                'label' => $this->trans(' ', 'Modules.ForumPay.Admin'),
                'help' => $this->trans('Enter the maximum percentage (0-100) of the order total that can be underpaid for the order to be accepted automatically or leave blank to accept any underpayment amount.', 'Modules.ForumPay.Admin'),
                'empty_data' => '',
                'required' => false,
            ])
            ->add('accept_underpayment_modify_order_total', SwitchType::class, [
                'label' => $this->trans(' ', 'Modules.ForumPay.Admin'),
                'help' => $this->trans(
                    'Enable to modify the order total to reflect underpayments as a separate fee. This will be negative to indicate less payment received.',
                    'Modules.ForumPay.Admin'
                ),
                'required' => false,
            ])
            ->add('accept_underpayment_modify_order_total_description', TextType::class, [
                'label' => $this->trans(' ', 'Modules.ForumPay.Admin'),
                'help' => $this->trans('Enter a description for the underpayment fee that will appear on the customer\'s invoice.', 'Modules.ForumPay.Admin'),
                'empty_data' => '',
                'required' => false,
            ])
            ->add('accept_overpayment', SwitchType::class, [
                'label' => $this->trans('Auto-Accept Overpayments', 'Modules.ForumPay.Admin'),
                'help' => $this->trans('Enable this option to automatically accept payments that exceed the total order amount.', 'Modules.ForumPay.Admin'),
                'required' => false,
            ])
            ->add('accept_overpayment_threshold', TextType::class, [
                'label' => $this->trans(' ', 'Modules.ForumPay.Admin'),
                'help' => $this->trans('Enter the maximum percentage of the order total that can be overpaid for the order to be accepted automatically or leave blank to accept any overpayment amount.', 'Modules.ForumPay.Admin'),
                'empty_data' => '',
                'required' => false,
            ])
            ->add('accept_overpayment_modify_order_total', SwitchType::class, [
                'label' => $this->trans(' ', 'Modules.ForumPay.Admin'),
                'help' => $this->trans('Enable to modify the order total to reflect overpayments as a separate fee. This will be positive to indicate extra payment received.', 'Modules.ForumPay.Admin'),
                'required' => false,
            ])
            ->add('accept_overpayment_modify_order_total_description', TextType::class, [
                'label' => $this->trans(' ', 'Modules.ForumPay.Admin'),
                'help' => $this->trans('Enter a description for the overpayment fee that will appear on the customer\'s invoice.', 'Modules.ForumPay.Admin'),
                'empty_data' => '',
                'required' => false,
            ])
            ->add('accept_late_payment', SwitchType::class, [
                'label' => $this->trans('Auto-Accept Late Payments', 'Modules.ForumPay.Admin'),
                'help' => $this->trans('Automatically accept the payment if transaction was received late and either the paid amount is similar to requested or accepting it is allowed by the other Auto-Accept conditions.', 'Modules.ForumPay.Admin'),
                'required' => false,
            ])
            ->add('network_processing_fee_paid_by', ChoiceType::class, [
                'label' => $this->trans('Network Processing Fee Paid By:', 'Modules.ForumPay.Admin'),
                'choices' => [
                    'Payer'    => 'payer',
                    'Merchant' => 'merchant',
                ],
                'help' => $this->trans('Set who will pay for the network processing fee.', 'Modules.ForumPay.Admin'),
            ])
            ->add('installation_id', TextType::class, [
                'label' => $this->trans('Installation Id', 'Modules.ForumPay.Admin'),
                'empty_data' => '',
                'required' => false,
                'attr' => [
                    'readonly' => true,
                ],
            ]);
    }

    /**
     * Fetches order statuses and returns them
     *
     * @return array
     */
    private function getOrderStatuses(): array
    {
        $states = \OrderState::getOrderStates((int) \Configuration::get('PS_LANG_DEFAULT'));

        $statusChoices = [];
        foreach ($states as $status) {
            $statusChoices[$status['name']] = $status['id_order_state'];
        }

        return $statusChoices;
    }
}
