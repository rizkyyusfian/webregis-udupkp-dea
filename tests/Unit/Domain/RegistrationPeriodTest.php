<?php

namespace Tests\Unit\Domain;

use App\Models\RegistrationPeriod;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class RegistrationPeriodTest extends TestCase
{
    use RefreshDatabase;

    public function test_period_is_open_only_inside_its_inclusive_window_when_active(): void
    {
        $period = RegistrationPeriod::factory()->create([
            'opens_at' => '2026-10-01 08:00:00',
            'closes_at' => '2026-10-31 23:59:00',
            'is_active' => true,
        ]);

        self::assertTrue($period->isOpenAt(CarbonImmutable::parse('2026-10-01 08:00:00')));
        self::assertTrue($period->isOpenAt(CarbonImmutable::parse('2026-10-31 23:59:00')));
        self::assertFalse($period->isOpenAt(CarbonImmutable::parse('2026-11-01 00:00:00')));

        $period->update(['is_active' => false]);

        self::assertFalse($period->fresh()->isOpenAt(CarbonImmutable::parse('2026-10-15 10:00:00')));
    }

    public function test_active_slot_is_derived_from_active_state(): void
    {
        $period = RegistrationPeriod::factory()->create(['is_active' => true]);

        self::assertSame('registration', $period->active_slot);

        $period->update(['is_active' => false]);

        self::assertNull($period->fresh()->active_slot);
    }

    public function test_database_constraint_rejects_a_second_active_period(): void
    {
        RegistrationPeriod::factory()->create(['is_active' => true]);

        $this->expectException(QueryException::class);

        RegistrationPeriod::factory()->create(['is_active' => true]);
    }
}
