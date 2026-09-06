@extends('layouts.public')

@section('title', 'Dasbor Peserta | Registrasi UD-UPKP')

@section('content')
    <section class="participant-header py-5" aria-labelledby="dashboard-title">
        <div class="container py-lg-3">
            <div class="row align-items-end g-4">
                <div class="col-lg-8">
                    <p class="section-kicker mb-2">Portal peserta</p>
                    <h1 class="display-6 fw-bold text-primary mb-3" id="dashboard-title">Dasbor peserta</h1>
                    <p class="lead text-secondary mb-0">Kelola data kepegawaian Anda sebelum memulai registrasi UD-UPKP.</p>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <span class="badge rounded-pill {{ $profile?->isComplete() ? 'text-bg-success' : 'text-bg-warning' }} px-3 py-2">
                        {{ $profile?->isComplete() ? 'Profil lengkap' : 'Profil belum lengkap' }}
                    </span>
                </div>
            </div>
        </div>
    </section>

    <section class="pb-5" aria-labelledby="account-readiness-title">
        <div class="container pb-lg-4">
            <div class="row g-4">
                <div class="col-lg-8">
                    <article class="card info-card border-0">
                        <div class="card-body p-4 p-lg-5">
                            <div class="d-flex align-items-start gap-3">
                                <span class="service-number" aria-hidden="true">01</span>
                                <div>
                                    <p class="section-kicker mb-2">Langkah pertama</p>
                                    <h2 class="h3 text-primary" id="account-readiness-title">Data profil dan kepegawaian</h2>
                                    <p class="text-secondary">Isi nama, data pangkat, jabatan, asal instansi, unit kerja, dan nomor WhatsApp aktif. NIP mengikuti akun dan hanya dapat dikoreksi oleh Administrator BKDD setelah verifikasi langsung.</p>
                                    <a class="btn btn-primary" href="{{ route('participant.profile.edit') }}">
                                        {{ $profile ? 'Perbarui profil' : 'Lengkapi profil' }}
                                    </a>
                                    @if ($profile?->isComplete())
                                        <a class="btn btn-outline-primary ms-2" href="{{ route('participant.registrations.create') }}">Mulai registrasi</a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </article>
                    <x-notification-list :notifications="$notifications" />
                    <section class="card border-0 shadow-sm mt-4" aria-labelledby="applications-title"><div class="card-body p-4"><h2 class="h5 text-primary" id="applications-title">Riwayat pengajuan</h2>
                        @forelse($registrations as $registration)<article class="border-top py-3 d-flex justify-content-between gap-3"><div><strong>{{ $registration->code ?: 'Draf registrasi' }}</strong><p class="mb-0 text-secondary">{{ $registration->category->name }} · Status: {{ $registration->status->label() }}</p></div><a class="btn btn-sm btn-outline-primary align-self-center" href="{{ route('participant.registrations.show', $registration) }}">Lihat</a></article>@empty<p class="text-secondary mb-0">Belum ada pengajuan.</p>@endforelse
                    </div></section>
                </div>
                <div class="col-lg-4">
                    <aside class="card border-0 shadow-sm h-100" aria-labelledby="account-title">
                        <div class="card-body p-4">
                            <p class="section-kicker mb-2">Akun aktif</p>
                            <h2 class="h5 text-primary" id="account-title">{{ $profile?->display_name ?? 'Peserta UD-UPKP' }}</h2>
                            <p class="small text-secondary mb-4">NIP {{ auth()->user()->nip }}</p>
                            <form method="post" action="{{ route('logout') }}">
                                @csrf
                                <button class="btn btn-outline-primary w-100" type="submit">Keluar dari akun</button>
                            </form>
                        </div>
                    </aside>
                </div>
            </div>
        </div>
    </section>
@endsection
