<?php

namespace Tests\Browser;

use App\Domain\Applications\Enums\ApplicationStatus;
use App\Models\ExamCategory;
use App\Models\ParticipantProfile;
use App\Models\Registration;
use App\Models\RegistrationPeriod;
use App\Models\User;
use Facebook\WebDriver\WebDriverKeys;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class ParticipantWorkflowDesignTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_latest_draft_is_saved_before_submission_and_mobile_flow_is_usable(): void
    {
        $user = User::factory()->create(['nip' => '990000000000009998', 'name' => 'Peserta Fiktif Desain']);
        ParticipantProfile::factory()->for($user)->create(['full_name' => 'Peserta Fiktif Desain']);
        $period = RegistrationPeriod::factory()->create(['is_active' => true]);
        $category = ExamCategory::factory()->create(['code' => 'ud-i', 'name' => 'Ujian Dinas Tingkat I']);
        $registration = Registration::factory()->create(['participant_id' => $user->id, 'period_id' => $period->id, 'category_id' => $category->id]);

        $this->browse(function (Browser $browser) use ($registration): void {
            $browser->visit('/masuk')->type('nip', '990000000000009998')->type('password', 'password')->press('Masuk ke dasbor peserta')->waitForLocation('/peserta');
            $browser->driver->getKeyboard()->pressKey(WebDriverKeys::TAB);
            $browser->assertScript("document.activeElement.classList.contains('skip-link')");
            $browser->keys('.skip-link', '{enter}')->assertScript('document.activeElement.id', 'main-content');
            $browser->assertSee('Lanjutkan draf')->assertDontSee('Mulai registrasi')->screenshot('participant-dashboard-desktop');
            $browser->visit('/peserta/profil')->waitForText('Profil dan data kepegawaian');
            $this->participantViewport($browser, 390, 844);
            $browser->assertScript('document.documentElement.scrollWidth <= window.innerWidth')->screenshot('participant-profile-mobile');
            $this->participantViewport($browser, 1440, 1000);
            $browser->screenshot('participant-profile-desktop');
            $browser->visit('/peserta')->waitForText('Lanjutkan draf');
            $browser->clickLink('Lanjutkan draf')->waitForLocation('/peserta/registrasi');
            $browser->assertScript("Boolean(document.querySelector('#registration-documents').compareDocumentPosition(document.querySelector('#registration-review')) & Node.DOCUMENT_POSITION_FOLLOWING)");
            $browser->assertScript("document.querySelector('[data-submit-registration]').form.id", 'registration-draft-form');
            foreach ([320, 390, 768, 1440] as $width) {
                $this->participantViewport($browser, $width);
                $browser->assertScript('document.documentElement.scrollWidth <= window.innerWidth');
            }
            $this->participantViewport($browser, 390, 844);
            $browser->keys('.navbar-toggler', '{enter}')->waitFor('#participantNavigation.show')->assertAttribute('.navbar-toggler', 'aria-expanded', 'true');
            $browser->keys('.navbar-toggler', '{enter}')->waitUntilMissing('#participantNavigation.show');
            $browser->screenshot('participant-registration-mobile');
            $this->participantViewport($browser, 1440, 1000);
            $browser->screenshot('participant-registration-desktop');
            // Incomplete background edits must not move focus or show native validation.
            $browser->script("window.validationReports = 0; window.originalValidity = HTMLFormElement.prototype.reportValidity; HTMLFormElement.prototype.reportValidity = function(){ window.validationReports++; return window.originalValidity.call(this); }; const category = document.querySelector('#registration-category'); window.originalCategory = category.value; category.value = ''; category.dispatchEvent(new Event('input', {bubbles:true})); document.querySelector('[name=\"category_data[paper_title]\"]').focus();");
            $browser->waitForText('Lengkapi pilihan wajib')->assertScript('window.validationReports', 0);
            $browser->assertScript("document.activeElement.name", 'category_data[paper_title]');
            $browser->script("document.querySelector('#registration-category').value = window.originalCategory; HTMLFormElement.prototype.reportValidity = window.originalValidity;");
            // A rejected save must not trigger final submission.
            $browser->script("window.originalFetch = window.fetch; window.fetch = async () => new Response(JSON.stringify({errors:{category_id:['Penyimpanan tidak tersedia']}}), {status:422, headers:{'Content-Type':'application/json'}});");
            $browser->check('declaration_accepted')->press('Kirim pengajuan')->waitForText('Draf belum tersimpan')->assertPathIs('/peserta/registrasi');
            $browser->script('window.fetch = window.originalFetch;');
            $browser->type('category_data[paper_title]', 'Judul terakhir sebelum kirim');
            $browser->press('Kirim pengajuan')->waitForLocation('/peserta/registrasi/'.$registration->id)->assertSee('Diajukan')->screenshot('participant-status-desktop');
        });
        $registration->refresh();
        $this->assertSame(ApplicationStatus::Submitted, $registration->status);
        $this->assertSame('Judul terakhir sebelum kirim', $registration->draft_data['paper_title']);
        $this->assertSame('Judul terakhir sebelum kirim', $registration->submissions()->firstOrFail()->application_snapshot['category_data']['paper_title']);
    }
}
