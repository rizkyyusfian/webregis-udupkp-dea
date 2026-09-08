@extends('layouts.admin')

@section('title', 'Periode Registrasi | Administrator BKDD')

@section('content')
    @php
        $createBag = $errors->getBag('period-create');
        $hasPeriodErrors = collect($errors->getBags())->contains(fn ($bag) => $bag->any());
        $dateInput = fn (mixed $value) => $value ? substr((string) $value, 0, 10) : '';
    @endphp
    <section class="py-5" aria-labelledby="period-title">
        <div class="container">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                <div><h1 class="h2 text-primary mb-1" id="period-title">Data Periode</h1><p class="text-secondary mb-0">Atur tanggal pendaftaran yang tampil kepada peserta dan pada beranda.</p></div>
            </div>

            @if ($hasPeriodErrors)
                <div class="alert alert-danger" role="alert" id="period-error-summary" tabindex="-1"><strong>Periksa kembali formulir yang ditandai.</strong></div>
            @endif

            <div class="card info-card mb-4"><div class="card-body p-4">
                <h2 class="h5">Tambah periode</h2>
                <form class="row g-3" method="post" action="{{ route('admin.periods.store') }}">@csrf
                    <div class="col-lg-4">
                        <label class="form-label" for="period-create-name">Nama periode</label>
                        <input @class(['form-control', 'is-invalid' => $createBag->has('name')]) id="period-create-name" name="name" value="{{ $createBag->any() ? old('name') : '' }}" required @if ($createBag->has('name')) aria-invalid="true" aria-describedby="period-create-name-error" @endif>
                        @if ($createBag->has('name'))<div class="invalid-feedback" id="period-create-name-error">{{ $createBag->first('name') }}</div>@endif
                    </div>
                    <div class="col-md-4 col-lg-3">
                        <label class="form-label" for="period-create-opens-at">Dibuka</label>
                        <input @class(['form-control', 'is-invalid' => $createBag->has('opens_at')]) id="period-create-opens-at" type="date" name="opens_at" value="{{ $createBag->any() ? $dateInput(old('opens_at')) : '' }}" required @if ($createBag->has('opens_at')) aria-invalid="true" aria-describedby="period-create-opens-at-error" @endif>
                        @if ($createBag->has('opens_at'))<div class="invalid-feedback" id="period-create-opens-at-error">{{ $createBag->first('opens_at') }}</div>@endif
                    </div>
                    <div class="col-md-4 col-lg-3">
                        <label class="form-label" for="period-create-closes-at">Ditutup</label>
                        <input @class(['form-control', 'is-invalid' => $createBag->has('closes_at')]) id="period-create-closes-at" type="date" name="closes_at" value="{{ $createBag->any() ? $dateInput(old('closes_at')) : '' }}" required @if ($createBag->has('closes_at')) aria-invalid="true" aria-describedby="period-create-closes-at-error" @endif>
                        @if ($createBag->has('closes_at'))<div class="invalid-feedback" id="period-create-closes-at-error">{{ $createBag->first('closes_at') }}</div>@endif
                    </div>
                    <div class="col-md-4 col-lg-2 d-flex align-items-end"><div class="form-check mb-2">
                        <input @class(['form-check-input', 'is-invalid' => $createBag->has('is_active')]) id="period-create-is-active" type="checkbox" name="is_active" value="1" @checked($createBag->any() && old('is_active')) @if ($createBag->has('is_active')) aria-invalid="true" aria-describedby="period-create-is-active-error" @endif>
                        <label class="form-check-label" for="period-create-is-active">Aktifkan</label>
                        @if ($createBag->has('is_active'))<div class="invalid-feedback" id="period-create-is-active-error">{{ $createBag->first('is_active') }}</div>@endif
                    </div></div>
                    <div class="col-12"><button class="btn btn-primary" type="submit">Simpan periode</button></div>
                </form>
            </div></div>

            <div class="vstack gap-3">
                @forelse ($periods as $period)
                    @php
                        $editBag = $errors->getBag('period-'.$period->id);
                    @endphp
                    <article class="card"><div class="card-body p-4">
                        <div class="d-flex justify-content-between gap-3"><div><h2 class="h5 mb-1">{{ $period->name }}</h2><p class="text-secondary mb-1">{{ $period->opens_at->timezone('Asia/Jayapura')->format('d/m/Y') }}–{{ $period->closes_at->timezone('Asia/Jayapura')->format('d/m/Y') }}</p><small class="text-secondary">{{ $period->usage_count }} penggunaan terkait</small></div><span class="badge {{ $period->is_active ? 'text-bg-success' : 'text-bg-secondary' }} align-self-start">{{ $period->is_active ? 'Aktif' : 'Nonaktif' }}</span></div>
                        <form class="row g-2 mt-2" method="post" action="{{ route('admin.periods.update', $period) }}">@csrf @method('PUT')
                            <div class="col-lg-4"><label class="visually-hidden" for="period-{{ $period->id }}-name">Nama</label><input @class(['form-control', 'is-invalid' => $editBag->has('name')]) id="period-{{ $period->id }}-name" name="name" value="{{ $editBag->any() ? old('name') : $period->name }}" required @if ($editBag->has('name')) aria-invalid="true" aria-describedby="period-{{ $period->id }}-name-error" @endif>@if ($editBag->has('name'))<div class="invalid-feedback" id="period-{{ $period->id }}-name-error">{{ $editBag->first('name') }}</div>@endif</div>
                            <div class="col-md-4 col-lg-3"><label class="visually-hidden" for="period-{{ $period->id }}-opens-at">Dibuka</label><input @class(['form-control', 'is-invalid' => $editBag->has('opens_at')]) id="period-{{ $period->id }}-opens-at" type="date" name="opens_at" value="{{ $editBag->any() ? $dateInput(old('opens_at')) : $period->opens_at->timezone('Asia/Jayapura')->format('Y-m-d') }}" required @if ($editBag->has('opens_at')) aria-invalid="true" aria-describedby="period-{{ $period->id }}-opens-at-error" @endif>@if ($editBag->has('opens_at'))<div class="invalid-feedback" id="period-{{ $period->id }}-opens-at-error">{{ $editBag->first('opens_at') }}</div>@endif</div>
                            <div class="col-md-4 col-lg-3"><label class="visually-hidden" for="period-{{ $period->id }}-closes-at">Ditutup</label><input @class(['form-control', 'is-invalid' => $editBag->has('closes_at')]) id="period-{{ $period->id }}-closes-at" type="date" name="closes_at" value="{{ $editBag->any() ? $dateInput(old('closes_at')) : $period->closes_at->timezone('Asia/Jayapura')->format('Y-m-d') }}" required @if ($editBag->has('closes_at')) aria-invalid="true" aria-describedby="period-{{ $period->id }}-closes-at-error" @endif>@if ($editBag->has('closes_at'))<div class="invalid-feedback" id="period-{{ $period->id }}-closes-at-error">{{ $editBag->first('closes_at') }}</div>@endif</div>
                            <div class="col-12 d-flex justify-content-between align-items-start gap-3"><div class="form-check"><input @class(['form-check-input', 'is-invalid' => $editBag->has('is_active')]) id="period-{{ $period->id }}-is-active" type="checkbox" name="is_active" value="1" @checked($editBag->any() ? old('is_active') : $period->is_active) @if ($editBag->has('is_active')) aria-invalid="true" aria-describedby="period-{{ $period->id }}-is-active-error" @endif><label class="form-check-label" for="period-{{ $period->id }}-is-active">Periode aktif</label>@if ($editBag->has('is_active'))<div class="invalid-feedback" id="period-{{ $period->id }}-is-active-error">{{ $editBag->first('is_active') }}</div>@endif</div><button class="btn btn-outline-primary" type="submit">Simpan perubahan</button></div>
                        </form>
                        @if ($period->is_active)<form class="mt-3" method="post" action="{{ route('admin.periods.deactivate', $period) }}" onsubmit="return confirm('Nonaktifkan periode ini? Data dan riwayat tetap disimpan.')">@csrf @method('PATCH')<button class="btn btn-outline-danger btn-sm" type="submit">Nonaktifkan</button></form>@endif
                    </div></article>
                @empty
                    <div class="alert alert-info">Belum ada periode registrasi.</div>
                @endforelse
            </div>
        </div>
    </section>
@endsection
