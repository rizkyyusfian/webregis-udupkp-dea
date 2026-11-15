@extends('layouts.participant')
@section('title', 'Dashboard Peserta | Registrasi UD-UPKP')
@section('content')
    @php
        $current = $activePeriod ? $pendaftaran->first(fn ($item) => $item->periode_id === $activePeriod->id && $item->slot_aktif !== null) : null;
        $open = $activePeriod?->isOpenAt(now());
        $action = $current ? route('participant.pendaftaran.show', $current) : route('participant.pendaftaran.create');
        $actionLabel = $current ? 'Lihat pengajuan' : ($open ? 'Mulai registrasi' : 'Lihat informasi registrasi');
        $heading = $open ? 'Mulai registrasi ujian' : 'Menunggu periode registrasi';
        $description = $open
            ? 'Pilih jenis ujian, isi data peserta, lalu periksa kelayakan sebelum mengunggah dokumen dan mengirim pengajuan.'
            : 'Registrasi belum dibuka. Jadwal pembukaan akan tersedia di halaman registrasi.';
        if ($activePeriod && now()->greaterThan($activePeriod->ditutup_pada)) {
            $heading = 'Periode registrasi telah ditutup';
            $description = 'Registrasi untuk periode ini sudah ditutup. Anda tetap dapat melihat riwayat pengajuan di bawah.';
        }
        if ($current) {
            $heading = $current->status->label();
            $description = 'Pantau pengajuan Anda dan ikuti informasi pemeriksaan administrasi.';
            if ($current->status->value === 'draft') {
                $action = route('participant.pendaftaran.create'); $actionLabel = 'Lanjutkan registrasi';
                $heading = 'Registrasi belum dikirim';
                $description = 'Lengkapi dokumen, periksa kembali data, lalu kirim pengajuan.';
            } elseif ($current->status->value === 'revision_required') {
                $action = route('participant.revisions.edit', $current); $actionLabel = 'Perbaiki pengajuan';
                $description = 'Administrator meminta perbaikan. Periksa catatan administrator, lalu lengkapi data dan dokumen yang diminta.';
            } elseif ($current->status->value === 'verified') {
                $action = route('participant.pendaftaran.proof', $current); $actionLabel = 'Unduh bukti registrasi';
                $description = 'Pemeriksaan administrasi selesai. Bukti registrasi Anda sudah tersedia.';
            }
        }
    @endphp
    <div class="participant-dashboard">
    <section class="participant-header py-4" aria-labelledby="dashboard-title"><div class="container">
        <h1 class="display-6 fw-bold text-primary mb-2" id="dashboard-title">Dashboard peserta</h1>
        <p class="fw-semibold mb-1">{{ $profile?->display_name ?? 'Peserta UD-UPKP' }}</p>
        <p class="text-secondary mb-0">NIP {{ auth()->user()->nip }}</p>
    </div></section>
    <section class="pb-5"><div class="container">
        <article class="dashboard-primary-action p-4 p-lg-5 mb-4" aria-labelledby="next-action-title">
            <p class="dashboard-meta mb-2">{{ $current ? ($current->kode ?: 'Registrasi').' · '.$current->period->nama : ($activePeriod?->nama ?? 'Registrasi UD-UPKP') }}</p>
            <h2 class="h3 mb-3" id="next-action-title">{{ $heading }}</h2>
            <p class="dashboard-description mb-4">{{ $description }}</p>
            <a class="btn btn-warning fw-semibold" href="{{ $action }}">{{ $actionLabel }}</a>
        </article>

        <details class="dashboard-secondary dashboard-history">
            <summary><h2 id="applications-title">Riwayat pengajuan <span class="dashboard-count">({{ $pendaftaran->count() }})</span></h2></summary>
            <div class="pb-3">
                <ul class="participant-history">
                    @forelse($pendaftaran as $registration)
                        <li><div class="d-flex justify-content-between gap-3 align-items-start">
                            <div><strong>{{ $registration->kode ?: 'Registrasi belum dikirim' }}</strong><p class="text-secondary my-1">{{ $registration->category->nama }} · {{ $registration->period->nama }}</p><x-participant.status :status="$registration->status" /></div>
                            <a class="btn btn-sm btn-outline-primary" aria-label="Lihat {{ $registration->kode ?: 'registrasi '.$registration->category->nama }}" href="{{ route('participant.pendaftaran.show', $registration) }}">Lihat</a>
                        </div></li>
                    @empty<li><p class="text-secondary mb-0">Belum ada pengajuan. Mulai dari langkah di atas.</p></li>@endforelse
                </ul>
        </div></details>
    </div></section>
    </div>
@endsection
