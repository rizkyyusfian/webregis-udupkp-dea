@extends('layouts.admin')

@section('title', 'Laporan Registrasi | Administrator BKDD')

@section('content')
    <section class="py-5" aria-labelledby="report-title"><div class="container">
        <div class="d-flex flex-wrap justify-content-between gap-3 align-items-center mb-4"><div><p class="section-kicker mb-2">Administrator BKDD</p><h1 class="h2 text-primary mb-1" id="report-title">Master data dan laporan</h1><p class="text-secondary mb-0">{{ $summary['total'] }} pengajuan sesuai filter.</p></div><a class="btn btn-outline-primary" href="{{ route('admin.dashboard') }}">Kembali ke dasbor</a></div>
        @if ($errors->any())<div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

        <form class="card info-card mb-4" method="get"><div class="card-body p-4"><h2 class="h5">Filter laporan</h2><div class="row g-3">
            <div class="col-md-4 col-xl-3"><label class="form-label" for="report-period">Periode</label><select class="form-select" id="report-period" name="period_id"><option value="">Semua periode</option>@foreach ($periods as $period)<option value="{{ $period->id }}" @selected((int) request('period_id') === $period->id)>{{ $period->name }}</option>@endforeach</select></div>
            <div class="col-md-4 col-xl-3"><label class="form-label" for="report-category">Kategori</label><select class="form-select" id="report-category" name="category_id"><option value="">Semua kategori</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected((int) request('category_id') === $category->id)>{{ $category->name }}</option>@endforeach</select></div>
            <div class="col-md-4 col-xl-3"><label class="form-label" for="report-level">Jenjang UPKP</label><select class="form-select" id="report-level" name="upkp_level_id"><option value="">Semua jenjang</option>@foreach ($levels as $level)<option value="{{ $level->id }}" @selected((int) request('upkp_level_id') === $level->id)>{{ $level->name }}</option>@endforeach</select></div>
            <div class="col-md-4 col-xl-3"><label class="form-label" for="report-status">Status</label><select class="form-select" id="report-status" name="status"><option value="">Semua status</option>@foreach ($statuses as $status)<option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>@endforeach</select></div>
            <div class="col-md-4"><label class="form-label" for="report-institution">Instansi</label><input class="form-control" id="report-institution" name="institution" value="{{ request('institution') }}"></div>
            <div class="col-md-4"><label class="form-label" for="report-from">Dikirim mulai</label><input class="form-control" id="report-from" type="date" name="submitted_from" value="{{ request('submitted_from') }}"></div>
            <div class="col-md-4"><label class="form-label" for="report-to">Dikirim sampai</label><input class="form-control" id="report-to" type="date" name="submitted_to" value="{{ request('submitted_to') }}"></div>
            <div class="col-12 d-flex flex-wrap gap-2"><button class="btn btn-primary" type="submit">Terapkan filter</button><a class="btn btn-outline-secondary" href="{{ route('admin.reports.index') }}">Reset</a><a class="btn btn-success ms-lg-auto" href="{{ route('admin.reports.excel', request()->query()) }}">Ekspor Excel</a><a class="btn btn-outline-primary" target="_blank" rel="noopener" href="{{ route('admin.reports.pdf', request()->query()) }}">PDF daftar</a></div>
        </div></div></form>

        <div class="row g-3 mb-4">
            @foreach (['Kategori' => $summary['categories'], 'Jenjang' => $summary['levels'], 'Instansi' => $summary['institutions'], 'Status' => $summary['statuses']] as $title => $items)
                <div class="col-md-6 col-xl-3"><div class="card h-100 border-0 shadow-sm"><div class="card-body"><h2 class="h6 text-primary">{{ $title }}</h2><ul class="list-unstyled small mb-0">@forelse ($items as $label => $count)<li class="d-flex justify-content-between gap-2 py-1"><span>{{ $label }}</span><strong>{{ $count }}</strong></li>@empty<li class="text-secondary">Belum ada data.</li>@endforelse</ul></div></div></div>
            @endforeach
        </div>

        <div class="table-responsive"><table class="table table-hover align-middle"><thead><tr><th>Kode</th><th>Nama / NIP</th><th>Instansi / Unit</th><th>Periode</th><th>Kategori</th><th>Status</th><th>Dikirim</th><th>Riwayat</th></tr></thead><tbody>
            @forelse ($applications as $application)
                @php $profile = $application->participant->participantProfile; @endphp
                <tr><td><strong>{{ $application->code ?? '—' }}</strong></td><td>{{ $profile?->display_name ?? $application->participant->name }}<br><small>{{ $application->participant->nip }}</small></td><td>{{ $profile?->institution?->name ?? $profile?->outside_institution_name ?? '—' }}<br><small>{{ $profile?->workUnit?->name ?? $profile?->outside_work_unit_name ?? '—' }}</small></td><td>{{ $application->period->name }}</td><td>{{ $application->category->name }}<br><small>{{ $application->upkpLevel?->name }}</small></td><td>{{ $application->status->label() }}</td><td>{{ $application->submitted_at ? $application->submitted_at->timezone('Asia/Jayapura')->format('d-m-Y H.i').' WIT' : '—' }}</td><td>@if ($application->latestSubmission)<a class="btn btn-sm btn-outline-primary" href="{{ route('admin.applications.review', $application) }}">Lihat riwayat</a>@else<span class="text-secondary">—</span>@endif</td></tr>
            @empty<tr><td colspan="8" class="text-center text-secondary">Belum ada pengajuan sesuai filter.</td></tr>@endforelse
        </tbody></table></div>
        {{ $applications->links() }}
    </div></section>
@endsection
