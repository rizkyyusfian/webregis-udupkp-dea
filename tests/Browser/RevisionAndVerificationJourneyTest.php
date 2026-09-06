<?php

namespace Tests\Browser;

use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class RevisionAndVerificationJourneyTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_seeded_revision_and_verified_states_are_visible_to_participant_and_admin(): void
    {
        $this->seed();
        $revision = Registration::where('status', 'revision_required')->firstOrFail();
        $revision->submissions()->latest('sequence')->firstOrFail()->verificationItems()->updateOrCreate(
            ['requirement_snapshot_key' => 'profile:position'],
            ['result' => 'revision_required', 'note' => 'Sesuaikan jabatan dengan SK terbaru.', 'administrator_id' => User::whereNotNull('username')->firstOrFail()->id, 'verified_at' => now()],
        );
        $password = (string) env('DEMO_PARTICIPANT_PASSWORD', 'DemoPeserta!123');
        $this->browse(function (Browser $participant, Browser $admin) use ($password): void {
            $participant->visit('/masuk')->type('nip', '990000000000000004')->type('password', $password)->press('Masuk ke dasbor peserta')->waitForLocation('/peserta')->scrollIntoView('#applications-title')->assertSourceHas('Perlu Perbaikan');
            $participant->visit('/peserta')->clickLink('Perbaiki pengajuan')->waitForText('Ubah hanya bagian');
            $this->participantViewport($participant, 390, 844);
            $participant->assertSee('Sesuaikan jabatan dengan SK terbaru.')->assertInputPresent('position')->assertInputMissing('birth_place');
            $participant->assertScript('document.documentElement.scrollWidth <= window.innerWidth')->screenshot('participant-revision-mobile');
            $this->participantViewport($participant, 1440, 1000);
            $participant->screenshot('participant-revision-desktop');
            $admin->visit('/administrator/masuk')->type('username', (string) env('ADMIN_INITIAL_USERNAME', 'admin_bkdd'))->type('password', (string) env('ADMIN_INITIAL_PASSWORD', 'Testing!12345'))->press('Masuk sebagai administrator')->waitForLocation('/ubah-kata-sandi');
            $admin->type('password', 'AdminBaru!12345')->type('password_confirmation', 'AdminBaru!12345')->press('Simpan kata sandi baru')->waitForLocation('/administrator')->assertPathIs('/administrator');
            $admin->clickLink('Pengajuan peserta')->waitForLocation('/administrator/pengajuan')->assertSourceHas('Terverifikasi')->assertSourceHas('Perlu Perbaikan');
        });
    }
}
