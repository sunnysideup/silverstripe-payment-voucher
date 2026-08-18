<?php

namespace Sunnysideup\PaymentVoucher;

use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\HeaderField;
use SilverStripe\Forms\HTMLEditor\HTMLEditorField;
use SilverStripe\ORM\DataExtension;

class EcommerceConfigExtension extends DataExtension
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
