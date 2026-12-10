<?php

declare(strict_types=1);

namespace App\Exceptions;

final class CurrencyMismatchException extends DomainException
{
    public function __construct(string $senderCurrency, string $receiverCurrency)
    {
        parent::__construct(
            message: sprintf('Cross-currency transfers are not supported (%s to %s).', $senderCurrency, $receiverCurrency),
            errorCode: 'CURRENCY_MISMATCH',
            statusCode: 422,
            context: [
                'sender_currency' => $senderCurrency,
                'receiver_currency' => $receiverCurrency,
            ],
        );
    }
}
