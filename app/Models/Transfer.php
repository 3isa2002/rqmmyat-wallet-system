<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TransferStatus;
use Database\Factories\TransferFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Transfer extends Model
{
    /** @use HasFactory<TransferFactory> */
    use HasFactory;

    protected $fillable = [
        'reference',
        'sender_wallet_id',
        'receiver_wallet_id',
        'currency',
        'amount',
        'fee_amount',
        'total_deducted',
        'fee_rule_snapshot',
        'status',
        'idempotency_key',
        'description',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'fee_amount' => 'decimal:2',
            'total_deducted' => 'decimal:2',
            'fee_rule_snapshot' => 'array',
            'status' => TransferStatus::class,
        ];
    }

    /**
     * @return BelongsTo<Wallet, $this>
     */
    public function senderWallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class, 'sender_wallet_id');
    }

    /**
     * @return BelongsTo<Wallet, $this>
     */
    public function receiverWallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class, 'receiver_wallet_id');
    }

    /**
     * @return HasMany<WalletTransaction, $this>
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class);
    }

    /**
     * @return HasOne<IdempotencyKey, $this>
     */
    public function idempotencyRecord(): HasOne
    {
        return $this->hasOne(IdempotencyKey::class);
    }
}
