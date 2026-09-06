<?php

namespace Tests\Unit\Domain;

use App\Domain\Applications\Services\ApplicationCodeGenerator;
use App\Models\ExamCategory;
use App\Models\Registration;
use App\Models\RegistrationPeriod;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ApplicationCodeGeneratorTest extends TestCase
{
    use RefreshDatabase;

    public function test_codes_increment_per_period_and_category(): void
    {
        $period = RegistrationPeriod::factory()->create(['opens_at' => '2026-01-01', 'closes_at' => '2026-12-31']);
        $udOne = ExamCategory::factory()->create(['code' => 'ud-i']);

        self::assertSame('UD1-2026-0001', app(ApplicationCodeGenerator::class)->next($period, $udOne));
        Registration::factory()->create([
            'period_id' => $period->id,
            'category_id' => $udOne->id,
            'code_sequence' => 1,
            'code' => 'UD1-2026-0001',
        ]);
        self::assertSame('UD1-2026-0002', app(ApplicationCodeGenerator::class)->next($period, $udOne));
    }

    public function test_each_category_and_period_has_an_independent_sequence(): void
    {
        $period = RegistrationPeriod::factory()->create(['opens_at' => '2027-01-01', 'closes_at' => '2027-12-31']);
        $udTwo = ExamCategory::factory()->create(['code' => 'ud-ii']);
        $upkp = ExamCategory::factory()->create(['code' => 'upkp']);

        self::assertSame('UD2-2027-0001', app(ApplicationCodeGenerator::class)->next($period, $udTwo));
        self::assertSame('UPKP-2027-0001', app(ApplicationCodeGenerator::class)->next($period, $upkp));
    }
}
