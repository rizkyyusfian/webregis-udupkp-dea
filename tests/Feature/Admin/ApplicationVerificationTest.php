<?php

namespace Tests\Feature\Admin;

use App\Domain\Applications\Enums\ApplicationStatus;
use App\Http\Middleware\ExpireIdleSession;
use App\Models\ExamCategory;
use App\Models\Registration;
use App\Models\RegistrationPeriod;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ApplicationVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ExpireIdleSession::class);
    }

    public function test_admin_reads_submission_and_verifies_it_directly(): void
    {
        [$registration, $admin, $participant] = $this->scenario();

        $this->actingAs($admin)->get(route('admin.applications.review', $registration))
            ->assertOk()->assertSee('Keputusan verifikasi')->assertSee('Verifikasi');
        self::assertSame(ApplicationStatus::Submitted, $registration->fresh()->status);

        $this->actingAs($admin)->post(route('admin.applications.verify', $registration))->assertRedirect();
        self::assertSame(ApplicationStatus::Verified, $registration->fresh()->status);
        $this->assertDatabaseHas('riwayat_status', ['pendaftaran_id' => $registration->id, 'status_tujuan' => 'verified']);
        $this->actingAs($participant)->get(route('admin.applications.index'))->assertForbidden();
    }

    public function test_revision_ineligible_and_admin_cancellation_require_notes(): void
    {
        foreach ([
            ['admin.applications.request-revision', ApplicationStatus::RevisionRequired, 'Perbaiki dokumen yang buram.'],
            ['admin.applications.ineligible', ApplicationStatus::Ineligible, 'Golongan belum memenuhi syarat.'],
            ['admin.applications.cancel', ApplicationStatus::Cancelled, 'Pendaftaran ganda.'],
        ] as [$route, $expected, $note]) {
            [$registration, $admin] = $this->scenario();
            $this->actingAs($admin)->post(route($route, $registration))->assertSessionHasErrors('reason');
            $this->actingAs($admin)->post(route($route, $registration), ['reason' => $note])->assertRedirect();
            self::assertSame($expected, $registration->fresh()->status);
            self::assertSame($note, $registration->statusHistories()->latest('diubah_pada')->firstOrFail()->alasan);
        }
    }

    public function test_final_status_cannot_change_and_history_page_contains_only_history_content(): void
    {
        [$registration, $admin] = $this->scenario();
        $this->actingAs($admin)->post(route('admin.applications.ineligible', $registration), ['reason' => 'Tidak memenuhi persyaratan.']);

        $this->actingAs($admin)->post(route('admin.applications.verify', $registration))->assertSessionHasErrors('status');
        $this->actingAs($admin)->get(route('admin.applications.history', $registration))
            ->assertOk()->assertSee('Riwayat pendaftaran')->assertSee('Tidak memenuhi persyaratan.')
            ->assertDontSee('Keputusan verifikasi')->assertDontSee('Dokumen persyaratan');
    }

    public function test_application_list_uses_simplified_actions_and_handles_cancelled_without_submission(): void
    {
        [$registration, $admin] = $this->scenario();
        $participant = User::factory()->participant()->create();
        Registration::factory()->for($participant, 'participant')->create(['status' => ApplicationStatus::Cancelled]);

        $this->actingAs($admin)->get(route('admin.applications.index'))
            ->assertOk()->assertSee('Verifikasi')->assertSee('Riwayat')->assertDontSee('Buka pemeriksaan')
            ->assertSee('Belum pernah dikirim')->assertSee($registration->kode);
    }

    public function test_verification_link_only_appears_for_submitted_and_resubmitted_applications(): void
    {
        [$registration, $admin] = $this->scenario();
        foreach (ApplicationStatus::cases() as $status) {
            if ($status === ApplicationStatus::Draft) {
                continue;
            }
            $registration->update(['status' => $status]);
            $response = $this->actingAs($admin)->get(route('admin.applications.index'));
            $response->assertOk()->assertSee(route('admin.applications.history', $registration), false);
            if (in_array($status, [ApplicationStatus::Submitted, ApplicationStatus::Resubmitted], true)) {
                $response->assertSee('href="'.route('admin.applications.review', $registration).'"', false);
            } else {
                $response->assertDontSee('href="'.route('admin.applications.review', $registration).'"', false);
            }
        }
    }

    public function test_report_detail_uses_submission_snapshot_without_decision_actions(): void
    {
        [$registration, $admin, $participant] = $this->scenario();
        $response = $this->actingAs($admin)->get(route('admin.reports.detail', $registration));
        $response->assertOk()->assertSee('Detail pegawai')->assertSee('Peserta Uji')->assertSee('Analis Kepegawaian')
            ->assertDontSee('Keputusan verifikasi')->assertDontSee('id="verifyModal"', false)
            ->assertDontSee(route('admin.applications.verify', $registration), false)
            ->assertSee(route('admin.reports.index'), false);
        self::assertSame(ApplicationStatus::Submitted, $registration->fresh()->status);
        $this->actingAs($admin)->get(route('admin.reports.index'))
            ->assertOk()->assertSee(route('admin.reports.detail', $registration), false)
            ->assertDontSee('href="'.route('admin.applications.review', $registration).'"', false);
        $this->actingAs($participant)->get(route('admin.reports.detail', $registration))->assertForbidden();
    }

    public function test_cancelled_registration_without_submission_has_history_and_employee_detail(): void
    {
        $admin = User::factory()->admin()->create();
        $registration = Registration::factory()->create(['status' => ApplicationStatus::Cancelled]);
        $this->actingAs($admin)->get(route('admin.applications.index'))
            ->assertOk()->assertSee(route('admin.applications.history', $registration), false)
            ->assertDontSee('href="'.route('admin.applications.review', $registration).'"', false);
        $this->get(route('admin.reports.index'))->assertOk()
            ->assertSee(route('admin.reports.detail', $registration), false);
        $this->get(route('admin.reports.detail', $registration))->assertOk()
            ->assertSee($registration->participant->nip)->assertSee('Belum pernah dikirim')
            ->assertDontSee('Keputusan verifikasi');
        $this->get(route('admin.applications.history', ['registration' => $registration, 'from' => 'reports']))
            ->assertOk()->assertSee('Laporan registrasi');
    }

    /** @return array{Registration, User, User} */
    private function scenario(): array
    {
        $participant = User::factory()->participant()->create();
        $admin = User::factory()->admin()->create();
        $period = RegistrationPeriod::factory()->create();
        $category = ExamCategory::factory()->create(['kode' => fake()->unique()->numerify('review-####')]);
        $registration = Registration::factory()->for($participant, 'participant')->create([
            'periode_id' => $period->id, 'kategori_id' => $category->id,
            'status' => ApplicationStatus::Submitted, 'kode' => fake()->unique()->numerify('UD1-2026-####'), 'urutan_kode' => 1,
        ]);
        $registration->submissions()->create([
            'urutan' => 1, 'kunci_idempotensi' => hash('sha256', fake()->uuid()),
            'snapshot_profil' => ['nama_lengkap' => 'Peserta Uji', 'nip' => $participant->nip, 'jabatan' => 'Analis Kepegawaian', 'institution_name' => 'BKDD', 'work_unit_name' => 'Sekretariat'],
            'snapshot_pendaftaran' => ['category_name' => 'Ujian Dinas Tingkat I', 'upkp_level_name' => null],
            'snapshot_persyaratan' => [],
            'versi_pernyataan' => 'truth-v1', 'pernyataan_disetujui_pada' => now(), 'dikirim_pada' => now(), 'dikirim_oleh' => $participant->id,
        ]);

        return [$registration, $admin, $participant];
    }
}
