<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class TransferAnalyticsApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_returns_hourly_daily_weekly_and_monthly_transfer_analytics(): void
    {
        $sender = Wallet::factory()->withBalance('5000.00')->create(['currency' => 'EGP']);
        $receiver = Wallet::factory()->withBalance('1000.00')->create(['currency' => 'EGP']);

        $this->postJson('/api/transfers', [
            'sender_wallet_id' => $sender->id,
            'receiver_wallet_id' => $receiver->id,
            'amount' => '200.00',
        ], ['Idempotency-Key' => (string) Str::uuid()])->assertCreated();

        $this->postJson('/api/transfers', [
            'sender_wallet_id' => $sender->id,
            'receiver_wallet_id' => $receiver->id,
            'amount' => '400.00',
        ], ['Idempotency-Key' => (string) Str::uuid()])->assertCreated();

        foreach (['hour', 'day', 'week', 'month'] as $period) {
            $res = $this->getJson("/api/transfers/analytics?period={$period}&currency=EGP");

            $res->assertOk()
                ->assertJsonPath('success', true)
                ->assertJsonPath('data.analytics.active_period', $period)
                ->assertJsonPath('data.analytics.selected_summary.transfers_count', 2)
                ->assertJsonPath('data.analytics.selected_summary.transferred_volume', '600.00')
                ->assertJsonPath('data.analytics.selected_summary.fees_collected', '9.00');
        }
    }

    public function test_it_supports_paginated_and_random_sampled_wallet_queries(): void
    {
        Wallet::factory()->count(15)->create(['currency' => 'EGP']);

        $this->getJson('/api/wallets?per_page=10&page=1')
            ->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('meta.total', 15);

        $this->getJson('/api/wallets?sample=random&limit=8')
            ->assertOk()
            ->assertJsonCount(8, 'data')
            ->assertJsonPath('system_summary.total_wallets', 15);
    }
}
