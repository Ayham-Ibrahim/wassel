<?php

namespace App\Http\Controllers\Admin\Wallets;

use App\Http\Controllers\Controller;
use App\Http\Requests\IndexWalletTransactionRequest;
use App\Http\Resources\WalletTransactionResource;
use App\Models\WalletTransaction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

/**
 * The platform-wide points ledger (SRS §11.4).
 */
class WalletTransactionController extends Controller
{
    public function index(IndexWalletTransactionRequest $request): JsonResponse
    {
        $transactions = WalletTransaction::with(['wallet.user', 'admin'])
            ->filtered($request->safe()->only(['type', 'direction', 'from', 'to']))
            ->when($request->filled('merchant_id'), fn (Builder $query) => $query->whereRelation('wallet', 'user_id', $request->integer('merchant_id')))
            ->latest('id')
            ->paginate($request->integer('per_page', 25));

        return $this->paginate($transactions, resourceClass: WalletTransactionResource::class);
    }
}
