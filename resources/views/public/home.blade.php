@extends('layouts.public')

@section('title', 'Registrasi UD-UPKP | BKDD Kabupaten Sorong')

@section('content')
    @if(($content['announcement'] ?? collect())->isNotEmpty())
        <section class="bg-warning-subtle border-bottom" aria-label="Pengumuman layanan"><div class="container py-3">
            @foreach($content['announcement'] as $item)<article @class(['mb-2' => ! $loop->last])><strong>{{ $item->title }}</strong>@if($item->body)<span class="ms-1">{{ $item->body }}</span>@endif @if($item->url)<a href="{{ $item->url }}" rel="noopener noreferrer">Selengkapnya</a>@endif</article>@endforeach
        </div></section>
    @endif
    <section class="hero py-5" aria-labelledby="hero-title">
        <div class="container py-lg-5">
            <div class="row g-4 g-lg-5 align-items-center">
                <div class="col-lg-7">
                    <p class="eyebrow mb-3">Pelayanan Kepegawaian Digital</p>
                    <h1 class="display-4 fw-bold lh-sm mb-4" id="hero-title">Registrasi UD-UPKP yang tertib, jelas, dan mudah dipantau.</h1>
                    <p class="lead hero-supporting mb-4">Ajukan registrasi Ujian Dinas atau Ujian Penyesuaian Kenaikan Pangkat melalui layanan resmi BKDD Kabupaten Sorong.</p>
                    <a class="btn btn-warning btn-lg fw-semibold px-4" href="#layanan">Pelajari layanan</a>
                </div>
                <div class="col-lg-5">
                    <div class="hero-card rounded-4 p-4 p-xl-5">
                        <p class="eyebrow mb-4">Jenis registrasi</p>
                        <ul class="list-unstyled mb-0 d-grid gap-4">
                            <li class="d-flex gap-3 align-items-center">
                                <span><strong class="d-block">Ujian Dinas Tingkat I</strong><small class="hero-supporting">Registrasi UD I</small></span>
                            </li>
                            <li class="d-flex gap-3 align-items-center">
                                <span><strong class="d-block">Ujian Dinas Tingkat II</strong><small class="hero-supporting">Registrasi UD II</small></span>
                            </li>
                            <li class="d-flex gap-3 align-items-center">
                                <span><strong class="d-block">UPKP</strong><small class="hero-supporting">Ujian Penyesuaian Kenaikan Pangkat</small></span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="py-5" id="layanan" aria-labelledby="layanan-title">
        <div class="container py-lg-4">
            <div class="row g-4 g-lg-5 align-items-start">
                <div class="col-lg-5">
                    <h2 class="display-6 fw-bold text-primary" id="layanan-title">Satu pintu registrasi administrasi UD-UPKP</h2>
                </div>
                <div class="col-lg-7">
                    @forelse($content['service_summary'] ?? [] as $item)<h3 class="h5 text-primary">{{ $item->title }}</h3><p class="fs-5">{{ $item->body }}</p>@empty<p class="fs-5">Layanan ini membantu peserta menyiapkan profil, melengkapi dokumen, mengirim pengajuan, dan memantau hasil pemeriksaan administrasi.</p>@endforelse
                    <p class="text-secondary mb-0">Pelaksanaan ujian, materi belajar, simulasi CAT, dan penilaian tidak termasuk dalam layanan registrasi ini.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="pb-5" id="persyaratan" aria-labelledby="persyaratan-title">
        <div class="container">
            <div class="mb-4">
                <h2 class="h1 fw-bold text-primary" id="persyaratan-title">Persyaratan ringkas</h2>
            </div>
            <div class="row g-4">
                <div class="col-md-4">
                    <article class="card info-card rounded-4 p-2">
                        <div class="card-body">
                            <h3 class="h5 text-primary">Identitas kepegawaian</h3>
                            <p class="mb-0 text-secondary">Siapkan NIP 18 digit serta data pribadi dan riwayat kepegawaian yang masih berlaku.</p>
                        </div>
                    </article>
                </div>
                <div class="col-md-4">
                    <article class="card info-card rounded-4 p-2">
                        <div class="card-body">
                            <h3 class="h5 text-primary">Dokumen pendukung</h3>
                            <p class="mb-0 text-secondary">Unggah pas foto dan dokumen sesuai kategori, jenjang, serta ketentuan periode registrasi.</p>
                        </div>
                    </article>
                </div>
                <div class="col-md-4">
                    <article class="card info-card rounded-4 p-2">
                        <div class="card-body">
                            <h3 class="h5 text-primary">Pemeriksaan data</h3>
                            <p class="mb-0 text-secondary">Pastikan seluruh isian benar sebelum pengajuan dikirim kepada Administrator BKDD.</p>
                        </div>
                    </article>
                </div>
            </div>
        </div>
    </section>

    <section class="bg-white py-5" id="periode" aria-labelledby="periode-title">
        <div class="container py-lg-4">
            <div class="row g-4 align-items-center">
                <div class="col-lg-5">
                    <h2 class="h1 fw-bold text-primary mb-0" id="periode-title">Periode registrasi</h2>
                </div>
                <div class="col-lg-7">
                    <div class="status-panel rounded-4 p-4" role="status">
                        @if($period)
                            <strong class="d-block text-primary mb-2">{{ $period->name }}</strong>
                            <p class="mb-2">{{ $period->isOpenAt(now()) ? 'Pendaftaran dibuka' : (now()->lt($period->opens_at) ? 'Pendaftaran belum dibuka' : 'Pendaftaran ditutup') }}</p>
                            <p class="text-secondary mb-0">{{ $period->opens_at->timezone('Asia/Jayapura')->translatedFormat('d F Y, H.i') }} WIT sampai {{ $period->closes_at->timezone('Asia/Jayapura')->translatedFormat('d F Y, H.i') }} WIT.</p>
                            @if($period->isOpenAt(now()))<a class="btn btn-primary mt-3" href="{{ route('participant.registrations.create') }}">Mulai registrasi</a>@endif
                        @else
                            <strong class="d-block text-primary mb-1">Belum ada periode yang diumumkan</strong>
                            <span class="text-secondary">Jadwal registrasi akan ditampilkan setelah ditetapkan oleh BKDD.</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="py-5" id="dasar-hukum" aria-labelledby="hukum-title">
        <div class="container py-lg-4">
            <div class="row g-4">
                <div class="col-lg-6">
                    <h2 class="h1 fw-bold text-primary" id="hukum-title">Dasar hukum</h2>
                    @forelse($content['legal_basis'] ?? [] as $item)<article class="mb-3"><h3 class="h6">{{ $item->title }}</h3><p class="text-secondary mb-1">{{ $item->body }}</p>@if($item->url)<a href="{{ $item->url }}" rel="noopener noreferrer">Buka sumber resmi</a>@endif</article>@empty<p class="text-secondary mb-0">Daftar peraturan dan ketentuan resmi akan tersedia setelah diterbitkan oleh Administrator BKDD.</p>@endforelse
                </div>
                <div class="col-lg-6" id="unduhan">
                    <h2 class="h1 fw-bold text-primary">Dokumen unduhan</h2>
                    @forelse($content['download'] ?? [] as $item)<article class="mb-3"><h3 class="h6">{{ $item->title }}</h3>@if($item->body)<p class="text-secondary">{{ $item->body }}</p>@endif @if($item->file_path)<a class="btn btn-outline-primary btn-sm" href="{{ route('public-content.download', $item) }}">Unduh {{ $item->file_name }}</a>@elseif($item->url)<a href="{{ $item->url }}" rel="noopener noreferrer">Buka dokumen</a>@endif</article>@empty<p class="text-secondary mb-0">Panduan dan dokumen pendukung registrasi akan ditampilkan ketika tersedia.</p>@endforelse
                </div>
            </div>
        </div>
    </section>
@endsection
