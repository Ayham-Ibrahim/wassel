<?php

namespace App\Services\Auth;

use App\Enums\AccountType;
use App\Enums\DevicePlatform;
use App\Enums\OtpPurpose;
use App\Http\Resources\UserResource;
use App\Models\DeviceToken;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Passwordless phone + OTP authentication for the customer and merchant apps.
 *
 * Every public method returns a result array:
 *
 * @phpstan-type AuthResult array{success: bool, message: string, status?: int, errors?: array<string, mixed>, data?: array<string, mixed>}
 */
class AuthService
{
    public function __construct(private readonly OtpService $otpService) {}

    /**
     * Create (or reuse an unverified / deleted) account and send a registration code.
     *
     * @param  array{account_type: string, phone: string, name: string}  $data
     * @return AuthResult
     */
    public function register(array $data, ?string $ipAddress = null): array
    {
        $accountType = AccountType::from($data['account_type']);

        $user = User::withTrashed()
            ->where('account_type', $accountType)
            ->where('phone', $data['phone'])
            ->first();

        if ($user && ! $user->trashed() && $user->phone_verified_at !== null) {
            return $this->failure(409, 'رقم الهاتف مسجل مسبقاً، يرجى تسجيل الدخول', 'phone_already_registered');
        }

        if ($user && ! $user->isActive()) {
            return $this->suspendedFailure();
        }

        DB::beginTransaction();

        $user ??= new User(['account_type' => $accountType, 'phone' => $data['phone']]);
        $user->fill([
            'name' => $data['name'],
            'phone_verified_at' => null,
            'terms_accepted_at' => now(),
        ]);
        $user->deleted_at = null;
        $user->save();

        $otp = $this->otpService->generate($data['phone'], $accountType, OtpPurpose::Register, $ipAddress);

        if (! $otp['success']) {
            DB::rollBack();

            return $otp;
        }

        DB::commit();

        return [...$otp, 'status' => 201, 'message' => 'تم إنشاء الحساب. تم إرسال كود التحقق'];
    }

    /**
     * Verify the registration code and sign the user in.
     *
     * @param  array{account_type: string, phone: string, otp_code: string, fcm_token?: string|null, platform?: string|null}  $data
     * @return AuthResult
     */
    public function confirmRegistration(array $data): array
    {
        $user = $this->findAccount($data['account_type'], $data['phone']);

        if (! $user) {
            return $this->accountNotFoundFailure();
        }

        if ($user->phone_verified_at !== null) {
            return $this->failure(409, 'الحساب مفعل مسبقاً، يرجى تسجيل الدخول', 'already_verified');
        }

        $verification = $this->otpService->verify($user->phone, $user->account_type, OtpPurpose::Register, $data['otp_code']);

        if (! $verification['success']) {
            return $verification;
        }

        return $this->signIn($user, $data, 'تم تفعيل الحساب بنجاح');
    }

    /**
     * Send a login code to an existing account.
     *
     * @param  array{account_type: string, phone: string}  $data
     * @return AuthResult
     */
    public function login(array $data, ?string $ipAddress = null): array
    {
        $user = $this->findAccount($data['account_type'], $data['phone']);

        if (! $user) {
            return $this->accountNotFoundFailure();
        }

        if (! $user->isActive()) {
            return $this->suspendedFailure();
        }

        return $this->otpService->generate($user->phone, $user->account_type, OtpPurpose::Login, $ipAddress);
    }

    /**
     * Verify the login code and sign the user in. Also verifies the phone of an account
     * that registered but never confirmed its registration code.
     *
     * @param  array{account_type: string, phone: string, otp_code: string, fcm_token?: string|null, platform?: string|null}  $data
     * @return AuthResult
     */
    public function confirmLogin(array $data): array
    {
        $user = $this->findAccount($data['account_type'], $data['phone']);

        if (! $user) {
            return $this->accountNotFoundFailure();
        }

        if (! $user->isActive()) {
            return $this->suspendedFailure();
        }

        $verification = $this->otpService->verify($user->phone, $user->account_type, OtpPurpose::Login, $data['otp_code']);

        if (! $verification['success']) {
            return $verification;
        }

        return $this->signIn($user, $data, 'تم تسجيل الدخول بنجاح');
    }

