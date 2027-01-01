<?php

namespace App\Http\Resources;

use App\Models\Admin;
use App\Models\WalletTransaction;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin WalletTransaction
 */
class WalletTransactionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $isAdmin = $request->user() instanceof Admin;

        return [
            'id' => $this->id,
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'direction' => $this->amount > 0 ? 'credit' : 'debit',
            'points' => abs($this->amount),
            'amount' => $this->amount,
            'balance_before' => $this->balance_before,
            'balance_after' => $this->balance_after,
            'source' => $this->source_type ? ['type' => $this->source_type, 'id' => $this->source_id] : null,
            'description' => $this->description,
            'created_at' => $this->created_at?->toIso8601String(),
            $this->mergeWhen($isAdmin, fn () => [
                'merchant' => $this->whenLoaded('wallet', fn () => $this->wallet->relationLoaded('user') ? [
                    'id' => $this->wallet->user->id,
                    'name' => $this->wallet->user->name,
                    'phone' => $this->wallet->user->phone,
                ] : null),
                'admin' => $this->whenLoaded('admin', fn () => $this->admin ? ['id' => $this->admin->id, 'name' => $this->admin->name] : null),
            ]),
        ];
    }
}
