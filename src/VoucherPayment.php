<?php

namespace Sunnysideup\PaymentVoucher;

use SilverStripe\ORM\FieldType\DBField;
use SilverStripe\Forms\CurrencyField;
use SilverStripe\Forms\DateField;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\LiteralField;
use SilverStripe\Forms\TextField;
use Sunnysideup\Ecommerce\Model\Money\EcommercePayment;
use SilverStripe\Forms\Form;
use Sunnysideup\Ecommerce\Money\Payment\PaymentResults\EcommercePaymentFailure;
use Sunnysideup\Ecommerce\Config\EcommerceConfig;
use Sunnysideup\Ecommerce\Model\Order;
use Sunnysideup\Ecommerce\Money\Payment\PaymentResults\EcommercePaymentProcessing;
/**
 * @property float $VoucherAmount
 * @property ?string $VoucherCode
 * @property ?string $VoucherIssued
 */
class VoucherPayment extends EcommercePayment
{
    private static $table_name = 'VoucherPayment';

    private static $singular_name = 'Voucher Payment';

    private static $plural_name = 'Voucher Payments';

    private static $db = [
        'VoucherAmount' => 'Currency',
        'VoucherCode' => 'Varchar',
        'VoucherIssued' => 'Date'
    ];

    private static string $post_sale_message = 'Thanks, the sales team will verify the voucher status and contact you to confirm.';
    private static string $pre_sale_message = '<p>Please enter the details of your gift voucher below and then submit the order.</p><p>We cannot process your voucher in real-time just yet, so our sales team will verify the status and contact you directly to confirm.</p>';

    public function processPayment($data, Form $form)
    {
        $voucherAmount = ! empty($data['VoucherAmount']) ? max(0, (float) $data['VoucherAmount']) : 0;
        $voucherCode = ! empty($data['VoucherCode']) ? trim((string) $data['VoucherCode']) : '';
        $voucherIssued = ! empty($data['VoucherIssued']) ? (string) $data['VoucherIssued'] : '';

        // Guard: nothing is required at the form level (required fields break switching
        // payment methods), so we validate here instead. Bail before writing anything.
        if ($voucherCode === '' || $voucherAmount <= 0) {
            $form->sessionMessage(
                'Please enter a voucher code and the amount you would like to redeem.',
                'bad'
            );
            return new EcommercePaymentFailure(
                'Missing or invalid voucher details.'
            );
        }

        $this->VoucherAmount = $voucherAmount;
        $this->VoucherCode = $voucherCode;
        $this->VoucherIssued = $voucherIssued;

        $order = $this->getOrderCached();
        $currency = $this->Amount->Currency;
        $amount = $this->Amount->Amount;
        if ($order && $order->exists()) {
            $amount = $order->TotalOutstanding();
            $currencyObject = $order->CurrencyUsed();
            if ($currencyObject) {
                $currency = $currencyObject->Code;
            }
        }
        if (! $amount && ! empty($data['Amount'])) {
            $amount = (float) $data['Amount'];
        }
        if (! $currency && ! empty($data['Currency'])) {
            $currency = (string) $data['Currency'];
        }
        if (! $currency) {
            $currency = EcommercePayment::site_currency();
        }

        $this->Status = EcommercePayment::PENDING_STATUS;
        $this->Message = '<p>' . $this->config()->get('post_sale_message') . '</p>';
        $this->Amount->Currency = $currency;
        // Don't redeem more from the voucher than the order total.
        $this->Amount->Amount = min($amount, $voucherAmount);
        $this->write();

        // Intentional: we return a "pending" so ecommerce does NOT mark the order paid
        // or redirect to a success page. The payment sits at PENDING until the sales
        // team manually verifies the voucher. The post_sale_message is shown to the
        // customer to explain this.
        return new EcommercePaymentProcessing();
    }

    public function getPaymentFormFields($amount = 0, ?Order $order = null): FieldList
    {
        $note = EcommerceConfig::inst()->VoucherPaymentNote;
        if (! $note) {
            $note = $this->config()->get('pre_sale_message');
        }
        $note = DBField::create_field('HTMLText', $note)->forTemplate();

        return new FieldList(
            new LiteralField('Gift_Voucher', '<h3>Gift Voucher</h3>'),
            LiteralField::create('Gift_Voucher_Details', '<div class="active-only">' . $note . '</div>'),
            CurrencyField::create('VoucherAmount', 'Amount To Redeem (' . EcommercePayment::site_currency() . ')')
                ->setAttribute('min', 0)
                ->setAttribute('type', 'number')
                ->setAttribute('step', '0.01')
                ->setAttribute('placeholder', '0.00')
                ->setAttribute('data-require-when-active', '1')
                ->addExtraClass('active-only'),
            TextField::create('VoucherCode', 'Voucher Code')
                ->addExtraClass('active-only')
                ->setAttribute('data-require-when-active', '1'),
            DateField::create('VoucherIssued', 'Date Issued')
                ->addExtraClass('active-only')
                ->setAttribute('data-require-when-active', '1')
        );
    }

    public function getPaymentFormRequirements(): array
    {
        // we can't make any fields required, because otherwise selecting another payment option does not work!
        return [];
    }
}
