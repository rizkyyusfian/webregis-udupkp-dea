@extends('layouts.admin')

@section('title', 'Data Pendaftaran Peserta | Administrator BKDD')

@section('content')
    <section class="py-5" aria-labelledby="applications-title"><div class="container">
        <div class="d-flex flex-wrap justify-content-between gap-3 align-items-center mb-4"><div><h1 class="h2 text-primary mb-1" id="applications-title">Data Pendaftaran Peserta</h1><p class="text-secondary mb-0">Temukan pendaftaran dan lanjutkan pemeriksaan administrasi.</p></div></div>

        <form class="card info-card mb-4" method="get"><div class="card-body p-4"><h2 class="h5">Filter pengajuan</h2><div class="row g-3">
            <div class="col-md-4 col-xl-3"><label class="form-label" for="filter-period">Periode</label><select class="form-select" id="filter-period" name="period_id"><option value="">Semua periode</option>@foreach ($periods as $period)<option value="{{ $period->id }}" @selected((int) request('period_id') === $period->id)>{{ $period->name }}</option>@endforeach</select></div>
            <div class="col-md-4 col-xl-3"><label class="form-label" for="filter-category">Kategori</label><select class="form-select" id="filter-category" name="category_id"><option value="">Semua kategori</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected((int) request('category_id') === $category->id)>{{ $category->name }}</option>@endforeach</select></div>
            <div class="col-md-4 col-xl-3"><label class="form-label" for="filter-level">Jenjang</label><select class="form-select" id="filter-level" name="upkp_level_id"><option value="">Semua jenjang</option>@foreach ($levels as $level)<option value="{{ $level->id }}" @selected((int) request('upkp_level_id') === $level->id)>{{ $level->name }}</option>@endforeach</select></div>
            <div class="col-md-4 col-xl-3"><label class="form-label" for="filter-status">Status</label><select class="form-select" id="filter-status" name="status"><option value="">Semua status</option>@foreach ($statuses as $status)<option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>@endforeach</select></div>
            <div class="col-md-4"><label class="form-label" for="filter-institution">Instansi</label><input class="form-control" id="filter-institution" name="institution" value="{{ request('institution') }}"></div>
            <div class="col-md-4"><label class="form-label" for="filter-from">Dikirim mulai</label><input class="form-control" id="filter-from" type="date" name="submitted_from" value="{{ request('submitted_from') }}"></div>
            <div class="col-md-4"><label class="form-label" for="filter-until">Dikirim sampai</label><input class="form-control" id="filter-until" type="date" name="submitted_until" value="{{ request('submitted_until') }}"></div>
            <div class="col-12 d-flex gap-2"><button class="btn btn-primary" type="submit">Terapkan filter</button><a class="btn btn-outline-secondary" href="{{ route('admin.applications.index') }}">Reset</a></div>
        </div></div></form>

        <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Kode/Nama</th><th>Periode</th><th>Kategori</th><th>Instansi</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
            @forelse ($applications as $application)
                <tr><td><strong>{{ $application->code ?? 'Belum berkode' }}</strong><br><small>{{ $application->participant->participantProfile?->display_name ?? $application->participant->name }}</small></td><td>{{ $application->period->name }}</td><td>{{ $application->category->name }}<br><small>{{ $application->upkpLevel?->name }}</small></td><td>{{ $application->participant->participantProfile?->workUnit?->name ?? $application->participant->participantProfile?->outside_institution_name ?? '—' }}</td><td><span class="status-pill status-{{ $application->status->value }}">{{ $application->status->label() }}</span></td><td>@if ($application->submissions_count)<div class="table-actions"><a class="btn btn-sm btn-primary" href="{{ route('admin.applications.review', $application) }}">Buka pemeriksaan</a><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.applications.review', $application) }}#riwayat">Lihat riwayat</a></div>@else<span class="text-secondary small">Belum pernah dikirim</span>@endif</td></tr>
            @empty<tr><td class="text-center text-secondary" colspan="6">Belum ada pengajuan sesuai filter.</td></tr>@endforelse
        </tbody></table></div>
        {{ $applications->links() }}
    </div></section>
@endsection
