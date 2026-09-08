@extends('layouts.public')

@section('title', 'Registrasi UD-UPKP 2026 | BKDD Kabupaten Sorong')

@section('content')
    @php
        $registrationUrl = match (auth()->user()?->role) {
            \App\Domain\Accounts\Enums\UserRole::Admin => route('admin.dashboard'),
            \App\Domain\Accounts\Enums\UserRole::Participant => route('participant.registrations.create'),
            default => route('participant.register'),
        };
        $upkpRanks = [
            ['SLTP', 'Juru Muda Tk. I (I/b) ke bawah'],
            ['SLTA / D-I', 'Juru Tk. I (I/d) ke bawah'],
            ['D-II', 'Pengatur Muda (II/a) ke bawah'],
            ['D-III', 'Pengatur Muda Tk. I (II/b) ke bawah'],
            ['D-IV / S-1', 'Pengatur Tk. I (II/d) ke bawah'],
            ['S-2', 'Penata Muda (III/a) ke bawah'],
            ['S-3', 'Penata Muda Tk. I (III/b) ke bawah'],
        ];
        $documents = [
            ['Surat Edaran Pembukaan Ujian Dinas & UPKP 2026', 'https://hgulnmajlyyqjwpyogeu.supabase.co/storage/v1/object/public/files-uploads/files/se2026.pdf'],
            ['Format Biodata Calon Peserta (UD & UPKP)', 'https://hgulnmajlyyqjwpyogeu.supabase.co/storage/v1/object/public/files-uploads/files/biodata.pdf'],
            ['Lampiran Syarat Pendaftaran Lengkap', 'https://hgulnmajlyyqjwpyogeu.supabase.co/storage/v1/object/public/files-uploads/files/syarat.pdf'],
        ];
        $laws = [
            ['Undang-Undang Nomor 20 Tahun 2023', 'Aparatur Sipil Negara.'],
            ['PP Nomor 11 Tahun 2017 jo. PP Nomor 17 Tahun 2020', 'Manajemen Pegawai Negeri Sipil sebagaimana telah diubah dengan PP Nomor 17 Tahun 2020.'],
            ['Peraturan Kepala BKN Nomor 33 Tahun 2011', 'Kenaikan Pangkat bagi PNS yang memperoleh STTB atau ijazah.'],
            ['Surat Edaran Kepala BKN Nomor 10 Tahun 2024', 'Pedoman Pelaksanaan Ujian Dinas dan UPKP dengan Metode CAT BKN.'],
            ['Peraturan BKN Nomor 04 Tahun 2025', 'Periodisasi Kenaikan Pangkat PNS.'],
            ['SE Bupati Sorong Nomor 800.1.4.1/3502 Tahun 2025', 'Ketentuan Pelaksanaan UPKP di Lingkungan Pemerintah Kabupaten Sorong Tahun 2025.'],
        ];
    @endphp

    <section class="public-hero d-flex align-items-center" aria-labelledby="hero-title" style="--hero-image: url('{{ asset('images/kantor-bkdd-kabupaten-sorong.jpeg') }}')">
        <div class="container">
            <div class="public-hero__content">
                <p class="public-hero__context mb-3">Layanan resmi BKDD Kabupaten Sorong</p>
                <h1 class="display-4 fw-bold lh-sm mb-4" id="hero-title">Registrasi Ujian Dinas &amp; Ujian Penyesuaian Kenaikan Pangkat</h1>
                <p class="lead hero-supporting mb-4">Daftarkan diri, lengkapi dokumen, dan pantau pemeriksaan administrasi UD-UPKP 2026 dalam satu layanan.</p>
                @if($period)
                    <p class="public-hero__period mb-4"><x-icon name="calendar" aria-hidden="true" /> <span>Periode: {{ $period->opens_at->timezone('Asia/Jayapura')->translatedFormat('d F Y') }}–{{ $period->closes_at->timezone('Asia/Jayapura')->translatedFormat('d F Y') }}</span></p>
                @endif
                <div class="d-flex flex-wrap gap-3 mb-5">
                    <a class="btn btn-warning btn-lg fw-semibold px-4" href="{{ $registrationUrl }}">Registrasi</a>
                    <a class="btn btn-outline-light btn-lg fw-semibold px-4" href="#informasi">Informasi</a>
                </div>
                <ul class="public-hero__services list-unstyled mb-0" aria-label="Jenis registrasi yang tersedia">
                    <li><strong>UD Tingkat I</strong><span>II/d menuju III/a</span></li>
                    <li><strong>UD Tingkat II</strong><span>III/d menuju IV/a</span></li>
                    <li><strong>UPKP</strong><span>Penyesuaian melalui ijazah</span></li>
                </ul>
            </div>
        </div>
    </section>

    <section class="public-information py-5 py-lg-6" id="informasi" aria-labelledby="informasi-title">
        <div class="container">
            <header class="section-intro text-center mx-auto mb-5">
                <p class="section-label">Panduan pendaftaran</p>
                <h2 class="display-6 fw-bold text-primary" id="informasi-title">Informasi UD &amp; UPKP 2026</h2>
                <p class="fs-5 text-secondary mb-0">Pahami jenis ujian dan siapkan berkas digital sebelum memulai registrasi online.</p>
            </header>

            <div class="information-stack">
                <article class="public-info-block" aria-labelledby="introduction-title">
                    <header class="public-info-block__header">
                        <x-icon name="clipboard" aria-hidden="true" />
                        <div><p>Informasi dasar</p><h3 class="h4 mb-0" id="introduction-title">Pengenalan Singkat</h3></div>
                    </header>
                    <div class="public-info-block__body intro-grid">
                        <section>
                            <h4 class="h5 text-primary">1. Ujian Dinas (UD)</h4>
                            <p class="mb-0">Ujian bagi PNS yang memenuhi syarat kenaikan pangkat. UD I ditujukan bagi pemilik pangkat Pengatur Tingkat I (II/d), sedangkan UD II bagi pemilik pangkat Penata Tingkat I (III/d) yang menduduki jabatan struktural Eselon III atau IV.</p>
                        </section>
                        <section>
                            <h4 class="h5 text-primary">2. Ujian Penyesuaian Kenaikan Pangkat (UPKP)</h4>
                            <p class="mb-0">Ujian bagi PNS yang telah memperoleh ijazah lebih tinggi dari jenjang pangkat dan golongan ruang sebelumnya, agar pangkat dan golongan ruang dapat disesuaikan dengan ijazah terakhir yang dimiliki.</p>
                        </section>
                    </div>
                </article>

                <article class="public-info-block" id="persyaratan" aria-labelledby="ud-requirements-title">
                    <header class="public-info-block__header">
                        <x-icon name="users" aria-hidden="true" />
                        <div><p>Ujian Dinas</p><h3 class="h4 mb-0" id="ud-requirements-title">Persyaratan &amp; Kelengkapan Berkas - Ujian Dinas (UD)</h3></div>
                    </header>
                    <div class="public-info-block__body requirement-layout">
                        <section>
                            <h4 class="h5 text-primary mb-3">A. Persyaratan</h4>
                            <ol class="requirement-list requirement-list--numbered">
                                <li><strong>UD I:</strong> Pangkat Pengatur Tingkat I (II/d) sekurang-kurangnya 2 tahun. Peserta berpendidikan D-IV/S-1 atau lebih tinggi dibebaskan dari UD I.</li>
                                <li><strong>UD II:</strong> Pangkat Penata Tingkat I (III/d) sekurang-kurangnya 4 tahun dan menduduki jabatan struktural Eselon III atau IV. Peserta berpendidikan S-2 atau S-3 dibebaskan dari UD II.</li>
                            </ol>
                        </section>
                        <section>
                            <h4 class="h5 text-primary mb-3">B. Berkas Digital</h4>
                            <ul class="requirement-list">
                                <li>SK kenaikan pangkat terakhir — PDF, maksimal 5 MB.</li>
                                <li>SK pindah atau mutasi — PDF, maksimal 5 MB; khusus pegawai yang baru mutasi.</li>
                                <li>SK jabatan struktural — PDF, maksimal 5 MB; sesuai kondisi jabatan peserta.</li>
                                <li>Pas foto terbaru berlatar merah dengan pakaian khaki — JPG/PNG, maksimal 2 MB.</li>
                                <li>UD II wajib mengisi judul dan mengunggah makalah — PDF, maksimal 5 MB.</li>
                                <li>Biodata peserta dibuat otomatis dari data yang diisi pada formulir.</li>
                                <li>Peserta dari luar Instansi Pemerintah Kabupaten Sorong wajib melampirkan ANJAB, ABK, dan RPJMD instansi asal.</li>
                            </ul>
                        </section>
                    </div>
                </article>

                <article class="public-info-block" aria-labelledby="upkp-requirements-title">
                    <header class="public-info-block__header">
                        <x-icon name="report" aria-hidden="true" />
                        <div><p>UPKP</p><h3 class="h4 mb-0" id="upkp-requirements-title">Persyaratan &amp; Kelengkapan Berkas - UPKP</h3></div>
                    </header>
                    <div class="public-info-block__body">
                        <section>
                            <h4 class="h5 text-primary mb-3">A. Persyaratan Maksimal Pangkat Berdasarkan Ijazah</h4>
                            <div class="public-table-wrap">
                                <table class="table public-table align-middle mb-0">
                                    <thead><tr><th scope="col">Tingkat Pendidikan</th><th scope="col">Batas Maksimal Kepangkatan</th></tr></thead>
                                    <tbody>@foreach($upkpRanks as [$education, $rank])<tr><th scope="row">{{ $education }}</th><td>{{ $rank }}</td></tr>@endforeach</tbody>
                                </table>
                            </div>
                            <p class="small text-secondary fst-italic mt-3 mb-4">Jenjang UPKP ditentukan otomatis dari pendidikan terakhir. Pemilik ijazah D-IV/S-1 yang menduduki jabatan wajib menyatakan ijazahnya sesuai dengan jabatan.</p>
                        </section>
                        <section>
                            <h4 class="h5 text-primary mb-3">B. Berkas Digital</h4>
                            <ul class="requirement-list requirement-list--columns">
                                <li>SK kenaikan pangkat terakhir — PDF, maksimal 5 MB.</li>
                                <li>SK pindah atau mutasi — PDF, maksimal 5 MB; khusus pegawai yang baru mutasi.</li>
                                <li>SK jabatan terakhir — PDF, maksimal 5 MB; khusus peserta yang menduduki jabatan.</li>
                                <li>Ijazah terakhir dan transkrip nilai — masing-masing PDF, maksimal 5 MB.</li>
                                <li>Rekomendasi atau surat izin belajar dari Bupati Sorong — PDF, maksimal 5 MB.</li>
                                <li>Screenshot profil web <a href="https://pddikti.kemdiktisaintek.go.id/" target="_blank" rel="noopener noreferrer">PDDIKTI</a> — JPG/PNG, maksimal 2 MB; untuk D-III, D-IV/S-1, S-2, dan S-3.</li>
                                <li>Pas foto terbaru berlatar merah dengan pakaian khaki — JPG/PNG, maksimal 2 MB.</li>
                                <li>Makalah — PDF, maksimal 5 MB; khusus UPKP D-IV/S-1, S-2, dan S-3.</li>
                                <li>Biodata peserta dibuat otomatis dari data yang diisi pada formulir.</li>
                                <li>Peserta dari luar Instansi Pemerintah Kabupaten Sorong wajib melampirkan ANJAB, ABK, dan RPJMD instansi asal.</li>
                            </ul>
                        </section>
                    </div>
                </article>

                <article class="public-info-block" id="unduh-dokumen" aria-labelledby="downloads-title">
                    <header class="public-info-block__header">
                        <x-icon name="download" aria-hidden="true" />
                        <div><p>Format resmi</p><h3 class="h4 mb-0" id="downloads-title">Unduh Dokumen Kelengkapan</h3></div>
                    </header>
                    <div class="public-info-block__body">
                        <div class="public-table-wrap">
                            <table class="table public-table align-middle mb-0">
                                <thead><tr><th scope="col">Nama Dokumen</th><th class="text-end" scope="col">Aksi</th></tr></thead>
                                <tbody>
                                    @foreach($documents as [$name, $url])
                                        <tr><th scope="row">{{ $name }}</th><td class="text-end"><a class="btn btn-outline-primary btn-sm" href="{{ $url }}" target="_blank" rel="noopener noreferrer">Unduh PDF</a></td></tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </article>
            </div>
        </div>
    </section>

    <section class="registration-period-section py-5" id="periode" aria-labelledby="periode-title">
        <div class="container py-lg-4">
            <div class="period-layout">
                <div><p class="section-label">Jadwal layanan</p><h2 class="h1 fw-bold text-primary mb-2" id="periode-title">Periode registrasi</h2><p class="text-secondary mb-0">Status diperbarui berdasarkan periode aktif yang ditetapkan administrator.</p></div>
                <div class="period-status" role="status">
                    @if($period)
                        <span class="period-status__label">{{ $period->isOpenAt(now()) ? 'Pendaftaran dibuka' : (now()->lt($period->opens_at) ? 'Pendaftaran belum dibuka' : 'Pendaftaran ditutup') }}</span>
                        <strong>{{ $period->name }}</strong>
                        <p>{{ $period->opens_at->timezone('Asia/Jayapura')->translatedFormat('d F Y') }} sampai {{ $period->closes_at->timezone('Asia/Jayapura')->translatedFormat('d F Y') }}.</p>
                        @if($period->isOpenAt(now()))<a class="btn btn-primary" href="{{ $registrationUrl }}">Mulai registrasi</a>@endif
                    @else
                        <span class="period-status__label">Belum diumumkan</span>
                        <strong>Belum ada periode yang diumumkan</strong>
                        <p class="mb-0">Jadwal registrasi akan ditampilkan setelah ditetapkan BKDD Kabupaten Sorong.</p>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <section class="legal-section py-5 py-lg-6" id="dasar-hukum" aria-labelledby="legal-title">
        <div class="container">
            <header class="section-intro text-center mx-auto mb-5">
                <p class="section-label">Landasan pelaksanaan</p>
                <h2 class="display-6 fw-bold text-primary" id="legal-title">Dasar Hukum</h2>
                <p class="fs-5 text-secondary mb-0">Dokumen PDF akan ditambahkan setelah berkas resmi disediakan.</p>
            </header>
            <div class="public-table-wrap">
                <table class="table public-table legal-table align-middle mb-0">
                    <thead><tr><th scope="col">Peraturan / Hukum</th><th scope="col">Tentang</th><th class="text-end" scope="col">Dokumen</th></tr></thead>
                    <tbody>
                        @foreach($laws as [$title, $description])
                            <tr><th scope="row">{{ $title }}</th><td>{{ $description }}</td><td class="text-end"><span class="legal-pending">Dokumen menyusul</span></td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </section>
@endsection
