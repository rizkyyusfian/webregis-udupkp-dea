@extends('layouts.participant')

@section('title', 'Status Pengajuan | Registrasi UD-UPKP')

@section('content')
    <section class="participant-header py-5" aria-labelledby="application-title"><div class="container">
        <h1 class="display-6 fw-bold text-primary" id="application-title">{{ $registration->code ?? 'Registrasi belum dikirim' }}</h1>
        <p class="lead text-secondary mb-0">{{ $registration->category->name }}{{ $registration->upkpLevel ? ' · '.$registration->upkpLevel->name : '' }}</p>
    </div></section>
    <section class="pb-5"><div class="container"><div class="row g-4">
        <div class="col-lg-8"><article class="card info-card"><div class="card-body p-4 p-lg-5">
            <h2 class="h4 text-primary">Status pengajuan</h2>
            <div class="mb-3"><x-participant.status :status="$registration->status" /></div>
            <p class="text-secondary status-description">{{ match($registration->status->value) {
                'draft' => 'Pengajuan belum dikirim. Lengkapi dokumen dan periksa kembali data Anda.',
                'revision_required' => 'Periksa catatan administrator, lalu perbaiki bagian yang ditandai.',
                'verified' => 'Pemeriksaan administrasi selesai. Bukti registrasi Anda tersedia untuk diunduh.',
                'ineligible' => 'Pengajuan dinyatakan tidak memenuhi syarat berdasarkan hasil pemeriksaan administrasi.',
                'cancelled' => 'Pengajuan telah dibatalkan dan tetap disimpan dalam riwayat.',
                default => 'Pengajuan sudah diterima. Pantau halaman ini untuk hasil pemeriksaan administrasi.',
            } }}</p>
            @if ($registration->status->value === 'draft' && $registration->period->isOpenAt(now()))<a class="btn btn-primary mb-4" href="{{ route('participant.registrations.create') }}">Lanjutkan registrasi</a>@endif
            <dl class="row mb-0">
                <dt class="col-sm-4">Periode</dt><dd class="col-sm-8">{{ $registration->period->name }}</dd>
                <dt class="col-sm-4">Waktu pengiriman</dt><dd class="col-sm-8">{{ $registration->submitted_at ? $registration->submitted_at->timezone('Asia/Jayapura')->format('d-m-Y H.i').' WIT' : 'Belum dikirim' }}</dd>
                <dt class="col-sm-4">Jumlah pengiriman</dt><dd class="col-sm-8">{{ $registration->submissions->count() }}</dd>
            </dl>
            @if ($registration->statusHistories->isNotEmpty())
                <h3 class="h5 text-primary mt-4">Riwayat status</h3>
                <ol class="mb-0">@foreach ($registration->statusHistories->sortBy('changed_at') as $history)<li>{{ $history->from_status->label() }} → {{ $history->to_status->label() }} · {{ $history->changed_at->timezone('Asia/Jayapura')->format('d-m-Y H.i') }} WIT</li>@endforeach</ol>
            @endif
            @if ($registration->status === \App\Domain\Applications\Enums\ApplicationStatus::RevisionRequired)
                <a class="btn btn-warning mt-4" href="{{ route('participant.revisions.edit', $registration) }}">Perbaiki pengajuan</a>
            @endif
        </div></article></div>
        <div class="col-lg-4">
            <a class="btn btn-outline-primary w-100" href="{{ route('participant.dashboard') }}">Kembali ke dasbor</a>
            @if ($registration->submissions->isNotEmpty())
                <a class="btn btn-outline-primary w-100 mt-3" target="_blank" rel="noopener" href="{{ route('participant.registrations.biodata', $registration) }}">Lihat Biodata</a>
            @endif
            @if ($registration->status === \App\Domain\Applications\Enums\ApplicationStatus::Verified)
                <a class="btn btn-primary w-100 mt-3" target="_blank" rel="noopener" href="{{ route('participant.registrations.proof', $registration) }}">Unduh Bukti Registrasi</a>
            @endif
            @if (in_array($registration->status, [\App\Domain\Applications\Enums\ApplicationStatus::Draft, \App\Domain\Applications\Enums\ApplicationStatus::Submitted], true) && $registration->period->isOpenAt(now()))
                <button class="btn btn-outline-danger w-100 mt-3" type="button" data-bs-toggle="modal" data-bs-target="#cancelRegistrationModal">Batalkan pengajuan</button>
                <div class="modal fade" id="cancelRegistrationModal" tabindex="-1" aria-labelledby="cancelRegistrationTitle" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
                        <div class="modal-header"><h2 class="modal-title fs-5" id="cancelRegistrationTitle">Konfirmasi pembatalan</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
                        <div class="modal-body">Pengajuan akan dibatalkan dan tetap tersimpan sebagai riwayat. Tindakan ini tidak memiliki fitur pemulihan.</div>
                        <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Kembali</button><form method="post" action="{{ route('participant.registrations.cancel', $registration) }}">@csrf @method('PATCH')<button class="btn btn-danger" type="submit">Ya, batalkan</button></form></div>
                    </div></div>
                </div>
            @endif
        </div>
    </div></div></section>
@endsection
