@extends('layouts.admin')

@section('title', 'Periode Registrasi | Administrator BKDD')

@section('content')
@php
    $createBag = $errors->getBag('period-create');
    $hasPeriodErrors = collect($errors->getBags())->contains(fn ($bag) => $bag->any());
    $dateInput = fn (mixed $value) => $value ? substr((string) $value, 0, 10) : '';
@endphp
<section class="admin-page" aria-labelledby="period-title">
    <div class="admin-page-heading"><div><h1 id="period-title">Data Periode</h1><p>Atur tanggal pendaftaran yang tampil kepada peserta dan pada beranda.</p></div></div>

    @if ($hasPeriodErrors)
        <div class="alert alert-danger" role="alert"><strong>Periksa kembali formulir yang ditandai.</strong></div>
    @endif

    <div class="card admin-section-card mb-4"><div class="card-body">
        <div class="section-heading"><div><h2>Tambah periode</h2><p>Jam buka otomatis 00.00 dan jam tutup 23.59 WIT.</p></div></div>
        <form class="row g-3" method="post" action="{{ route('admin.periods.store') }}">@csrf
            <div class="col-lg-4"><label class="form-label" for="period-create-name">Nama periode</label><input @class(['form-control', 'is-invalid' => $createBag->has('nama')]) id="period-create-name" name="nama" value="{{ $createBag->any() ? old('nama') : '' }}" placeholder="Contoh: Registrasi UD-UPKP 2027" required>@if ($createBag->has('nama'))<div class="invalid-feedback">{{ $createBag->first('nama') }}</div>@endif</div>
            <div class="col-md-4 col-lg-3"><label class="form-label" for="period-create-opens-at">Dibuka</label><input @class(['form-control', 'is-invalid' => $createBag->has('dibuka_pada')]) id="period-create-opens-at" type="date" name="dibuka_pada" value="{{ $createBag->any() ? $dateInput(old('dibuka_pada')) : '' }}" required>@if ($createBag->has('dibuka_pada'))<div class="invalid-feedback">{{ $createBag->first('dibuka_pada') }}</div>@endif</div>
            <div class="col-md-4 col-lg-3"><label class="form-label" for="period-create-closes-at">Ditutup</label><input @class(['form-control', 'is-invalid' => $createBag->has('ditutup_pada')]) id="period-create-closes-at" type="date" name="ditutup_pada" value="{{ $createBag->any() ? $dateInput(old('ditutup_pada')) : '' }}" required>@if ($createBag->has('ditutup_pada'))<div class="invalid-feedback">{{ $createBag->first('ditutup_pada') }}</div>@endif</div>
            <div class="col-md-4 col-lg-2 d-flex align-items-end"><div class="form-check mb-2"><input class="form-check-input" id="period-create-is-active" type="checkbox" name="aktif" value="1" @checked($createBag->any() && old('aktif'))><label class="form-check-label" for="period-create-is-active">Aktifkan</label></div></div>
            <div class="col-12"><button class="btn btn-primary" type="submit">Simpan periode</button></div>
        </form>
    </div></div>

    <div class="card admin-section-card"><div class="card-body">
        <div class="section-heading"><div><h2>Daftar periode</h2><p>{{ $periods->count() }} periode tersimpan.</p></div></div>
        <div class="table-responsive"><table class="table admin-table align-middle mb-0">
            <thead><tr><th>Nama</th><th>Dibuka</th><th>Ditutup</th><th>Penggunaan</th><th>Status</th><th>Tindakan</th></tr></thead>
            <tbody>
            @forelse($periods as $period)
                <tr>
                    <td><strong>{{ $period->nama }}</strong></td>
                    <td>{{ $period->dibuka_pada->timezone('Asia/Jayapura')->format('d M Y') }}</td>
                    <td>{{ $period->ditutup_pada->timezone('Asia/Jayapura')->format('d M Y') }}</td>
                    <td>{{ $period->usage_count }}</td>
                    <td><span class="status-pill {{ $period->aktif ? 'status-verified' : 'status-cancelled' }}">{{ $period->aktif ? 'Aktif' : 'Nonaktif' }}</span></td>
                    <td><div class="table-actions"><button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="modal" data-bs-target="#editPeriod{{ $period->id }}">Edit</button>@if($period->aktif)<form method="post" action="{{ route('admin.periods.deactivate', $period) }}" onsubmit="return confirm('Nonaktifkan periode ini? Data dan riwayat tetap disimpan.')">@csrf @method('PATCH')<button class="btn btn-sm btn-outline-danger" type="submit">Nonaktifkan</button></form>@endif</div></td>
                </tr>
            @empty
                <tr><td colspan="6"><div class="empty-state compact"><strong>Belum ada periode</strong><p>Tambahkan periode melalui formulir di atas.</p></div></td></tr>
            @endforelse
            </tbody>
        </table></div>
    </div></div>
</section>

@foreach($periods as $period)
    @php $editBag = $errors->getBag('period-'.$period->id); @endphp
    <div class="modal fade" id="editPeriod{{ $period->id }}" tabindex="-1" aria-labelledby="editPeriod{{ $period->id }}Title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
            <div class="modal-header"><h2 class="modal-title fs-5" id="editPeriod{{ $period->id }}Title">Edit periode</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <form method="post" action="{{ route('admin.periods.update', $period) }}">@csrf @method('PUT')
                <div class="modal-body vstack gap-3">
                    <div><label class="form-label" for="period-{{ $period->id }}-name">Nama periode</label><input @class(['form-control', 'is-invalid' => $editBag->has('nama')]) id="period-{{ $period->id }}-name" name="nama" value="{{ $editBag->any() ? old('nama') : $period->nama }}" required>@if($editBag->has('nama'))<div class="invalid-feedback">{{ $editBag->first('nama') }}</div>@endif</div>
                    <div class="row g-3"><div class="col-sm-6"><label class="form-label" for="period-{{ $period->id }}-opens-at">Dibuka</label><input @class(['form-control', 'is-invalid' => $editBag->has('dibuka_pada')]) id="period-{{ $period->id }}-opens-at" type="date" name="dibuka_pada" value="{{ $editBag->any() ? $dateInput(old('dibuka_pada')) : $period->dibuka_pada->timezone('Asia/Jayapura')->format('Y-m-d') }}" required></div><div class="col-sm-6"><label class="form-label" for="period-{{ $period->id }}-closes-at">Ditutup</label><input @class(['form-control', 'is-invalid' => $editBag->has('ditutup_pada')]) id="period-{{ $period->id }}-closes-at" type="date" name="ditutup_pada" value="{{ $editBag->any() ? $dateInput(old('ditutup_pada')) : $period->ditutup_pada->timezone('Asia/Jayapura')->format('Y-m-d') }}" required></div></div>
                    <div class="form-check"><input class="form-check-input" id="period-{{ $period->id }}-is-active" type="checkbox" name="aktif" value="1" @checked($editBag->any() ? old('aktif') : $period->aktif)><label class="form-check-label" for="period-{{ $period->id }}-is-active">Periode aktif</label></div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary" type="submit">Simpan perubahan</button></div>
            </form>
        </div></div>
    </div>
@endforeach
@endsection
