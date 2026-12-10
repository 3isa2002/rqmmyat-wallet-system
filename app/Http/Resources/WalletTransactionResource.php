<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\WalletTransaction;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin WalletTransaction
 */
final class WalletTransactionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $counterparty = $this->relationLoaded('counterpartyWallet') ? $this->counterpartyWallet : null;
        $transfer = $this->relationLoaded('transfer') ? $this->transfer : null;

        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'wallet_id' => $this->wallet_id,
            'transfer_id' => $this->transfer_id,
            'transfer_reference' => $transfer?->reference,
            'type' => $this->type->value,
            'direction' => $this->direction->value,
            'currency' => $this->currency,
            'amount' => (string) $this->amount,
            'balance_before' => (string) $this->balance_before,
            'balance_after' => (string) $this->balance_after,
            'description' => $this->description,
            'counterparty_wallet' => $counterparty !== null ? [
                'id' => $counterparty->id,
                'wallet_number' => $counterparty->wallet_number,
                'owner_name' => $counterparty->relationLoaded('user') ? $counterparty->user?->name : null,
            ] : null,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
