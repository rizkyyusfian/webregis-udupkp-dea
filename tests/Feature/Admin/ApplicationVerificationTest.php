<?php

namespace Tests\Feature\Admin;

use App\Domain\Applications\Enums\ApplicationStatus;
use App\Domain\Applications\Enums\VerificationResult;
use App\Http\Middleware\ExpireIdleSession;
use App\Models\DocumentUpload;
use App\Models\ExamCategory;
use App\Models\PeriodRequirement;
use App\Models\Registration;
use App\Models\RegistrationPeriod;
use App\Models\Requirement;
use App\Models\User;
use App\Models\VerificationItem;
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

    public function test_opening_detail_does_not_start_review_but_explicit_action_does(): void
    {
        [$registration, $admin, $participant] = $this->scenario();

        $this->actingAs($admin)->get(route('admin.applications.review', $registration))->assertOk();
        self::assertSame(ApplicationStatus::Submitted, $registration->fresh()->status);
        $this->actingAs($admin)->post(route('admin.applications.start-review', $registration))->assertRedirect();
        self::assertSame(ApplicationStatus::UnderReview, $registration->fresh()->status);
        $this->actingAs($participant)->get(route('admin.applications.index'))->assertForbidden();
    }

    public function test_item_rules_require_revision_note_and_limit_not_applicable_to_conditional_items(): void
    {
        [$registration, $admin, , $document] = $this->scenario();
        $this->actingAs($admin)->post(route('admin.applications.start-review', $registration));

        $this->actingAs($admin)->put(route('admin.applications.items.save', $registration), [
            'snapshot_key' => 'rank_decree',
            'result' => VerificationResult::RevisionRequired->value,
            'note' => '',
        ])->assertSessionHasErrors('note');
        $this->actingAs($admin)->put(route('admin.applications.items.save', $registration), [
            'snapshot_key' => 'rank_decree',
            'result' => VerificationResult::NotApplicable->value,
        ])->assertSessionHasErrors('result');
        $this->actingAs($admin)->put(route('admin.applications.items.save', $registration), [
            'snapshot_key' => 'transfer_decree',
            'result' => VerificationResult::NotApplicable->value,
        ])->assertRedirect();
        $this->actingAs($admin)->put(route('admin.applications.items.save', $registration), [
            'snapshot_key' => 'rank_decree',
            'result' => VerificationResult::Compliant->value,
        ])->assertRedirect();
        $this->actingAs($admin)->put(route('admin.applications.items.save', $registration), [
            'snapshot_key' => 'profile:position',
            'result' => VerificationResult::RevisionRequired->value,
            'note' => 'Jabatan perlu disesuaikan dengan SK terakhir.',
        ])->assertRedirect();
        $this->actingAs($admin)->put(route('admin.applications.items.save', $registration), [
            'snapshot_key' => 'profile:position',
            'result' => VerificationResult::NotApplicable->value,
        ])->assertSessionHasErrors('result');

        self::assertSame($document->id, VerificationItem::where('requirement_snapshot_key', 'rank_decree')->firstOrFail()->document_upload_id);
        self::assertNull(VerificationItem::where('requirement_snapshot_key', 'profile:position')->firstOrFail()->document_upload_id);
    }

    public function test_revision_and_verification_decisions_follow_item_results(): void
    {
        [$registration, $admin] = $this->scenario();
        $this->actingAs($admin)->post(route('admin.applications.start-review', $registration));
        $this->actingAs($admin)->post(route('admin.applications.verify', $registration))
            ->assertSessionHasErrors('status');
        $this->actingAs($admin)->put(route('admin.applications.items.save', $registration), [
            'snapshot_key' => 'rank_decree', 'result' => 'revision_required', 'note' => 'Dokumen buram.',
        ]);
        $this->actingAs($admin)->post(route('admin.applications.request-revision', $registration), [
            'reason' => 'Silakan unggah ulang dokumen yang jelas.',
        ])->assertRedirect();
        self::assertSame(ApplicationStatus::RevisionRequired, $registration->fresh()->status);

        [$verified, $adminTwo] = $this->scenario();
        $this->actingAs($adminTwo)->post(route('admin.applications.start-review', $verified));
        foreach ([['rank_decree', 'compliant'], ['transfer_decree', 'not_applicable']] as [$key, $result]) {
            $this->actingAs($adminTwo)->put(route('admin.applications.items.save', $verified), ['snapshot_key' => $key, 'result' => $result]);
        }
        $this->actingAs($adminTwo)->post(route('admin.applications.verify', $verified))->assertRedirect();
        self::assertSame(ApplicationStatus::Verified, $verified->fresh()->status);
    }

    public function test_ineligible_requires_reason_and_final_status_cannot_change(): void
    {
        [$registration, $admin] = $this->scenario();
        $this->actingAs($admin)->post(route('admin.applications.start-review', $registration));
        $this->actingAs($admin)->post(route('admin.applications.ineligible', $registration))->assertSessionHasErrors('reason');
        $this->actingAs($admin)->post(route('admin.applications.ineligible', $registration), ['reason' => 'Tidak memenuhi persyaratan administrasi.'])->assertRedirect();
        self::assertSame(ApplicationStatus::Ineligible, $registration->fresh()->status);
        $this->actingAs($admin)->post(route('admin.applications.start-review', $registration))->assertSessionHasErrors('status');
    }

    public function test_application_list_filters_and_handles_cancelled_draft_without_submission(): void
    {
        $admin = User::factory()->admin()->create();
        $participant = User::factory()->participant()->create();
        $cancelled = Registration::factory()->for($participant, 'participant')->create(['status' => ApplicationStatus::Cancelled]);

        $this->actingAs($admin)->get(route('admin.applications.index', ['status' => 'cancelled']))
            ->assertOk()
            ->assertSee('Belum pernah dikirim')
            ->assertSee($cancelled->status->label());
    }

    /** @return array{Registration, User, User, DocumentUpload} */
    private function scenario(): array
    {
        $participant = User::factory()->participant()->create();
        $admin = User::factory()->admin()->create();
        $period = RegistrationPeriod::factory()->create();
        $category = ExamCategory::factory()->create(['code' => fake()->unique()->numerify('review-####')]);
        $requirement = Requirement::factory()->create(['code' => fake()->unique()->numerify('review-requirement-####')]);
        $applicability = PeriodRequirement::factory()->for($requirement)->create(['period_id' => $period->id]);
        $document = $participant->documentUploads()->create([
            'period_requirement_id' => $applicability->id, 'version' => 1, 'is_latest' => true,
            'disk' => 'private', 'path' => 'documents/'.fake()->uuid().'.pdf', 'original_name' => 'SK.pdf',
            'extension' => 'pdf', 'mime_type' => 'application/pdf', 'size_bytes' => 100,
            'checksum_sha256' => hash('sha256', fake()->uuid()),
        ]);
        $registration = Registration::factory()->for($participant, 'participant')->create([
            'period_id' => $period->id, 'category_id' => $category->id,
            'status' => ApplicationStatus::Submitted, 'code' => fake()->unique()->numerify('UD1-2026-####'), 'code_sequence' => 1,
        ]);
        $registration->submissions()->create([
            'sequence' => 1, 'idempotency_key' => hash('sha256', fake()->uuid()),
            'profile_snapshot' => ['full_name' => 'Peserta Uji', 'nip' => $participant->nip, 'position' => 'Analis Kepegawaian', 'institution_name' => 'BKDD', 'work_unit_name' => 'Sekretariat'],
            'application_snapshot' => ['category_name' => 'Ujian Dinas Tingkat I', 'upkp_level_name' => null],
            'requirement_snapshot' => [
                ['code' => 'rank_decree', 'name' => 'SK Pangkat', 'is_required' => true, 'condition' => 'always', 'condition_label' => 'Semua peserta', 'document_upload_id' => $document->id, 'document_version' => 1],
                ['code' => 'transfer_decree', 'name' => 'SK Pindah', 'is_required' => true, 'condition' => 'newly_transferred', 'condition_label' => 'Pegawai baru pindah', 'document_upload_id' => null, 'document_version' => null],
            ],
            'declaration_version' => 'truth-v1', 'declaration_accepted_at' => now(), 'submitted_at' => now(), 'submitted_by' => $participant->id,
        ]);

        return [$registration, $admin, $participant, $document];
    }
}
