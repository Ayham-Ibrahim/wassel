<?php

namespace App\Services\Auth\OtpSenders;

use App\Enums\OtpPurpose;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Posts codes into a configured Telegram group (used by the team during testing).
 */
class TelegramOtpSender implements OtpSender
{
    public function send(string $phone, string $code, OtpPurpose $purpose): bool
    {
        $botToken = config('hypermsg.bot_token');
        $chatId = config('hypermsg.chat_id');

        if (blank($botToken) || blank($chatId)) {
            Log::error('Telegram OTP channel is not configured.');

            return false;
        }

        try {
            $response = Http::timeout(15)->post(config('hypermsg.api_url').$botToken.'/sendMessage', [
                'chat_id' => $chatId,
                'text' => "📱 {$phone}\n".OtpMessage::for($purpose, $code),
            ]);
        } catch (ConnectionException $exception) {
            Log::error('Telegram OTP connection failed', ['error' => $exception->getMessage()]);

            return false;
        }

        if ($response->successful() && $response->json('ok') === true) {
            return true;
        }

        Log::error('Telegram OTP failed', ['status' => $response->status()]);

        return false;
    }
}
