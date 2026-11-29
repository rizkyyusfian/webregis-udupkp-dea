@extends('layouts.admin')

@section('title', 'Periode Registrasi | Administrator BKDD')

@section('content')
@php
    $createBag = $errors->getBag('period-create');
    $hasPeriodErrors = collect($errors->getBags())->contains(fn ($bag) => $bag->any());
    $dateInput = fn (mixed $value) => $value ? substr((string) $value, 0, 10) : '';
@endphp
<section class="admin-page" aria-labelledby="period-title">
    <div class="admin-page-heading"><div><h1 id="period-title">Data Periode</h1><p>Atur tanggal pendaftaran yang tampil kepada peserta dan pada beranda.</p></div><button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#createPeriod">Tambah Periode</button></div>

    @if ($hasPeriodErrors)
        <div class="alert alert-danger" role="alert" tabindex="-1"><strong>Periksa kembali formulir yang ditandai.</strong></div>
    @endif

    <div class="card admin-section-card"><div class="card-body">
        <div class="section-heading"><div><h2>Daftar periode</h2><p>{{ $periods->count() }} periode tersimpan.</p></div></div>
        <div class="table-responsive"><table class="table admin-table align-middle mb-0">
            <thead><tr><th scope="col">Nama</th><th scope="col">Dibuka</th><th scope="col">Ditutup</th><th scope="col">Penggunaan</th><th scope="col">Status</th><th scope="col">Tindakan</th></tr></thead>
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
                <tr><td colspan="6"><div class="empty-state compact"><strong>Belum ada periode</strong><p>Gunakan tombol Tambah Periode untuk membuka formulir.</p></div></td></tr>
            @endforelse
            </tbody>
        </table></div>
    </div></div>
</section>

<div class="modal fade" id="createPeriod" tabindex="-1" aria-labelledby="createPeriodTitle" aria-describedby="createPeriodHelp" aria-hidden="true" data-modal-open="{{ $createBag->any() ? 'true' : 'false' }}">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable"><div class="modal-content">
        <div class="modal-header"><h2 class="modal-title fs-5" id="createPeriodTitle">Tambah Periode</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
        <p class="px-3 pt-3 mb-0 text-secondary" id="createPeriodHelp">Jam buka otomatis 00.00 dan jam tutup 23.59 WIT.</p>
        <form method="post" action="{{ route('admin.periods.store') }}">@csrf
            <div class="modal-body row g-3 m-0">
            <div class="col-12"><label class="form-label" for="period-create-name">Nama periode</label><input @class(['form-control', 'is-invalid' => $createBag->has('nama')]) id="period-create-name" name="nama" value="{{ $createBag->any() ? old('nama') : '' }}" autocomplete="off" maxlength="255" placeholder="Contoh: Registrasi UD-UPKP 2027…" required>@if ($createBag->has('nama'))<div class="invalid-feedback">{{ $createBag->first('nama') }}</div>@endif</div>
            <div class="col-sm-6"><label class="form-label" for="period-create-opens-at">Dibuka</label><input @class(['form-control', 'is-invalid' => $createBag->has('dibuka_pada')]) id="period-create-opens-at" type="date" name="dibuka_pada" value="{{ $createBag->any() ? $dateInput(old('dibuka_pada')) : '' }}" required>@if ($createBag->has('dibuka_pada'))<div class="invalid-feedback">{{ $createBag->first('dibuka_pada') }}</div>@endif</div>
            <div class="col-sm-6"><label class="form-label" for="period-create-closes-at">Ditutup</label><input @class(['form-control', 'is-invalid' => $createBag->has('ditutup_pada')]) id="period-create-closes-at" type="date" name="ditutup_pada" value="{{ $createBag->any() ? $dateInput(old('ditutup_pada')) : '' }}" required>@if ($createBag->has('ditutup_pada'))<div class="invalid-feedback">{{ $createBag->first('ditutup_pada') }}</div>@endif</div>
            <div class="col-12"><div class="form-check mb-2"><input @class(['form-check-input', 'is-invalid' => $createBag->has('aktif')]) id="period-create-is-active" type="checkbox" name="aktif" value="1" @checked($createBag->any() && old('aktif'))><label class="form-check-label" for="period-create-is-active">Aktifkan periode</label>@if($createBag->has('aktif'))<div class="invalid-feedback">{{ $createBag->first('aktif') }}</div>@endif</div></div>
            </div><div class="modal-footer"><button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary" type="submit">Tambah Periode</button></div>
        </form>
    </div></div>
</div>

@foreach($periods as $period)
    @php $editBag = $errors->getBag('period-'.$period->id); @endphp
    <div class="modal fade" id="editPeriod{{ $period->id }}" tabindex="-1" aria-labelledby="editPeriod{{ $period->id }}Title" aria-hidden="true" data-modal-open="{{ $editBag->any() ? 'true' : 'false' }}">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable"><div class="modal-content">
            <div class="modal-header"><h2 class="modal-title fs-5" id="editPeriod{{ $period->id }}Title">Edit periode</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <form method="post" action="{{ route('admin.periods.update', $period) }}">@csrf @method('PUT')
                <div class="modal-body vstack gap-3">
                    <div><label class="form-label" for="period-{{ $period->id }}-name">Nama periode</label><input @class(['form-control', 'is-invalid' => $editBag->has('nama')]) id="period-{{ $period->id }}-name" name="nama" value="{{ $editBag->any() ? old('nama') : $period->nama }}" required>@if($editBag->has('nama'))<div class="invalid-feedback">{{ $editBag->first('nama') }}</div>@endif</div>
                    <div class="row g-3"><div class="col-sm-6"><label class="form-label" for="period-{{ $period->id }}-opens-at">Dibuka</label><input @class(['form-control', 'is-invalid' => $editBag->has('dibuka_pada')]) id="period-{{ $period->id }}-opens-at" type="date" name="dibuka_pada" value="{{ $editBag->any() ? $dateInput(old('dibuka_pada')) : $period->dibuka_pada->timezone('Asia/Jayapura')->format('Y-m-d') }}" required>@if($editBag->has('dibuka_pada'))<div class="invalid-feedback">{{ $editBag->first('dibuka_pada') }}</div>@endif</div><div class="col-sm-6"><label class="form-label" for="period-{{ $period->id }}-closes-at">Ditutup</label><input @class(['form-control', 'is-invalid' => $editBag->has('ditutup_pada')]) id="period-{{ $period->id }}-closes-at" type="date" name="ditutup_pada" value="{{ $editBag->any() ? $dateInput(old('ditutup_pada')) : $period->ditutup_pada->timezone('Asia/Jayapura')->format('Y-m-d') }}" required>@if($editBag->has('ditutup_pada'))<div class="invalid-feedback">{{ $editBag->first('ditutup_pada') }}</div>@endif</div></div>
                    <div class="form-check"><input @class(['form-check-input', 'is-invalid' => $editBag->has('aktif')]) id="period-{{ $period->id }}-is-active" type="checkbox" name="aktif" value="1" @checked($editBag->any() ? old('aktif') : $period->aktif)><label class="form-check-label" for="period-{{ $period->id }}-is-active">Periode aktif</label>@if($editBag->has('aktif'))<div class="invalid-feedback">{{ $editBag->first('aktif') }}</div>@endif</div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary" type="submit">Simpan perubahan</button></div>
            </form>
        </div></div>
    </div>
@endforeach
@endsection
