<?php

declare(strict_types=1);

namespace App\Contracts;

use App\DTOs\FeeCalculationData;

interface FeeCalculatorInterface
{
    public function calculate(string $amount, string $currency): FeeCalculationData;
}
