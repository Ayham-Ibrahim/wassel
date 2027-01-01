<?php

namespace App\Models;

use App\Enums\WalletTransactionType;
use Database\Factories\WalletTransactionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * One immutable movement of merchant points (the ledger). Rows are only ever inserted:
 * corrections are made with a new opposite transaction, never by editing history.
 */
#[Fillable([
    'merchant_wallet_id',
    'type',
    'amount',
    'balance_before',
    'balance_after',
    'source_type',
    'source_id',
    'admin_id',
    'description',
    'idempotency_key',
])]
class WalletTransaction extends Model
{
    /** @use HasFactory<WalletTransactionFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => WalletTransactionType::class,
            'amount' => 'integer',
            'balance_before' => 'integer',
            'balance_after' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Wallet transactions are immutable.');
        });

        static::deleting(function (): void {
            throw new LogicException('Wallet transactions are immutable.');
        });
    }

    /**
     * @return BelongsTo<MerchantWallet, $this>
     */
    public function wallet(): BelongsTo
    {
        return $this->belongsTo(MerchantWallet::class, 'merchant_wallet_id');
    }

    /**
     * The offer, top-up request or selection the movement belongs to.
     *
     * @return MorphTo<Model, $this>
     */
    public function source(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<Admin, $this>
     */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }

    /**
     * Apply the ledger filters shared by the merchant wallet and the admin ledger.
     *
     * @param  array{type?: string|null, direction?: string|null, from?: string|null, to?: string|null}  $filters
     */
    #[Scope]
    protected function filtered(Builder $query, array $filters): void
    {
        $query
            ->when($filters['type'] ?? null, fn (Builder $query, string $type) => $query->where('type', $type))
            ->when(($filters['direction'] ?? null) === 'credit', fn (Builder $query) => $query->where('amount', '>', 0))
            ->when(($filters['direction'] ?? null) === 'debit', fn (Builder $query) => $query->where('amount', '<', 0))
            ->when($filters['from'] ?? null, fn (Builder $query, string $from) => $query->where('created_at', '>=', Carbon::parse($from)->startOfDay()))
            ->when($filters['to'] ?? null, fn (Builder $query, string $to) => $query->where('created_at', '<=', Carbon::parse($to)->endOfDay()));
    }
}
