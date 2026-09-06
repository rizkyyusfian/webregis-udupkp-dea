<?php

namespace Tests\Browser;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class AdministratorInterfaceTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_mobile_navigation_and_account_validation_recovery(): void
    {
        $admin = User::factory()->admin()->create(['username' => 'interface_admin']);
        $participant = User::factory()->participant()->create(['name' => 'Peserta uji antarmuka']);
        $other = User::factory()->participant()->create();
        $this->browse(function (Browser $browser) use ($participant, $other): void {
            $browser->visit('/administrator/masuk')->type('username', 'interface_admin')->type('password', 'password')->press('Masuk sebagai administrator')->waitForLocation('/administrator');
            $this->participantViewport($browser, 390);
            $browser->keys('.navbar-toggler', '{enter}')->waitFor('#adminNavigation.show');
            $browser->click('#adminNavigation a[href$="akun-peserta"]')->waitForLocation('/administrator/akun-peserta');
            $browser->assertScript('document.documentElement.scrollWidth <= document.documentElement.clientWidth');
            $browser->click('tr:has(#nip-'.$participant->id.') summary');
            $browser->type('#nip-'.$participant->id, $other->nip)->type('#reason-'.$participant->id, 'Periksa dokumen asli');
            $browser->click('form:has(#nip-'.$participant->id.') button')->waitForText('Perubahan akun belum disimpan.')->assertSee('NIP sudah digunakan')->assertDontSee('validation.unique');
            $browser->assertScript("document.querySelector('#nip-{$participant->id}').closest('details').open");
            $browser->assertInputValue('#reason-'.$participant->id, 'Periksa dokumen asli');
            $browser->assertScript("document.activeElement.getAttribute('role')", 'alert');
            $browser->click('.alert a')->assertScript("document.activeElement.id", 'nip-'.$participant->id);
            $browser->screenshot('admin-account-error-mobile');
            $browser->visit('/administrator');
            $browser->driver->executeCustomCommand('/session/:sessionId/goog/cdp/execute', 'POST', ['cmd' => 'Emulation.setEmulatedMedia', 'params' => ['features' => [['name' => 'prefers-reduced-motion', 'value' => 'reduce']]]]);
            $browser->assertScript("matchMedia('(prefers-reduced-motion: reduce)').matches");
            $browser->script("document.documentElement.style.fontSize='200%'");
            $browser->assertScript('document.documentElement.scrollWidth <= document.documentElement.clientWidth')->screenshot('admin-text-scale-200');
        });
    }
}
