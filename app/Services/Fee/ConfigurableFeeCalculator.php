<?php

declare(strict_types=1);

namespace App\Services\Fee;

use App\Contracts\FeeCalculatorInterface;
use App\DTOs\FeeCalculationData;
use App\Exceptions\InvalidTransferAmountException;

final class ConfigurableFeeCalculator implements FeeCalculatorInterface
{
    public function calculate(string $amount, string $currency): FeeCalculationData
    {
        $normalizedAmount = bcadd($amount, '0', 2);

        if (bccomp($normalizedAmount, '0.00', 2) <= 0) {
            throw new InvalidTransferAmountException(
                message: 'Transfer amount must be greater than zero.',
                context: ['amount' => $amount],
            );
        }

        $ratePercent = bcadd((string) config('wallet.fees.percentage', '1.50'), '0', 2);
        $minFee = bcadd((string) config('wallet.fees.min_fee', '2.00'), '0', 2);
        $maxFee = bcadd((string) config('wallet.fees.max_fee', '50.00'), '0', 2);

        // Exact half-up rounding to 2 decimals via pure bcmath (zero floating-point drift)
        $rawFee = bcdiv(bcmul($normalizedAmount, $ratePercent, 6), '100', 6);
        $feeAmount = bcadd($rawFee, '0.005', 2);

        if (bccomp($feeAmount, $minFee, 2) < 0) {
            $feeAmount = $minFee;
        }

        if (bccomp($maxFee, '0.00', 2) > 0 && bccomp($feeAmount, $maxFee, 2) > 0) {
            $feeAmount = $maxFee;
        }

        $totalDeducted = bcadd($normalizedAmount, $feeAmount, 2);

        return new FeeCalculationData(
            amount: $normalizedAmount,
            feeAmount: $feeAmount,
            totalDeducted: $totalDeducted,
            currency: strtoupper($currency),
            ratePercent: $ratePercent,
            minFee: $minFee,
            maxFee: $maxFee,
        );
    }
}
