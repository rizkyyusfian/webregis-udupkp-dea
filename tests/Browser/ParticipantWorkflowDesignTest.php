<?php

namespace Tests\Browser;

use App\Models\Echelon;
use App\Models\EducationLevel;
use App\Models\ExamCategory;
use App\Models\Institution;
use App\Models\ParticipantProfile;
use App\Models\RankGrade;
use App\Models\User;
use App\Models\WorkUnit;
use Facebook\WebDriver\WebDriverKeys;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class ParticipantWorkflowDesignTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_unified_registration_is_responsive_and_preserves_ud_ii_paper_title(): void
    {
        $this->seed();
        $user = User::factory()->participant()->create(['nip' => '990000000000009998', 'name' => 'Peserta Fiktif Desain']);
        $institution = Institution::where('name', 'Pemerintah Kabupaten Sorong')->firstOrFail();
        $workUnit = WorkUnit::whereBelongsTo($institution)->firstOrFail();
        $education = EducationLevel::where('code', 's-1')->firstOrFail();
        $rank = RankGrade::where('grade', 'III/d')->firstOrFail();
        $echelon = Echelon::where('code', 'IV.a')->firstOrFail();
        ParticipantProfile::factory()->for($user)->create([
            'full_name' => 'Peserta Fiktif Desain',
            'last_education' => $education->name,
            'education_level_id' => $education->id,
            'rank' => $rank->name,
            'grade' => $rank->grade,
            'rank_grade_id' => $rank->id,
            'rank_tmt' => '2020-01-01',
            'holds_position' => true,
            'echelon' => $echelon->code,
            'echelon_id' => $echelon->id,
            'institution_id' => $institution->id,
            'work_unit_id' => $workUnit->id,
        ]);
        $udTwoCategory = ExamCategory::where('code', 'ud-ii')->firstOrFail();

        $this->browse(function (Browser $browser) use ($udTwoCategory): void {
            $browser->visit('/')->assertSee('Layanan resmi BKDD Kabupaten Sorong')->assertSourceHas('kantor-bkdd-kabupaten-sorong.jpeg');
            $this->participantViewport($browser, 390, 844);
            $browser->assertScript('document.documentElement.scrollWidth <= window.innerWidth');
            $this->participantViewport($browser, 1440, 1000);
            $browser->visit('/masuk')->type('nip', '990000000000009998')->type('password', 'password')->press('Masuk ke dasbor peserta')->waitForLocation('/peserta');
            $browser->driver->getKeyboard()->pressKey(WebDriverKeys::TAB);
            $browser->assertScript("document.activeElement.classList.contains('skip-link')");
            $browser->keys('.skip-link', '{enter}')->assertScript('document.activeElement.id', 'main-content');
            $browser->assertSee('Mulai registrasi')->clickLink('Mulai registrasi')->waitForLocation('/peserta/registrasi');
            $browser->assertSee('1. Pilih jenis ujian')->assertSee('2. Data peserta')->assertDontSee('Simpan draf');
            $browser->select('category_id', (string) $udTwoCategory->id)->waitFor('#eligibility-modal.show')->pause(500);
            $browser->with('#eligibility-modal', fn (Browser $modal) => $modal->press('Saya mengerti'));
            $browser->waitUntilMissing('#eligibility-modal.show')->waitUntilMissing('.modal-backdrop')
                ->assertScript("document.querySelector('[data-paper-title]').hidden", false)
                ->type('category_data[paper_title]', 'Judul terakhir sebelum pemeriksaan')
                ->press('Periksa kelayakan')
                ->waitForText('Anda memenuhi syarat')
                ->assertInputValue('category_data[paper_title]', 'Judul terakhir sebelum pemeriksaan')
                ->assertSee('4. Unggah dokumen');

            foreach ([320, 390, 768, 1440] as $width) {
                $this->participantViewport($browser, $width);
                $browser->assertScript('document.documentElement.scrollWidth <= window.innerWidth');
            }
            $this->participantViewport($browser, 390, 844);
            $browser->keys('.navbar-toggler', '{enter}')->waitFor('#participantNavigation.show')->assertAttribute('.navbar-toggler', 'aria-expanded', 'true');
            $browser->keys('.navbar-toggler', '{enter}')->waitUntilMissing('#participantNavigation.show');
            $browser->screenshot('participant-registration-unified-mobile');
            $this->participantViewport($browser, 1440, 1000);
            $browser->screenshot('participant-registration-unified-desktop');
        });

        $registration = $user->registrations()->firstOrFail();
        $this->assertSame('Judul terakhir sebelum pemeriksaan', $registration->draft_data['paper_title']);
        $this->assertTrue((bool) data_get($registration->eligibility_result, 'eligible'));
    }
}
