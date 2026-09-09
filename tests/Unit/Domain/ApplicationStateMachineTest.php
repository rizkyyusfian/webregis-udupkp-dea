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
            [ApplicationStatus::Submitted, ApplicationStatus::Cancelled, 'participant', null],
            [ApplicationStatus::Submitted, ApplicationStatus::RevisionRequired, 'admin', 'Perbaiki dokumen.'],
            [ApplicationStatus::Submitted, ApplicationStatus::Verified, 'admin', null],
            [ApplicationStatus::Submitted, ApplicationStatus::Ineligible, 'admin', 'Tidak memenuhi ketentuan.'],
            [ApplicationStatus::Submitted, ApplicationStatus::Cancelled, 'admin', 'Dibatalkan oleh BKDD.'],
            [ApplicationStatus::RevisionRequired, ApplicationStatus::Resubmitted, 'participant', null],
            [ApplicationStatus::Resubmitted, ApplicationStatus::RevisionRequired, 'admin', 'Masih perlu diperbaiki.'],
            [ApplicationStatus::Resubmitted, ApplicationStatus::Verified, 'admin', null],
            [ApplicationStatus::Resubmitted, ApplicationStatus::Ineligible, 'admin', 'Tidak memenuhi ketentuan.'],
            [ApplicationStatus::Resubmitted, ApplicationStatus::Cancelled, 'admin', 'Dibatalkan oleh BKDD.'],
        ];
        $period = RegistrationPeriod::factory()->create();
        $category = ExamCategory::factory()->create(['kode' => 'ud-i']);

        foreach ($cases as [$from, $to, $role, $reason]) {
            $participant = User::factory()->participant()->create();
            $registration = Registration::factory()->for($participant, 'participant')->create([
                'periode_id' => $period->id,
                'kategori_id' => $category->id,
                'status' => $from,
            ]);
            $actor = $role === 'admin' ? User::factory()->admin()->create() : $participant;
            $history = app(ApplicationStateMachine::class)->transition($registration, $to, $actor, $reason);
            self::assertSame($to, $registration->fresh()->status);
            self::assertSame($from, $history->status_asal);
            self::assertSame($to, $history->status_tujuan);
        }
    }

    public function test_prohibited_and_reasonless_transitions_are_rejected(): void
    {
        $admin = User::factory()->admin()->create();
        $registration = Registration::factory()->create(['status' => ApplicationStatus::Verified]);

        try {
            app(ApplicationStateMachine::class)->transition($registration, ApplicationStatus::Submitted, $admin);
            self::fail('Status final seharusnya tidak dapat diubah.');
        } catch (ValidationException $exception) {
            self::assertArrayHasKey('status', $exception->errors());
        }

        $submitted = Registration::factory()->create(['status' => ApplicationStatus::Submitted]);
        $this->expectException(ValidationException::class);
        app(ApplicationStateMachine::class)->transition($submitted, ApplicationStatus::RevisionRequired, $admin);
    }
}
