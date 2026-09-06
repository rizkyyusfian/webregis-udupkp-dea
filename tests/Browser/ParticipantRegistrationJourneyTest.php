<?php

namespace Tests\Browser;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class ParticipantRegistrationJourneyTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_participant_registers_completes_profile_and_creates_ud_i_draft(): void
    {
        $this->seed();
        $this->browse(function (Browser $browser): void {
            $browser->visit('/daftar')->type('nip', '990000000000009999')->type('password', 'DemoBaru!123')->type('password_confirmation', 'DemoBaru!123')->check('privacy_consent')->press('Buat akun peserta')->waitForLocation('/peserta')->assertPathIs('/peserta');
            $browser->clickLink('Lengkapi profil')->waitForLocation('/peserta/profil')->assertSee('Profil dan data kepegawaian');
            $browser->type('full_name', 'Peserta Fiktif Browser')->type('title', 'S.E.')->type('birth_place', 'Tempat Fiktif')->type('last_education', 'S-1');
            $browser->type('rank', 'Penata Muda')->type('grade', 'III/a')->type('rank_decree_number', 'SK-FIKTIF-BROWSER')->type('rank_decree_signatory', 'Pejabat Fiktif')->type('position', 'Analis Fiktif');
            $browser->script("document.querySelector('#institution_id').value='1'; document.querySelector('#work_unit_id').value='1'; document.querySelector('#holds_position_0').checked=true; document.querySelector('#is_newly_transferred_0').checked=true; document.querySelector('#birth_date').value='1990-01-01'; document.querySelector('#rank_decree_date').value='2020-01-01'; document.querySelector('#rank_tmt').value='2020-02-01';");
            $browser->type('whatsapp', '080000009999')->press('Simpan profil')->waitForLocation('/peserta/profil')->assertInputValue('full_name', 'Peserta Fiktif Browser');
            $browser->clickLink('Kembali ke dasbor')->waitForLocation('/peserta')->clickLink('Mulai registrasi')->waitForLocation('/peserta/registrasi');
            $browser->script("document.querySelector('#registration-category').value='1';");
            $browser->press('Simpan draf')->waitForLocation('/peserta/registrasi')->assertSourceHas('Draf tersimpan');
        });
    }
}
