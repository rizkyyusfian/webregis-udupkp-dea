<?php

namespace Tests\Browser;

use App\Models\RegistrationPeriod;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class PublicHomepageTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_homepage_is_readable_and_complete_on_desktop_and_mobile(): void
    {
        RegistrationPeriod::factory()->create([
            'opens_at' => now()->subDay(),
            'closes_at' => now()->addDay(),
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser): void {
            $browser->visit('/');
            $this->participantViewport($browser, 1440, 1000);
            $browser->assertSee('Informasi UD & UPKP 2026')
                ->assertSee('Unduh Dokumen Kelengkapan')
                ->assertSee('Dasar Hukum')
                ->assertScript('document.documentElement.scrollWidth <= document.documentElement.clientWidth')
                ->screenshot('public-homepage-desktop');
            $browser->script("document.querySelector('#kontak').scrollIntoView()");
            $browser->assertSee('Badan Kepegawaian, Pendidikan dan Pelatihan Daerah Kabupaten Sorong')
                ->assertPresent('iframe[title="Lokasi BKDD Kabupaten Sorong"]')
                ->screenshot('public-homepage-footer-desktop');

            $this->participantViewport($browser, 390, 844);
            $browser->visit('/')
                ->assertScript('document.documentElement.scrollWidth <= document.documentElement.clientWidth')
                ->screenshot('public-homepage-mobile')
                ->click('.navbar-toggler')
                ->waitForText('Masuk')
                ->assertSee('Masuk')
                ->assertSee('Daftar')
                ->screenshot('public-navigation-mobile')
                ->click('.navbar-toggler')
                ->waitUntil("!document.querySelector('#publicNavigation').classList.contains('show')");
            $browser->script('window.scrollTo(0, document.body.scrollHeight)');
            $browser->assertScript('document.documentElement.scrollWidth <= document.documentElement.clientWidth')
                ->screenshot('public-homepage-footer-mobile');
        });
    }
}
