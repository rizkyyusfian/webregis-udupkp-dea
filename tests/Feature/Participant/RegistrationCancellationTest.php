<?php

namespace Tests\Feature\Participant;

use App\Domain\Applications\Enums\ApplicationStatus;
use App\Http\Middleware\ExpireIdleSession;
use App\Models\ExamCategory;
use App\Models\Registration;
use App\Models\RegistrationPeriod;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class RegistrationCancellationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ExpireIdleSession::class);
    }

    public function test_participant_cancels_before_review_and_can_create_new_draft(): void
    {
        $participant = User::factory()->participant()->create();
        $period = RegistrationPeriod::factory()->create(['aktif' => true]);
        $category = ExamCategory::factory()->create(['kode' => 'ud-i']);
        $registration = Registration::factory()->for($participant, 'participant')->create([
            'periode_id' => $period->id,
            'kategori_id' => $category->id,
            'status' => ApplicationStatus::Submitted,
        ]);

        $this->actingAs($participant)->patch(route('participant.pendaftaran.cancel', $registration))
            ->assertRedirect(route('participant.pendaftaran.show', $registration));
        self::assertSame(ApplicationStatus::Cancelled, $registration->fresh()->status);
        self::assertNull($registration->fresh()->slot_aktif);
        self::assertSame(1, $registration->statusHistories()->count());

        Registration::factory()->for($participant, 'participant')->create([
            'periode_id' => $period->id,
            'kategori_id' => $category->id,
        ]);
        self::assertSame(2, Registration::count());
    }

    public function test_participant_cannot_cancel_after_admin_decision_or_after_period_closes(): void
    {
        $participant = User::factory()->participant()->create();
        $verified = Registration::factory()->for($participant, 'participant')->create(['status' => ApplicationStatus::Verified]);
        $this->actingAs($participant)->patch(route('participant.pendaftaran.cancel', $verified))->assertForbidden();

        $period = RegistrationPeriod::factory()->create(['dibuka_pada' => now()->subDays(2), 'ditutup_pada' => now()->subDay()]);
        $submitted = Registration::factory()->for($participant, 'participant')->create([
            'periode_id' => $period->id,
            'status' => ApplicationStatus::Submitted,
        ]);
        $this->actingAs($participant)->patch(route('participant.pendaftaran.cancel', $submitted))->assertSessionHasErrors('status');
    }
}
