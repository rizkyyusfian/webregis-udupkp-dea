<?php

namespace Tests\Feature\Public;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

final class HomeContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_information_is_hardcoded_and_content_management_is_absent(): void
    {
        $this->get(route('home'))->assertOk()
            ->assertSee('Informasi UD &amp; UPKP 2026', false)
            ->assertSee('Pengenalan Singkat')
            ->assertSee('Persyaratan &amp; Kelengkapan Berkas - Ujian Dinas (UD)', false)
            ->assertSee('Persyaratan &amp; Kelengkapan Berkas - UPKP', false)
            ->assertSee('Persyaratan Maksimal Pangkat Berdasarkan Ijazah')
            ->assertSee('Unduh Dokumen Kelengkapan')
            ->assertSee('Surat Edaran Pembukaan Ujian Dinas &amp; UPKP 2026', false)
            ->assertSee('Format Biodata Calon Peserta (UD &amp; UPKP)', false)
            ->assertSee('Lampiran Syarat Pendaftaran Lengkap')
            ->assertSee('Screenshot profil web')
            ->assertSee('maksimal 2 MB')
            ->assertSee('UPKP D-IV/S-1, S-2, dan S-3')
            ->assertSee('Undang-Undang Nomor 20 Tahun 2023')
            ->assertSee('Surat Edaran Kepala BKN Nomor 10 Tahun 2024')
            ->assertSee('Peraturan BKN Nomor 04 Tahun 2025')
            ->assertSee('SE Bupati Sorong Nomor 800.1.4.1/3502 Tahun 2025')
            ->assertSee('Dokumen menyusul')
            ->assertSee('bkdsorongkab@yahoo.com')
            ->assertSee('bkppdkabupatensorong@gmail.com')
            ->assertSee('+62 822-2709-4945')
            ->assertSee('Kantor Bupati Jl. Klamono Aimas II Km. 24 Sorong')
            ->assertSee('www.google.com/maps/embed', false)
            ->assertSee('Buka lokasi di Google Maps')
            ->assertDontSee('Simulasi CAT')->assertDontSee('Materi belajar')
            ->assertDontSee('Diklat PIM')->assertDontSee('2 rangkap')
            ->assertDontSee('Surat uraian tugas');

        self::assertFalse(Route::has('admin.content.index'));
        self::assertFalse(Route::has('public-content.download'));
    }
}
