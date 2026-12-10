<?php

declare(strict_types=1);

namespace App\DTOs;

use App\Models\Transfer;

final readonly class TransferResultData
{
    public function __construct(
        public Transfer $transfer,
        public FeeCalculationData $feeCalculation,
        public string $updatedSenderBalance,
        public string $updatedReceiverBalance,
        public bool $idempotentReplay = false,
    ) {}
}
