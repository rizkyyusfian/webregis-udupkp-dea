<?php

namespace Tests\Unit\Domain;

use App\Domain\Applications\Enums\ApplicationStatus;
use App\Domain\Reports\Services\ApplicationReportQuery;
use App\Models\ExamCategory;
use App\Models\Institution;
use App\Models\ParticipantProfile;
use App\Models\Registration;
use App\Models\RegistrationPeriod;
use App\Models\UpkpLevel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ApplicationReportQueryTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_filter_and_combined_filters_return_exact_applications(): void
    {
        $periodOne = RegistrationPeriod::factory()->create(['name' => 'Periode Satu']);
        $periodTwo = RegistrationPeriod::factory()->create(['name' => 'Periode Dua']);
        $ud = ExamCategory::factory()->create(['code' => 'ud-i']);
        $upkp = ExamCategory::factory()->create(['code' => 'upkp']);
        $s1 = UpkpLevel::factory()->create(['code' => 's1', 'name' => 'S-1']);
        $s2 = UpkpLevel::factory()->create(['code' => 's2', 'name' => 'S-2']);
        $sorong = Institution::factory()->create(['name' => 'BKPSDM Kabupaten Sorong']);
        $outside = Institution::factory()->create(['name' => 'Instansi Pembanding']);
        $first = $this->registration($periodOne, $upkp, $s1, $sorong, ApplicationStatus::Verified, '2026-09-01 01:00:00');
        $second = $this->registration($periodOne, $upkp, $s2, $outside, ApplicationStatus::Submitted, '2026-09-03 01:00:00');
        $third = $this->registration($periodTwo, $ud, null, $sorong, ApplicationStatus::Verified, '2026-09-05 01:00:00');
        $service = app(ApplicationReportQuery::class);

        self::assertSame([$first->id, $second->id], $service->fromFilters(['period_id' => $periodOne->id])->pluck('id')->sort()->values()->all());
        self::assertSame([$first->id, $second->id], $service->fromFilters(['category_id' => $upkp->id])->pluck('id')->sort()->values()->all());
        self::assertSame([$first->id], $service->fromFilters(['upkp_level_id' => $s1->id])->pluck('id')->all());
        self::assertSame([$first->id, $third->id], $service->fromFilters(['status' => ApplicationStatus::Verified->value])->pluck('id')->sort()->values()->all());
        self::assertSame([$first->id, $third->id], $service->fromFilters(['institution' => 'Kabupaten Sorong'])->pluck('id')->sort()->values()->all());
        self::assertSame([$second->id, $third->id], $service->fromFilters(['submitted_from' => '2026-09-03'])->pluck('id')->sort()->values()->all());
        self::assertSame([$first->id, $second->id], $service->fromFilters(['submitted_to' => '2026-09-03'])->pluck('id')->sort()->values()->all());
        self::assertSame([$first->id], $service->fromFilters([
            'period_id' => $periodOne->id,
            'category_id' => $upkp->id,
            'upkp_level_id' => $s1->id,
            'status' => ApplicationStatus::Verified->value,
            'institution' => 'Sorong',
            'submitted_from' => '2026-09-01',
            'submitted_to' => '2026-09-01',
        ])->pluck('id')->all());
    }

    public function test_summary_counts_use_the_filtered_result(): void
    {
        $period = RegistrationPeriod::factory()->create();
        $category = ExamCategory::factory()->create(['code' => 'upkp', 'name' => 'UPKP']);
        $level = UpkpLevel::factory()->create(['code' => 's1', 'name' => 'S-1']);
        $institution = Institution::factory()->create(['name' => 'BKPSDM Kabupaten Sorong']);
        $this->registration($period, $category, $level, $institution, ApplicationStatus::Verified, '2026-09-01 01:00:00');
        $this->registration($period, $category, $level, $institution, ApplicationStatus::Submitted, '2026-09-02 01:00:00');
        $service = app(ApplicationReportQuery::class);
        $rows = $service->fromFilters(['status' => ApplicationStatus::Verified->value])->get();
        $summary = $service->summarize($rows);

        self::assertSame(1, $summary['total']);
        self::assertSame(1, $summary['categories']['UPKP']);
        self::assertSame(1, $summary['levels']['S-1']);
        self::assertSame(1, $summary['institutions']['BKPSDM Kabupaten Sorong']);
        self::assertSame(1, $summary['statuses']['Terverifikasi']);
    }

    private function registration(
        RegistrationPeriod $period,
        ExamCategory $category,
        ?UpkpLevel $level,
        Institution $institution,
        ApplicationStatus $status,
        string $submittedAt,
    ): Registration {
        $participant = User::factory()->participant()->create();
        ParticipantProfile::factory()->for($participant, 'user')->create(['institution_id' => $institution->id]);

        return Registration::factory()->for($participant, 'participant')->create([
            'period_id' => $period->id,
            'category_id' => $category->id,
            'upkp_level_id' => $level?->id,
            'status' => $status,
            'code' => fake()->unique()->bothify('REG-2026-####'),
            'code_sequence' => fake()->unique()->numberBetween(1, 9999),
            'submitted_at' => $submittedAt,
        ]);
    }
}
