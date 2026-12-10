<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\TransferStatus;
use App\Models\Transfer;
use App\Models\Wallet;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Transfer>
 */
class TransferFactory extends Factory
{
    protected $model = Transfer::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $amount = number_format($this->faker->randomFloat(2, 50, 1000), 2, '.', '');
        $rawFee = bcmul($amount, '0.015', 4);
        $fee = bcadd($rawFee, '0', 2);
        if (bccomp($fee, '2.00', 2) < 0) {
            $fee = '2.00';
        } elseif (bccomp($fee, '50.00', 2) > 0) {
            $fee = '50.00';
        }

        return [
            'reference' => 'TRF-'.now()->format('Ymd').'-'.strtoupper(Str::random(8)),
            'sender_wallet_id' => Wallet::factory(),
            'receiver_wallet_id' => Wallet::factory(),
            'currency' => 'EGP',
            'amount' => $amount,
            'fee_amount' => $fee,
            'total_deducted' => bcadd($amount, $fee, 2),
            'fee_rule_snapshot' => [
                'rate_percent' => '1.50',
                'min_fee' => '2.00',
                'max_fee' => '50.00',
                'currency' => 'EGP',
            ],
            'status' => TransferStatus::Completed,
            'idempotency_key' => (string) Str::uuid(),
            'description' => $this->faker->sentence(4),
        ];
    }
}
