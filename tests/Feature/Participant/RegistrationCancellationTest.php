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
        $period = RegistrationPeriod::factory()->create(['is_active' => true]);
        $category = ExamCategory::factory()->create(['code' => 'ud-i']);
        $registration = Registration::factory()->for($participant, 'participant')->create([
            'period_id' => $period->id,
            'category_id' => $category->id,
            'status' => ApplicationStatus::Submitted,
        ]);

        $this->actingAs($participant)->patch(route('participant.registrations.cancel', $registration))
            ->assertRedirect(route('participant.registrations.show', $registration));
        self::assertSame(ApplicationStatus::Cancelled, $registration->fresh()->status);
        self::assertNull($registration->fresh()->active_slot);
        self::assertSame(1, $registration->statusHistories()->count());

        $this->actingAs($participant)->postJson(route('participant.registrations.draft'), [
            'step' => 1,
            'period_id' => $period->id,
            'category_id' => $category->id,
        ])->assertOk();
        self::assertSame(2, Registration::count());
    }

    public function test_participant_cannot_cancel_after_review_starts_or_after_period_closes(): void
    {
        $participant = User::factory()->participant()->create();
        $underReview = Registration::factory()->for($participant, 'participant')->create(['status' => ApplicationStatus::UnderReview]);
        $this->actingAs($participant)->patch(route('participant.registrations.cancel', $underReview))->assertForbidden();

        $period = RegistrationPeriod::factory()->create(['opens_at' => now()->subDays(2), 'closes_at' => now()->subDay()]);
        $submitted = Registration::factory()->for($participant, 'participant')->create([
            'period_id' => $period->id,
            'status' => ApplicationStatus::Submitted,
        ]);
        $this->actingAs($participant)->patch(route('participant.registrations.cancel', $submitted))->assertSessionHasErrors('status');
    }
}
