@extends('layouts.participant')
@section('title', 'Dasbor Peserta | Registrasi UD-UPKP')
@section('content')
    @php
        $current = $activePeriod ? $registrations->first(fn ($item) => $item->period_id === $activePeriod->id && $item->active_slot !== null) : null;
        $complete = $profile?->isComplete();
        $action = $current ? route('participant.registrations.show', $current) : route('participant.profile.edit');
        $actionLabel = $current ? 'Lihat pengajuan' : 'Lengkapi profil';
        $heading = 'Lengkapi profil sebelum mendaftar';
        $description = 'Siapkan data pribadi, pangkat, jabatan, dan asal instansi sesuai dokumen kepegawaian Anda.';
        if ($current) {
            $heading = $current->status->label();
            $description = 'Pantau pengajuan Anda dan ikuti informasi pemeriksaan administrasi.';
            if ($current->status->value === 'draft') {
                $action = route('participant.registrations.create'); $actionLabel = 'Lanjutkan draf';
                $description = 'Draf Anda tersimpan. Lengkapi dokumen, periksa kembali data, lalu kirim pengajuan.';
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
            $action = $open ? route('participant.registrations.create') : route('participant.profile.edit');
            $actionLabel = $open ? 'Mulai registrasi' : 'Perbarui profil';
        }
    @endphp
    <section class="participant-header py-5" aria-labelledby="dashboard-title"><div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
            <div><h1 class="display-6 fw-bold text-primary mb-2" id="dashboard-title">Dasbor peserta</h1><p class="text-secondary mb-0">{{ $profile?->display_name ?? 'Peserta UD-UPKP' }} · NIP {{ auth()->user()->nip }}</p></div>
            <span class="badge {{ $complete ? 'text-bg-success' : 'text-bg-warning' }} px-3 py-2">{{ $complete ? 'Profil lengkap' : 'Profil belum lengkap' }}</span>
        </div>
    </div></section>
    <section class="pb-5"><div class="container">
        <article class="card mb-4" aria-labelledby="next-action-title"><div class="card-body p-4 p-lg-5">
            @if($current)<p class="text-secondary mb-2">{{ $current->code ?: 'Draf registrasi' }} · {{ $current->period->name }}</p>@endif
            <h2 class="h3 text-primary" id="next-action-title">{{ $heading }}</h2>
            <p class="text-secondary mb-4">{{ $description }}</p>
            <a class="btn btn-primary" href="{{ $action }}">{{ $actionLabel }}</a>
        </div></article>
        <div class="row g-4">
            <div class="col-lg-8"><section class="card" aria-labelledby="applications-title"><div class="card-body p-4">
                <h2 class="h5 text-primary mb-3" id="applications-title">Riwayat pengajuan</h2>
                <ul class="participant-history">
                    @forelse($registrations as $registration)
                        <li><div class="d-flex justify-content-between gap-3 align-items-start">
                            <div><strong>{{ $registration->code ?: 'Draf registrasi' }}</strong><p class="text-secondary my-1">{{ $registration->category->name }} · {{ $registration->period->name }}</p><x-participant.status :status="$registration->status" /></div>
                            <a class="btn btn-sm btn-outline-primary" aria-label="Lihat {{ $registration->code ?: 'draf registrasi '.$registration->category->name }}" href="{{ route('participant.registrations.show', $registration) }}">Lihat</a>
                        </div></li>
                    @empty<li><p class="text-secondary mb-0">Belum ada pengajuan. Setelah profil lengkap dan periode dibuka, Anda dapat memulai registrasi di sini.</p></li>@endforelse
                </ul>
            </div></section></div>
            <div class="col-lg-4"><aside class="workflow-summary"><h2 class="h5 text-primary">Alur registrasi</h2><ol><li>Lengkapi profil kepegawaian.</li><li>Pilih kategori dan unggah dokumen.</li><li>Periksa data dan kirim pengajuan.</li><li>Pantau hasil pemeriksaan.</li></ol></aside></div>
        </div>
        <x-notification-list :notifications="$notifications" />
    </div></section>
@endsection
