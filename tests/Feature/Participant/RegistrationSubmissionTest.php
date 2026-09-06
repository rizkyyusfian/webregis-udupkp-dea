<?php

namespace Tests\Feature\Participant;

use App\Domain\Applications\Enums\ApplicationStatus;
use App\Domain\Applications\Services\SubmissionService;
use App\Http\Middleware\ExpireIdleSession;
use App\Models\Consent;
use App\Models\ExamCategory;
use App\Models\ParticipantProfile;
use App\Models\PeriodRequirement;
use App\Models\Registration;
use App\Models\RegistrationPeriod;
use App\Models\Requirement;
use App\Models\User;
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

    public function test_autosave_creates_then_updates_one_draft_without_advancing_status(): void
    {
        [$participant, $period, $category] = $this->context();

        $payload = ['step' => 1, 'period_id' => $period->id, 'category_id' => $category->id];
        $this->actingAs($participant)->postJson(route('participant.registrations.draft'), $payload)
            ->assertOk()->assertJsonStructure(['registration_id', 'saved_at']);
        $this->actingAs($participant)->postJson(route('participant.registrations.draft'), [...$payload, 'step' => 3, 'category_data' => ['paper_title' => 'Makalah']])
            ->assertOk();

        self::assertSame(1, Registration::count());
        $registration = Registration::firstOrFail();
        self::assertSame(ApplicationStatus::Draft, $registration->status);
        self::assertSame('Makalah', $registration->draft_data['paper_title']);
    }

    public function test_upkp_draft_requires_an_active_level(): void
    {
        [$participant, $period] = $this->context();
        $upkp = ExamCategory::factory()->create(['code' => 'upkp']);

        $this->actingAs($participant)->postJson(route('participant.registrations.draft'), [
            'step' => 1,
            'period_id' => $period->id,
            'category_id' => $upkp->id,
        ])->assertUnprocessable()->assertJsonValidationErrors('upkp_level_id');
    }

    public function test_database_rejects_a_second_active_registration_for_same_participant_and_period(): void
    {
        [$participant, $period, $category] = $this->context();
        Registration::factory()->for($participant, 'participant')->create([
            'period_id' => $period->id,
            'category_id' => $category->id,
        ]);

        $this->expectException(QueryException::class);
        Registration::factory()->for($participant, 'participant')->create([
            'period_id' => $period->id,
            'category_id' => $category->id,
        ]);
    }

    public function test_closed_period_and_missing_required_document_block_submission(): void
    {
        [$participant, $period, $category] = $this->context();
        $registration = Registration::factory()->for($participant, 'participant')->create([
            'period_id' => $period->id,
            'category_id' => $category->id,
        ]);
        $period->update(['closes_at' => now()->subMinute()]);

        $this->expectException(ValidationException::class);
        app(SubmissionService::class)->submit($registration, $participant, 'truth-v1');
    }

    public function test_required_document_must_have_a_latest_upload(): void
    {
        [$participant, $period, $category] = $this->context();
        $registration = Registration::factory()->for($participant, 'participant')->create([
            'period_id' => $period->id,
            'category_id' => $category->id,
        ]);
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

    public function test_outside_participant_must_confirm_warning(): void
    {
        [$participant, $period, $category] = $this->context(outside: true);
        $registration = Registration::factory()->for($participant, 'participant')->create([
            'period_id' => $period->id,
            'category_id' => $category->id,
            'outside_warning_confirmed' => false,
        ]);

        try {
            app(SubmissionService::class)->submit($registration, $participant, 'truth-v1');
            self::fail('Konfirmasi peserta instansi luar seharusnya wajib.');
        } catch (ValidationException $exception) {
            self::assertArrayHasKey('outside_warning_confirmed', $exception->errors());
        }
    }

    public function test_submission_records_immutable_snapshots_consent_and_is_idempotent(): void
    {
        [$participant, $period, $category, $profile] = $this->context();
        $registration = Registration::factory()->for($participant, 'participant')->create([
            'period_id' => $period->id,
            'category_id' => $category->id,
        ]);
        $service = app(SubmissionService::class);
        $originalName = $profile->full_name;

        $first = $service->submit($registration, $participant, 'truth-v1', 'request-token-1');
        $profile->update(['full_name' => 'Nama Setelah Pengiriman']);
        $second = $service->submit($registration->fresh(), $participant, 'truth-v1', 'request-token-1');

        self::assertTrue($first->is($second));
        self::assertSame(ApplicationStatus::Submitted, $registration->fresh()->status);
        self::assertSame($originalName, $first->profile_snapshot['full_name']);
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
        $registration = Registration::factory()->for($participant, 'participant')->create([
            'period_id' => $period->id,
            'category_id' => $category->id,
        ]);

        $this->actingAs($participant)->get(route('participant.registrations.create'))
            ->assertOk()->assertSee('Pengajuan registrasi UD-UPKP');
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
        $profileFactory = ParticipantProfile::factory()->for($participant, 'user');
        $profile = $outside ? $profileFactory->outside()->create() : $profileFactory->create();
        $period = RegistrationPeriod::factory()->create(['is_active' => true]);
        $category = ExamCategory::factory()->create(['code' => 'ud-i']);

        return [$participant, $period, $category, $profile];
    }
}
