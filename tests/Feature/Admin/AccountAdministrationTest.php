<?php

namespace Tests\Feature\Admin;

use App\Domain\Accounts\Services\AdminAccountService;
use App\Http\Middleware\ExpireIdleSession;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class AccountAdministrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ExpireIdleSession::class);
    }

    public function test_nip_correction_preserves_old_snapshot_invalidates_sessions_and_is_audited(): void
    {
        $admin = User::factory()->admin()->create();
        $participant = User::factory()->participant()->create(['nip' => '199001012020121001']);
        $registration = Registration::factory()->for($participant, 'participant')->create();
        $submission = $registration->submissions()->create(['sequence' => 1, 'idempotency_key' => 'nip-snapshot-test', 'profile_snapshot' => ['nip' => $participant->nip], 'application_snapshot' => [], 'requirement_snapshot' => [], 'declaration_version' => '1', 'declaration_accepted_at' => now(), 'submitted_at' => now(), 'submitted_by' => $participant->id]);
        DB::table('sessions')->insert(['id' => 'old-session', 'user_id' => $participant->id, 'payload' => '', 'last_activity' => now()->timestamp]);

        app(AdminAccountService::class)->correctNip($participant, '199001012020121002', 'Perbaikan berdasarkan dokumen kepegawaian', $admin);

        self::assertSame('199001012020121002', $participant->fresh()->nip);
        self::assertSame('199001012020121001', $submission->fresh()->profile_snapshot['nip']);
        $this->assertDatabaseMissing('sessions', ['id' => 'old-session']);
        $this->assertDatabaseHas('activity_logs', ['actor_id' => $admin->id, 'action' => 'participant.nip_corrected']);
    }

    public function test_reset_sets_temporary_password_and_deactivation_denies_login(): void
    {
        $admin = User::factory()->admin()->create();
        $participant = User::factory()->participant()->create(['nip' => '199001012020121003']);
        $service = app(AdminAccountService::class);
        $service->resetPassword($participant, 'Sementara!123', $admin);
        self::assertTrue(Hash::check('Sementara!123', $participant->fresh()->password));
        self::assertTrue($participant->fresh()->must_change_password);
        $this->post(route('participant.login.store'), ['nip' => $participant->nip, 'password' => 'Sementara!123'])->assertRedirect(route('participant.dashboard'));
        $this->get(route('participant.dashboard'))->assertRedirect(route('password.change.edit'));
        $this->put(route('password.change.update'), ['password' => 'BaruRahasia!456', 'password_confirmation' => 'BaruRahasia!456'])->assertRedirect(route('participant.dashboard'));
        self::assertFalse($participant->fresh()->must_change_password);
        self::assertTrue(Hash::check('BaruRahasia!456', $participant->fresh()->password));
        $service->setActive($participant, false, $admin);
        auth()->logout();
        $this->post(route('participant.login.store'), ['nip' => $participant->nip, 'password' => 'BaruRahasia!456'])->assertSessionHasErrors('credentials');
    }

    public function test_admin_routes_validate_unique_nip_reason_and_password_confirmation(): void
    {
        $admin = User::factory()->admin()->create();
        $one = User::factory()->participant()->create(['nip' => '199001012020121004']);
        $two = User::factory()->participant()->create(['nip' => '199001012020121005']);
        $this->actingAs($admin)->patch(route('admin.participants.nip', $one), ['nip' => $two->nip, 'reason' => ''])->assertSessionHasErrors(['nip', 'reason']);
        $this->patch(route('admin.participants.password', $one), ['temporary_password' => 'Sementara!123', 'temporary_password_confirmation' => 'berbeda'])->assertSessionHasErrors('temporary_password');
    }
}
