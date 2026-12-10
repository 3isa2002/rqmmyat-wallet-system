<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\TransactionDirection;
use App\Enums\TransactionType;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<WalletTransaction>
 */
class WalletTransactionFactory extends Factory
{
    protected $model = WalletTransaction::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $amount = number_format($this->faker->randomFloat(2, 50, 1000), 2, '.', '');
        $before = '1000.00';
        $after = bcadd($before, $amount, 2);

        return [
            'reference' => 'TXN-'.now()->format('Ymd').'-'.strtoupper(Str::random(8)),
            'wallet_id' => Wallet::factory(),
            'transfer_id' => null,
            'counterparty_wallet_id' => null,
            'type' => TransactionType::Deposit,
            'direction' => TransactionDirection::Credit,
            'currency' => 'EGP',
            'amount' => $amount,
            'balance_before' => $before,
            'balance_after' => $after,
            'description' => 'Initial wallet funding',
            'metadata' => null,
            'created_at' => now(),
        ];
    }
}
