<?php

declare(strict_types=1);

namespace App\Exceptions;

final class InactiveWalletException extends DomainException
{
    public function __construct(int $walletId, string $role, string $status)
    {
        parent::__construct(
            message: sprintf('The %s wallet (#%d) is currently %s and cannot process transfers.', $role, $walletId, $status),
            errorCode: 'WALLET_NOT_ACTIVE',
            statusCode: 422,
            context: [
                'wallet_id' => $walletId,
                'role' => $role,
                'status' => $status,
            ],
        );
    }
}
