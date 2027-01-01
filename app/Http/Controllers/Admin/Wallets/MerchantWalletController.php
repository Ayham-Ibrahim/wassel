<?php

namespace App\Http\Controllers\Admin\Wallets;

use App\Enums\WalletTransactionType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Wallets\WalletAdjustmentRequest;
use App\Http\Resources\WalletTransactionResource;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Wallet\WalletService;
use Illuminate\Http\JsonResponse;

/**
 * A merchant's balance with totals per transaction type, and manual adjustments (SRS §8.12).
 */
class MerchantWalletController extends Controller
{
    public function __construct(private readonly WalletService $walletService, private readonly AuditLogger $auditLogger) {}

    public function show(int $merchant): JsonResponse
    {
        $merchant = User::merchants()->findOrFail($merchant);
        $wallet = $this->walletService->walletFor($merchant);

        return $this->success([
            'merchant' => ['id' => $merchant->id, 'name' => $merchant->name, 'phone' => $merchant->phone],
            'balance' => $wallet->balance,
            'totals_by_type' => $wallet->transactions()->toBase()
                ->selectRaw('type, sum(amount) as total, count(*) as transactions_count')
                ->groupBy('type')
                ->get()
                ->map(fn (object $row) => [
                    'type' => $row->type,
                    'type_label' => WalletTransactionType::from($row->type)->label(),
                    'total_points' => abs((int) $row->total),
                    'transactions_count' => (int) $row->transactions_count,
                ]),
        ]);
    }

    public function adjust(WalletAdjustmentRequest $request, int $merchant): JsonResponse
    {
        $merchant = User::merchants()->findOrFail($merchant);
        $admin = $request->user();
        $points = $request->integer('points');
        $reason = $request->validated('reason');

        $transaction = $request->validated('direction') === 'credit'
            ? $this->walletService->credit($merchant, $points, WalletTransactionType::AdminCredit, admin: $admin, description: $reason)
            : $this->walletService->debit($merchant, $points, WalletTransactionType::AdminDebit, admin: $admin, description: $reason);

        $this->auditLogger->record($admin, 'wallet.adjusted', $transaction,
            ['balance' => $transaction->balance_before],
            ['balance' => $transaction->balance_after, 'amount' => $transaction->amount, 'reason' => $reason],
        );

        return $this->success(new WalletTransactionResource($transaction->load('admin')), 'تم تعديل الرصيد بنجاح', 201);
    }
}
