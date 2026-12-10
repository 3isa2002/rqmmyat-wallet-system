<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\WalletStatus;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Wallet>
 */
class WalletFactory extends Factory
{
    protected $model = Wallet::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'wallet_number' => 'WLT-'.strtoupper(Str::random(8)),
            'currency' => 'EGP',
            'balance' => number_format($this->faker->randomFloat(2, 500, 10000), 2, '.', ''),
            'status' => WalletStatus::Active,
        ];
    }

    public function frozen(): static
    {
        return $this->state(fn () => [
            'status' => WalletStatus::Frozen,
        ]);
    }

    public function closed(): static
    {
        return $this->state(fn () => [
            'status' => WalletStatus::Closed,
        ]);
    }

    public function currency(string $currency): static
    {
        return $this->state(fn () => [
            'currency' => strtoupper($currency),
        ]);
    }

    public function withBalance(string $balance): static
    {
        return $this->state(fn () => [
            'balance' => bcadd($balance, '0', 2),
        ]);
    }
}
