<?php

namespace Tests\Browser;

use App\Models\EducationLevel;
use App\Models\ExamCategory;
use App\Models\RankGrade;
use App\Models\WorkUnit;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class ParticipantRegistrationJourneyTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_participant_registers_completes_data_and_passes_ud_i_eligibility(): void
    {
        $this->seed();
        $educationLevelId = EducationLevel::query()->where('code', 'slta')->value('id');
        $rankGradeId = RankGrade::query()->where('grade', 'II/d')->value('id');
        $workUnitId = WorkUnit::query()->orderBy('id')->value('id');
        $categoryId = ExamCategory::query()->where('code', 'ud-i')->value('id');

        $this->browse(function (Browser $browser) use ($educationLevelId, $rankGradeId, $workUnitId, $categoryId): void {
            $browser->visit('/daftar')
                ->type('nip', '990000000000009999')
                ->type('password', 'DemoBaru!123')
                ->type('password_confirmation', 'DemoBaru!123')
                ->check('privacy_consent')
                ->press('Buat akun peserta')
                ->waitForLocation('/peserta')
                ->clickLink('Lengkapi profil')
                ->waitForLocation('/peserta/registrasi')
                ->assertSee('Registrasi UD-UPKP')
                ->select('category_id', (string) $categoryId)
                ->waitFor('#eligibility-modal.show')
                ->pause(500);
            $browser->with('#eligibility-modal', fn (Browser $modal) => $modal->press('Saya mengerti'));
            $browser->waitUntilMissing('#eligibility-modal.show')->waitUntilMissing('.modal-backdrop');

            $browser->type('full_name', 'Peserta Fiktif Browser')
                ->type('title', 'S.E.')
                ->type('birth_place', 'Tempat Fiktif')
                ->type('rank_decree_number', 'SK-FIKTIF-BROWSER')
                ->type('rank_decree_signatory', 'Pejabat Fiktif')
                ->type('position', 'Analis Fiktif')
                ->type('whatsapp', '080000009999');
            $browser->script("['education_level_id', 'rank_grade_id', 'work_unit_id'].forEach((id) => { const select = document.getElementById(id); select.value = id === 'education_level_id' ? '{$educationLevelId}' : (id === 'rank_grade_id' ? '{$rankGradeId}' : '{$workUnitId}'); select.dispatchEvent(new Event('change', { bubbles: true })); }); document.querySelector('#holds_position_0').click(); document.querySelector('#is_newly_transferred_0').click(); document.querySelector('#birth_date').value='1990-01-01'; document.querySelector('#rank_decree_date').value='2020-01-01'; document.querySelector('#rank_tmt').value='2020-02-01';");

            $browser->press('Periksa kelayakan')
                ->waitForText('Anda memenuhi syarat')
                ->assertSee('Unggah dokumen')
                ->assertSee('Pas foto terbaru')
                ->assertDontSee('Simpan draf')
                ->assertInputValue('full_name', 'Peserta Fiktif Browser');
        });
    }
}
