<?php

declare(strict_types=1);

namespace ForumPay\PaymentGateway\PrestaShopModule\Form;

use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;

/** Password field that can show ****** on first render (Symfony PasswordType clears by default). */
class MaskedPasswordType extends PasswordType
{
    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        parent::buildView($view, $form, $options);

        if (!$options['always_empty']) {
            $view->vars['value'] = $form->getViewData();
        }
    }
}
