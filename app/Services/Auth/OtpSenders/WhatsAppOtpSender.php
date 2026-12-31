<?php

namespace App\Services\Auth\OtpSenders;

use App\Enums\OtpPurpose;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Sends codes over WhatsApp through the HyperMsg API.
 */
class WhatsAppOtpSender implements OtpSender
{
    public function send(string $phone, string $code, OtpPurpose $purpose): bool
    {
        $apiKey = config('hypermsg.api_key');
        $baseUrl = rtrim((string) config('hypermsg.base_url'), '/');
        $numberId = config('hypermsg.whatsapp_number_id');

        if (blank($apiKey) || blank($baseUrl) || blank($numberId)) {
            Log::error('WhatsApp OTP channel is not configured.');

            return false;
        }

        try {
            $response = Http::timeout(15)
                ->withHeaders(['x-api-key' => $apiKey])
                ->post($baseUrl.'/whatsapp/messages/send', [
                    'phone_number' => $phone,
                    'message' => OtpMessage::for($purpose, $code),
                    'whatsapp_number_id' => $numberId,
                ]);
        } catch (ConnectionException $exception) {
            Log::error('WhatsApp OTP connection failed', ['error' => $exception->getMessage()]);

            return false;
        }

        if ($response->successful()) {
            return true;
        }

        Log::error('WhatsApp OTP failed', ['status' => $response->status()]);

        return false;
    }
}
