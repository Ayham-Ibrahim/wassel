<?php

namespace App\Enums;

enum OfferStatus: string
{
    case Pending = 'pending';
    case Selected = 'selected';
    case NotSelected = 'not_selected';
    case Expired = 'expired';
    case Withdrawn = 'withdrawn';
    case SelectionCancelled = 'selection_cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'بانتظار قرار العميل',
            self::Selected => 'تم اختيار العرض',
            self::NotSelected => 'لم يتم اختيار العرض',
            self::Expired => 'منتهٍ',
            self::Withdrawn => 'مسحوب',
            self::SelectionCancelled => 'تم إلغاء اعتماد العرض',
        };
    }
}
