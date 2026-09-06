<?php

namespace Tests\Unit\Domain;

use App\Domain\Applications\Enums\ApplicationStatus;
use App\Domain\Applications\Services\ApplicationStateMachine;
use App\Models\ExamCategory;
use App\Models\Registration;
use App\Models\RegistrationPeriod;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class ApplicationStateMachineTest extends TestCase
{
    use RefreshDatabase;

    public function test_exact_allowed_transition_matrix_creates_history(): void
    {
        $cases = [
            [ApplicationStatus::Draft, ApplicationStatus::Submitted, 'participant', null],
            [ApplicationStatus::Draft, ApplicationStatus::Cancelled, 'participant', null],
            [ApplicationStatus::Submitted, ApplicationStatus::UnderReview, 'admin', null],
            [ApplicationStatus::Submitted, ApplicationStatus::Cancelled, 'participant', null],
            [ApplicationStatus::UnderReview, ApplicationStatus::RevisionRequired, 'admin', 'Perbaiki dokumen.'],
            [ApplicationStatus::UnderReview, ApplicationStatus::Verified, 'admin', null],
            [ApplicationStatus::UnderReview, ApplicationStatus::Ineligible, 'admin', 'Tidak memenuhi ketentuan.'],
            [ApplicationStatus::UnderReview, ApplicationStatus::Cancelled, 'admin', 'Dibatalkan oleh BKDD.'],
            [ApplicationStatus::RevisionRequired, ApplicationStatus::Resubmitted, 'participant', null],
            [ApplicationStatus::Resubmitted, ApplicationStatus::UnderReview, 'admin', null],
        ];
        $period = RegistrationPeriod::factory()->create();
        $category = ExamCategory::factory()->create(['code' => 'ud-i']);

        foreach ($cases as [$from, $to, $role, $reason]) {
            $participant = User::factory()->participant()->create();
            $registration = Registration::factory()->for($participant, 'participant')->create([
                'period_id' => $period->id,
                'category_id' => $category->id,
                'status' => $from,
            ]);
            $actor = $role === 'admin' ? User::factory()->admin()->create() : $participant;
            $history = app(ApplicationStateMachine::class)->transition($registration, $to, $actor, $reason);
            self::assertSame($to, $registration->fresh()->status);
            self::assertSame($from, $history->from_status);
            self::assertSame($to, $history->to_status);
        }
    }

    public function test_prohibited_and_reasonless_transitions_are_rejected(): void
    {
        $admin = User::factory()->admin()->create();
        $registration = Registration::factory()->create(['status' => ApplicationStatus::Verified]);

        try {
            app(ApplicationStateMachine::class)->transition($registration, ApplicationStatus::UnderReview, $admin);
            self::fail('Status final seharusnya tidak dapat diubah.');
        } catch (ValidationException $exception) {
            self::assertArrayHasKey('status', $exception->errors());
        }

        $underReview = Registration::factory()->create(['status' => ApplicationStatus::UnderReview]);
        $this->expectException(ValidationException::class);
        app(ApplicationStateMachine::class)->transition($underReview, ApplicationStatus::RevisionRequired, $admin);
    }
}
