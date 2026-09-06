<?php

namespace Tests\Feature\Public;

use Tests\TestCase;

final class HomePageTest extends TestCase
{
    public function test_home_page_uses_official_application_identity(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Registrasi UD-UPKP')
            ->assertSee('BKDD Kabupaten Sorong')
            ->assertSee('Ujian Dinas')
            ->assertSee('Ujian Penyesuaian Kenaikan Pangkat');
    }

    public function test_public_navigation_targets_home_page_sections(): void
    {
        $response = $this->get(route('home'));

        foreach (['layanan', 'persyaratan', 'periode', 'dasar-hukum', 'kontak'] as $fragment) {
            $response->assertSee('href="'.route('home').'#'.$fragment.'"', false);
        }
    }

    public function test_focus_indicator_uses_contrasting_inner_and_outer_rings(): void
    {
        $stylesheet = file_get_contents(resource_path('css/app.scss'));

        $this->assertIsString($stylesheet);
        $this->assertStringContainsString('outline: 3px solid var(--institutional-navy)', $stylesheet);
        $this->assertStringContainsString('box-shadow: 0 0 0 3px var(--surface)', $stylesheet);
        $this->assertStringContainsString('@media (prefers-reduced-motion: reduce)', $stylesheet);
    }
}
