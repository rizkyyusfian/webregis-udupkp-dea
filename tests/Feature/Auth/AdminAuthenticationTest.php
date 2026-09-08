<?php

namespace Tests\Feature\Auth;

use App\Domain\Accounts\Enums\UserRole;
use App\Domain\Accounts\Services\LoginThrottleKey;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

final class AdminAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_routes_use_only_the_admin_prefix(): void
    {
        $this->assertSame('/admin/masuk', route('admin.login', absolute: false));
        $this->assertSame('/admin', route('admin.dashboard', absolute: false));
        $this->get('/administrator')->assertNotFound();
        $this->get('/administrator/masuk')->assertNotFound();
    }

    public function test_admin_logs_in_on_the_separate_admin_route(): void
    {
        User::factory()->admin()->create([
            'username' => 'admin_bkdd',
            'password' => Hash::make('Aman12345'),
        ]);

        $this->post(route('admin.login.store'), [
            'username' => 'admin_bkdd',
            'password' => 'Aman12345',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticated();
    }

    public function test_authenticated_admin_is_redirected_away_from_guest_pages(): void
    {
        $admin = User::factory()->admin()->create();

        foreach ([
            route('participant.login'),
            route('participant.register'),
            route('admin.login'),
            route('password.forgot'),
        ] as $guestPage) {
            $this->actingAs($admin)->get($guestPage)
                ->assertRedirect(route('admin.dashboard'));
        }
    }

    public function test_participant_credentials_cannot_be_used_on_admin_login(): void
    {
        User::factory()->participant()->create([
            'nip' => '199001012020121001',
            'username' => 'peserta',
            'password' => Hash::make('Aman12345'),
        ]);

        $this->post(route('admin.login.store'), [
            'username' => 'peserta',
            'password' => 'Aman12345',
        ])->assertSessionHasErrors(['credentials' => 'Nama pengguna atau kata sandi tidak sesuai.']);

        $this->assertGuest();
    }

    public function test_unknown_username_and_wrong_password_return_same_generic_error(): void
    {
        User::factory()->admin()->create([
            'username' => 'admin_bkdd',
            'password' => Hash::make('Aman12345'),
        ]);

        $unknown = $this->post(route('admin.login.store'), [
            'username' => 'admin_lain',
            'password' => 'Salah12345',
        ]);
        $wrong = $this->post(route('admin.login.store'), [
            'username' => 'admin_bkdd',
            'password' => 'Salah12345',
        ]);

        $message = 'Nama pengguna atau kata sandi tidak sesuai.';
        $unknown->assertSessionHasErrors(['credentials' => $message]);
        $wrong->assertSessionHasErrors(['credentials' => $message]);
    }

    public function test_admin_login_is_throttled_independently_after_five_failures(): void
    {
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post(route('admin.login.store'), [
                'username' => 'admin_bkdd',
                'password' => 'Salah12345',
            ])->assertRedirect();
        }

        $this->post(route('admin.login.store'), [
            'username' => 'admin_bkdd',
            'password' => 'Salah12345',
        ])->assertTooManyRequests();
    }

    public function test_participant_cannot_access_admin_route(): void
    {
        $participant = User::factory()->participant()->create();

        $this->actingAs($participant)
            ->withSession([
                'authenticated_at' => now()->timestamp,
                'last_activity_at' => now()->timestamp,
            ])
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_admin_cannot_access_participant_route(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->withSession([
                'authenticated_at' => now()->timestamp,
                'last_activity_at' => now()->timestamp,
            ])
            ->get(route('participant.dashboard'))
            ->assertForbidden();
    }

    public function test_guest_is_sent_to_the_separate_admin_login(): void
    {
        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_maximum_username_uses_bounded_hashed_throttle_key(): void
    {
        $username = str_repeat('A', 255);

        $this->post(route('admin.login.store'), [
            'username' => $username,
            'password' => 'Salah12345',
        ])->assertSessionHasErrors('credentials');

        $key = LoginThrottleKey::for(UserRole::Admin, $username, '127.0.0.1');

        $this->assertSame(70, strlen($key));
        $this->assertSame(1, RateLimiter::attempts($key));
    }

    public function test_admin_form_connects_invalid_fields_to_stable_error_ids(): void
    {
        $this->followingRedirects()
            ->from(route('admin.login'))
            ->post(route('admin.login.store'), [])
            ->assertOk()
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('aria-describedby="admin-username-error"', false)
            ->assertSee('id="admin-username-error"', false)
            ->assertSee('aria-describedby="admin-password-error"', false)
            ->assertSee('id="admin-password-error"', false);
    }
}
