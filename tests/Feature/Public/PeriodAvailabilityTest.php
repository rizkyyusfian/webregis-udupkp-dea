<?php

namespace Tests\Feature\Public;

use App\Models\RegistrationPeriod;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PeriodAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_period_tracks_canonical_open_boundaries(): void
    {
        $this->travelTo(now()->startOfMinute());
        $period = RegistrationPeriod::factory()->create(['opens_at' => now()->addDay(), 'closes_at' => now()->addDays(2), 'is_active' => true]);
        $this->get('/')->assertSee('Pendaftaran belum dibuka')->assertDontSee('Mulai registrasi');
        $this->travelTo($period->opens_at);
        $this->get('/')->assertSee('Pendaftaran dibuka')->assertSee('Mulai registrasi')->assertDontSee('Belum ada periode yang diumumkan');
        $this->travelTo($period->closes_at);
        $this->get('/')->assertSee('Pendaftaran dibuka');
        $this->travelTo($period->closes_at->copy()->addSecond());
        $this->get('/')->assertSee('Pendaftaran ditutup')->assertDontSee('Mulai registrasi');
        $period->update(['is_active' => false]);
        $this->get('/')->assertSee('Belum ada periode yang diumumkan');
    }
}
