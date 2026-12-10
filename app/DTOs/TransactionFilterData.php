<?php

declare(strict_types=1);

namespace App\DTOs;

use App\Enums\TransactionDirection;
use App\Enums\TransactionType;

final readonly class TransactionFilterData
{
    public function __construct(
        public ?TransactionType $type = null,
        public ?TransactionDirection $direction = null,
        public ?string $dateFrom = null,
        public ?string $dateTo = null,
        public ?string $minAmount = null,
        public ?string $maxAmount = null,
        public ?string $search = null,
        public int $perPage = 15,
    ) {}
}
