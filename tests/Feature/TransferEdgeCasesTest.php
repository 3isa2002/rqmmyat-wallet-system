<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class TransferEdgeCasesTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_rejects_self_transfer(): void
    {
        $wallet = Wallet::factory()->withBalance('1000.00')->create();

        $response = $this->postJson('/api/transfers', [
            'sender_wallet_id' => $wallet->id,
            'receiver_wallet_id' => $wallet->id,
            'amount' => '100.00',
        ], [
            'Idempotency-Key' => (string) Str::uuid(),
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('error.code', 'SELF_TRANSFER_NOT_ALLOWED');
    }

    public function test_it_rejects_when_balance_covers_amount_but_not_server_fee(): void
    {
        // Balance is 100.00; amount 100.00 + min fee 2.00 = 102.00 required!
        $sender = Wallet::factory()->withBalance('100.00')->create(['currency' => 'EGP']);
        $receiver = Wallet::factory()->withBalance('50.00')->create(['currency' => 'EGP']);

        $response = $this->postJson('/api/transfers', [
            'sender_wallet_id' => $sender->id,
            'receiver_wallet_id' => $receiver->id,
            'amount' => '100.00',
        ], [
            'Idempotency-Key' => (string) Str::uuid(),
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('error.code', 'INSUFFICIENT_BALANCE')
            ->assertJsonPath('error.details.required_total', '102.00')
            ->assertJsonPath('error.details.available_balance', '100.00');

        $this->assertDatabaseHas('wallets', ['id' => $sender->id, 'balance' => '100.00']);
        $this->assertDatabaseCount('transfers', 0);
    }

    public function test_it_rejects_frozen_sender_or_receiver_wallet(): void
    {
        $frozenSender = Wallet::factory()->frozen()->withBalance('1000.00')->create();
        $activeWallet = Wallet::factory()->withBalance('1000.00')->create();
        $frozenReceiver = Wallet::factory()->frozen()->withBalance('200.00')->create();

        $this->postJson('/api/transfers', [
            'sender_wallet_id' => $frozenSender->id,
            'receiver_wallet_id' => $activeWallet->id,
            'amount' => '50.00',
        ], ['Idempotency-Key' => (string) Str::uuid()])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'WALLET_NOT_ACTIVE')
            ->assertJsonPath('error.details.role', 'sender');

        $this->postJson('/api/transfers', [
            'sender_wallet_id' => $activeWallet->id,
            'receiver_wallet_id' => $frozenReceiver->id,
            'amount' => '50.00',
        ], ['Idempotency-Key' => (string) Str::uuid()])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'WALLET_NOT_ACTIVE')
            ->assertJsonPath('error.details.role', 'receiver');
    }

    public function test_it_rejects_cross_currency_transfers(): void
    {
        $egpWallet = Wallet::factory()->currency('EGP')->withBalance('1000.00')->create();
        $usdWallet = Wallet::factory()->currency('USD')->withBalance('500.00')->create();

        $this->postJson('/api/transfers', [
            'sender_wallet_id' => $egpWallet->id,
            'receiver_wallet_id' => $usdWallet->id,
            'amount' => '100.00',
        ], ['Idempotency-Key' => (string) Str::uuid()])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'CURRENCY_MISMATCH');
    }

    public function test_it_rejects_invalid_amounts_and_missing_idempotency_key(): void
    {
        $sender = Wallet::factory()->withBalance('1000.00')->create();
        $receiver = Wallet::factory()->withBalance('500.00')->create();

        // Missing Idempotency-Key
        $this->postJson('/api/transfers', [
            'sender_wallet_id' => $sender->id,
            'receiver_wallet_id' => $receiver->id,
            'amount' => '50.00',
        ])->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');

        // Negative amount
        $this->postJson('/api/transfers', [
            'sender_wallet_id' => $sender->id,
            'receiver_wallet_id' => $receiver->id,
            'amount' => '-25.00',
        ], ['Idempotency-Key' => (string) Str::uuid()])
            ->assertStatus(422);

        // More than 2 decimal places
        $this->postJson('/api/transfers', [
            'sender_wallet_id' => $sender->id,
            'receiver_wallet_id' => $receiver->id,
            'amount' => '25.129',
        ], ['Idempotency-Key' => (string) Str::uuid()])
            ->assertStatus(422);
    }
}