    /**
     * Send a fresh code for a pending registration or login.
     *
     * @param  array{account_type: string, phone: string, purpose: string}  $data
     * @return AuthResult
     */
    public function resendOtp(array $data, ?string $ipAddress = null): array
    {
        $purpose = OtpPurpose::from($data['purpose']);
        $user = $this->findAccount($data['account_type'], $data['phone']);

        if (! $user) {
            return $this->accountNotFoundFailure();
        }

        if (! $user->isActive()) {
            return $this->suspendedFailure();
        }

        if ($purpose === OtpPurpose::Register && $user->phone_verified_at !== null) {
            return $this->failure(409, 'الحساب مفعل مسبقاً، يرجى تسجيل الدخول', 'already_verified');
        }

        return $this->otpService->generate($user->phone, $user->account_type, $purpose, $ipAddress);
    }

    /**
     * Revoke the token used for this request and forget the device's push token.
     */
    public function logout(User $user, ?string $fcmToken = null): void
    {
        if ($fcmToken) {
            $user->deviceTokens()->where('token', $fcmToken)->delete();
        }

        $token = $user->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }
    }

    /**
     * @param  array{name?: string, avatar?: UploadedFile}  $data
     */
    public function updateProfile(User $user, array $data): User
    {
        if (isset($data['name'])) {
            $user->name = $data['name'];
        }

        if (isset($data['avatar'])) {
            $previousAvatar = $user->avatar_path;
            $user->avatar_path = $data['avatar']->store('avatars', 'public');

            if ($previousAvatar) {
                Storage::disk('public')->delete($previousAvatar);
            }
        }

        $user->save();

        return $user;
    }

    /**
     * Soft-delete the account and revoke every session. The phone number can register again later.
     */
    public function deleteAccount(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $user->tokens()->delete();
            $user->deviceTokens()->delete();
            $user->delete();
        });
    }

    private function findAccount(string $accountType, string $phone): ?User
    {
        return User::where('account_type', AccountType::from($accountType))
            ->where('phone', $phone)
            ->first();
    }

    /**
     * @param  array{fcm_token?: string|null, platform?: string|null}  $data
     * @return AuthResult
     */
    private function signIn(User $user, array $data, string $message): array
    {
        $accessToken = DB::transaction(function () use ($user, $data): string {
            $user->forceFill([
                'phone_verified_at' => $user->phone_verified_at ?? now(),
                'last_login_at' => now(),
            ])->save();

            if (! empty($data['fcm_token'])) {
                DeviceToken::updateOrCreate(
                    ['token' => $data['fcm_token']],
                    [
                        'user_id' => $user->id,
                        'platform' => DevicePlatform::from($data['platform']),
                        'last_used_at' => now(),
                    ],
                );
            }

            $abilities = [$user->account_type->value];

            return $user->createToken("{$user->account_type->value}-app", $abilities)->plainTextToken;
        });

        return [
            'success' => true,
            'message' => $message,
            'data' => [
                'account_type' => $user->account_type->value,
                'user' => new UserResource($user),
                'access_token' => $accessToken,
                'token_type' => 'Bearer',
            ],
        ];
    }

    /**
     * @return AuthResult
     */
    private function accountNotFoundFailure(): array
    {
        return $this->failure(404, 'رقم الهاتف غير مسجل، يرجى إنشاء حساب', 'account_not_found');
    }

    /**
     * @return AuthResult
     */
    private function suspendedFailure(): array
    {
        return $this->failure(403, 'تم تعطيل هذا الحساب، يرجى التواصل مع الإدارة', 'account_suspended');
    }

    /**
     * @return AuthResult
     */
    private function failure(int $status, string $message, string $code): array
    {
        return [
            'success' => false,
            'status' => $status,
            'message' => $message,
            'errors' => ['code' => $code],
        ];
    }
}
