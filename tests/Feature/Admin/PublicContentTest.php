<?php

namespace Tests\Feature\Admin;

use App\Http\Middleware\ExpireIdleSession;
use App\Models\PublicContent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class PublicContentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ExpireIdleSession::class);
    }

    public function test_only_admin_can_manage_content_and_no_delete_route_exists(): void
    {
        $participant = User::factory()->participant()->create();
        $this->actingAs($participant)->get(route('admin.content.index'))->assertForbidden();
        self::assertFalse(Route::has('admin.content.destroy'));
    }

    public function test_admin_can_store_safe_private_download_and_deactivate_it(): void
    {
        Storage::fake('private');
        $admin = User::factory()->admin()->create();
        $response = $this->actingAs($admin)->post(route('admin.content.store'), [
            'key' => 'download', 'title' => 'Panduan', 'body' => 'Panduan resmi', 'url' => 'https://example.go.id/panduan',
            'file' => UploadedFile::fake()->create('panduan.pdf', 100, 'application/pdf'), 'is_active' => '1', 'sort_order' => 1,
        ]);
        $response->assertRedirect();
        $item = PublicContent::firstOrFail();
        Storage::disk('private')->assertExists($item->file_path);
        $this->get(route('public-content.download', $item))->assertOk()->assertHeader('x-content-type-options', 'nosniff');
        $this->patch(route('admin.content.deactivate', $item))->assertRedirect();
        $this->get(route('public-content.download', $item))->assertNotFound();
    }

    public function test_content_validation_rejects_unsafe_url_and_oversized_or_unknown_file(): void
    {
        Storage::fake('private');
        $admin = User::factory()->admin()->create();
        $payload = ['key' => 'download', 'title' => 'Dokumen', 'url' => 'javascript:alert(1)', 'file' => UploadedFile::fake()->create('x.exe', 2100), 'is_active' => 1];
        $this->actingAs($admin)->post(route('admin.content.store'), $payload)->assertSessionHasErrors(['url', 'file']);
        $this->assertDatabaseCount('public_contents', 0);
    }
}
