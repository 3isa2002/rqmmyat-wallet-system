<?php

declare(strict_types=1);

namespace App\Enums;

enum WalletStatus: string
{
    case Active = 'active';
    case Frozen = 'frozen';
    case Closed = 'closed';

    public function isOperational(): bool
    {
        return $this === self::Active;
    }
}
