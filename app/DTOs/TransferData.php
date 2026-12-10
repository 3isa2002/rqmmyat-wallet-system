<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class TransferData
{
    public string $normalizedAmount;

    public function __construct(
        public int $senderWalletId,
        public int $receiverWalletId,
        string $amount,
        public string $idempotencyKey,
        public ?string $description = null,
    ) {
        $this->normalizedAmount = bcadd($amount, '0', 2);
    }

    public function canonicalPayloadHash(): string
    {
        $payload = json_encode([
            'sender_wallet_id' => $this->senderWalletId,
            'receiver_wallet_id' => $this->receiverWalletId,
            'amount' => $this->normalizedAmount,
            'description' => trim((string) ($this->description ?? '')),
        ], JSON_THROW_ON_ERROR);

        return hash('sha256', $payload);
    }
}
