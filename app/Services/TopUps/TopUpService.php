<?php

namespace App\Services\TopUps;

use App\Enums\TopUpStatus;
use App\Enums\WalletTransactionType;
use App\Exceptions\BusinessRuleException;
use App\Models\Admin;
use App\Models\TopUpRequest;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Wallet\WalletService;
use App\Support\PrivateFileStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Manual ShamCash top-ups (SRS §6.10, §8.13). Points are credited only when an admin approves,
 * and a top-up can be approved at most once: the row is locked and the wallet credit is idempotent.
 */
class TopUpService
{
    public const MAX_PENDING_PER_MERCHANT = 3;

    public function __construct(private readonly WalletService $walletService, private readonly AuditLogger $auditLogger) {}

    /**
     * @param  array{amount_paid: numeric, payment_reference?: string|null, notes?: string|null}  $data
     *
     * @throws BusinessRuleException
     */
    public function submit(User $merchant, array $data, UploadedFile $proof): TopUpRequest
    {
        if ($merchant->topUpRequests()->where('status', TopUpStatus::PendingReview)->count() >= self::MAX_PENDING_PER_MERCHANT) {
            throw new BusinessRuleException('لديك طلبات شحن قيد المراجعة، يرجى انتظار مراجعتها قبل إرسال طلب جديد', 'too_many_pending_top_ups');
        }

        $storedPaths = [];

        try {
            return DB::transaction(function () use ($merchant, $data, $proof, &$storedPaths): TopUpRequest {
                $topUpRequest = new TopUpRequest($data);
                $topUpRequest->merchant()->associate($merchant)->save();

                $storedPaths[] = PrivateFileStorage::attach($topUpRequest, $proof, "top-ups/{$topUpRequest->id}", 'payment_proof');

                return $topUpRequest->refresh();
            });
        } catch (Throwable $exception) {
            PrivateFileStorage::delete($storedPaths);

            throw $exception;
        }
    }

    /**
     * @throws BusinessRuleException
     */
    public function approve(Admin $admin, TopUpRequest $topUpRequest, int $pointsCredited, ?string $adminNotes = null): TopUpRequest
    {
        return DB::transaction(function () use ($admin, $topUpRequest, $pointsCredited, $adminNotes): TopUpRequest {
            $locked = $this->lockPending($topUpRequest);

            $transaction = $this->walletService->credit(
                $locked->merchant,
                $pointsCredited,
                WalletTransactionType::TopUp,
                source: $locked,
                admin: $admin,
                description: "شحن رصيد {$locked->reference_no}",
                idempotencyKey: "top_up:{$locked->id}",
            );

            $locked->forceFill([
                'status' => TopUpStatus::Approved,
                'points_credited' => $pointsCredited,
                'wallet_transaction_id' => $transaction->id,
                'reviewed_by_admin_id' => $admin->id,
                'reviewed_at' => now(),
                'admin_notes' => $adminNotes,
            ])->save();

            $this->auditLogger->record($admin, 'top_up.approved', $locked,
                ['status' => TopUpStatus::PendingReview->value],
                ['status' => TopUpStatus::Approved->value, 'amount_paid' => $locked->amount_paid, 'points_credited' => $pointsCredited],
            );

            return $locked;
        });
    }

    /**
     * @throws BusinessRuleException
     */
    public function reject(Admin $admin, TopUpRequest $topUpRequest, string $reason): TopUpRequest
    {
        return DB::transaction(function () use ($admin, $topUpRequest, $reason): TopUpRequest {
            $locked = $this->lockPending($topUpRequest);

            $locked->forceFill([
                'status' => TopUpStatus::Rejected,
                'rejection_reason' => $reason,
                'reviewed_by_admin_id' => $admin->id,
                'reviewed_at' => now(),
            ])->save();

            $this->auditLogger->record($admin, 'top_up.rejected', $locked,
                ['status' => TopUpStatus::PendingReview->value],
                ['status' => TopUpStatus::Rejected->value, 'rejection_reason' => $reason],
            );

            return $locked;
        });
    }

    /**
     * @throws BusinessRuleException
     */
    private function lockPending(TopUpRequest $topUpRequest): TopUpRequest
    {
        $locked = TopUpRequest::whereKey($topUpRequest->id)->lockForUpdate()->with('merchant')->firstOrFail();

        if (! $locked->isPendingReview()) {
            throw new BusinessRuleException('تمت مراجعة طلب الشحن مسبقاً', 'top_up_already_reviewed', context: ['top_up_status' => $locked->status->value]);
        }

        return $locked;
    }
}
