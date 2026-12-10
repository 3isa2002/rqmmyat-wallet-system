<?php

declare(strict_types=1);

namespace App\Exceptions;

final class InsufficientBalanceException extends DomainException
{
    public function __construct(
        string $available,
        string $required,
        string $amount,
        string $fee,
        string $currency,
    ) {
        parent::__construct(
            message: sprintf(
                'Insufficient wallet balance. Required %s %s (amount %s + fee %s), available %s %s.',
                $required,
                $currency,
                $amount,
                $fee,
                $available,
                $currency,
            ),
            errorCode: 'INSUFFICIENT_BALANCE',
            statusCode: 422,
            context: [
                'available_balance' => $available,
                'required_total' => $required,
                'transfer_amount' => $amount,
                'applied_fee' => $fee,
                'currency' => $currency,
            ],
        );
    }
}
