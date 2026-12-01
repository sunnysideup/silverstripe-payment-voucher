<?php

declare(strict_types=1);

namespace Sunnysideup\PaymentVoucher;

use SilverStripe\Core\Extension;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\HeaderField;
use SilverStripe\Forms\HTMLEditor\HTMLEditorField;

class EcommerceConfigExtension extends Extension
{
    private static $db = [
        'VoucherPaymentNote' => 'HTMLText',
    ];

    public function updateCMSFields(FieldList $fields): void
    {
        $fields->addFieldsToTab(
            'Root.Payments',
            [
                HeaderField::create('VoucherPaymentHeader', 'Voucher Payment'),
                HTMLEditorField::create('VoucherPaymentNote', 'Pre-sale message')
                    ->setDescription('Shown above the voucher fields during checkout.'),
            ]
        );
    }
}
