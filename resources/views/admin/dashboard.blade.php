@extends('layouts.admin')

@section('title', 'Dashboard | Administrator BKDD')

@section('content')
<section class="admin-page" aria-labelledby="dashboard-title">
    <div class="admin-page-heading">
        <div>
            <h1 id="dashboard-title">Dashboard</h1>
            <p>Pantau pendaftaran dan pekerjaan verifikasi dari satu halaman.</p>
            @if($summary['period'])
                <div class="period-chip"><span>Periode aktif</span><strong>{{ $summary['period']->nama }}</strong><small>{{ $summary['period']->dibuka_pada->timezone('Asia/Jayapura')->format('d M Y') }}–{{ $summary['period']->ditutup_pada->timezone('Asia/Jayapura')->format('d M Y') }}</small></div>
            @endif
        </div>
    </div>

    <div class="metric-grid" aria-label="Ringkasan jumlah pendaftaran">
        @foreach([
            ['Semua pendaftaran', $summary['totals']['all'], 'users'],
            ['Menunggu verifikasi', $summary['totals']['submitted'], 'inbox'],
            ['Perlu perbaikan', $summary['totals']['revision_required'], 'pencil'],
            ['Terverifikasi', $summary['totals']['verified'], 'check'],
            ['Tidak memenuhi syarat', $summary['totals']['ineligible'], 'x'],
        ] as [$label, $count, $icon])
            <article class="metric-card"><span class="metric-icon" aria-hidden="true">@include('components.icon', ['name' => $icon])</span><span>{{ $label }}</span><strong>{{ number_format($count) }}</strong></article>
        @endforeach
    </div>

    <div class="dashboard-grid">
        <article class="card admin-section-card">
            <div class="card-body">
                <div class="section-heading"><div><h2>Status pendaftaran</h2><p>Distribusi seluruh pengajuan.</p></div></div>
                <ul class="summary-list">@foreach($summary['statuses'] as $label => $count)<li><span>{{ $label }}</span><strong>{{ $count }}</strong></li>@endforeach</ul>
            </div>
        </article>

        @foreach(['categories' => ['Kategori ujian', 'Komposisi jenis ujian.'], 'levels' => ['Jenjang UPKP', 'Komposisi jenjang peserta.'], 'instansi' => ['OPD / instansi', 'Delapan asal peserta terbanyak.']] as $key => [$title, $description])
            <article class="card admin-section-card">
                <div class="card-body">
                    <div class="section-heading"><div><h2>{{ $title }}</h2><p>{{ $description }}</p></div></div>
                    <ul class="summary-list">
                        @forelse($summary[$key] as $label => $count)<li><span>{{ $label }}</span><strong>{{ $count }}</strong></li>@empty<li class="text-secondary">Belum ada data.</li>@endforelse
                    </ul>
                </div>
            </article>
        @endforeach

        <article class="card admin-section-card dashboard-queue">
            <div class="card-body">
                <div class="section-heading"><div><h2>Perlu ditindaklanjuti</h2><p>Pengajuan terbaru yang menunggu verifikasi.</p></div><a href="{{ route('admin.applications.index') }}">Lihat semua</a></div>
                <div class="dashboard-queue-list">
                    @forelse($summary['queue'] as $registration)
                        <a href="{{ route('admin.applications.review', $registration) }}" class="queue-item">
                            <span class="queue-person"><strong>{{ $registration->participant->participantProfile?->display_name ?? $registration->participant->name }}</strong><small>{{ $registration->kode ?? 'Belum berkode' }} · {{ $registration->category->nama }}</small></span>
                            <span class="status-pill status-{{ $registration->status->value }}">{{ $registration->status->label() }}</span>
                        </a>
                    @empty
                        <div class="empty-state compact"><strong>Tidak ada antrean aktif</strong><p>Semua pengajuan sudah ditangani.</p></div>
                    @endforelse
                </div>
            </div>
        </article>
    </div>
</section>
@endsection
