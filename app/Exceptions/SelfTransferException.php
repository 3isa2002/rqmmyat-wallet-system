<?php

declare(strict_types=1);

namespace App\Exceptions;

final class SelfTransferException extends DomainException
{
    public function __construct()
    {
        parent::__construct(
            message: 'Cannot transfer funds to the same wallet.',
            errorCode: 'SELF_TRANSFER_NOT_ALLOWED',
            statusCode: 422,
        );
    }
}
