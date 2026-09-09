@extends('layouts.admin')

@section('title', 'Laporan Registrasi | Administrator BKDD')

@section('content')
    <section class="py-5" aria-labelledby="report-title"><div class="container">
        <div class="d-flex flex-wrap justify-content-between gap-3 align-items-center mb-4"><div><h1 class="h2 text-primary mb-1" id="report-title">Laporan registrasi</h1><p class="text-secondary mb-0">{{ $applications->total() }} pendaftaran sesuai filter. Gunakan filter sebelum mengunduh laporan.</p></div></div>
        @if ($errors->any())<div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

        <form class="card info-card mb-4" method="get"><div class="card-body p-4"><h2 class="h5">Filter laporan</h2><div class="row g-3">
            <div class="col-md-4 col-xl-3"><label class="form-label" for="report-period">Periode</label><select class="form-select" id="report-period" name="periode_id"><option value="">Semua periode</option>@foreach ($periods as $period)<option value="{{ $period->id }}" @selected((int) request('periode_id') === $period->id)>{{ $period->nama }}</option>@endforeach</select></div>
            <div class="col-md-4 col-xl-3"><label class="form-label" for="report-category">Kategori</label><select class="form-select" id="report-category" name="kategori_id"><option value="">Semua kategori</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected((int) request('kategori_id') === $category->id)>{{ $category->nama }}</option>@endforeach</select></div>
            <div class="col-md-4 col-xl-3"><label class="form-label" for="report-level">Jenjang UPKP</label><select class="form-select" id="report-level" name="jenjang_upkp_id"><option value="">Semua jenjang</option>@foreach ($levels as $level)<option value="{{ $level->id }}" @selected((int) request('jenjang_upkp_id') === $level->id)>{{ $level->nama }}</option>@endforeach</select></div>
            <div class="col-md-4 col-xl-3"><label class="form-label" for="report-status">Status</label><select class="form-select" id="report-status" name="status"><option value="">Semua status</option>@foreach ($statuses as $status)<option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>@endforeach</select></div>
            <div class="col-md-4"><label class="form-label" for="report-institution">Instansi</label><input class="form-control" id="report-institution" name="institution" value="{{ request('institution') }}"></div>
            <div class="col-md-4"><label class="form-label" for="report-from">Dikirim mulai</label><input class="form-control" id="report-from" type="date" name="submitted_from" value="{{ request('submitted_from') }}"></div>
            <div class="col-md-4"><label class="form-label" for="report-to">Dikirim sampai</label><input class="form-control" id="report-to" type="date" name="submitted_to" value="{{ request('submitted_to') }}"></div>
            <div class="col-12 d-flex flex-wrap gap-2"><button class="btn btn-primary" type="submit">Terapkan filter</button><a class="btn btn-outline-secondary" href="{{ route('admin.reports.index') }}">Reset</a><a class="btn btn-success ms-lg-auto" href="{{ route('admin.reports.excel', request()->query()) }}">Ekspor Excel</a><a class="btn btn-outline-primary" target="_blank" rel="noopener" href="{{ route('admin.reports.pdf', request()->query()) }}">PDF daftar</a></div>
        </div></div></form>

        <div class="table-responsive"><table class="table table-hover align-middle"><thead><tr><th>Kode</th><th>Nama / NIP</th><th>Instansi / Unit</th><th>Periode</th><th>Kategori</th><th>Status</th><th>Dikirim</th><th>Riwayat</th></tr></thead><tbody>
            @forelse ($applications as $application)
                @php $profile = $application->participant->participantProfile; @endphp
                <tr><td><strong>{{ $application->kode ?? '—' }}</strong></td><td>{{ $profile?->display_name ?? $application->participant->name }}<br><small>{{ $application->participant->nip }}</small></td><td>{{ $profile?->institution?->nama ?? $profile?->nama_instansi_luar ?? '—' }}<br><small>{{ $profile?->workUnit?->nama ?? $profile?->nama_unit_kerja_luar ?? '—' }}</small></td><td>{{ $application->period->nama }}</td><td>{{ $application->category->nama }}<br><small>{{ $application->upkpLevel?->nama }}</small></td><td>{{ $application->status->label() }}</td><td>{{ $application->dikirim_pada ? $application->dikirim_pada->timezone('Asia/Jayapura')->format('d-m-Y H.i').' WIT' : '—' }}</td><td>@if ($application->latestSubmission)<div class="table-actions"><a class="btn btn-sm btn-primary" href="{{ route('admin.applications.review', $application) }}">Verifikasi</a><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.applications.history', $application) }}">Riwayat</a></div>@else<span class="text-secondary">—</span>@endif</td></tr>
            @empty<tr><td colspan="8" class="text-center text-secondary">Belum ada pengajuan sesuai filter.</td></tr>@endforelse
        </tbody></table></div>
        {{ $applications->links() }}
    </div></section>
@endsection
