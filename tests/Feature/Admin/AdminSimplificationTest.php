<?php

namespace Tests\Feature\Admin;

use App\Models\Requirement;
use App\Models\User;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSimplificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_removed_admin_features_are_unavailable_while_fixed_requirements_remain(): void
    {
        $this->seed(ReferenceDataSeeder::class);
        $admin = User::factory()->admin()->create(['must_change_password' => false]);

        $this->actingAs($admin)->get('/admin/persyaratan')->assertNotFound();
        $this->actingAs($admin)->get('/admin/log-aktivitas')->assertNotFound();
        $this->actingAs($admin)->post('/admin/referensi/kategori')->assertNotFound();
        $this->actingAs($admin)->post('/admin/referensi/jenjang')->assertNotFound();

        self::assertSame([
            'abk', 'anjab', 'biodata', 'ijazah', 'izin-belajar', 'makalah', 'pas-foto',
            'pddikti', 'rpjmd', 'sk-jabatan', 'sk-mutasi', 'sk-pangkat', 'transkrip',
        ], Requirement::query()->where('is_active', true)->orderBy('code')->pluck('code')->all());
    }
}
