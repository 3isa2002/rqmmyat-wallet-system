<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\TransactionDirection;
use App\Enums\TransactionType;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class WalletTransactionsApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_returns_paginated_transactions_and_supports_filtering(): void
    {
        $wallet = Wallet::factory()->withBalance('2000.00')->create();

        WalletTransaction::factory()->create([
            'wallet_id' => $wallet->id,
            'reference' => 'TXN-DEP-001',
            'type' => TransactionType::Deposit,
            'direction' => TransactionDirection::Credit,
            'amount' => '2000.00',
            'description' => 'Initial salary deposit',
            'created_at' => '2026-12-01 10:00:00',
        ]);

        WalletTransaction::factory()->create([
            'wallet_id' => $wallet->id,
            'reference' => 'TXN-OUT-002',
            'type' => TransactionType::TransferOut,
            'direction' => TransactionDirection::Debit,
            'amount' => '300.00',
            'description' => 'Rent share transfer',
            'created_at' => '2026-12-05 12:00:00',
        ]);

        WalletTransaction::factory()->create([
            'wallet_id' => $wallet->id,
            'reference' => 'TXN-FEE-003',
            'type' => TransactionType::TransferFee,
            'direction' => TransactionDirection::Debit,
            'amount' => '4.50',
            'description' => 'Transfer fee',
            'created_at' => '2026-12-05 12:00:01',
        ]);

        // 1. Paginated request
        $pageResponse = $this->getJson("/api/wallets/{$wallet->id}/transactions?per_page=2&page=1");
        $pageResponse->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonPath('meta.last_page', 2);

        // 2. Filter by type=transfer_fee
        $typeResponse = $this->getJson("/api/wallets/{$wallet->id}/transactions?type=transfer_fee");
        $typeResponse->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.reference', 'TXN-FEE-003');

        // 3. Filter by direction=debit & min_amount=100
        $amountResponse = $this->getJson("/api/wallets/{$wallet->id}/transactions?direction=debit&min_amount=100");
        $amountResponse->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.reference', 'TXN-OUT-002');

        // 4. Filter by date range and search term
        $dateResponse = $this->getJson("/api/wallets/{$wallet->id}/transactions?date_from=2026-12-01&date_to=2026-12-02&search=salary");
        $dateResponse->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.reference', 'TXN-DEP-001');
    }

    public function test_it_returns_404_when_listing_transactions_for_unknown_wallet(): void
    {
        $this->getJson('/api/wallets/888888/transactions')
            ->assertNotFound()
            ->assertJsonPath('error.code', 'RESOURCE_NOT_FOUND');
    }
}
