<?php

namespace App\Services\Auth\OtpSenders;

use App\Enums\OtpPurpose;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Sends codes by SMS through the MsgPlus template API.
 */
class SmsOtpSender implements OtpSender
{
    public function send(string $phone, string $code, OtpPurpose $purpose): bool
    {
        $apiKey = config('hypermsg.msgplus_api_key');
        $baseUrl = rtrim((string) config('hypermsg.msgplus_base_url'), '/');
        $senderId = config('hypermsg.msgplus_sender_id');
        $templateId = config('hypermsg.msgplus_template_id');

        if (blank($apiKey) || blank($baseUrl) || blank($senderId) || blank($templateId)) {
            Log::error('SMS OTP channel is not configured.');

            return false;
        }

        try {
            $response = Http::timeout(15)
                ->acceptJson()
                ->withToken($apiKey)
                ->withHeaders(['X-Timestamp' => (string) time()])
                ->post($baseUrl.'/send', [
                    'sender_id' => $senderId,
                    'template_id' => $templateId,
                    'numbers' => [ltrim($phone, '+')],
                    'vars' => ['P1' => $code],
                ]);
        } catch (ConnectionException $exception) {
            Log::error('SMS OTP connection failed', ['error' => $exception->getMessage()]);

            return false;
        }

        if ($response->json('success') === true) {
            return true;
        }

        Log::error('SMS OTP failed', ['status' => $response->status()]);

        return false;
    }
}
