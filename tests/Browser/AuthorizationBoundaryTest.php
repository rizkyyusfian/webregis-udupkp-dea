<?php

namespace Tests\Browser;

use App\Models\Registration;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class AuthorizationBoundaryTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_participant_cannot_open_another_participants_application(): void
    {
        $this->seed();
        $other = Registration::whereHas('participant', fn ($q) => $q->where('nip', '990000000000000002'))->firstOrFail();
        $this->browse(function (Browser $browser) use ($other): void {
            $browser->visit('/masuk')->type('nip', '990000000000000001')->type('password', (string) env('DEMO_PARTICIPANT_PASSWORD', 'DemoPeserta!123'))->press('Masuk ke dasbor peserta')->visit('/peserta/registrasi/'.$other->id)->assertSee('403');
        });
    }
}
