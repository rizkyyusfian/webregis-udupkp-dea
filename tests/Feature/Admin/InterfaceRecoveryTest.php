<?php

namespace Tests\Feature\Admin;

use App\Http\Middleware\ExpireIdleSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InterfaceRecoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_account_rejection_retains_context_and_safe_input(): void
    {
        $this->withoutMiddleware(ExpireIdleSession::class);
        $admin = User::factory()->admin()->create();
        $participant = User::factory()->participant()->create();
        $other = User::factory()->participant()->create();
        $url = route('admin.participants.index');
        $this->actingAs($admin)->from($url)->patch(route('admin.participants.nip', $participant), ['nip' => $other->nip, 'reason' => 'Verifikasi dokumen'])->assertRedirect($url)->assertSessionHasErrors('nip');
        $this->assertSame($participant->id, session('account_error_context._account_id'));
        $this->get($url)->assertOk()->assertSee('Perubahan akun belum disimpan.')->assertSee('Verifikasi dokumen')->assertSee('NIP sudah digunakan')->assertDontSee('validation.unique')->assertSee('aria-invalid="true"', false)->assertSee('open', false);
    }

    public function test_password_rejection_never_flashes_temporary_passwords(): void
    {
        $this->withoutMiddleware(ExpireIdleSession::class);
        $admin = User::factory()->admin()->create();
        $participant = User::factory()->participant()->create();
        $this->actingAs($admin)->from(route('admin.participants.index'))->patch(route('admin.participants.password', $participant), ['temporary_password' => 'SecretOnly!12345', 'temporary_password_confirmation' => 'Different!12345'])->assertSessionHasErrors('temporary_password');
        $this->assertNull(session('_old_input.temporary_password'));
        $this->assertNull(session('_old_input.temporary_password_confirmation'));
        $this->get(route('admin.participants.index'))->assertOk()->assertDontSee('SecretOnly!12345')->assertSee('aria-invalid="true"', false);
    }

    public function test_populated_accounts_use_bootstrap_pagination_and_task_navigation(): void
    {
        $this->withoutMiddleware(ExpireIdleSession::class);
        $admin = User::factory()->admin()->create();
        User::factory()->participant()->count(26)->create(['name' => 'Peserta contoh']);
        $this->actingAs($admin)->get(route('admin.participants.index', ['q' => 'contoh']))->assertOk()->assertSee('page-link')->assertDontSee('<svg', false)->assertSee('q=contoh', false)->assertSee('Navigasi administrator')->assertSee('aria-current="page"', false);
    }
}
