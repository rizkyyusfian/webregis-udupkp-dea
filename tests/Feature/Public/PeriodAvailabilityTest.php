<?php

namespace Tests\Feature\Public;

use App\Models\RegistrationPeriod;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PeriodAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_uses_the_fixed_public_period_without_database_dependency(): void
    {
        RegistrationPeriod::factory()->create([
            'nama' => 'Periode database yang tidak ditampilkan',
            'dibuka_pada' => now()->addYear(),
            'ditutup_pada' => now()->addYear()->addDay(),
            'aktif' => true,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Periode: 5 Mei–18 Agustus 2026')
            ->assertDontSee('Periode database yang tidak ditampilkan')
            ->assertDontSee('Periode registrasi');
    }
}
