@extends('layouts.admin')

@section('title', 'Data Referensi | Administrator BKDD')

@section('content')
<section class="admin-page" aria-labelledby="reference-title">
    <div class="admin-page-heading">
        <div>
            <p class="eyebrow mb-2">Master data</p>
            <h1 id="reference-title">Data Referensi</h1>
            <p>Kelola pilihan OPD, pangkat dan golongan, eselon, serta pendidikan yang digunakan peserta.</p>
        </div>
    </div>

    <div class="reference-grid">
        <article class="card admin-section-card reference-panel" data-reference-panel>
            <div class="card-body">
                <div class="section-heading">
                    <div><h2>OPD Kabupaten Sorong</h2><p>{{ $opds->where('aktif', true)->count() }} aktif dari {{ $opds->count() }} data</p></div>
                    <label class="reference-search"><span class="visually-hidden">Cari OPD</span><input class="form-control" type="search" placeholder="Cari OPD…" data-reference-search></label>
                </div>
                <form class="reference-create-form" method="post" action="{{ route('admin.references.opds.store') }}">
                    @csrf
                    <label class="form-label" for="opd-create-name">Tambah OPD</label>
                    <div class="input-group"><input @class(['form-control', 'is-invalid' => $errors->getBag('opd-create')->has('nama')]) id="opd-create-name" name="nama" value="{{ $errors->getBag('opd-create')->any() ? old('nama') : '' }}" required maxlength="255"><button class="btn btn-primary">Tambah</button></div>
                    @if($errors->getBag('opd-create')->has('nama'))<div class="invalid-feedback d-block">{{ $errors->getBag('opd-create')->first('nama') }}</div>@endif
                </form>
                <div class="reference-list" data-reference-list>
                    @foreach($opds as $opd)
                        <div class="reference-row" data-reference-item data-search-text="{{ Str::lower($opd->nama) }}">
                            <div class="reference-copy"><strong>{{ $opd->nama }}</strong><span>{{ $opd->usage_count }} profil · {{ $opd->aktif ? 'Aktif' : 'Nonaktif' }}</span></div>
                            <div class="reference-actions">
                                <details><summary class="btn btn-sm btn-outline-primary">Edit</summary>
                                    <form class="reference-edit-popover" method="post" action="{{ route('admin.references.opds.update', $opd) }}">@csrf @method('PUT')
                                        <label class="form-label" for="opd-{{ $opd->id }}">Nama OPD</label>
                                        <input class="form-control mb-2" id="opd-{{ $opd->id }}" name="nama" value="{{ $opd->nama }}" required>
                                        <button class="btn btn-sm btn-primary">Simpan</button>
                                    </form>
                                </details>
                                <form method="post" action="{{ route($opd->aktif ? 'admin.references.opds.deactivate' : 'admin.references.opds.activate', $opd) }}">@csrf @method('PATCH')<button class="btn btn-sm {{ $opd->aktif ? 'btn-outline-danger' : 'btn-outline-success' }}">{{ $opd->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>
                            </div>
                        </div>
                    @endforeach
                    <p class="reference-empty" data-reference-empty hidden>Tidak ada OPD yang cocok.</p>
                </div>
            </div>
        </article>

        <article class="card admin-section-card reference-panel" data-reference-panel>
            <div class="card-body">
                <div class="section-heading">
                    <div><h2>Pangkat dan golongan</h2><p>{{ $rankGrades->where('aktif', true)->count() }} aktif dari {{ $rankGrades->count() }} data</p></div>
                    <label class="reference-search"><span class="visually-hidden">Cari pangkat</span><input class="form-control" type="search" placeholder="Cari pangkat…" data-reference-search></label>
                </div>
                <form class="row g-2 reference-create-form" method="post" action="{{ route('admin.references.rank-grades.store') }}">@csrf
                    <div class="col-sm-5"><label class="form-label" for="rank-name">Pangkat</label><input class="form-control" id="rank-name" name="nama" required></div>
                    <div class="col-sm-3"><label class="form-label" for="rank-grade">Golongan</label><input class="form-control" id="rank-grade" name="golongan" placeholder="III/a" required></div>
                    <div class="col-sm-2"><label class="form-label" for="rank-code">Kode</label><input class="form-control" id="rank-code" name="kode" placeholder="iii-a" required></div>
                    <div class="col-sm-2 d-flex align-items-end"><button class="btn btn-primary w-100">Tambah</button></div>
                </form>
                <div class="reference-list" data-reference-list>
                    @foreach($rankGrades as $item)
                        <div class="reference-row" data-reference-item data-search-text="{{ Str::lower($item->nama.' '.$item->golongan) }}">
                            <div class="reference-copy"><strong>{{ $item->nama }}</strong><span>{{ $item->golongan }} · {{ $item->usage_count }} profil · {{ $item->aktif ? 'Aktif' : 'Nonaktif' }}</span></div>
                            <div class="reference-actions">
                                <details><summary class="btn btn-sm btn-outline-primary">Edit</summary><form class="reference-edit-popover" method="post" action="{{ route('admin.references.rank-grades.update', $item) }}">@csrf @method('PUT')
                                    <label class="form-label" for="rank-name-{{ $item->id }}">Pangkat</label><input class="form-control mb-2" id="rank-name-{{ $item->id }}" name="nama" value="{{ $item->nama }}" required>
                                    <label class="form-label" for="rank-grade-{{ $item->id }}">Golongan</label><input class="form-control mb-2" id="rank-grade-{{ $item->id }}" name="golongan" value="{{ $item->golongan }}" required>
                                    <input type="hidden" name="kode" value="{{ $item->kode }}"><button class="btn btn-sm btn-primary">Simpan</button>
                                </form></details>
                                <form method="post" action="{{ route($item->aktif ? 'admin.references.rank-grades.deactivate' : 'admin.references.rank-grades.activate', $item) }}">@csrf @method('PATCH')<button class="btn btn-sm {{ $item->aktif ? 'btn-outline-danger' : 'btn-outline-success' }}">{{ $item->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>
                            </div>
                        </div>
                    @endforeach
                    <p class="reference-empty" data-reference-empty hidden>Tidak ada pangkat yang cocok.</p>
                </div>
            </div>
        </article>

        <article class="card admin-section-card reference-panel" data-reference-panel>
            <div class="card-body">
                <div class="section-heading">
                    <div><h2>Eselon</h2><p>{{ $eselon->where('aktif', true)->count() }} aktif dari {{ $eselon->count() }} data</p></div>
                    <label class="reference-search"><span class="visually-hidden">Cari eselon</span><input class="form-control" type="search" placeholder="Cari eselon…" data-reference-search></label>
                </div>
                <form class="row g-2 reference-create-form" method="post" action="{{ route('admin.references.eselon.store') }}">@csrf
                    <div class="col-sm-4"><label class="form-label" for="echelon-code">Eselon</label><input class="form-control" id="echelon-code" name="kode" placeholder="III.a" required></div>
                    <div class="col-sm-3"><label class="form-label" for="echelon-min">Golongan terendah</label><input class="form-control" id="echelon-min" name="golongan_minimum" placeholder="IV/a" required></div>
                    <div class="col-sm-3"><label class="form-label" for="echelon-max">Golongan tertinggi</label><input class="form-control" id="echelon-max" name="golongan_maksimum" placeholder="IV/b" required></div>
                    <div class="col-sm-2 d-flex align-items-end"><button class="btn btn-primary w-100">Tambah</button></div>
                </form>
                <div class="reference-list" data-reference-list>
                    @foreach($eselon as $item)
                        <div class="reference-row" data-reference-item data-search-text="{{ Str::lower($item->kode.' '.$item->golongan_minimum.' '.$item->golongan_maksimum) }}">
                            <div class="reference-copy"><strong>Eselon {{ $item->kode }}</strong><span>{{ $item->golongan_minimum }}–{{ $item->golongan_maksimum }} · {{ $item->usage_count }} profil · {{ $item->aktif ? 'Aktif' : 'Nonaktif' }}</span></div>
                            <div class="reference-actions">
                                <details><summary class="btn btn-sm btn-outline-primary">Edit</summary><form class="reference-edit-popover" method="post" action="{{ route('admin.references.eselon.update', $item) }}">@csrf @method('PUT')
                                    <label class="form-label" for="echelon-min-{{ $item->id }}">Golongan terendah</label><input class="form-control mb-2" id="echelon-min-{{ $item->id }}" name="golongan_minimum" value="{{ $item->golongan_minimum }}" required>
                                    <label class="form-label" for="echelon-max-{{ $item->id }}">Golongan tertinggi</label><input class="form-control mb-2" id="echelon-max-{{ $item->id }}" name="golongan_maksimum" value="{{ $item->golongan_maksimum }}" required>
                                    <input type="hidden" name="kode" value="{{ $item->kode }}"><button class="btn btn-sm btn-primary">Simpan</button>
                                </form></details>
                                <form method="post" action="{{ route($item->aktif ? 'admin.references.eselon.deactivate' : 'admin.references.eselon.activate', $item) }}">@csrf @method('PATCH')<button class="btn btn-sm {{ $item->aktif ? 'btn-outline-danger' : 'btn-outline-success' }}">{{ $item->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>
                            </div>
                        </div>
                    @endforeach
                    <p class="reference-empty" data-reference-empty hidden>Tidak ada eselon yang cocok.</p>
                </div>
            </div>
        </article>

        <article class="card admin-section-card reference-panel" data-reference-panel>
            <div class="card-body">
                <div class="section-heading">
                    <div><h2>Pendidikan</h2><p>{{ $educationLevels->where('aktif', true)->count() }} aktif dari {{ $educationLevels->count() }} data</p></div>
                    <label class="reference-search"><span class="visually-hidden">Cari pendidikan</span><input class="form-control" type="search" placeholder="Cari pendidikan…" data-reference-search></label>
                </div>
                <form class="row g-2 reference-create-form" method="post" action="{{ route('admin.references.education.store') }}">@csrf
                    <div class="col-sm-7"><label class="form-label" for="education-name">Tingkat pendidikan</label><input class="form-control" id="education-name" name="nama" required></div>
                    <div class="col-sm-3"><label class="form-label" for="education-code">Kode</label><input class="form-control" id="education-code" name="kode" placeholder="s-1" required></div>
                    <div class="col-sm-2 d-flex align-items-end"><button class="btn btn-primary w-100">Tambah</button></div>
                </form>
                <div class="reference-list" data-reference-list>
                    @foreach($educationLevels as $item)
                        <div class="reference-row" data-reference-item data-search-text="{{ Str::lower($item->nama) }}">
                            <div class="reference-copy"><strong>{{ $item->nama }}</strong><span>{{ $item->usage_count }} profil · {{ $item->aktif ? 'Aktif' : 'Nonaktif' }}</span></div>
                            <div class="reference-actions">
                                <details><summary class="btn btn-sm btn-outline-primary">Edit</summary><form class="reference-edit-popover" method="post" action="{{ route('admin.references.education.update', $item) }}">@csrf @method('PUT')
                                    <label class="form-label" for="education-name-{{ $item->id }}">Tingkat pendidikan</label><input class="form-control mb-2" id="education-name-{{ $item->id }}" name="nama" value="{{ $item->nama }}" required>
                                    <input type="hidden" name="kode" value="{{ $item->kode }}"><button class="btn btn-sm btn-primary">Simpan</button>
                                </form></details>
                                <form method="post" action="{{ route($item->aktif ? 'admin.references.education.deactivate' : 'admin.references.education.activate', $item) }}">@csrf @method('PATCH')<button class="btn btn-sm {{ $item->aktif ? 'btn-outline-danger' : 'btn-outline-success' }}">{{ $item->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>
                            </div>
                        </div>
                    @endforeach
                    <p class="reference-empty" data-reference-empty hidden>Tidak ada pendidikan yang cocok.</p>
                </div>
            </div>
        </article>
    </div>
</section>
@endsection
