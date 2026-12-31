<?php

namespace App\Enums;

enum AccountType: string
{
    case Customer = 'customer';
    case Merchant = 'merchant';

    public function label(): string
    {
        return match ($this) {
            self::Customer => 'مستخدم',
            self::Merchant => 'تاجر',
        };
    }
}
