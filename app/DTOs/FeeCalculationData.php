<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class FeeCalculationData
{
    public function __construct(
        public string $amount,
        public string $feeAmount,
        public string $totalDeducted,
        public string $currency,
        public string $ratePercent,
        public string $minFee,
        public string $maxFee,
    ) {}

    /**
     * @return array<string, string>
     */
    public function toRuleSnapshot(): array
    {
        return [
            'rate_percent' => $this->ratePercent,
            'min_fee' => $this->minFee,
            'max_fee' => $this->maxFee,
            'currency' => $this->currency,
        ];
    }
}
