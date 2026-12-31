<?php

namespace App\Services\Auth;

use App\Enums\AccountType;
use App\Enums\OtpPurpose;
use App\Models\OtpCode;
use App\Services\Auth\OtpSenders\OtpSender;
use Illuminate\Database\Eloquent\Builder;

/**
 * Issues and verifies one-time codes. Codes are stored as an HMAC, never in plain text.
 *
 * Every public method returns a result array:
 *
 * @phpstan-type OtpResult array{success: bool, message: string, status?: int, errors?: array<string, mixed>, data?: array<string, mixed>}
 */
class OtpService
{
    public function __construct(private readonly OtpSender $sender) {}

    /**
     * Generate a new code, replacing any pending one, and deliver it.
     *
     * @return OtpResult
     */
    public function generate(string $phone, AccountType $accountType, OtpPurpose $purpose, ?string $ipAddress = null): array
    {
        $retryAfter = $this->secondsUntilResendAllowed($phone, $accountType, $purpose);

        if ($retryAfter > 0) {
            return [
                'success' => false,
                'status' => 429,
                'message' => "يرجى الانتظار {$retryAfter} ثانية قبل طلب كود جديد",
                'errors' => ['code' => 'otp_cooldown', 'retry_after' => $retryAfter],
            ];
        }

        $this->pendingCodes($phone, $accountType, $purpose)->delete();

        $code = $this->randomCode();

        $otpCode = OtpCode::create([
            'phone' => $phone,
            'account_type' => $accountType,
            'purpose' => $purpose,
            'code_hash' => $this->hash($phone, $code),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(config('munaqasa.otp.ttl_minutes')),
            'ip_address' => $ipAddress,
        ]);

        if (! $this->sender->send($phone, $code, $purpose)) {
            $otpCode->delete();

            return [
                'success' => false,
                'status' => 503,
                'message' => 'فشل في إرسال كود التحقق، يرجى المحاولة لاحقاً',
                'errors' => ['code' => 'otp_delivery_failed'],
            ];
        }

        return [
            'success' => true,
            'message' => 'تم إرسال كود التحقق',
            'data' => [
                'otp_required' => true,
                'expires_in' => config('munaqasa.otp.ttl_minutes') * 60,
                'resend_after' => config('munaqasa.otp.resend_cooldown_seconds'),
                ...(config('munaqasa.otp.expose_code') ? ['debug_otp_code' => $code] : []),
            ],
        ];
    }

    /**
     * Check a submitted code. A wrong code counts as an attempt; a correct one is consumed exactly once.
     *
     * @return OtpResult
     */
    public function verify(string $phone, AccountType $accountType, OtpPurpose $purpose, string $code): array
    {
        $otpCode = $this->pendingCodes($phone, $accountType, $purpose)->latest('id')->first();

        if (! $otpCode || $otpCode->isExpired()) {
            return $this->invalidCodeResult('كود التحقق منتهي الصلاحية، يرجى طلب كود جديد', 'otp_expired');
        }

        $maxAttempts = config('munaqasa.otp.max_attempts');

        if ($otpCode->attempts >= $maxAttempts) {
            return [
                'success' => false,
                'status' => 429,
                'message' => 'تم تجاوز عدد المحاولات المسموح بها، يرجى طلب كود جديد',
                'errors' => ['code' => 'otp_attempts_exceeded'],
            ];
        }

        if (! hash_equals($otpCode->code_hash, $this->hash($phone, $code))) {
            $otpCode->increment('attempts');

            return $this->invalidCodeResult('كود التحقق غير صحيح', 'otp_invalid', [
                'remaining_attempts' => max(0, $maxAttempts - $otpCode->attempts),
            ]);
        }

        $consumed = OtpCode::whereKey($otpCode->id)->whereNull('consumed_at')->update(['consumed_at' => now()]);

        if ($consumed === 0) {
            return $this->invalidCodeResult('كود التحقق مستخدم مسبقاً', 'otp_invalid');
        }

        return ['success' => true, 'message' => 'تم التحقق بنجاح'];
    }

    private function secondsUntilResendAllowed(string $phone, AccountType $accountType, OtpPurpose $purpose): int
    {
        $lastSentAt = $this->pendingCodes($phone, $accountType, $purpose)->max('created_at');

        if ($lastSentAt === null) {
            return 0;
        }

        $allowedAt = now()->parse($lastSentAt)->addSeconds(config('munaqasa.otp.resend_cooldown_seconds'));

        return max(0, (int) ceil(now()->diffInSeconds($allowedAt, false)));
    }

    /**
     * @return Builder<OtpCode>
     */
    private function pendingCodes(string $phone, AccountType $accountType, OtpPurpose $purpose): Builder
    {
        return OtpCode::query()
            ->where('phone', $phone)
            ->where('account_type', $accountType)
            ->where('purpose', $purpose)
            ->whereNull('consumed_at');
    }

    private function randomCode(): string
    {
        $length = config('munaqasa.otp.length');

        return str_pad((string) random_int(0, 10 ** $length - 1), $length, '0', STR_PAD_LEFT);
    }

    private function hash(string $phone, string $code): string
    {
        return hash_hmac('sha256', "{$phone}|{$code}", (string) config('app.key'));
    }

    /**
     * @param  array<string, mixed>  $extraErrors
     * @return OtpResult
     */
    private function invalidCodeResult(string $message, string $code, array $extraErrors = []): array
    {
        return [
            'success' => false,
            'status' => 422,
            'message' => $message,
            'errors' => ['code' => $code, ...$extraErrors],
        ];
    }
}
