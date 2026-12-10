<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\TransactionDirection;
use App\Enums\TransactionType;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class WalletDetailsApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_retrieves_wallet_details_balance_and_recent_transactions(): void
    {
        $wallet = Wallet::factory()->withBalance('1750.50')->create([
            'wallet_number' => 'WLT-TEST-0001',
            'currency' => 'EGP',
        ]);

        WalletTransaction::factory()->count(12)->create([
            'wallet_id' => $wallet->id,
            'type' => TransactionType::Deposit,
            'direction' => TransactionDirection::Credit,
            'currency' => 'EGP',
        ]);

        $response = $this->getJson("/api/wallets/{$wallet->id}");

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $wallet->id)
            ->assertJsonPath('data.wallet_number', 'WLT-TEST-0001')
            ->assertJsonPath('data.balance', '1750.50')
            ->assertJsonPath('data.currency', 'EGP')
            ->assertJsonPath('data.status', 'active')
            ->assertJsonCount(10, 'data.recent_transactions');
    }

    public function test_it_returns_404_for_non_existent_wallet(): void
    {
        $response = $this->getJson('/api/wallets/999999');

        $response->assertNotFound()
            ->assertJsonPath('success', false)
            ->assertJsonPath('error.code', 'RESOURCE_NOT_FOUND');
    }
}
