<?php

namespace Tests\Feature\Public;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

final class ErrorPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_unknown_page_keeps_404_status_and_offers_a_safe_home_link(): void
    {
        $this->get('/halaman-yang-tidak-ada')
            ->assertNotFound()
            ->assertSee('Halaman tidak ditemukan')
            ->assertSee('Kembali ke beranda')
            ->assertSee('href="'.route('home').'"', false);
    }

    public function test_forbidden_page_hides_exception_details_and_links_to_the_correct_dashboard(): void
    {
        Route::middleware('web')->get('/__test/forbidden-page', fn () => abort(403, 'Internal policy detail'));

        $this->get('/__test/forbidden-page')->assertForbidden()
            ->assertSee('Akses tidak diizinkan')->assertSee('Masuk ke akun')->assertDontSee('Internal policy detail');

        foreach (['participant' => 'participant.dashboard', 'admin' => 'admin.dashboard'] as $role => $dashboard) {
            $user = User::factory()->{$role}()->create();
            $this->actingAs($user)->get('/__test/forbidden-page')
                ->assertForbidden()->assertSee('Kembali ke dasbor')
                ->assertSee('href="'.route($dashboard).'"', false)
                ->assertDontSee('Internal policy detail');
        }
    }

    public function test_json_errors_keep_the_existing_api_response_format(): void
    {
        Route::get('/__test/forbidden-json', fn () => abort(403));
        $this->getJson('/halaman-yang-tidak-ada')->assertNotFound()->assertJsonStructure(['message'])->assertDontSee('<!doctype');
        $this->getJson('/__test/forbidden-json')->assertForbidden()->assertJsonStructure(['message'])->assertDontSee('<!doctype');
    }
}
