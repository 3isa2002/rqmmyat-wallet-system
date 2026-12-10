<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Wallet
 */
final class WalletResource extends JsonResource
{
    /**
     * @param  Collection<int, WalletTransaction>|null  $recentTransactions
     */
    public function __construct(
        Wallet $resource,
        private readonly ?Collection $recentTransactions = null,
    ) {
        parent::__construct($resource);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $payload = [
            'id' => $this->id,
            'wallet_number' => $this->wallet_number,
            'currency' => $this->currency,
            'balance' => (string) $this->balance,
            'status' => $this->status->value,
            'owner' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'email' => $this->user->email,
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];

        if ($this->recentTransactions !== null) {
            $payload['recent_transactions'] = WalletTransactionResource::collection($this->recentTransactions)->resolve($request);
        }

        return $payload;
    }
}
