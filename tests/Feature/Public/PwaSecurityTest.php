<?php

namespace Tests\Feature\Public;

use App\Http\Middleware\ExpireIdleSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class PwaSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_manifest_icons_and_offline_fallback_are_valid(): void
    {
        $manifest = json_decode(file_get_contents(public_path('manifest.webmanifest')), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame('Registrasi UD-UPKP — BKDD Kabupaten Sorong', $manifest['name']);
        self::assertSame('standalone', $manifest['display']);
        self::assertSame('UD-UPKP BKDD', $manifest['short_name']);
        foreach ($manifest['icons'] as $icon) {
            [$width, $height] = getimagesize(public_path(ltrim($icon['src'], '/')));
            self::assertSame("{$width}x{$height}", $icon['sizes']);
        }
        self::assertSame('maskable', $manifest['icons'][2]['purpose']);
        self::assertSame([180, 180], array_slice(getimagesize(public_path('icons/apple-touch-icon.png')), 0, 2));
        self::assertStringContainsString('sedang luring', file_get_contents(public_path('offline.html')));
    }

    public function test_service_worker_contains_no_sensitive_route_patterns_or_background_sync(): void
    {
        $script = file_get_contents(public_path('sw.js'));
        foreach (['/participant', '/admin', '/documents', '/login', "addEventListener('sync'"] as $forbidden) {
            self::assertStringNotContainsString($forbidden, $script);
        }
        self::assertStringNotContainsString("cache.put('/'", $script);
        self::assertStringContainsString("url.pathname.startsWith('/build/assets/')", $script);
    }

    public function test_authenticated_responses_are_private_no_store(): void
    {
        $this->withoutMiddleware(ExpireIdleSession::class);
        $participant = User::factory()->participant()->create();
        $response = $this->actingAs($participant)->get(route('participant.dashboard'));
        $response->assertOk()->assertHeader('cache-control', 'no-store, private');
    }

    public function test_offline_snapshots_remain_public_even_with_authenticated_session(): void
    {
        $participant = User::factory()->participant()->create();
        foreach (['beranda', 'privasi'] as $page) {
            $this->actingAs($participant)->withSession(['status' => 'PRIVATE_SESSION_MESSAGE'])
                ->get('/pwa/'.$page)->assertOk()->assertHeader('X-PWA-Public', '1')
                ->assertSee('salinan offline')->assertSee('href="'.route('participant.login').'"', false)
                ->assertDontSee('PRIVATE_SESSION_MESSAGE')->assertDontSee('>Dashboard<', false)
                ->assertDontSee('<iframe', false);
        }
        $this->get('/pwa/unknown')->assertNotFound();
    }

    public function test_public_layout_has_manifest_skip_link_landmark_and_labels(): void
    {
        $response = $this->get(route('home'))->assertOk();
        $response->assertSee('content="UD-UPKP BKDD"', false)->assertSee('/icons/apple-touch-icon.png', false)->assertSee('rel="manifest"', false)->assertSee('class="skip-link', false)->assertSee('<main id="main-content"', false)->assertSee('aria-label="Navigasi utama"', false);
    }
}
