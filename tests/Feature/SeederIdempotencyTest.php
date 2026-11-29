<?php

namespace Tests\Feature;

use App\Domain\Applications\Enums\ApplicationStatus;
use App\Models\DocumentUpload;
use App\Models\Echelon;
use App\Models\EducationLevel;
use App\Models\ExamCategory;
use App\Models\Institution;
use App\Models\PeriodRequirement;
use App\Models\RankGrade;
use App\Models\Registration;
use App\Models\RegistrationSubmission;
use App\Models\StatusHistory;
use App\Models\UpkpLevel;
use App\Models\User;
use App\Models\WorkUnit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class SeederIdempotencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeders_can_run_twice_without_duplicates_and_use_only_fictional_participants(): void
    {
        Storage::fake('private');
        $this->seed();
        $first = [User::count(), ExamCategory::count(), UpkpLevel::count(), PeriodRequirement::count(), Registration::count(), RegistrationSubmission::count(), StatusHistory::count(), DocumentUpload::count()];
        $this->seed();
        self::assertSame($first, [User::count(), ExamCategory::count(), UpkpLevel::count(), PeriodRequirement::count(), Registration::count(), RegistrationSubmission::count(), StatusHistory::count(), DocumentUpload::count()]);
        $verified = Registration::where('status', ApplicationStatus::Verified->value)->firstOrFail();
        $snapshot = $verified->latestSubmission->snapshot_persyaratan;
        $photo = DocumentUpload::findOrFail(collect($snapshot)->firstWhere('kode', 'pas-foto')['unggahan_dokumen_id']);
        Storage::disk('private')->assertExists($photo->jalur);
        self::assertSame('image/png', $photo->tipe_mime);
        self::assertNotNull($verified->participant->privasi_disetujui_pada);
        self::assertSame(['SMP/SLTP', 'SMA/SLTA', 'D-I', 'D-II', 'D-III', 'D-IV', 'S-1', 'S-2', 'S-3'], UpkpLevel::orderBy('urutan')->pluck('nama')->all());
        self::assertTrue(User::whereNotNull('nip')->get()->every(fn (User $user) => str_starts_with((string) $user->name, 'Peserta Fiktif') && str_starts_with($user->nip, '990000')));
        self::assertEqualsCanonicalizing(array_column(ApplicationStatus::cases(), 'value'), Registration::pluck('status')->map(fn ($status) => $status->value)->all());
        self::assertTrue(User::whereNotNull('username')->firstOrFail()->wajib_ganti_password);
        $institution = Institution::where('nama', 'Pemerintah Kabupaten Sorong')->firstOrFail();
        self::assertSame(90, WorkUnit::whereBelongsTo($institution)->count());
        self::assertSame(17, RankGrade::count());
        self::assertSame(9, Echelon::count());
        self::assertSame(9, EducationLevel::count());
    }
}
