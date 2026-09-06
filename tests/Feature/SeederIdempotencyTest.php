<?php

namespace Tests\Feature;

use App\Domain\Applications\Enums\ApplicationStatus;
use App\Models\ExamCategory;
use App\Models\Registration;
use App\Models\RegistrationSubmission;
use App\Models\Requirement;
use App\Models\StatusHistory;
use App\Models\UpkpLevel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class SeederIdempotencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeders_can_run_twice_without_duplicates_and_use_only_fictional_participants(): void
    {
        $this->seed();
        $first = [User::count(), ExamCategory::count(), UpkpLevel::count(), Requirement::count(), Registration::count(), RegistrationSubmission::count(), StatusHistory::count()];
        $this->seed();
        self::assertSame($first, [User::count(), ExamCategory::count(), UpkpLevel::count(), Requirement::count(), Registration::count(), RegistrationSubmission::count(), StatusHistory::count()]);
        self::assertSame(['SMP', 'SMA', 'S-1', 'S-2', 'S-3'], UpkpLevel::orderBy('sort_order')->pluck('name')->all());
        self::assertTrue(User::whereNotNull('nip')->get()->every(fn (User $user) => str_starts_with((string) $user->name, 'Peserta Fiktif') && str_starts_with($user->nip, '990000')));
        self::assertEqualsCanonicalizing(array_column(ApplicationStatus::cases(), 'value'), Registration::pluck('status')->map(fn ($status) => $status->value)->all());
        self::assertTrue(User::whereNotNull('username')->firstOrFail()->must_change_password);
    }
}
