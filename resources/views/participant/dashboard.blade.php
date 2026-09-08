@extends('layouts.participant')
@section('title', 'Dasbor Peserta | Registrasi UD-UPKP')
@section('content')
    @php
        $current = $activePeriod ? $registrations->first(fn ($item) => $item->period_id === $activePeriod->id && $item->active_slot !== null) : null;
        $complete = $profile?->isComplete();
        $action = $current ? route('participant.registrations.show', $current) : route('participant.registrations.create').'#data-peserta';
        $actionLabel = $current ? 'Lihat pengajuan' : 'Lengkapi profil';
        $heading = 'Lengkapi profil sebelum mendaftar';
        $description = 'Siapkan data pribadi, pangkat, jabatan, dan asal instansi sesuai dokumen kepegawaian Anda.';
        if ($current) {
            $heading = $current->status->label();
            $description = 'Pantau pengajuan Anda dan ikuti informasi pemeriksaan administrasi.';
            if ($current->status->value === 'draft') {
                $action = route('participant.registrations.create'); $actionLabel = 'Lanjutkan registrasi';
                $heading = 'Registrasi belum dikirim';
                $description = 'Lengkapi dokumen, periksa kembali data, lalu kirim pengajuan.';
            } elseif ($current->status->value === 'revision_required') {
                $action = route('participant.revisions.edit', $current); $actionLabel = 'Perbaiki pengajuan';
                $description = 'Administrator meminta perbaikan. Periksa catatan dan ubah hanya bagian yang ditandai.';
            } elseif ($current->status->value === 'verified') {
                $action = route('participant.registrations.proof', $current); $actionLabel = 'Unduh bukti registrasi';
                $description = 'Pemeriksaan administrasi selesai. Bukti registrasi Anda sudah tersedia.';
            }
        } elseif ($complete) {
            $open = $activePeriod?->isOpenAt(now());
            $heading = $open ? 'Profil lengkap. Siap memulai registrasi.' : 'Profil lengkap. Menunggu periode registrasi.';
            $description = $open ? 'Pilih kategori ujian, siapkan dokumen persyaratan, dan periksa data sebelum mengirim.' : 'Registrasi belum dibuka. Anda tetap dapat memperbarui profil dan melihat riwayat pengajuan.';
            $action = route('participant.registrations.create');
            $actionLabel = $open ? 'Mulai registrasi' : 'Perbarui profil';
        }
    @endphp
    <div class="participant-dashboard">
    <section class="participant-header py-5" aria-labelledby="dashboard-title"><div class="container">
        <h1 class="display-6 fw-bold text-primary mb-2" id="dashboard-title">Dasbor peserta</h1>
        <p class="text-secondary mb-0">{{ $profile?->display_name ?? 'Peserta UD-UPKP' }} · NIP {{ auth()->user()->nip }} · {{ $complete ? 'Profil lengkap' : 'Profil belum lengkap' }}</p>
    </div></section>
    <section class="pb-5"><div class="container">
        <article class="dashboard-primary-action mb-4" aria-labelledby="next-action-title"><div class="row g-0 align-items-stretch">
            <div class="col-lg-8 p-4 p-lg-5">
                @if($current)<p class="dashboard-meta mb-2">{{ $current->code ?: 'Registrasi' }} · {{ $current->period->name }}</p>@endif
                <h2 class="h3 mb-3" id="next-action-title">{{ $heading }}</h2>
                <p class="dashboard-description mb-4">{{ $description }}</p>
                <a class="btn btn-warning fw-semibold" href="{{ $action }}">{{ $actionLabel }}</a>
            </div>
            <div class="dashboard-readiness col-lg-4 p-4" aria-label="Kesiapan registrasi">
                <h3 class="h6 mb-3">Kesiapan Anda</h3>
                <dl class="mb-0">
                    <div><dt>Profil</dt><dd>{{ $complete ? 'Lengkap' : 'Belum lengkap' }}</dd></div>
                    <div><dt>Periode</dt><dd>{{ $activePeriod ? ($activePeriod->isOpenAt(now()) ? 'Dibuka' : 'Belum dibuka') : 'Belum diumumkan' }}</dd></div>
                    <div><dt>Pengajuan aktif</dt><dd>{{ $current ? ($current->status->value === 'draft' ? 'Belum dikirim' : $current->status->label()) : 'Belum ada' }}</dd></div>
                </dl>
            </div>
        </div></article>

        <section class="workflow-card mb-4" aria-labelledby="workflow-title">
            <div class="workflow-card__heading">
                <h2 class="h4 text-primary mb-1" id="workflow-title">Alur pendaftaran</h2>
                <p class="text-secondary mb-0">Selesaikan setiap tahap secara berurutan.</p>
            </div>
            <ol class="workflow-steps">
                <li><span>Pilih jenis ujian</span></li>
                <li><span>Lengkapi data</span></li>
                <li><span>Periksa kelayakan</span></li>
                <li><span>Unggah dan kirim</span></li>
            </ol>
        </section>

        <x-notification-list :notifications="$notifications" />
        <section class="card dashboard-history mt-4" aria-labelledby="applications-title"><div class="card-body p-4">
                <h2 class="h5 text-primary mb-3" id="applications-title">Riwayat pengajuan</h2>
                <ul class="participant-history">
                    @forelse($registrations as $registration)
                        <li><div class="d-flex justify-content-between gap-3 align-items-start">
                            <div><strong>{{ $registration->code ?: 'Registrasi belum dikirim' }}</strong><p class="text-secondary my-1">{{ $registration->category->name }} · {{ $registration->period->name }}</p><x-participant.status :status="$registration->status" /></div>
                            <a class="btn btn-sm btn-outline-primary" aria-label="Lihat {{ $registration->code ?: 'registrasi '.$registration->category->name }}" href="{{ route('participant.registrations.show', $registration) }}">Lihat</a>
                        </div></li>
                    @empty<li><p class="text-secondary mb-0">Belum ada pengajuan. Setelah profil lengkap dan periode dibuka, Anda dapat memulai registrasi di sini.</p></li>@endforelse
                </ul>
        </div></section>
    </div></section>
    </div>
@endsection
