@extends('layouts.admin')

@section('title', 'Riwayat Pendaftaran | Administrator BKDD')

@section('content')
<section class="admin-page" aria-labelledby="history-title">
    <div class="admin-page-heading"><div><a class="back-link" href="{{ route(request('from') === 'reports' ? 'admin.reports.index' : 'admin.applications.index') }}">&larr; {{ request('from') === 'reports' ? 'Laporan registrasi' : 'Data Pendaftaran Peserta' }}</a><h1 id="history-title">Riwayat pendaftaran</h1><p>{{ $registration->kode ?? 'Belum berkode' }} · {{ $registration->participant->participantProfile?->display_name ?? $registration->participant->name }}</p></div><span class="status-pill status-{{ $registration->status->value }}">{{ $registration->status->label() }}</span></div>
    <div class="card admin-section-card"><div class="card-body">
        <ol class="history-timeline mb-0">
            @forelse($registration->statusHistories->sortByDesc('diubah_pada') as $history)
                <li><span class="history-marker" aria-hidden="true"></span><div><strong>{{ $history->status_tujuan->label() }}</strong><p>{{ $history->status_asal?->label() ?? 'Pendaftaran dibuat' }} → {{ $history->status_tujuan->label() }}</p>@if($history->alasan)<blockquote>{{ $history->alasan }}</blockquote>@endif<small>{{ $history->actor?->name ?? 'Sistem' }} · {{ $history->diubah_pada->timezone('Asia/Jayapura')->format('d M Y, H.i') }} WIT</small></div></li>
            @empty<li><div><strong>Belum ada perubahan status</strong></div></li>@endforelse
        </ol>
    </div></div>
</section>
@endsection
