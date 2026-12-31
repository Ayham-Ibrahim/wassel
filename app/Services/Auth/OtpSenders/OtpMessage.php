<?php

namespace App\Services\Auth\OtpSenders;

use App\Enums\OtpPurpose;

/**
 * Builds the human-readable OTP message shared by the text-based channels.
 */
final class OtpMessage
{
    public static function for(OtpPurpose $purpose, string $code): string
    {
        $minutes = config('munaqasa.otp.ttl_minutes');

        $title = match ($purpose) {
            OtpPurpose::Register => 'كود التحقق لإنشاء الحساب في منصة مناقصة',
            OtpPurpose::Login => 'كود التحقق لتسجيل الدخول إلى منصة مناقصة',
        };

        return "{$title}: {$code}\n\nهذا الكود صالح لمدة {$minutes} دقائق. لا تشارك هذا الكود مع أي شخص.";
    }
}
