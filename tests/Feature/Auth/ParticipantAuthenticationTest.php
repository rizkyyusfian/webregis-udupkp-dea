<?php

namespace Tests\Feature\Auth;

use App\Domain\Accounts\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class ParticipantAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_participant_registers_without_email_and_is_logged_in_with_nip(): void
    {
        $response = $this->post(route('participant.register.store'), [
            'nip' => ' 199001012020121001 ',
            'password' => 'Aman12345',
            'password_confirmation' => 'Aman12345',
            'privacy_consent' => '1',
        ]);

        $response->assertRedirect(route('participant.dashboard'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'nip' => '199001012020121001',
            'username' => null,
            'peran' => UserRole::Participant->value,
        ]);
        $this->assertNotNull(session('authenticated_at'));
        $this->assertNotNull(session('last_activity_at'));
    }

    public function test_user_schema_and_default_seeder_have_no_email_contract(): void
    {
        $this->seed();

        $columns = Schema::getColumnListing('users');

        $this->assertNotContains('email', $columns);
        $this->assertNotContains('email_diverifikasi_pada', $columns);
        $this->assertContains('nip', $columns);
        $this->assertContains('username', $columns);
        $this->assertDatabaseHas('users', [
            'nip' => '990000000000000001',
            'peran' => UserRole::Participant->value,
        ]);
    }

    public function test_participant_can_log_in_with_nip_and_password(): void
    {
        User::factory()->participant()->create([
            'nip' => '199001012020121001',
            'password' => Hash::make('Aman12345'),
        ]);

        $this->post(route('participant.login.store'), [
            'nip' => '199001012020121001',
            'password' => 'Aman12345',
        ])->assertRedirect(route('participant.dashboard'));

        $this->assertAuthenticated();
    }

    public function test_authenticated_participant_is_redirected_away_from_guest_pages(): void
    {
        $participant = User::factory()->participant()->create();

        foreach ([
            route('participant.login'),
            route('participant.register'),
            route('admin.login'),
            route('password.forgot'),
        ] as $guestPage) {
            $this->actingAs($participant)->get($guestPage)
                ->assertRedirect(route('participant.dashboard'));
        }
    }

    public function test_registration_validates_nip_password_and_consent_rules(): void
    {
        User::factory()->participant()->create(['nip' => '199001012020121001']);

        $this->from(route('participant.register'))->post(route('participant.register.store'), [
            'nip' => '199001012020121001',
            'password' => 'tanpaangka',
            'password_confirmation' => '',
        ])->assertRedirect(route('participant.register'))
            ->assertSessionHasErrors(['nip', 'password', 'privacy_consent']);

        $this->post(route('participant.register.store'), [
            'nip' => '12345',
            'password' => '12345678',
            'password_confirmation' => '12345678',
            'privacy_consent' => '1',
        ])->assertSessionHasErrors(['nip', 'password']);
    }

    public function test_unknown_nip_and_wrong_password_return_same_generic_error(): void
    {
        User::factory()->participant()->create([
            'nip' => '199001012020121001',
            'password' => Hash::make('Aman12345'),
        ]);

        $unknown = $this->from(route('participant.login'))->post(route('participant.login.store'), [
            'nip' => '199001012020121999',
            'password' => 'Salah12345',
        ]);
        $wrong = $this->from(route('participant.login'))->post(route('participant.login.store'), [
            'nip' => '199001012020121001',
            'password' => 'Salah12345',
        ]);

        $message = 'NIP atau kata sandi tidak sesuai.';
        $unknown->assertSessionHasErrors(['credentials' => $message]);
        $wrong->assertSessionHasErrors(['credentials' => $message]);
    }

    public function test_participant_login_is_throttled_after_five_failures(): void
    {
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post(route('participant.login.store'), [
                'nip' => '199001012020121001',
                'password' => 'Salah12345',
            ])->assertRedirect();
        }

        $this->post(route('participant.login.store'), [
            'nip' => '199001012020121001',
            'password' => 'Salah12345',
        ])->assertTooManyRequests();
    }

    public function test_inactive_participant_cannot_log_in(): void
    {
        User::factory()->participant()->create([
            'nip' => '199001012020121001',
            'password' => Hash::make('Aman12345'),
            'aktif' => false,
        ]);

        $this->post(route('participant.login.store'), [
            'nip' => '199001012020121001',
            'password' => 'Aman12345',
        ])->assertSessionHasErrors(['credentials' => 'NIP atau kata sandi tidak sesuai.']);

        $this->assertGuest();
    }

    public function test_forgot_password_page_uses_the_approved_offline_process_copy(): void
    {
        $this->get(route('password.forgot'))
            ->assertOk()
            ->assertSee('Untuk melakukan pengaturan ulang kata sandi, silakan datang langsung ke kantor BKDD Kabupaten Sorong dengan membawa kartu identitas kepegawaian yang sah. Petugas akan melakukan verifikasi identitas sebelum membantu proses pengaturan ulang kata sandi.');
    }

    public function test_participant_forms_connect_invalid_fields_to_stable_error_ids(): void
    {
        $this->followingRedirects()
            ->from(route('participant.login'))
            ->post(route('participant.login.store'), [])
            ->assertOk()
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('aria-describedby="participant-nip-error"', false)
            ->assertSee('id="participant-nip-error"', false)
            ->assertSee('aria-describedby="participant-password-error"', false)
            ->assertSee('id="participant-password-error"', false);

        $this->followingRedirects()
            ->from(route('participant.register'))
            ->post(route('participant.register.store'), [])
            ->assertOk()
            ->assertSee('aria-describedby="nip-help nip-error"', false)
            ->assertSee('id="nip-error"', false)
            ->assertSee('aria-describedby="password-help password-error"', false)
            ->assertSee('id="password-error"', false)
            ->assertSee('aria-describedby="privacy-consent-error"', false)
            ->assertSee('id="privacy-consent-error"', false);
    }
}
