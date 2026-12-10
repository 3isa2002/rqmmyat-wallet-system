<?php

declare(strict_types=1);

namespace App\Models;

use App\DTOs\TransactionFilterData;
use App\Enums\TransactionDirection;
use App\Enums\TransactionType;
use Database\Factories\WalletTransactionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class WalletTransaction extends Model
{
    /** @use HasFactory<WalletTransactionFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = [
        'reference',
        'wallet_id',
        'transfer_id',
        'counterparty_wallet_id',
        'type',
        'direction',
        'currency',
        'amount',
        'balance_before',
        'balance_after',
        'description',
        'metadata',
        'created_at',
    ];

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Wallet ledger transactions are immutable and cannot be modified.');
        });

        static::deleting(function (): void {
            throw new LogicException('Wallet ledger transactions are immutable and cannot be deleted.');
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => TransactionType::class,
            'direction' => TransactionDirection::class,
            'amount' => 'decimal:2',
            'balance_before' => 'decimal:2',
            'balance_after' => 'decimal:2',
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Wallet, $this>
     */
    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    /**
     * @return BelongsTo<Transfer, $this>
     */
    public function transfer(): BelongsTo
    {
        return $this->belongsTo(Transfer::class);
    }

    /**
     * @return BelongsTo<Wallet, $this>
     */
    public function counterpartyWallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class, 'counterparty_wallet_id');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeApplyFilters(Builder $query, TransactionFilterData $filters): Builder
    {
        return $query
            ->when($filters->type !== null, fn (Builder $q) => $q->where('type', $filters->type->value))
            ->when($filters->direction !== null, fn (Builder $q) => $q->where('direction', $filters->direction->value))
            ->when($filters->dateFrom !== null, fn (Builder $q) => $q->whereDate('created_at', '>=', $filters->dateFrom))
            ->when($filters->dateTo !== null, fn (Builder $q) => $q->whereDate('created_at', '<=', $filters->dateTo))
            ->when($filters->minAmount !== null, fn (Builder $q) => $q->where('amount', '>=', $filters->minAmount))
            ->when($filters->maxAmount !== null, fn (Builder $q) => $q->where('amount', '<=', $filters->maxAmount))
            ->when($filters->search !== null && trim($filters->search) !== '', function (Builder $q) use ($filters): void {
                $term = '%'.trim((string) $filters->search).'%';
                $q->where(function (Builder $inner) use ($term): void {
                    $inner->where('reference', 'like', $term)
                        ->orWhere('description', 'like', $term);
                });
            });
    }
}
