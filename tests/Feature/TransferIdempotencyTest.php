<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\IdempotencyStatus;
use App\Models\IdempotencyKey;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class TransferIdempotencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_duplicate_transfer_retry_replays_original_response_without_double_deduction(): void
    {
        $sender = Wallet::factory()->withBalance('1000.00')->create(['currency' => 'EGP']);
        $receiver = Wallet::factory()->withBalance('200.00')->create(['currency' => 'EGP']);
        $idempotencyKey = 'idem-retry-'.Str::uuid();

        $payload = [
            'sender_wallet_id' => $sender->id,
            'receiver_wallet_id' => $receiver->id,
            'amount' => '200.00',
            'description' => 'Network retry test',
        ];

        $firstResponse = $this->postJson('/api/transfers', $payload, [
            'Idempotency-Key' => $idempotencyKey,
        ]);

        $firstResponse->assertCreated()
            ->assertHeader('X-Idempotent-Replayed', 'false')
            ->assertJsonPath('idempotent_replay', false)
            ->assertJsonPath('data.updated_sender_balance', '797.00');

        $originalReference = $firstResponse->json('data.transfer.reference');

        // Simulate client retrying exact same request after network timeout
        $secondResponse = $this->postJson('/api/transfers', $payload, [
            'Idempotency-Key' => $idempotencyKey,
        ]);

        $secondResponse->assertOk()
            ->assertHeader('X-Idempotent-Replayed', 'true')
            ->assertJsonPath('idempotent_replay', true)
            ->assertJsonPath('data.transfer.reference', $originalReference)
            ->assertJsonPath('data.updated_sender_balance', '797.00');

        // Balance must only be deducted ONCE
        $this->assertDatabaseHas('wallets', ['id' => $sender->id, 'balance' => '797.00']);
        $this->assertDatabaseHas('wallets', ['id' => $receiver->id, 'balance' => '400.00']);
        $this->assertDatabaseCount('transfers', 1);
        $this->assertDatabaseCount('wallet_transactions', 3);
    }

    public function test_reusing_idempotency_key_with_different_payload_is_rejected(): void
    {
        $sender = Wallet::factory()->withBalance('1000.00')->create(['currency' => 'EGP']);
        $receiver = Wallet::factory()->withBalance('200.00')->create(['currency' => 'EGP']);
        $idempotencyKey = 'idem-mismatch-'.Str::uuid();

        $this->postJson('/api/transfers', [
            'sender_wallet_id' => $sender->id,
            'receiver_wallet_id' => $receiver->id,
            'amount' => '100.00',
        ], ['Idempotency-Key' => $idempotencyKey])->assertCreated();

        // Mutate amount with same Idempotency-Key
        $this->postJson('/api/transfers', [
            'sender_wallet_id' => $sender->id,
            'receiver_wallet_id' => $receiver->id,
            'amount' => '350.00',
        ], ['Idempotency-Key' => $idempotencyKey])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'IDEMPOTENCY_KEY_PAYLOAD_MISMATCH');
    }

    public function test_concurrent_in_flight_idempotency_key_returns_409_conflict(): void
    {
        $sender = Wallet::factory()->withBalance('1000.00')->create(['currency' => 'EGP']);
        $receiver = Wallet::factory()->withBalance('200.00')->create(['currency' => 'EGP']);
        $idempotencyKey = 'idem-inflight-'.Str::uuid();

        $canonicalHash = hash('sha256', json_encode([
            'sender_wallet_id' => $sender->id,
            'receiver_wallet_id' => $receiver->id,
            'amount' => '100.00',
            'description' => '',
        ], JSON_THROW_ON_ERROR));

        IdempotencyKey::query()->create([
            'idempotency_key' => $idempotencyKey,
            'endpoint' => 'POST /api/transfers',
            'request_hash' => $canonicalHash,
            'status' => IdempotencyStatus::Processing,
            'locked_until' => now()->addSeconds(30),
            'expires_at' => now()->addHours(24),
        ]);

        $this->postJson('/api/transfers', [
            'sender_wallet_id' => $sender->id,
            'receiver_wallet_id' => $receiver->id,
            'amount' => '100.00',
        ], ['Idempotency-Key' => $idempotencyKey])
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'IDEMPOTENCY_REQUEST_IN_PROGRESS');
    }
}
