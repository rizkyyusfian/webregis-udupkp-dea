@extends('layouts.admin')

@section('title', 'Data Pendaftaran Peserta | Administrator BKDD')

@section('content')
    <section class="admin-page" aria-labelledby="applications-title">
        <div class="admin-page-heading"><div><h1 id="applications-title">Data Pendaftaran Peserta</h1><p>Temukan pendaftaran dan lanjutkan pemeriksaan administrasi.</p></div></div>

        <form class="card admin-section-card mb-4" method="get"><div class="card-body"><h2 class="h5">Filter pengajuan</h2><div class="row g-3">
            <div class="col-md-4 col-xl-3"><label class="form-label" for="filter-period">Periode</label><select class="form-select" id="filter-period" name="periode_id"><option value="">Semua periode</option>@foreach ($periods as $period)<option value="{{ $period->id }}" @selected((int) request('periode_id') === $period->id)>{{ $period->nama }}</option>@endforeach</select></div>
            <div class="col-md-4 col-xl-3"><label class="form-label" for="filter-category">Kategori</label><select class="form-select" id="filter-category" name="kategori_id"><option value="">Semua kategori</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected((int) request('kategori_id') === $category->id)>{{ $category->nama }}</option>@endforeach</select></div>
            <div class="col-md-4 col-xl-3"><label class="form-label" for="filter-level">Jenjang</label><select class="form-select" id="filter-level" name="jenjang_upkp_id"><option value="">Semua jenjang</option>@foreach ($levels as $level)<option value="{{ $level->id }}" @selected((int) request('jenjang_upkp_id') === $level->id)>{{ $level->nama }}</option>@endforeach</select></div>
            <div class="col-md-4 col-xl-3"><label class="form-label" for="filter-status">Status</label><select class="form-select" id="filter-status" name="status"><option value="">Semua status</option>@foreach ($statuses as $status)<option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>@endforeach</select></div>
            <div class="col-md-4"><label class="form-label" for="filter-institution">Instansi</label><input class="form-control" id="filter-institution" name="institution" value="{{ request('institution') }}"></div>
            <div class="col-md-4"><label class="form-label" for="filter-from">Dikirim mulai</label><input class="form-control" id="filter-from" type="date" name="submitted_from" value="{{ request('submitted_from') }}"></div>
            <div class="col-md-4"><label class="form-label" for="filter-until">Dikirim sampai</label><input class="form-control" id="filter-until" type="date" name="submitted_until" value="{{ request('submitted_until') }}"></div>
            <div class="col-12 d-flex flex-wrap gap-2"><button class="btn btn-primary" type="submit">Terapkan filter</button><a class="btn btn-outline-secondary" href="{{ route('admin.applications.index') }}">Reset</a></div>
        </div></div></form>

        <div class="table-responsive"><table class="table admin-table align-middle"><thead><tr><th scope="col">Kode/Nama</th><th scope="col">Periode</th><th scope="col">Kategori</th><th scope="col">Instansi</th><th scope="col">Status</th><th scope="col">Aksi</th></tr></thead><tbody>
            @forelse ($applications as $application)
                <tr><td><strong class="text-nowrap">{{ $application->kode ?? 'Belum berkode' }}</strong><br><small>{{ $application->participant->participantProfile?->display_name ?? $application->participant->name }}</small></td><td>{{ $application->period->nama }}</td><td>{{ $application->category->nama }}<br><small>{{ $application->upkpLevel?->nama }}</small></td><td>{{ $application->participant->participantProfile?->workUnit?->nama ?? $application->participant->participantProfile?->nama_instansi_luar ?? '—' }}</td><td><span class="status-pill status-{{ $application->status->value }}">{{ $application->status->label() }}</span></td><td>@if ($application->submissions_count)<div class="table-actions">@if($application->status->needsVerification())<a class="btn btn-sm btn-primary" href="{{ route('admin.applications.review', $application) }}">Verifikasi</a>@endif<a class="btn btn-sm btn-outline-primary" href="{{ route('admin.applications.history', $application) }}">Riwayat</a></div>@else<div class="table-actions"><span class="text-secondary small">Belum pernah dikirim</span><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.applications.history', $application) }}">Riwayat</a></div>@endif</td></tr>
            @empty<tr><td class="text-center text-secondary" colspan="6">Belum ada pengajuan sesuai filter.</td></tr>@endforelse
        </tbody></table></div>
        {{ $applications->links() }}
    </section>
@endsection
