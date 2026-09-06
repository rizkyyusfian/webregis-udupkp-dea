@extends('layouts.public')

@section('title', 'Data Referensi | Administrator BKDD')

@section('content')
    @php
        $categoryBag = $errors->getBag('category-create');
        $levelBag = $errors->getBag('level-create');
        $institutionCreateBag = $errors->getBag('institution-create');
        $workUnitCreateBag = $errors->getBag('work-unit-create');
        $hasReferenceErrors = collect($errors->getBags())->contains(fn ($bag) => $bag->any());
    @endphp
    <section class="py-5" aria-labelledby="reference-title">
        <div class="container">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                <div><p class="section-kicker mb-2">Konfigurasi</p><h1 class="h2 text-primary mb-0" id="reference-title">Data referensi</h1></div>
                <a class="btn btn-outline-primary" href="{{ route('admin.dashboard') }}">Kembali ke dasbor</a>
            </div>

            @if ($hasReferenceErrors)<div class="alert alert-danger" role="alert" id="reference-error-summary" tabindex="-1"><strong>Periksa kembali formulir yang ditandai.</strong></div>@endif

            <div class="row g-4">
                <div class="col-xl-6"><div class="card info-card"><div class="card-body p-4">
                    <h2 class="h5">Kategori ujian</h2>
                    <form class="d-flex gap-2 mb-3" method="post" action="{{ route('admin.references.categories.store') }}">@csrf
                        <div class="flex-grow-1"><label class="visually-hidden" for="category-create-code">Kategori</label><select @class(['form-select', 'is-invalid' => $categoryBag->has('code')]) id="category-create-code" name="code" required @if ($categoryBag->has('code')) aria-invalid="true" aria-describedby="category-create-code-error" @endif><option value="">Pilih kategori</option>@foreach (\App\Models\ExamCategory::DEFINITIONS as $code => $name)<option value="{{ $code }}" @selected($categoryBag->any() && old('code') === $code)>{{ $name }}</option>@endforeach</select>@if ($categoryBag->has('code'))<div class="invalid-feedback" id="category-create-code-error">{{ $categoryBag->first('code') }}</div>@endif</div>
                        <input type="hidden" name="name" value="Kategori ujian"><button class="btn btn-primary align-self-start" type="submit">Tambah</button>
                    </form>
                    <div class="list-group list-group-flush">@forelse ($categories as $category)<div class="list-group-item px-0 d-flex justify-content-between align-items-center gap-3"><span>{{ $category->name }}<small class="d-block text-secondary">{{ $category->usage_count }} penggunaan terkait</small></span>@include('admin.references.partials.status-action', ['item' => $category, 'deactivateRoute' => 'admin.references.categories.deactivate', 'activateRoute' => 'admin.references.categories.activate'])</div>@empty <p class="text-secondary mb-0">Belum ada kategori.</p> @endforelse</div>
                </div></div></div>

                <div class="col-xl-6"><div class="card info-card"><div class="card-body p-4">
                    <h2 class="h5">Jenjang UPKP</h2>
                    <form class="d-flex gap-2 mb-3" method="post" action="{{ route('admin.references.levels.store') }}">@csrf
                        <div class="flex-grow-1"><label class="visually-hidden" for="level-create-code">Jenjang</label><select @class(['form-select', 'is-invalid' => $levelBag->has('code')]) id="level-create-code" name="code" required @if ($levelBag->has('code')) aria-invalid="true" aria-describedby="level-create-code-error" @endif><option value="">Pilih jenjang</option>@foreach (\App\Models\UpkpLevel::DEFINITIONS as $code => $name)<option value="{{ $code }}" @selected($levelBag->any() && old('code') === $code)>{{ $name }}</option>@endforeach</select>@if ($levelBag->has('code'))<div class="invalid-feedback" id="level-create-code-error">{{ $levelBag->first('code') }}</div>@endif</div>
                        <input type="hidden" name="name" value="Jenjang UPKP"><button class="btn btn-primary align-self-start" type="submit">Tambah</button>
                    </form>
                    <div class="list-group list-group-flush">@forelse ($levels as $level)<div class="list-group-item px-0 d-flex justify-content-between align-items-center gap-3"><span>{{ $level->name }}<small class="d-block text-secondary">{{ $level->usage_count }} penggunaan terkait</small></span>@include('admin.references.partials.status-action', ['item' => $level, 'deactivateRoute' => 'admin.references.levels.deactivate', 'activateRoute' => 'admin.references.levels.activate'])</div>@empty <p class="text-secondary mb-0">Belum ada jenjang.</p> @endforelse</div>
                </div></div></div>

                <div class="col-xl-6"><div class="card info-card"><div class="card-body p-4">
                    <h2 class="h5">Instansi</h2>
                    <form class="d-flex gap-2 mb-3" method="post" action="{{ route('admin.references.institutions.store') }}">@csrf
                        <div class="flex-grow-1"><label class="visually-hidden" for="institution-create-name">Nama instansi</label><input @class(['form-control', 'is-invalid' => $institutionCreateBag->has('name')]) id="institution-create-name" name="name" value="{{ $institutionCreateBag->any() ? old('name') : '' }}" placeholder="Nama instansi" required @if ($institutionCreateBag->has('name')) aria-invalid="true" aria-describedby="institution-create-name-error" @endif>@if ($institutionCreateBag->has('name'))<div class="invalid-feedback" id="institution-create-name-error">{{ $institutionCreateBag->first('name') }}</div>@endif</div>
                        <button class="btn btn-primary align-self-start" type="submit">Tambah</button>
                    </form>
                    <div class="vstack gap-3">@forelse ($institutions as $institution)
                        @php
                            $institutionBag = $errors->getBag('institution-'.$institution->id);
                        @endphp
                        <div class="border rounded p-3"><form class="d-flex gap-2" method="post" action="{{ route('admin.references.institutions.update', $institution) }}">@csrf @method('PUT')<div class="flex-grow-1"><label class="visually-hidden" for="institution-{{ $institution->id }}-name">Nama instansi</label><input @class(['form-control', 'is-invalid' => $institutionBag->has('name')]) id="institution-{{ $institution->id }}-name" name="name" value="{{ $institutionBag->any() ? old('name') : $institution->name }}" required @if ($institutionBag->has('name')) aria-invalid="true" aria-describedby="institution-{{ $institution->id }}-name-error" @endif>@if ($institutionBag->has('name'))<div class="invalid-feedback" id="institution-{{ $institution->id }}-name-error">{{ $institutionBag->first('name') }}</div>@endif</div><button class="btn btn-outline-primary align-self-start" type="submit">Simpan</button></form><div class="d-flex justify-content-between align-items-center mt-2"><small class="text-secondary">{{ $institution->usage_count }} penggunaan terkait</small>@include('admin.references.partials.status-action', ['item' => $institution, 'deactivateRoute' => 'admin.references.institutions.deactivate', 'activateRoute' => 'admin.references.institutions.activate'])</div></div>
                    @empty <p class="text-secondary mb-0">Belum ada instansi.</p> @endforelse</div>
                </div></div></div>

                <div class="col-xl-6"><div class="card info-card"><div class="card-body p-4">
                    <h2 class="h5">Unit kerja</h2>
                    <form class="row g-2 mb-3" method="post" action="{{ route('admin.references.work-units.store') }}">@csrf
                        <div class="col-md-5"><label class="visually-hidden" for="work-unit-create-institution">Instansi</label><select @class(['form-select', 'is-invalid' => $workUnitCreateBag->has('institution_id')]) id="work-unit-create-institution" name="institution_id" required @if ($workUnitCreateBag->has('institution_id')) aria-invalid="true" aria-describedby="work-unit-create-institution-error" @endif><option value="">Pilih instansi aktif</option>@foreach ($activeInstitutions as $institution)<option value="{{ $institution->id }}" @selected($workUnitCreateBag->any() && (int) old('institution_id') === $institution->id)>{{ $institution->name }}</option>@endforeach</select>@if ($workUnitCreateBag->has('institution_id'))<div class="invalid-feedback" id="work-unit-create-institution-error">{{ $workUnitCreateBag->first('institution_id') }}</div>@endif</div>
                        <div class="col-md-5"><label class="visually-hidden" for="work-unit-create-name">Nama unit kerja</label><input @class(['form-control', 'is-invalid' => $workUnitCreateBag->has('name')]) id="work-unit-create-name" name="name" value="{{ $workUnitCreateBag->any() ? old('name') : '' }}" placeholder="Nama unit kerja" required @if ($workUnitCreateBag->has('name')) aria-invalid="true" aria-describedby="work-unit-create-name-error" @endif>@if ($workUnitCreateBag->has('name'))<div class="invalid-feedback" id="work-unit-create-name-error">{{ $workUnitCreateBag->first('name') }}</div>@endif</div><div class="col-md-2"><button class="btn btn-primary w-100" type="submit">Tambah</button></div>
                    </form>
                    <div class="vstack gap-3">@if ($workUnits->isEmpty()) <p class="text-secondary mb-0">Belum ada unit kerja.</p> @else @foreach ($workUnits as $workUnit)
                        @php
                            $workUnitBag = $errors->getBag('work-unit-'.$workUnit->id);
                            $selectedInstitutionId = $workUnitBag->any() ? (int) old('institution_id') : $workUnit->institution_id;
                        @endphp
                        <div class="border rounded p-3"><form class="row g-2" method="post" action="{{ route('admin.references.work-units.update', $workUnit) }}">@csrf @method('PUT')
                            <div class="col-5"><label class="visually-hidden" for="work-unit-{{ $workUnit->id }}-institution">Instansi</label><select @class(['form-select', 'is-invalid' => $workUnitBag->has('institution_id')]) id="work-unit-{{ $workUnit->id }}-institution" name="institution_id" required @if ($workUnitBag->has('institution_id')) aria-invalid="true" aria-describedby="work-unit-{{ $workUnit->id }}-institution-error" @endif>
                                @if (! $workUnit->institution->is_active)<option value="{{ $workUnit->institution_id }}" @selected($selectedInstitutionId === $workUnit->institution_id)>{{ $workUnit->institution->name }} (nonaktif; dipertahankan)</option>@endif
                                @foreach ($activeInstitutions as $institution)<option value="{{ $institution->id }}" @selected($selectedInstitutionId === $institution->id)>{{ $institution->name }}</option>@endforeach
                            </select>@if ($workUnitBag->has('institution_id'))<div class="invalid-feedback" id="work-unit-{{ $workUnit->id }}-institution-error">{{ $workUnitBag->first('institution_id') }}</div>@endif</div>
                            <div class="col-5"><label class="visually-hidden" for="work-unit-{{ $workUnit->id }}-name">Nama unit</label><input @class(['form-control', 'is-invalid' => $workUnitBag->has('name')]) id="work-unit-{{ $workUnit->id }}-name" name="name" value="{{ $workUnitBag->any() ? old('name') : $workUnit->name }}" required @if ($workUnitBag->has('name')) aria-invalid="true" aria-describedby="work-unit-{{ $workUnit->id }}-name-error" @endif>@if ($workUnitBag->has('name'))<div class="invalid-feedback" id="work-unit-{{ $workUnit->id }}-name-error">{{ $workUnitBag->first('name') }}</div>@endif</div><div class="col-2"><button class="btn btn-outline-primary w-100" type="submit">Simpan</button></div>
                        </form><div class="d-flex justify-content-between align-items-center mt-2"><small class="text-secondary">{{ $workUnit->usage_count }} penggunaan terkait</small>@include('admin.references.partials.status-action', ['item' => $workUnit, 'deactivateRoute' => 'admin.references.work-units.deactivate', 'activateRoute' => 'admin.references.work-units.activate'])</div></div>
                    @endforeach @endif</div>
                </div></div></div>
            </div>
        </div>
    </section>
@endsection
