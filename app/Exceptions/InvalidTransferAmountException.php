<?php

declare(strict_types=1);

namespace App\Exceptions;

final class InvalidTransferAmountException extends DomainException
{
    /**
     * @param  array<string, mixed>  $context
     */
    public function __construct(string $message, array $context = [])
    {
        parent::__construct(
            message: $message,
            errorCode: 'INVALID_TRANSFER_AMOUNT',
            statusCode: 422,
            context: $context,
        );
    }
}
