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
            ->assertSee('Persyaratan UD dan UPKP 2026')
            ->assertSee('Surat Penerimaan Data Calon Peserta UD dan UPKP Tahun 2026')
            ->assertSee('Surat Pemberitahuan Batas Akhir Pendaftaran UD dan UPKP Tahun 2026')
            ->assertSee('/documents/ud-upkp-2026/syarat-ud-upkp-2026.pdf', false)
            ->assertSee('/documents/ud-upkp-2026/surat-penerimaan-calon-peserta-ud-upkp-2026.pdf', false)
            ->assertSee('/documents/ud-upkp-2026/surat-batas-pendaftaran-ud-upkp-2026.pdf', false)
            ->assertSee('Screenshot profil web')
            ->assertSee('maksimal 2 MB')
            ->assertSee('pendidikan terakhir S-1 mengikuti UPKP S-2')
            ->assertSee('khusus UPKP S-1, S-2, dan S-3')
            ->assertSee('Undang-Undang Nomor 20 Tahun 2023')
            ->assertSee('Surat Edaran Kepala BKN Nomor 10 Tahun 2024')
            ->assertSee('Peraturan BKN Nomor 04 Tahun 2025')
            ->assertSee('SE Bupati Sorong Nomor 800.1.4.1/3502 Tahun 2025')
            ->assertSee('https://peraturan.bpk.go.id/Details/269470/uu-no-20-tahun-2023.pdf', false)
            ->assertSee('https://peraturan.bpk.go.id/Details/134462/pp-no-17-tahun-2020.pdf', false)
            ->assertSee('https://peraturan.bpk.go.id/Details/142083/perka-bkn-no-33-tahun-2011', false)
            ->assertSee('https://www.bkn.go.id/regulasi/surat-edaran-kepala-badan-kepegawaian-negara-nomor-10-tahun-2024/', false)
            ->assertSee('https://peraturan.bpk.go.id/Details/330957/peraturan-bkn-no-4-tahun-2025', false)
            ->assertSee('https://hgulnmajlyyqjwpyogeu.supabase.co/storage/v1/object/public/files-uploads/files/se-bupati-upkp-2025.pdf', false)
            ->assertDontSee('Dokumen menyusul')
            ->assertDontSee('Panduan pendaftaran')
            ->assertDontSee('Landasan pelaksanaan')
            ->assertSee('bkdsorongkab@yahoo.com')
            ->assertSee('bkppdkabupatensorong@gmail.com')
            ->assertSee('+62 822-2709-4945')
            ->assertSee('Kantor Bupati Jl. Klamono Aimas II Km. 24 Sorong')
            ->assertSee('www.google.com/maps/embed', false)
            ->assertDontSee('Buka lokasi di Google Maps')
            ->assertDontSee('Simulasi CAT')->assertDontSee('Materi belajar')
            ->assertDontSee('Diklat PIM')->assertDontSee('2 rangkap')
            ->assertDontSee('Surat uraian tugas');

        self::assertFalse(Route::has('admin.content.index'));
        self::assertFalse(Route::has('public-content.download'));
    }

    public function test_official_downloads_are_valid_local_pdf_files(): void
    {
        foreach ([
            'syarat-ud-upkp-2026.pdf',
            'surat-penerimaan-calon-peserta-ud-upkp-2026.pdf',
            'surat-batas-pendaftaran-ud-upkp-2026.pdf',
        ] as $filename) {
            $path = public_path('documents/ud-upkp-2026/'.$filename);

            $this->assertFileExists($path);
            $this->assertSame('%PDF-', file_get_contents($path, false, null, 0, 5));
        }
    }
}
