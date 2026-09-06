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
        self::assertSame('Registrasi UD-UPKP BKDD Kabupaten Sorong', $manifest['name']);
        self::assertSame('standalone', $manifest['display']);
        self::assertSame([192, 192], getimagesize(public_path('icons/icon-192.png'))[0] ? array_slice(getimagesize(public_path('icons/icon-192.png')), 0, 2) : []);
        self::assertSame([512, 512], array_slice(getimagesize(public_path('icons/icon-512.png')), 0, 2));
        self::assertStringContainsString('sedang luring', file_get_contents(public_path('offline.html')));
    }

    public function test_service_worker_contains_no_sensitive_route_patterns_or_background_sync(): void
    {
        $script = file_get_contents(public_path('sw.js'));
        foreach (['/participant', '/admin', '/documents', '/login', 'sync'] as $forbidden) {
            self::assertStringNotContainsString($forbidden, $script);
        }
        self::assertStringContainsString("url.pathname === '/'", $script);
        self::assertStringContainsString("url.pathname.startsWith('/build/')", $script);
    }

    public function test_authenticated_responses_are_private_no_store(): void
    {
        $this->withoutMiddleware(ExpireIdleSession::class);
        $participant = User::factory()->participant()->create();
        $response = $this->actingAs($participant)->get(route('participant.dashboard'));
        $response->assertOk()->assertHeader('cache-control', 'no-store, private');
    }

    public function test_public_layout_has_manifest_skip_link_landmark_and_labels(): void
    {
        $response = $this->get(route('home'))->assertOk();
        $response->assertSee('rel="manifest"', false)->assertSee('class="skip-link', false)->assertSee('<main id="main-content"', false)->assertSee('aria-label="Navigasi utama"', false);
    }
}
