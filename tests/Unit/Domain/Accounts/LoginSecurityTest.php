<?php

namespace Tests\Unit\Domain\Accounts;

use App\Domain\Accounts\Enums\UserRole;
use App\Domain\Accounts\Services\LoginCredentialVerifier;
use App\Domain\Accounts\Services\LoginThrottleKey;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class LoginSecurityTest extends TestCase
{
    public function test_throttle_key_is_fixed_length_and_contains_no_raw_identity_or_ip(): void
    {
        $identity = str_repeat('A', 255);
        $ipAddress = 'ffff:ffff:ffff:ffff:ffff:ffff:255.255.255.255';

        $key = LoginThrottleKey::for(UserRole::Admin, $identity, $ipAddress);

        $this->assertSame(70, strlen($key));
        $this->assertMatchesRegularExpression('/\Alogin:[a-f0-9]{64}\z/', $key);
        $this->assertStringNotContainsString($identity, $key);
        $this->assertStringNotContainsString($ipAddress, $key);
        $this->assertSame(
            $key,
            LoginThrottleKey::for(UserRole::Admin, mb_strtolower($identity), $ipAddress),
        );
        $this->assertNotSame(
            $key,
            LoginThrottleKey::for(UserRole::Participant, $identity, $ipAddress),
        );
    }

    public function test_unknown_inactive_and_wrong_role_accounts_use_the_stable_dummy_hash(): void
    {
        $inactive = new User([
            'role' => UserRole::Participant,
            'is_active' => false,
            'password' => 'real-inactive-hash',
        ]);
        $wrongRole = new User([
            'role' => UserRole::Admin,
            'is_active' => true,
            'password' => 'real-admin-hash',
        ]);

        Hash::shouldReceive('check')
            ->times(3)
            ->with('Salah12345', LoginCredentialVerifier::DUMMY_PASSWORD_HASH)
            ->andReturn(false);

        $verifier = new LoginCredentialVerifier;

        $this->assertFalse($verifier->matches(null, UserRole::Participant, 'Salah12345'));
        $this->assertFalse($verifier->matches($inactive, UserRole::Participant, 'Salah12345'));
        $this->assertFalse($verifier->matches($wrongRole, UserRole::Participant, 'Salah12345'));
    }
}
