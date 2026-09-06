<?php

namespace App\Domain\Accounts\Services;

use App\Domain\Accounts\Enums\UserRole;

final class LoginThrottleKey
{
    public static function for(UserRole $role, string $identity, string $ipAddress): string
    {
        $normalizedIdentity = mb_strtolower(trim($identity));
        $digest = hash('sha256', $role->value."\0".$normalizedIdentity."\0".$ipAddress);

        return 'login:'.$digest;
    }
}
