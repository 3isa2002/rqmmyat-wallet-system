<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\TransactionDirection;
use App\Enums\TransactionType;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use LogicException;
use Tests\TestCase;

final class TransferExecutionApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_executes_p2p_transfer_calculates_server_fee_and_records_complete_audit_trail(): void
    {
        $sender = Wallet::factory()->withBalance('1000.00')->create(['currency' => 'EGP']);
        $receiver = Wallet::factory()->withBalance('500.00')->create(['currency' => 'EGP']);

        $response = $this->postJson('/api/transfers', [
            'sender_wallet_id' => $sender->id,
            'receiver_wallet_id' => $receiver->id,
            'amount' => '250.00',
            'description' => 'Consulting invoice #42',
            // Client-supplied fee attempt must be ignored completely
            'fee' => '0.00',
            'applied_fee' => '0.00',
        ], [
            'Idempotency-Key' => (string) Str::uuid(),
        ]);

        // 250.00 * 1.5% = 3.75 fee; total deducted = 253.75; updated sender = 746.25
        $response->assertCreated()
            ->assertHeader('X-Idempotent-Replayed', 'false')
            ->assertJsonPath('success', true)
            ->assertJsonPath('idempotent_replay', false)
            ->assertJsonPath('data.transfer.amount', '250.00')
            ->assertJsonPath('data.transfer.applied_fee', '3.75')
            ->assertJsonPath('data.transfer.total_deducted', '253.75')
            ->assertJsonPath('data.applied_fee', '3.75')
            ->assertJsonPath('data.updated_sender_balance', '746.25');

        $this->assertDatabaseHas('wallets', [
            'id' => $sender->id,
            'balance' => '746.25',
        ]);

        $this->assertDatabaseHas('wallets', [
            'id' => $receiver->id,
            'balance' => '750.00',
        ]);

        // Verify all 3 immutable ledger movements
        $this->assertDatabaseCount('wallet_transactions', 3);

        $this->assertDatabaseHas('wallet_transactions', [
            'wallet_id' => $sender->id,
            'counterparty_wallet_id' => $receiver->id,
            'type' => TransactionType::TransferOut->value,
            'direction' => TransactionDirection::Debit->value,
            'amount' => '250.00',
            'balance_before' => '1000.00',
            'balance_after' => '750.00',
        ]);

        $this->assertDatabaseHas('wallet_transactions', [
            'wallet_id' => $sender->id,
            'counterparty_wallet_id' => $receiver->id,
            'type' => TransactionType::TransferFee->value,
            'direction' => TransactionDirection::Debit->value,
            'amount' => '3.75',
            'balance_before' => '750.00',
            'balance_after' => '746.25',
        ]);

        $this->assertDatabaseHas('wallet_transactions', [
            'wallet_id' => $receiver->id,
            'counterparty_wallet_id' => $sender->id,
            'type' => TransactionType::TransferIn->value,
            'direction' => TransactionDirection::Credit->value,
            'amount' => '250.00',
            'balance_before' => '500.00',
            'balance_after' => '750.00',
        ]);
    }

    public function test_ledger_entries_are_immutable(): void
    {
        $tx = WalletTransaction::factory()->create();

        $this->expectException(LogicException::class);
        $tx->update(['amount' => '9999.00']);
    }
}
