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
        <div class="dashboard-charts">
            @foreach([
                'statuses' => ['Status pendaftaran', 'Jumlah pengajuan per status.'],
                'categories' => ['Kategori ujian', 'Jumlah pengajuan per jenis ujian.'],
                'levels' => ['Jenjang UPKP', 'Jumlah pengajuan per jenjang.'],
                'instansi' => ['OPD / instansi', 'Delapan asal peserta terbanyak.'],
            ] as $key => [$title, $description])
                @php
                    $counts = $summary[$key];
                    $total = array_sum($counts);
                    $maximum = max([0, ...array_values($counts)]);
                    $palette = ['#0b2545', '#ad741d', '#315f9b', '#247553', '#a43d4e', '#667488'];
                    $segments = [];
                    $end = 0;
                    if (in_array($key, ['statuses', 'categories'], true) && $total > 0) {
                        foreach (array_values($counts) as $index => $count) {
                            $start = $end;
                            $end += 100 * $count / $total;
                            if ($count > 0) {
                                $segments[] = $palette[$index % count($palette)]." {$start}% {$end}%";
                            }
                        }
                    }
                @endphp
                <section @class(['dashboard-chart', 'card admin-section-card' => $key === 'levels']) aria-labelledby="chart-{{ $key }}">
                    <div class="{{ $key === 'levels' ? 'card-body' : '' }}">
                        <div class="section-heading"><div><h2 id="chart-{{ $key }}">{{ $title }}</h2><p>{{ $description }}</p></div></div>
                        @if($total === 0)
                            <p class="text-secondary mb-0">Belum ada data.</p>
                        @elseif($key === 'levels')
                            <ul class="summary-list">
                                @foreach($counts as $label => $count)
                                    <li><span>{{ $label }}</span><strong>{{ number_format($count, 0, ',', '.') }}</strong></li>
                                @endforeach
                            </ul>
                        @elseif($key === 'instansi')
                            <ul class="dashboard-chart-list">
                                @foreach($counts as $label => $count)
                                    <li>
                                        <div class="dashboard-chart-label"><span>{{ $label }}</span><strong>{{ number_format($count, 0, ',', '.') }}</strong></div>
                                        <div class="dashboard-chart-track" aria-hidden="true"><span style="width: {{ 100 * $count / $maximum }}%"></span></div>
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <div class="dashboard-distribution">
                                <div class="dashboard-circle" style="background: conic-gradient({{ implode(', ', $segments) }})" aria-hidden="true">
                                    @if($key === 'statuses')
                                        <div class="dashboard-donut-center"><strong>{{ number_format($total, 0, ',', '.') }}</strong><small>Pengajuan</small></div>
                                    @endif
                                </div>
                                <ul class="dashboard-chart-list dashboard-chart-legend">
                                    @foreach($counts as $label => $count)
                                        <li class="dashboard-chart-label">
                                            <span><span class="dashboard-chart-swatch" style="background: {{ $palette[$loop->index % count($palette)] }}" aria-hidden="true"></span>{{ $label }}</span>
                                            <strong>{{ number_format($count, 0, ',', '.') }}</strong>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </div>
                </section>
            @endforeach
        </div>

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
