<?php

namespace Tests\Feature\Participant;

use App\Domain\Applications\Enums\ApplicationStatus;
use App\Domain\Applications\Services\EligibilityEvaluator;
use App\Domain\Applications\Services\EligibilityFingerprint;
use App\Domain\Applications\Services\SubmissionService;
use App\Http\Middleware\ExpireIdleSession;
use App\Models\Consent;
use App\Models\Echelon;
use App\Models\EducationLevel;
use App\Models\ExamCategory;
use App\Models\ParticipantProfile;
use App\Models\PeriodRequirement;
use App\Models\RankGrade;
use App\Models\Registration;
use App\Models\RegistrationPeriod;
use App\Models\Requirement;
use App\Models\UpkpLevel;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class RegistrationSubmissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ExpireIdleSession::class);
    }

    public function test_eligibility_check_creates_one_record_and_ignores_paper_title_for_ud_i(): void
    {
        [$participant, $period, $category, $profile] = $this->context();
        $payload = $this->eligibilityPayload($profile, $period, $category);

        $this->actingAs($participant)->post(route('participant.registrations.check'), [
            ...$payload,
            'category_data' => ['paper_title' => 'Makalah yang tidak diperlukan'],
        ])->assertRedirect(route('participant.registrations.create').'#kelayakan');
        $this->actingAs($participant)->post(route('participant.registrations.check'), $payload)->assertSessionHasNoErrors();

        self::assertSame(1, Registration::count());
        $registration = Registration::firstOrFail();
        self::assertSame(ApplicationStatus::Draft, $registration->status);
        self::assertSame([], $registration->draft_data);
        self::assertTrue((bool) data_get($registration->eligibility_result, 'eligible'));
        $currentProfile = $participant->participantProfile()->firstOrFail();
        self::assertSame($registration->eligibility_fingerprint, app(EligibilityFingerprint::class)->for($currentProfile, $registration));
        $this->actingAs($participant)->get(route('participant.registrations.create'))->assertSee('4. Unggah dokumen');
    }

    public function test_upkp_level_is_derived_from_education(): void
    {
        [$participant, $period, , $profile] = $this->context();
        $upkp = ExamCategory::factory()->create(['code' => 'upkp']);
        $level = UpkpLevel::factory()->create(['code' => 's-1']);
        $education = EducationLevel::create(['code' => 's-1', 'name' => 'S-1', 'sort_order' => 6]);
        $profile->update([
            'education_level_id' => $education->id,
            'holds_position' => false,
            'position_tmt' => null,
            'echelon_id' => null,
        ]);

        $this->actingAs($participant)->post(route('participant.registrations.check'), [
            ...$this->eligibilityPayload($profile->fresh(), $period, $upkp),
            'category_data' => ['paper_title' => 'Makalah UPKP'],
        ])->assertSessionHasNoErrors();

        self::assertSame($level->id, Registration::firstOrFail()->upkp_level_id);
    }

    public function test_database_rejects_a_second_active_registration_for_same_participant_and_period(): void
    {
        [$participant, $period, $category] = $this->context();
        Registration::factory()->for($participant, 'participant')->create(['period_id' => $period->id, 'category_id' => $category->id]);

        $this->expectException(QueryException::class);
        Registration::factory()->for($participant, 'participant')->create(['period_id' => $period->id, 'category_id' => $category->id]);
    }

    public function test_closed_period_blocks_submission(): void
    {
        [$participant, $period, $category, $profile] = $this->context();
        $registration = Registration::factory()->for($participant, 'participant')->create(['period_id' => $period->id, 'category_id' => $category->id]);
        $this->markEligible($registration, $profile);
        $period->update(['closes_at' => now()->subMinute()]);

        $this->expectException(ValidationException::class);
        app(SubmissionService::class)->submit($registration, $participant, 'truth-v1');
    }

    public function test_required_document_must_have_a_latest_upload(): void
    {
        [$participant, $period, $category, $profile] = $this->context();
        $registration = Registration::factory()->for($participant, 'participant')->create(['period_id' => $period->id, 'category_id' => $category->id]);
        $this->markEligible($registration, $profile);
        PeriodRequirement::factory()->create([
            'period_id' => $period->id,
            'requirement_id' => Requirement::factory()->create()->id,
            'is_required' => true,
        ]);

        try {
            app(SubmissionService::class)->submit($registration, $participant, 'truth-v1');
            self::fail('Pengajuan tanpa dokumen wajib seharusnya ditolak.');
        } catch (ValidationException $exception) {
            self::assertArrayHasKey('documents', $exception->errors());
        }
    }

    public function test_outside_participant_no_longer_needs_separate_warning_confirmation(): void
    {
        [$participant, $period, $category, $profile] = $this->context(outside: true);
        $registration = Registration::factory()->for($participant, 'participant')->create([
            'period_id' => $period->id,
            'category_id' => $category->id,
            'outside_warning_confirmed' => false,
        ]);
        $this->markEligible($registration, $profile);

        self::assertNotNull(app(SubmissionService::class)->submit($registration, $participant, 'truth-v1'));
    }

    public function test_submission_records_immutable_snapshots_consent_and_is_idempotent(): void
    {
        [$participant, $period, $category, $profile] = $this->context();
        $registration = Registration::factory()->for($participant, 'participant')->create(['period_id' => $period->id, 'category_id' => $category->id]);
        $this->markEligible($registration, $profile);
        $service = app(SubmissionService::class);
        $originalName = $profile->full_name;

        $first = $service->submit($registration, $participant, 'truth-v1', 'request-token-1');
        $profile->update(['full_name' => 'Nama Setelah Pengiriman']);
        $second = $service->submit($registration->fresh(), $participant, 'truth-v1', 'request-token-1');

        self::assertTrue($first->is($second));
        self::assertSame(ApplicationStatus::Submitted, $registration->fresh()->status);
        self::assertSame($originalName, $first->profile_snapshot['full_name']);
        self::assertTrue((bool) data_get($first->application_snapshot, 'eligibility_snapshot.eligible'));
        self::assertSame('truth-v1', $first->declaration_version);
        self::assertSame(1, Consent::where('type', 'truth_declaration')->count());
        self::assertSame(1, $registration->submissions()->count());
        self::assertSame(1, $registration->statusHistories()->count());
        self::assertMatchesRegularExpression('/^UD1-\d{4}-0001$/', $registration->fresh()->code);
    }

    public function test_wizard_and_submit_routes_enforce_owner_and_declaration(): void
    {
        [$participant, $period, $category] = $this->context();
        $other = User::factory()->participant()->create();
        $registration = Registration::factory()->for($participant, 'participant')->create(['period_id' => $period->id, 'category_id' => $category->id]);

        $this->actingAs($participant)->get(route('participant.registrations.create'))->assertOk()->assertSee('Registrasi UD-UPKP');
        $this->actingAs($other)->get(route('participant.registrations.show', $registration))->assertForbidden();
        $this->actingAs($participant)->post(route('participant.registrations.submit', $registration), [
            'declaration_version' => 'truth-v1',
            'request_token' => 'request-token-123456',
        ])->assertSessionHasErrors('declaration_accepted');
    }

    /** @return array{User, RegistrationPeriod, ExamCategory, ParticipantProfile} */
    private function context(bool $outside = false): array
    {
        $participant = User::factory()->participant()->create();
        $education = EducationLevel::create(['code' => 'slta', 'name' => 'SLTA', 'sort_order' => 2]);
        $rank = RankGrade::create(['code' => 'ii-d', 'name' => 'Pengatur Tingkat I', 'grade' => 'II/d', 'sort_order' => 8]);
        $echelon = Echelon::create(['code' => 'IV.a', 'minimum_grade' => 'III/b', 'maximum_grade' => 'III/d', 'sort_order' => 1]);
        $factory = ParticipantProfile::factory()->for($participant, 'user');
        $profile = ($outside ? $factory->outside() : $factory)->create([
            'education_level_id' => $education->id,
            'rank_grade_id' => $rank->id,
            'rank_tmt' => now()->subYears(3),
            'echelon_id' => $echelon->id,
        ]);
        $period = RegistrationPeriod::factory()->create(['is_active' => true]);
        $category = ExamCategory::factory()->create(['code' => 'ud-i']);

        return [$participant, $period, $category, $profile];
    }

    private function markEligible(Registration $registration, ParticipantProfile $profile): void
    {
        $registration->load('category');
        $result = app(EligibilityEvaluator::class)->evaluate(
            $profile->fresh(['educationLevel', 'rankGrade', 'echelonReference']),
            $registration->category,
            data_get($registration->draft_data, 'paper_title'),
            $registration->degree_matches_position,
            CarbonImmutable::now('Asia/Jayapura'),
        );
        $registration->update([
            'eligibility_result' => $result->toArray(),
            'eligibility_checked_at' => $result->evaluatedAt,
            'eligibility_fingerprint' => app(EligibilityFingerprint::class)->for($profile->fresh(), $registration),
        ]);
    }

    private function eligibilityPayload(ParticipantProfile $profile, RegistrationPeriod $period, ExamCategory $category): array
    {
        return [
            'period_id' => $period->id,
            'category_id' => $category->id,
            'full_name' => $profile->full_name,
            'title' => $profile->title,
            'birth_place' => $profile->birth_place,
            'birth_date' => $profile->birth_date->format('Y-m-d'),
            'education_level_id' => $profile->education_level_id,
            'rank_grade_id' => $profile->rank_grade_id,
            'rank_decree_number' => $profile->rank_decree_number,
            'rank_decree_date' => $profile->rank_decree_date->format('Y-m-d'),
            'rank_tmt' => $profile->rank_tmt->format('Y-m-d'),
            'rank_decree_signatory' => $profile->rank_decree_signatory,
            'position' => $profile->position,
            'holds_position' => $profile->holds_position ? '1' : '0',
            'position_tmt' => $profile->position_tmt?->format('Y-m-d'),
            'echelon_id' => $profile->echelon_id,
            'origin_type' => $profile->origin_type,
            'institution_id' => $profile->institution_id,
            'work_unit_id' => $profile->work_unit_id,
            'outside_institution_name' => $profile->outside_institution_name,
            'outside_work_unit_name' => $profile->outside_work_unit_name,
            'whatsapp' => $profile->whatsapp,
            'is_newly_transferred' => $profile->is_newly_transferred ? '1' : '0',
        ];
    }
}
