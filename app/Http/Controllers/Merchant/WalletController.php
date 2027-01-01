<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Http\Requests\IndexWalletTransactionRequest;
use App\Http\Resources\WalletTransactionResource;
use App\Services\Wallet\WalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The merchant's points balance and ledger (ME wallet section, SRS §6.9).
 */
class WalletController extends Controller
{
    public function __construct(private readonly WalletService $walletService) {}

    public function show(Request $request): JsonResponse
    {
        $wallet = $this->walletService->walletFor($request->user());

        return $this->success([
            'balance' => $wallet->balance,
            'pending_top_ups_count' => $request->user()->topUpRequests()->where('status', 'pending_review')->count(),
        ], 'تم جلب الرصيد بنجاح');
    }

    public function transactions(IndexWalletTransactionRequest $request): JsonResponse
    {
        $wallet = $this->walletService->walletFor($request->user());

        $transactions = $wallet->transactions()
            ->filtered($request->safe()->only(['type', 'direction', 'from', 'to']))
            ->latest('id')
            ->paginate($request->integer('per_page', 20));

        return $this->paginate($transactions, resourceClass: WalletTransactionResource::class);
    }
}
