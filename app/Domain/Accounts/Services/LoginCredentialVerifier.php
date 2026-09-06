<?php

namespace App\Domain\Accounts\Services;

use App\Domain\Accounts\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

final class LoginCredentialVerifier
{
    public const DUMMY_PASSWORD_HASH = '$2y$12$AnvhBBR6bJxzmFLS5Paj.uEKaGTOTG2GPQOHUmsQ6Kegre4yfdbR.';

    public function matches(?User $user, UserRole $expectedRole, string $password): bool
    {
        $eligible = $user !== null
            && $user->is_active
            && $user->role === $expectedRole;
        $hash = $eligible ? $user->password : self::DUMMY_PASSWORD_HASH;
        $passwordMatches = Hash::check($password, $hash);

        return $eligible && $passwordMatches;
    }
}
