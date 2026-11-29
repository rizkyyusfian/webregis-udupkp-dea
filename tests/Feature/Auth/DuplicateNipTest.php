<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class DuplicateNipTest extends TestCase
{
    use RefreshDatabase;

    public static function duplicateNips(): array
    {
        return [
            'exact' => ['199001012020121001', true],
            'surrounding whitespace' => [' 199001012020121001 ', true],
            'inactive account' => ['199001012020121001', false],
        ];
    }

    #[DataProvider('duplicateNips')]
    public function test_duplicate_registration_is_rejected_without_changing_existing_account(string $nip, bool $active): void
    {
        $existing = User::factory()->participant()->create([
            'nip' => trim($nip), 'aktif' => $active, 'password' => Hash::make('Original123'),
        ]);
        $before = $existing->fresh()->getRawOriginal();

        $this->from(route('participant.register'))->post(route('participant.register.store'), [
            'nip' => $nip,
            'password' => 'Replacement123',
            'password_confirmation' => 'Replacement123',
            'privacy_consent' => '1',
        ])->assertRedirect(route('participant.register'))->assertSessionHasErrors(['nip'])
            ->assertSessionDoesntHaveErrors(['password', 'privacy_consent']);

        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
        self::assertSame($before, $existing->fresh()->getRawOriginal());
        $this->get(route('participant.register'))->assertOk()
            ->assertSee('id="nip-error"', false)->assertSee('aria-invalid="true"', false);
    }

    public function test_rejected_duplicate_password_cannot_log_in_but_original_credentials_still_work(): void
    {
        $existing = User::factory()->participant()->create([
            'nip' => '199001012020121001', 'password' => Hash::make('Original123'),
        ]);
        $this->post(route('participant.register.store'), [
            'nip' => $existing->nip, 'password' => 'Replacement123',
            'password_confirmation' => 'Replacement123', 'privacy_consent' => '1',
        ])->assertSessionHasErrors(['nip']);

        $this->post(route('participant.login.store'), [
            'nip' => $existing->nip, 'password' => 'Replacement123',
        ])->assertSessionHasErrors(['credentials']);
        $this->assertGuest();

        $this->post(route('participant.login.store'), [
            'nip' => ' '.$existing->nip.' ', 'password' => 'Original123',
        ])->assertRedirect(route('participant.dashboard'));
        $this->assertAuthenticatedAs($existing);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_database_rejects_duplicate_nip_even_when_form_validation_is_bypassed(): void
    {
        User::factory()->participant()->create(['nip' => '199001012020121001']);
        try {
            User::factory()->participant()->create(['nip' => '199001012020121001']);
            self::fail('Database allowed a duplicate NIP.');
        } catch (UniqueConstraintViolationException) {
            $this->assertDatabaseCount('users', 1);
        }
    }
}
