<?php

namespace Tests\Feature\Public;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class HomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_uses_official_application_identity(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('public-hero', false)
            ->assertSee('kantor-bkdd-kabupaten-sorong.jpeg', false)
            ->assertSee('Registrasi')
            ->assertSee('Informasi')
            ->assertSee('Registrasi UD-UPKP')
            ->assertSee('BKDD Kabupaten Sorong')
            ->assertSee('Ujian Dinas')
            ->assertSee('Ujian Penyesuaian Kenaikan Pangkat');
    }

    public function test_supplied_building_photo_is_available_as_a_local_asset(): void
    {
        $this->assertFileExists(public_path('images/kantor-bkdd-kabupaten-sorong.jpeg'));
    }

    public function test_public_navigation_targets_home_page_sections(): void
    {
        $response = $this->get(route('home'));

        foreach (['informasi', 'persyaratan', 'unduh-dokumen', 'dasar-hukum'] as $fragment) {
            $response->assertSee('href="'.route('home').'#'.$fragment.'"', false);
        }

        $response
            ->assertDontSee('href="'.route('home').'#periode"', false)
            ->assertDontSee('href="'.route('home').'#kontak"', false);
    }

    public function test_header_shows_guest_actions_and_only_participant_dashboard(): void
    {
        $this->get(route('home'))
            ->assertSee('href="'.route('participant.login').'"', false)
            ->assertSee('href="'.route('participant.register').'"', false);

        $participant = User::factory()->participant()->create();
        $this->actingAs($participant)->get(route('home'))
            ->assertSee('href="'.route('participant.dashboard').'"', false)
            ->assertSee('Dashboard')
            ->assertDontSee('href="'.route('participant.register').'"', false);

        $admin = User::factory()->admin()->create();
        $response = $this->actingAs($admin)->get(route('home'))->assertOk();
        $header = explode('<main id="main-content"', $response->getContent())[0];
        self::assertStringNotContainsString('href="'.route('admin.dashboard').'"', $header);
        self::assertStringNotContainsString('Dashboard', $header);
        self::assertStringNotContainsString('href="'.route('participant.login').'"', $header);

    }

    public function test_focus_indicator_uses_contrasting_inner_and_outer_rings(): void
    {
        $stylesheet = file_get_contents(resource_path('css/app.css'));

        $this->assertIsString($stylesheet);
        $this->assertStringContainsString('outline: 3px solid var(--institutional-navy)', $stylesheet);
        $this->assertStringContainsString('box-shadow: 0 0 0 3px var(--surface)', $stylesheet);
        $this->assertStringContainsString('@media (prefers-reduced-motion: reduce)', $stylesheet);
    }
}
