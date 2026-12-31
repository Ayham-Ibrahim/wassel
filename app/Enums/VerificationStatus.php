<?php

namespace App\Enums;

enum VerificationStatus: string
{
    case NotVerified = 'not_verified';
    case PendingReview = 'pending_review';
    case Verified = 'verified';
    case Rejected = 'rejected';
    case AdditionalInfoRequired = 'additional_info_required';

    public function label(): string
    {
        return match ($this) {
            self::NotVerified => 'غير موثق',
            self::PendingReview => 'قيد المراجعة',
            self::Verified => 'موثق',
            self::Rejected => 'مرفوض',
            self::AdditionalInfoRequired => 'مطلوب استكمال معلومات',
        };
    }
}
