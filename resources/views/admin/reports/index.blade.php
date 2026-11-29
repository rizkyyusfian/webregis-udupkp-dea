@extends('layouts.admin')

@section('title', 'Laporan Registrasi | Administrator BKDD')

@section('content')
    <section class="admin-page" aria-labelledby="report-title">
        <div class="admin-page-heading"><div><h1 id="report-title">Laporan registrasi</h1><p>{{ $applications->total() }} pendaftaran sesuai filter. Gunakan filter sebelum mengunduh laporan.</p></div></div>
        @if ($errors->any())<div class="alert alert-danger" role="alert" tabindex="-1"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

        <form class="card admin-section-card mb-4" method="get"><div class="card-body"><h2 class="h5">Filter laporan</h2><div class="row g-3">
            <div class="col-md-4 col-xl-3"><label class="form-label" for="report-period">Periode</label><select class="form-select" id="report-period" name="periode_id"><option value="">Semua periode</option>@foreach ($periods as $period)<option value="{{ $period->id }}" @selected((int) request('periode_id') === $period->id)>{{ $period->nama }}</option>@endforeach</select></div>
            <div class="col-md-4 col-xl-3"><label class="form-label" for="report-category">Kategori</label><select class="form-select" id="report-category" name="kategori_id"><option value="">Semua kategori</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected((int) request('kategori_id') === $category->id)>{{ $category->nama }}</option>@endforeach</select></div>
            <div class="col-md-4 col-xl-3"><label class="form-label" for="report-level">Jenjang UPKP</label><select class="form-select" id="report-level" name="jenjang_upkp_id"><option value="">Semua jenjang</option>@foreach ($levels as $level)<option value="{{ $level->id }}" @selected((int) request('jenjang_upkp_id') === $level->id)>{{ $level->nama }}</option>@endforeach</select></div>
            <div class="col-md-4 col-xl-3"><label class="form-label" for="report-status">Status</label><select class="form-select" id="report-status" name="status"><option value="">Semua status</option>@foreach ($statuses as $status)<option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>@endforeach</select></div>
            <div class="col-md-4"><label class="form-label" for="report-institution">Instansi</label><input class="form-control" id="report-institution" name="institution" value="{{ request('institution') }}"></div>
            <div class="col-md-4"><label class="form-label" for="report-from">Dikirim mulai</label><input class="form-control" id="report-from" type="date" name="submitted_from" value="{{ request('submitted_from') }}"></div>
            <div class="col-md-4"><label class="form-label" for="report-to">Dikirim sampai</label><input class="form-control" id="report-to" type="date" name="submitted_to" value="{{ request('submitted_to') }}"></div>
            <div class="col-12 d-flex flex-wrap gap-2"><button class="btn btn-primary" type="submit">Terapkan filter</button><a class="btn btn-outline-secondary" href="{{ route('admin.reports.index') }}">Reset</a><a class="btn btn-outline-primary ms-lg-auto" href="{{ route('admin.reports.excel', request()->query()) }}">Ekspor Excel</a><a class="btn btn-outline-primary" target="_blank" rel="noopener" href="{{ route('admin.reports.pdf', request()->query()) }}">PDF daftar</a></div>
        </div></div></form>

        <div class="table-responsive"><table class="table admin-table table-hover align-middle"><thead><tr><th scope="col">Kode</th><th scope="col">Nama / NIP</th><th scope="col">Instansi / Unit</th><th scope="col">Periode</th><th scope="col">Kategori</th><th scope="col">Status</th><th scope="col">Dikirim</th><th scope="col">Tindakan</th></tr></thead><tbody>
            @forelse ($applications as $application)
                @php $profile = $application->participant->participantProfile; @endphp
                <tr><td><strong class="text-nowrap">{{ $application->kode ?? '—' }}</strong></td><td>{{ $profile?->display_name ?? $application->participant->name }}<br><small class="text-nowrap">{{ $application->participant->nip }}</small></td><td>{{ $profile?->institution?->nama ?? $profile?->nama_instansi_luar ?? '—' }}<br><small>{{ $profile?->workUnit?->nama ?? $profile?->nama_unit_kerja_luar ?? '—' }}</small></td><td>{{ $application->period->nama }}</td><td>{{ $application->category->nama }}<br><small>{{ $application->upkpLevel?->nama }}</small></td><td><span class="status-pill status-{{ $application->status->value }}">{{ $application->status->label() }}</span></td><td>@if($application->dikirim_pada)<span class="text-nowrap">{{ $application->dikirim_pada->timezone('Asia/Jayapura')->format('d-m-Y') }}</span><br><small class="text-nowrap">{{ $application->dikirim_pada->timezone('Asia/Jayapura')->format('H.i') }} WIT</small>@else—@endif</td><td><div class="table-actions"><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.reports.detail', $application) }}">Detail</a><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.applications.history', ['registration' => $application, 'from' => 'reports']) }}">Riwayat</a></div></td></tr>
            @empty<tr><td colspan="8" class="text-center text-secondary">Belum ada pengajuan sesuai filter.</td></tr>@endforelse
        </tbody></table></div>
        {{ $applications->links() }}
    </section>
@endsection
