<?php

namespace App\Services\Auth\OtpSenders;

use App\Enums\OtpPurpose;

/**
 * Delivers a one-time code to a phone number over a specific channel.
 */
interface OtpSender
{
    /**
     * Send the code and report whether delivery was accepted by the channel.
     */
    public function send(string $phone, string $code, OtpPurpose $purpose): bool;
}
