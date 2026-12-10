<?php

declare(strict_types=1);

namespace App\Exceptions;

final class IdempotencyConflictException extends DomainException
{
    public static function payloadMismatch(string $key): self
    {
        return new self(
            message: 'The provided Idempotency-Key has already been used with different transfer parameters.',
            errorCode: 'IDEMPOTENCY_KEY_PAYLOAD_MISMATCH',
            statusCode: 422,
            context: ['idempotency_key' => $key],
        );
    }

    public static function inProgress(string $key): self
    {
        return new self(
            message: 'A transfer request with this Idempotency-Key is currently being processed.',
            errorCode: 'IDEMPOTENCY_REQUEST_IN_PROGRESS',
            statusCode: 409,
            context: ['idempotency_key' => $key],
        );
    }
}
