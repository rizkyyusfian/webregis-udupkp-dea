<?php

namespace Tests\Feature\Public;

use App\Models\PublicContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class HomeContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_active_public_content_is_rendered_and_escaped(): void
    {
        PublicContent::create(['key' => 'announcement', 'title' => 'Pengumuman Aktif', 'body' => '<script>alert(1)</script>', 'is_active' => true]);
        PublicContent::create(['key' => 'announcement', 'title' => 'Pengumuman Nonaktif', 'is_active' => false]);
        PublicContent::create(['key' => 'legal_basis', 'title' => 'Dasar Hukum Resmi', 'is_active' => true]);

        $this->get(route('home'))->assertOk()->assertSee('Pengumuman Aktif')->assertDontSee('Pengumuman Nonaktif')
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)->assertSee('Dasar Hukum Resmi')
            ->assertDontSee('Simulasi CAT')->assertDontSee('Materi belajar');
    }
}
