<?php

declare(strict_types=1);

namespace App\Services\Idempotency;

use App\Enums\IdempotencyStatus;
use App\Exceptions\IdempotencyConflictException;
use App\Models\IdempotencyKey;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Throwable;

final class IdempotencyService
{
    /**
     * Execute an operation under idempotency protection or replay the cached response.
     *
     * @param  Closure(): array{transfer_id: int, status_code: int, body: array<string, mixed>}  $operation
     * @return array{status_code: int, body: array<string, mixed>, replayed: bool}
     */
    public function execute(
        string $key,
        string $endpoint,
        string $requestHash,
        Closure $operation,
    ): array {
        $existing = IdempotencyKey::query()
            ->where('idempotency_key', $key)
            ->first();

        if ($existing !== null) {
            return $this->handleExistingKey($existing, $key, $requestHash, $operation);
        }

        $lockTimeout = (int) config('wallet.idempotency.lock_timeout_seconds', 30);
        $ttlHours = (int) config('wallet.idempotency.ttl_hours', 24);

        try {
            $record = IdempotencyKey::query()->create([
                'idempotency_key' => $key,
                'endpoint' => $endpoint,
                'request_hash' => $requestHash,
                'status' => IdempotencyStatus::Processing,
                'locked_until' => now()->addSeconds($lockTimeout),
                'expires_at' => now()->addHours($ttlHours),
            ]);
        } catch (UniqueConstraintViolationException) {
            $raced = IdempotencyKey::query()
                ->where('idempotency_key', $key)
                ->firstOrFail();

            return $this->handleExistingKey($raced, $key, $requestHash, $operation);
        }

        return $this->runAndFinalize($record, $operation);
    }

    /**
     * @param  Closure(): array{transfer_id: int, status_code: int, body: array<string, mixed>}  $operation
     * @return array{status_code: int, body: array<string, mixed>, replayed: bool}
     */
    private function handleExistingKey(
        IdempotencyKey $existing,
        string $key,
        string $requestHash,
        Closure $operation,
    ): array {
        if (! hash_equals($existing->request_hash, $requestHash)) {
            throw IdempotencyConflictException::payloadMismatch($key);
        }

        if ($existing->status === IdempotencyStatus::Completed && is_array($existing->response_body)) {
            $replayBody = $existing->response_body;
            $replayBody['idempotent_replay'] = true;

            return [
                'status_code' => 200,
                'body' => $replayBody,
                'replayed' => true,
            ];
        }

        if (
            $existing->status === IdempotencyStatus::Processing
            && $existing->locked_until !== null
            && $existing->locked_until->isFuture()
        ) {
            throw IdempotencyConflictException::inProgress($key);
        }

        // Recover stale expired processing lock if no transfer was committed
        $lockTimeout = (int) config('wallet.idempotency.lock_timeout_seconds', 30);

        $recovered = DB::transaction(function () use ($existing, $lockTimeout): ?IdempotencyKey {
            $locked = IdempotencyKey::query()
                ->whereKey($existing->id)
                ->lockForUpdate()
                ->first();

            if ($locked === null) {
                return null;
            }

            if ($locked->status === IdempotencyStatus::Completed) {
                return $locked;
            }

            if ($locked->locked_until !== null && $locked->locked_until->isFuture()) {
                throw IdempotencyConflictException::inProgress($locked->idempotency_key);
            }

            $locked->update([
                'status' => IdempotencyStatus::Processing,
                'locked_until' => now()->addSeconds($lockTimeout),
            ]);

            return $locked;
        });

        if ($recovered !== null && $recovered->status === IdempotencyStatus::Completed && is_array($recovered->response_body)) {
            $replayBody = $recovered->response_body;
            $replayBody['idempotent_replay'] = true;

            return [
                'status_code' => 200,
                'body' => $replayBody,
                'replayed' => true,
            ];
        }

        return $this->runAndFinalize($recovered ?? $existing, $operation);
    }

    /**
     * @param  Closure(): array{transfer_id: int, status_code: int, body: array<string, mixed>}  $operation
     * @return array{status_code: int, body: array<string, mixed>, replayed: bool}
     */
    private function runAndFinalize(IdempotencyKey $record, Closure $operation): array
    {
        try {
            $result = $operation();

            $record->update([
                'status' => IdempotencyStatus::Completed,
                'transfer_id' => $result['transfer_id'],
                'response_code' => $result['status_code'],
                'response_body' => $result['body'],
                'locked_until' => null,
            ]);

            return [
                'status_code' => $result['status_code'],
                'body' => $result['body'],
                'replayed' => false,
            ];
        } catch (Throwable $e) {
            IdempotencyKey::query()
                ->whereKey($record->id)
                ->where('status', IdempotencyStatus::Processing->value)
                ->whereNull('transfer_id')
                ->delete();

            throw $e;
        }
    }
}
