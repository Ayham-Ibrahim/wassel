<?php

namespace App\Http\Requests;

use App\Enums\WalletTransactionType;
use Illuminate\Validation\Rule;

/**
 * Ledger filters, shared by the merchant wallet and the admin ledger (merchant_id is admin only).
 */
class IndexWalletTransactionRequest extends ApiFormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'type' => ['nullable', Rule::enum(WalletTransactionType::class)],
            'direction' => ['nullable', 'in:credit,debit'],
            'merchant_id' => ['nullable', 'integer'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'per_page' => ['nullable', 'integer', 'between:1,100'],
        ];
    }
}
