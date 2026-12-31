<?php

namespace App\Services\Auth\OtpSenders;

use App\Enums\OtpPurpose;
use Illuminate\Support\Facades\Log;

/**
 * Writes codes to the application log. For local development only: it refuses to deliver
 * in production so codes never end up in production logs, unless a testing server already
 * exposes the codes in the API response (munaqasa.otp.expose_code).
 */
class LogOtpSender implements OtpSender
{
    public function send(string $phone, string $code, OtpPurpose $purpose): bool
    {
        if (app()->isProduction() && ! config('munaqasa.otp.expose_code')) {
            Log::error('The log OTP channel cannot be used in production.');

            return false;
        }

        Log::info('OTP code generated', ['phone' => $phone, 'purpose' => $purpose->value, 'code' => $code]);

        return true;
    }
}
