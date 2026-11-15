@extends('layouts.admin')

@section('title', 'Data Referensi | Administrator BKDD')

@section('content')
<section class="admin-page" aria-labelledby="reference-title">
    <div class="admin-page-heading">
        <div>
            <h1 id="reference-title">Data Referensi</h1>
            <p>Kelola pilihan OPD, pangkat dan golongan, eselon, serta pendidikan yang digunakan peserta.</p>
        </div>
    </div>

    @php $referenceErrors = collect($errors->getBags())->flatMap(fn ($bag) => $bag->all()); @endphp
    @if($referenceErrors->isNotEmpty())
        <div class="alert alert-danger" role="alert" tabindex="-1"><strong>Perubahan referensi belum disimpan.</strong><ul class="mb-0">@foreach($referenceErrors as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    <div class="reference-grid">
        <article class="card admin-section-card reference-panel" data-reference-panel>
            <div class="card-body">
                <div class="section-heading">
                    <div><h2>OPD Kabupaten Sorong</h2><p>{{ $opds->where('aktif', true)->count() }} aktif dari {{ $opds->count() }} data</p></div>
                    <label class="reference-search"><span class="visually-hidden">Cari OPD</span><input class="form-control" type="search" placeholder="Cari OPD…" name="search" autocomplete="off" data-reference-search></label>
                </div>
                @php $formBag = $errors->getBag('opd-create'); @endphp<form class="reference-create-form" method="post" action="{{ route('admin.references.opds.store') }}">
                    @csrf
                    <label class="form-label" for="opd-create-name">Tambah OPD</label>
                    <div class="input-group"><input @class(['form-control', 'is-invalid' => $formBag->has('nama')]) id="opd-create-name" name="nama" value="{{ $formBag->any() ? old('nama') : '' }}" required maxlength="255" autocomplete="off" @if($formBag->has('nama')) aria-invalid="true" aria-describedby="opd-create-name-error" @endif><button class="btn btn-primary">Tambah</button></div>
                    @if($formBag->has('nama'))<div class="invalid-feedback d-block" id="opd-create-name-error">{{ $formBag->first('nama') }}</div>@endif
                </form>
                <div class="reference-list" data-reference-list>
                    @foreach($opds as $opd)
                        <div class="reference-row" data-reference-item data-search-text="{{ Str::lower($opd->nama) }}">
                            <div class="reference-copy"><strong>{{ $opd->nama }}</strong><span>{{ $opd->usage_count }} profil · {{ $opd->aktif ? 'Aktif' : 'Nonaktif' }}</span></div>
                            <div class="reference-actions">
                                @php $formBag = $errors->getBag('opd-'.$opd->id); @endphp<details @if($formBag->any()) open @endif><summary class="btn btn-sm btn-outline-primary">Edit</summary><form class="reference-edit-popover" method="post" action="{{ route('admin.references.opds.update', $opd) }}">@csrf @method('PUT')
                                        <label class="form-label" for="opd-{{ $opd->id }}">Nama OPD</label>
                                        <input @class(['form-control mb-2', 'is-invalid' => $formBag->has('nama')]) id="opd-{{ $opd->id }}" name="nama" value="{{ $formBag->any() ? old('nama') : $opd->nama }}" required autocomplete="off" @if($formBag->has('nama')) aria-invalid="true" @endif>@if($formBag->has('nama'))<div class="invalid-feedback">{{ $formBag->first('nama') }}</div>@endif
                                        <button class="btn btn-sm btn-primary">Simpan</button>
                                    </form>
                                </details>
                                <form method="post" action="{{ route($opd->aktif ? 'admin.references.opds.deactivate' : 'admin.references.opds.activate', $opd) }}" onsubmit="return confirm('Ubah status referensi ini? Data yang sudah menggunakannya tetap disimpan.')">@csrf @method('PATCH')<button class="btn btn-sm {{ $opd->aktif ? 'btn-outline-danger' : 'btn-outline-success' }}">{{ $opd->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>
                            </div>
                        </div>
                    @endforeach
                    <p class="reference-empty" data-reference-empty role="status" hidden>Tidak ada OPD yang cocok.</p>
                </div>
            </div>
        </article>

        <article class="card admin-section-card reference-panel" data-reference-panel>
            <div class="card-body">
                <div class="section-heading">
                    <div><h2>Pangkat dan golongan</h2><p>{{ $rankGrades->where('aktif', true)->count() }} aktif dari {{ $rankGrades->count() }} data</p></div>
                    <label class="reference-search"><span class="visually-hidden">Cari pangkat</span><input class="form-control" type="search" placeholder="Cari pangkat…" name="search" autocomplete="off" data-reference-search></label>
                </div>
                @php $formBag = $errors->getBag('rank-grade-create'); @endphp<form class="row g-2 reference-create-form" method="post" action="{{ route('admin.references.rank-grades.store') }}">@csrf
                    <div class="col-sm-5"><label class="form-label" for="rank-name">Pangkat</label><input @class(['form-control', 'is-invalid' => $formBag->has('nama')]) id="rank-name" name="nama" required value="{{ $formBag->any() ? old('nama') : '' }}" autocomplete="off" @if($formBag->has('nama')) aria-invalid="true" @endif>@if($formBag->has('nama'))<div class="invalid-feedback">{{ $formBag->first('nama') }}</div>@endif</div>
                    <div class="col-sm-3"><label class="form-label" for="rank-grade">Golongan</label><input @class(['form-control', 'is-invalid' => $formBag->has('golongan')]) id="rank-grade" name="golongan" placeholder="Contoh: III/a…" required value="{{ $formBag->any() ? old('golongan') : '' }}" autocomplete="off" @if($formBag->has('golongan')) aria-invalid="true" @endif>@if($formBag->has('golongan'))<div class="invalid-feedback">{{ $formBag->first('golongan') }}</div>@endif</div>
                    <div class="col-sm-2"><label class="form-label" for="rank-code">Kode</label><input @class(['form-control', 'is-invalid' => $formBag->has('kode')]) id="rank-code" name="kode" placeholder="Contoh: iii-a…" required value="{{ $formBag->any() ? old('kode') : '' }}" autocomplete="off" @if($formBag->has('kode')) aria-invalid="true" @endif>@if($formBag->has('kode'))<div class="invalid-feedback">{{ $formBag->first('kode') }}</div>@endif</div>
                    <div class="col-sm-2 d-flex align-items-end"><button class="btn btn-primary w-100">Tambah</button></div>
                </form>
                <div class="reference-list" data-reference-list>
                    @foreach($rankGrades as $item)
                        <div class="reference-row" data-reference-item data-search-text="{{ Str::lower($item->nama.' '.$item->golongan) }}">
                            <div class="reference-copy"><strong>{{ $item->nama }}</strong><span>{{ $item->golongan }} · {{ $item->usage_count }} profil · {{ $item->aktif ? 'Aktif' : 'Nonaktif' }}</span></div>
                            <div class="reference-actions">
                                @php $formBag = $errors->getBag('rank-grade-'.$item->id); @endphp<details @if($formBag->any()) open @endif><summary class="btn btn-sm btn-outline-primary">Edit</summary><form class="reference-edit-popover" method="post" action="{{ route('admin.references.rank-grades.update', $item) }}">@csrf @method('PUT')
                                    <label class="form-label" for="rank-name-{{ $item->id }}">Pangkat</label><input @class(['form-control mb-2', 'is-invalid' => $formBag->has('nama')]) id="rank-name-{{ $item->id }}" name="nama" value="{{ $formBag->any() ? old('nama') : $item->nama }}" required autocomplete="off" @if($formBag->has('nama')) aria-invalid="true" @endif>@if($formBag->has('nama'))<div class="invalid-feedback">{{ $formBag->first('nama') }}</div>@endif
                                    <label class="form-label" for="rank-grade-{{ $item->id }}">Golongan</label><input @class(['form-control mb-2', 'is-invalid' => $formBag->has('golongan')]) id="rank-grade-{{ $item->id }}" name="golongan" value="{{ $formBag->any() ? old('golongan') : $item->golongan }}" required autocomplete="off" @if($formBag->has('golongan')) aria-invalid="true" @endif>@if($formBag->has('golongan'))<div class="invalid-feedback">{{ $formBag->first('golongan') }}</div>@endif
                                    <input type="hidden" name="kode" value="{{ $item->kode }}"><button class="btn btn-sm btn-primary">Simpan</button>
                                </form></details>
                                <form method="post" action="{{ route($item->aktif ? 'admin.references.rank-grades.deactivate' : 'admin.references.rank-grades.activate', $item) }}" onsubmit="return confirm('Ubah status referensi ini? Data yang sudah menggunakannya tetap disimpan.')">@csrf @method('PATCH')<button class="btn btn-sm {{ $item->aktif ? 'btn-outline-danger' : 'btn-outline-success' }}">{{ $item->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>
                            </div>
                        </div>
                    @endforeach
                    <p class="reference-empty" data-reference-empty role="status" hidden>Tidak ada pangkat yang cocok.</p>
                </div>
            </div>
        </article>

        <article class="card admin-section-card reference-panel" data-reference-panel>
            <div class="card-body">
                <div class="section-heading">
                    <div><h2>Eselon</h2><p>{{ $eselon->where('aktif', true)->count() }} aktif dari {{ $eselon->count() }} data</p></div>
                    <label class="reference-search"><span class="visually-hidden">Cari eselon</span><input class="form-control" type="search" placeholder="Cari eselon…" name="search" autocomplete="off" data-reference-search></label>
                </div>
                @php $formBag = $errors->getBag('echelon-create'); @endphp<form class="row g-2 reference-create-form" method="post" action="{{ route('admin.references.eselon.store') }}">@csrf
                    <div class="col-sm-4"><label class="form-label" for="echelon-code">Eselon</label><input @class(['form-control', 'is-invalid' => $formBag->has('kode')]) id="echelon-code" name="kode" placeholder="Contoh: III.a…" required value="{{ $formBag->any() ? old('kode') : '' }}" autocomplete="off" @if($formBag->has('kode')) aria-invalid="true" @endif>@if($formBag->has('kode'))<div class="invalid-feedback">{{ $formBag->first('kode') }}</div>@endif</div>
                    <div class="col-sm-3"><label class="form-label" for="echelon-min">Golongan terendah</label><input @class(['form-control', 'is-invalid' => $formBag->has('golongan_minimum')]) id="echelon-min" name="golongan_minimum" placeholder="Contoh: IV/a…" required value="{{ $formBag->any() ? old('golongan_minimum') : '' }}" autocomplete="off" @if($formBag->has('golongan_minimum')) aria-invalid="true" @endif>@if($formBag->has('golongan_minimum'))<div class="invalid-feedback">{{ $formBag->first('golongan_minimum') }}</div>@endif</div>
                    <div class="col-sm-3"><label class="form-label" for="echelon-max">Golongan tertinggi</label><input @class(['form-control', 'is-invalid' => $formBag->has('golongan_maksimum')]) id="echelon-max" name="golongan_maksimum" placeholder="Contoh: IV/b…" required value="{{ $formBag->any() ? old('golongan_maksimum') : '' }}" autocomplete="off" @if($formBag->has('golongan_maksimum')) aria-invalid="true" @endif>@if($formBag->has('golongan_maksimum'))<div class="invalid-feedback">{{ $formBag->first('golongan_maksimum') }}</div>@endif</div>
                    <div class="col-sm-2 d-flex align-items-end"><button class="btn btn-primary w-100">Tambah</button></div>
                </form>
                <div class="reference-list" data-reference-list>
                    @foreach($eselon as $item)
                        <div class="reference-row" data-reference-item data-search-text="{{ Str::lower($item->kode.' '.$item->golongan_minimum.' '.$item->golongan_maksimum) }}">
                            <div class="reference-copy"><strong>Eselon {{ $item->kode }}</strong><span>{{ $item->golongan_minimum }}–{{ $item->golongan_maksimum }} · {{ $item->usage_count }} profil · {{ $item->aktif ? 'Aktif' : 'Nonaktif' }}</span></div>
                            <div class="reference-actions">
                                @php $formBag = $errors->getBag('echelon-'.$item->id); @endphp<details @if($formBag->any()) open @endif><summary class="btn btn-sm btn-outline-primary">Edit</summary><form class="reference-edit-popover" method="post" action="{{ route('admin.references.eselon.update', $item) }}">@csrf @method('PUT')
                                    <label class="form-label" for="echelon-min-{{ $item->id }}">Golongan terendah</label><input @class(['form-control mb-2', 'is-invalid' => $formBag->has('golongan_minimum')]) id="echelon-min-{{ $item->id }}" name="golongan_minimum" value="{{ $formBag->any() ? old('golongan_minimum') : $item->golongan_minimum }}" required autocomplete="off" @if($formBag->has('golongan_minimum')) aria-invalid="true" @endif>@if($formBag->has('golongan_minimum'))<div class="invalid-feedback">{{ $formBag->first('golongan_minimum') }}</div>@endif
                                    <label class="form-label" for="echelon-max-{{ $item->id }}">Golongan tertinggi</label><input @class(['form-control mb-2', 'is-invalid' => $formBag->has('golongan_maksimum')]) id="echelon-max-{{ $item->id }}" name="golongan_maksimum" value="{{ $formBag->any() ? old('golongan_maksimum') : $item->golongan_maksimum }}" required autocomplete="off" @if($formBag->has('golongan_maksimum')) aria-invalid="true" @endif>@if($formBag->has('golongan_maksimum'))<div class="invalid-feedback">{{ $formBag->first('golongan_maksimum') }}</div>@endif
                                    <input type="hidden" name="kode" value="{{ $item->kode }}"><button class="btn btn-sm btn-primary">Simpan</button>
                                </form></details>
                                <form method="post" action="{{ route($item->aktif ? 'admin.references.eselon.deactivate' : 'admin.references.eselon.activate', $item) }}" onsubmit="return confirm('Ubah status referensi ini? Data yang sudah menggunakannya tetap disimpan.')">@csrf @method('PATCH')<button class="btn btn-sm {{ $item->aktif ? 'btn-outline-danger' : 'btn-outline-success' }}">{{ $item->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>
                            </div>
                        </div>
                    @endforeach
                    <p class="reference-empty" data-reference-empty role="status" hidden>Tidak ada eselon yang cocok.</p>
                </div>
            </div>
        </article>

        <article class="card admin-section-card reference-panel" data-reference-panel>
            <div class="card-body">
                <div class="section-heading">
                    <div><h2>Pendidikan</h2><p>{{ $educationLevels->where('aktif', true)->count() }} aktif dari {{ $educationLevels->count() }} data</p></div>
                    <label class="reference-search"><span class="visually-hidden">Cari pendidikan</span><input class="form-control" type="search" placeholder="Cari pendidikan…" name="search" autocomplete="off" data-reference-search></label>
                </div>
                @php $formBag = $errors->getBag('education-create'); @endphp<form class="row g-2 reference-create-form" method="post" action="{{ route('admin.references.education.store') }}">@csrf
                    <div class="col-sm-7"><label class="form-label" for="education-name">Tingkat pendidikan</label><input @class(['form-control', 'is-invalid' => $formBag->has('nama')]) id="education-name" name="nama" required value="{{ $formBag->any() ? old('nama') : '' }}" autocomplete="off" @if($formBag->has('nama')) aria-invalid="true" @endif>@if($formBag->has('nama'))<div class="invalid-feedback">{{ $formBag->first('nama') }}</div>@endif</div>
                    <div class="col-sm-3"><label class="form-label" for="education-code">Kode</label><input @class(['form-control', 'is-invalid' => $formBag->has('kode')]) id="education-code" name="kode" placeholder="Contoh: s-1…" required value="{{ $formBag->any() ? old('kode') : '' }}" autocomplete="off" @if($formBag->has('kode')) aria-invalid="true" @endif>@if($formBag->has('kode'))<div class="invalid-feedback">{{ $formBag->first('kode') }}</div>@endif</div>
                    <div class="col-sm-2 d-flex align-items-end"><button class="btn btn-primary w-100">Tambah</button></div>
                </form>
                <div class="reference-list" data-reference-list>
                    @foreach($educationLevels as $item)
                        <div class="reference-row" data-reference-item data-search-text="{{ Str::lower($item->nama) }}">
                            <div class="reference-copy"><strong>{{ $item->nama }}</strong><span>{{ $item->usage_count }} profil · {{ $item->aktif ? 'Aktif' : 'Nonaktif' }}</span></div>
                            <div class="reference-actions">
                                @php $formBag = $errors->getBag('education-'.$item->id); @endphp<details @if($formBag->any()) open @endif><summary class="btn btn-sm btn-outline-primary">Edit</summary><form class="reference-edit-popover" method="post" action="{{ route('admin.references.education.update', $item) }}">@csrf @method('PUT')
                                    <label class="form-label" for="education-name-{{ $item->id }}">Tingkat pendidikan</label><input @class(['form-control mb-2', 'is-invalid' => $formBag->has('nama')]) id="education-name-{{ $item->id }}" name="nama" value="{{ $formBag->any() ? old('nama') : $item->nama }}" required autocomplete="off" @if($formBag->has('nama')) aria-invalid="true" @endif>@if($formBag->has('nama'))<div class="invalid-feedback">{{ $formBag->first('nama') }}</div>@endif
                                    <input type="hidden" name="kode" value="{{ $item->kode }}"><button class="btn btn-sm btn-primary">Simpan</button>
                                </form></details>
                                <form method="post" action="{{ route($item->aktif ? 'admin.references.education.deactivate' : 'admin.references.education.activate', $item) }}" onsubmit="return confirm('Ubah status referensi ini? Data yang sudah menggunakannya tetap disimpan.')">@csrf @method('PATCH')<button class="btn btn-sm {{ $item->aktif ? 'btn-outline-danger' : 'btn-outline-success' }}">{{ $item->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>
                            </div>
                        </div>
                    @endforeach
                    <p class="reference-empty" data-reference-empty role="status" hidden>Tidak ada pendidikan yang cocok.</p>
                </div>
            </div>
        </article>
    </div>
</section>
@endsection
