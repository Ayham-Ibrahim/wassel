<?php

namespace App\Services\Auth;

use App\Http\Resources\AdminResource;
use App\Models\Admin;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Email + password authentication for the admin dashboard.
 *
 * @phpstan-type AuthResult array{success: bool, message: string, status?: int, errors?: array<string, mixed>, data?: array<string, mixed>}
 */
class AdminAuthService
{
    /**
     * @param  array{email: string, password: string}  $credentials
     * @return AuthResult
     */
    public function login(array $credentials): array
    {
        $admin = Admin::where('email', $credentials['email'])->first();

        if (! $admin || ! Hash::check($credentials['password'], $admin->password)) {
            return [
                'success' => false,
                'status' => 401,
                'message' => 'بيانات الدخول غير صحيحة',
                'errors' => ['code' => 'invalid_credentials'],
            ];
        }

        if (! $admin->is_active) {
            return [
                'success' => false,
                'status' => 403,
                'message' => 'تم تعطيل هذا الحساب، يرجى التواصل مع المدير الرئيسي',
                'errors' => ['code' => 'account_suspended'],
            ];
        }

        $admin->forceFill(['last_login_at' => now()])->save();

        return [
            'success' => true,
            'message' => 'تم تسجيل الدخول بنجاح',
            'data' => [
                'admin' => new AdminResource($admin),
                'access_token' => $admin->createToken('admin-dashboard', ['admin'])->plainTextToken,
                'token_type' => 'Bearer',
            ],
        ];
    }

    public function logout(Admin $admin): void
    {
        $token = $admin->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }
    }
}
