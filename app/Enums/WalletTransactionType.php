<?php

namespace App\Enums;

/**
 * Why merchant points moved. The sign of the transaction amount follows isCredit().
 */
enum WalletTransactionType: string
{
    case TopUp = 'top_up';
    case OfferFee = 'offer_fee';
    case SelectionFee = 'selection_fee';
    case SelectionFeeRefund = 'selection_fee_refund';
    case AdminCredit = 'admin_credit';
    case AdminDebit = 'admin_debit';

    public function label(): string
    {
        return match ($this) {
            self::TopUp => 'شحن رصيد',
            self::OfferFee => 'رسوم تقديم عرض',
            self::SelectionFee => 'رسوم اختيار عرض',
            self::SelectionFeeRefund => 'إعادة رسوم اختيار عرض',
            self::AdminCredit => 'إضافة إدارية',
            self::AdminDebit => 'خصم إداري',
        };
    }

    public function isCredit(): bool
    {
        return in_array($this, [self::TopUp, self::SelectionFeeRefund, self::AdminCredit], true);
    }
}
