<?php

namespace App\Services\Accounts;

use App\Enums\UserStatus;
use App\Models\Admin;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Suspends and reactivates customer and merchant accounts (SRS §8.3, §8.4, §8.18).
 *
 * @phpstan-type SuspensionResult array{success: bool, message: string, status?: int, errors?: array<string, mixed>}
 */
class AccountSuspensionService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    /**
     * Suspend the account and revoke every session so it is signed out immediately.
     *
     * @return SuspensionResult
     */
    public function suspend(Admin $admin, User $user, string $reason): array
    {
        if (! $user->isActive()) {
            return ['success' => false, 'status' => 409, 'message' => 'الحساب معطل مسبقاً', 'errors' => ['code' => 'already_suspended']];
        }

        DB::transaction(function () use ($admin, $user, $reason): void {
            $user->forceFill([
                'status' => UserStatus::Suspended,
                'suspended_at' => now(),
                'suspension_reason' => $reason,
            ])->save();

            $user->tokens()->delete();

            $this->auditLogger->record($admin, 'user.suspended', $user,
                ['status' => UserStatus::Active->value],
                ['status' => UserStatus::Suspended->value, 'suspension_reason' => $reason],
            );
        });

        return ['success' => true, 'message' => 'تم تعطيل الحساب'];
    }

    /**
     * @return SuspensionResult
     */
    public function activate(Admin $admin, User $user): array
    {
        if ($user->isActive()) {
            return ['success' => false, 'status' => 409, 'message' => 'الحساب مفعل مسبقاً', 'errors' => ['code' => 'already_active']];
        }

        DB::transaction(function () use ($admin, $user): void {
            $previousReason = $user->suspension_reason;

            $user->forceFill([
                'status' => UserStatus::Active,
                'suspended_at' => null,
                'suspension_reason' => null,
            ])->save();

            $this->auditLogger->record($admin, 'user.activated', $user,
                ['status' => UserStatus::Suspended->value, 'suspension_reason' => $previousReason],
                ['status' => UserStatus::Active->value],
            );
        });

        return ['success' => true, 'message' => 'تم تفعيل الحساب'];
    }
}
