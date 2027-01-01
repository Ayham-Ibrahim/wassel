<?php

namespace App\Enums;

enum VerificationRequestStatus: string
{
    case PendingReview = 'pending_review';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case AdditionalInfoRequired = 'additional_info_required';

    public function label(): string
    {
        return match ($this) {
            self::PendingReview => 'قيد المراجعة',
            self::Approved => 'مقبول',
            self::Rejected => 'مرفوض',
            self::AdditionalInfoRequired => 'مطلوب استكمال معلومات',
        };
    }
}
