@extends('layouts.public')

@section('title', 'Persyaratan | Administrator BKDD')

@section('content')
    @php
        $createBag = $errors->getBag('requirement-create');
        $applicabilityBag = $errors->getBag('applicability-create');
        $hasErrors = collect($errors->getBags())->contains(fn ($bag) => $bag->any());
        $activeRequirements = $requirements->where('is_active', true);
    @endphp

    <section class="py-5" aria-labelledby="requirements-title">
        <div class="container">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                <div>
                    <p class="section-kicker mb-2">Konfigurasi</p>
                    <h1 class="h2 text-primary mb-0" id="requirements-title">Persyaratan registrasi</h1>
                </div>
                <a class="btn btn-outline-primary" href="{{ route('admin.dashboard') }}">Kembali ke dasbor</a>
            </div>

            @if ($hasErrors)
                <div class="alert alert-danger" id="requirements-error-summary" role="alert" tabindex="-1">
                    <strong>Periksa kembali formulir yang ditandai.</strong>
                </div>
            @endif

            <div class="card info-card mb-4">
                <div class="card-body p-4">
                    <h2 class="h5">Tambah definisi persyaratan</h2>
                    <p class="text-secondary">Format ditulis dengan koma. Setiap berkas dibatasi paling besar 2048 KB.</p>
                    <form class="row g-3" method="post" action="{{ route('admin.requirements.store') }}">
                        @csrf
                        @foreach ([
                            ['code', 'Kode', 'contoh: rank_decree'],
                            ['name', 'Nama persyaratan', 'contoh: SK pangkat terakhir'],
                            ['accepted_extensions', 'Ekstensi', 'pdf atau jpg,jpeg,png'],
                            ['accepted_mime_types', 'MIME type', 'application/pdf'],
                        ] as [$field, $label, $placeholder])
                            <div class="col-md-6">
                                <label class="form-label" for="requirement-create-{{ $field }}">{{ $label }}</label>
                                <input @class(['form-control', 'is-invalid' => $createBag->has($field)]) id="requirement-create-{{ $field }}" name="{{ $field }}" value="{{ $createBag->any() ? (is_array(old($field)) ? implode(',', old($field)) : old($field)) : '' }}" placeholder="{{ $placeholder }}" required @if ($createBag->has($field)) aria-invalid="true" aria-describedby="requirement-create-{{ $field }}-error" @endif>
                                @if ($createBag->has($field))<div class="invalid-feedback" id="requirement-create-{{ $field }}-error">{{ $createBag->first($field) }}</div>@endif
                            </div>
                        @endforeach
                        <div class="col-md-3">
                            <label class="form-label" for="requirement-create-max-size">Ukuran maksimum (KB)</label>
                            <input @class(['form-control', 'is-invalid' => $createBag->has('max_size_kb')]) id="requirement-create-max-size" type="number" min="1" max="2048" name="max_size_kb" value="{{ $createBag->any() ? old('max_size_kb') : 2048 }}" required @if ($createBag->has('max_size_kb')) aria-invalid="true" aria-describedby="requirement-create-max-size-error" @endif>
                            @if ($createBag->has('max_size_kb'))<div class="invalid-feedback" id="requirement-create-max-size-error">{{ $createBag->first('max_size_kb') }}</div>@endif
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="requirement-create-instructions">Petunjuk</label>
                            <textarea @class(['form-control', 'is-invalid' => $createBag->has('instructions')]) id="requirement-create-instructions" name="instructions" rows="3" @if ($createBag->has('instructions')) aria-invalid="true" aria-describedby="requirement-create-instructions-error" @endif>{{ $createBag->any() ? old('instructions') : '' }}</textarea>
                            @if ($createBag->has('instructions'))<div class="invalid-feedback" id="requirement-create-instructions-error">{{ $createBag->first('instructions') }}</div>@endif
                        </div>
                        <div class="col-12"><button class="btn btn-primary" type="submit">Tambah persyaratan</button></div>
                    </form>
                </div>
            </div>

            <div class="card info-card mb-4">
                <div class="card-body p-4">
                    <h2 class="h5">Terapkan pada periode</h2>
                    <form class="row g-3" method="post" action="{{ route('admin.requirements.applicabilities.store') }}">
                        @csrf
                        <div class="col-md-6 col-xl-3">
                            <label class="form-label" for="applicability-period">Periode</label>
                            <select @class(['form-select', 'is-invalid' => $applicabilityBag->has('period_id')]) id="applicability-period" name="period_id" required @if ($applicabilityBag->has('period_id')) aria-invalid="true" aria-describedby="applicability-period-error" @endif>
                                <option value="">Pilih periode</option>
                                @foreach ($periods as $period)<option value="{{ $period->id }}" @selected($applicabilityBag->any() && (int) old('period_id') === $period->id)>{{ $period->name }}</option>@endforeach
                            </select>
                            @if ($applicabilityBag->has('period_id'))<div class="invalid-feedback" id="applicability-period-error">{{ $applicabilityBag->first('period_id') }}</div>@endif
                        </div>
                        <div class="col-md-6 col-xl-3">
                            <label class="form-label" for="applicability-requirement">Persyaratan</label>
                            <select @class(['form-select', 'is-invalid' => $applicabilityBag->has('requirement_id')]) id="applicability-requirement" name="requirement_id" required @if ($applicabilityBag->has('requirement_id')) aria-invalid="true" aria-describedby="applicability-requirement-error" @endif>
                                <option value="">Pilih persyaratan aktif</option>
                                @foreach ($activeRequirements as $requirement)<option value="{{ $requirement->id }}" @selected($applicabilityBag->any() && (int) old('requirement_id') === $requirement->id)>{{ $requirement->name }} (v{{ $requirement->version }})</option>@endforeach
                            </select>
                            @if ($applicabilityBag->has('requirement_id'))<div class="invalid-feedback" id="applicability-requirement-error">{{ $applicabilityBag->first('requirement_id') }}</div>@endif
                        </div>
                        <div class="col-md-6 col-xl-3">
                            <label class="form-label" for="applicability-category">Kategori</label>
                            <select @class(['form-select', 'is-invalid' => $applicabilityBag->has('category_id')]) id="applicability-category" name="category_id" @if ($applicabilityBag->has('category_id')) aria-invalid="true" aria-describedby="applicability-category-error" @endif>
                                <option value="">Semua kategori</option>
                                @foreach ($categories as $category)<option value="{{ $category->id }}" @selected($applicabilityBag->any() && (int) old('category_id') === $category->id)>{{ $category->name }}</option>@endforeach
                            </select>
                            @if ($applicabilityBag->has('category_id'))<div class="invalid-feedback" id="applicability-category-error">{{ $applicabilityBag->first('category_id') }}</div>@endif
                        </div>
                        <div class="col-md-6 col-xl-3">
                            <label class="form-label" for="applicability-level">Jenjang UPKP</label>
                            <select @class(['form-select', 'is-invalid' => $applicabilityBag->has('upkp_level_id')]) id="applicability-level" name="upkp_level_id" @if ($applicabilityBag->has('upkp_level_id')) aria-invalid="true" aria-describedby="applicability-level-error" @endif>
                                <option value="">Semua jenjang</option>
                                @foreach ($levels as $level)<option value="{{ $level->id }}" @selected($applicabilityBag->any() && (int) old('upkp_level_id') === $level->id)>{{ $level->name }}</option>@endforeach
                            </select>
                            @if ($applicabilityBag->has('upkp_level_id'))<div class="invalid-feedback" id="applicability-level-error">{{ $applicabilityBag->first('upkp_level_id') }}</div>@endif
                        </div>
                        <div class="col-md-6 col-xl-4">
                            <label class="form-label" for="applicability-condition">Kondisi</label>
                            <select @class(['form-select', 'is-invalid' => $applicabilityBag->has('condition')]) id="applicability-condition" name="condition" required @if ($applicabilityBag->has('condition')) aria-invalid="true" aria-describedby="applicability-condition-error" @endif>
                                @foreach ($conditions as $condition)<option value="{{ $condition->value }}" @selected(old('condition', 'always') === $condition->value)>{{ $condition->label() }}</option>@endforeach
                            </select>
                            @if ($applicabilityBag->has('condition'))<div class="invalid-feedback" id="applicability-condition-error">{{ $applicabilityBag->first('condition') }}</div>@endif
                        </div>
                        <div class="col-md-3 col-xl-2">
                            <label class="form-label" for="applicability-order">Urutan</label>
                            <input @class(['form-control', 'is-invalid' => $applicabilityBag->has('sort_order')]) id="applicability-order" type="number" min="0" max="1000" name="sort_order" value="{{ old('sort_order', 10) }}" required @if ($applicabilityBag->has('sort_order')) aria-invalid="true" aria-describedby="applicability-order-error" @endif>
                            @if ($applicabilityBag->has('sort_order'))<div class="invalid-feedback" id="applicability-order-error">{{ $applicabilityBag->first('sort_order') }}</div>@endif
                        </div>
                        <div class="col-md-3 col-xl-2 d-flex align-items-end"><div class="form-check mb-2">
                            <input class="form-check-input" id="applicability-required" type="checkbox" name="is_required" value="1" @checked(old('is_required', true))>
                            <label class="form-check-label" for="applicability-required">Wajib</label>
                        </div></div>
                        <div class="col-12"><button class="btn btn-primary" type="submit">Tambahkan penerapan</button></div>
                    </form>
                </div>
            </div>

            <div class="vstack gap-3 mb-5">
                <h2 class="h4 text-primary">Definisi dan versi</h2>
                @forelse ($requirements as $requirement)
                    @php
                        $editBag = $errors->getBag('requirement-'.$requirement->id);
                    @endphp
                    <article class="card border-0 shadow-sm"><div class="card-body p-4">
                        <div class="d-flex flex-wrap justify-content-between gap-3 mb-3">
                            <div><h3 class="h5 mb-1">{{ $requirement->name }}</h3><span class="text-secondary">{{ $requirement->code }} · versi {{ $requirement->version }} · {{ $requirement->period_requirements_count }} penggunaan</span></div>
                            <span class="badge {{ $requirement->is_active ? 'text-bg-success' : 'text-bg-secondary' }} align-self-start">{{ $requirement->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                        </div>
                        @if ($editBag->any())
                            <div class="alert alert-danger py-2" id="requirement-{{ $requirement->id }}-error-summary" role="alert">
                                {{ $editBag->first('requirement', 'Periksa kembali data versi baru yang ditandai.') }}
                            </div>
                        @endif
                        @if ($requirement->is_active)
                            <form class="row g-2" method="post" action="{{ route('admin.requirements.revise', $requirement) }}">
                                @csrf @method('PUT')
                                <input type="hidden" name="code" value="{{ $requirement->code }}">
                                <div class="col-md-6"><label class="form-label" for="requirement-{{ $requirement->id }}-name">Nama</label><input @class(['form-control', 'is-invalid' => $editBag->has('name')]) id="requirement-{{ $requirement->id }}-name" name="name" value="{{ $editBag->any() ? old('name') : $requirement->name }}" required @if ($editBag->has('name')) aria-invalid="true" aria-describedby="requirement-{{ $requirement->id }}-name-error" @endif>@if ($editBag->has('name'))<div class="invalid-feedback" id="requirement-{{ $requirement->id }}-name-error">{{ $editBag->first('name') }}</div>@endif</div>
                                <div class="col-md-3"><label class="form-label" for="requirement-{{ $requirement->id }}-extensions">Ekstensi</label><input @class(['form-control', 'is-invalid' => $editBag->has('accepted_extensions')]) id="requirement-{{ $requirement->id }}-extensions" name="accepted_extensions" value="{{ $editBag->any() ? implode(',', (array) old('accepted_extensions')) : implode(',', $requirement->accepted_extensions) }}" required @if ($editBag->has('accepted_extensions')) aria-invalid="true" aria-describedby="requirement-{{ $requirement->id }}-extensions-error" @endif>@if ($editBag->has('accepted_extensions'))<div class="invalid-feedback" id="requirement-{{ $requirement->id }}-extensions-error">{{ $editBag->first('accepted_extensions') }}</div>@endif</div>
                                <div class="col-md-3"><label class="form-label" for="requirement-{{ $requirement->id }}-size">Maksimum KB</label><input @class(['form-control', 'is-invalid' => $editBag->has('max_size_kb')]) id="requirement-{{ $requirement->id }}-size" type="number" min="1" max="2048" name="max_size_kb" value="{{ $editBag->any() ? old('max_size_kb') : $requirement->max_size_kb }}" required @if ($editBag->has('max_size_kb')) aria-invalid="true" aria-describedby="requirement-{{ $requirement->id }}-size-error" @endif>@if ($editBag->has('max_size_kb'))<div class="invalid-feedback" id="requirement-{{ $requirement->id }}-size-error">{{ $editBag->first('max_size_kb') }}</div>@endif</div>
                                <div class="col-md-6"><label class="form-label" for="requirement-{{ $requirement->id }}-mimes">MIME type</label><input @class(['form-control', 'is-invalid' => $editBag->has('accepted_mime_types')]) id="requirement-{{ $requirement->id }}-mimes" name="accepted_mime_types" value="{{ $editBag->any() ? implode(',', (array) old('accepted_mime_types')) : implode(',', $requirement->accepted_mime_types) }}" required @if ($editBag->has('accepted_mime_types')) aria-invalid="true" aria-describedby="requirement-{{ $requirement->id }}-mimes-error" @endif>@if ($editBag->has('accepted_mime_types'))<div class="invalid-feedback" id="requirement-{{ $requirement->id }}-mimes-error">{{ $editBag->first('accepted_mime_types') }}</div>@endif</div>
                                <div class="col-md-6"><label class="form-label" for="requirement-{{ $requirement->id }}-instructions">Petunjuk</label><textarea @class(['form-control', 'is-invalid' => $editBag->has('instructions')]) id="requirement-{{ $requirement->id }}-instructions" name="instructions" rows="2" @if ($editBag->has('instructions')) aria-invalid="true" aria-describedby="requirement-{{ $requirement->id }}-instructions-error" @endif>{{ $editBag->any() ? old('instructions') : $requirement->instructions }}</textarea>@if ($editBag->has('instructions'))<div class="invalid-feedback" id="requirement-{{ $requirement->id }}-instructions-error">{{ $editBag->first('instructions') }}</div>@endif</div>
                                <div class="col-12 d-flex flex-wrap gap-2"><button class="btn btn-outline-primary" type="submit">Buat versi baru</button></div>
                            </form>
                            <form class="mt-2" method="post" action="{{ route('admin.requirements.deactivate', $requirement) }}" onsubmit="return confirm('Nonaktifkan persyaratan dan seluruh penerapannya? Riwayat tetap disimpan.')">@csrf @method('PATCH')<button class="btn btn-sm btn-outline-danger" type="submit">Nonaktifkan</button></form>
                        @else
                            <form method="post" action="{{ route('admin.requirements.activate', $requirement) }}">@csrf @method('PATCH')<button class="btn btn-sm btn-outline-success" type="submit">Aktifkan versi ini</button></form>
                        @endif
                    </div></article>
                @empty
                    <div class="alert alert-info">Belum ada definisi persyaratan.</div>
                @endforelse
            </div>

            <h2 class="h4 text-primary">Penerapan aktif dan riwayat</h2>
            <div class="table-responsive"><table class="table align-middle">
                <thead><tr><th>Persyaratan</th><th>Periode</th><th>Kategori/Jenjang</th><th>Kondisi</th><th>Urutan</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>@forelse ($applicabilities as $item)<tr>
                    <td>{{ $item->requirement->name }} (v{{ $item->requirement->version }})</td><td>{{ $item->period->name }}</td><td>{{ $item->category?->name ?? 'Semua kategori' }}<br><small>{{ $item->upkpLevel?->name ?? 'Semua jenjang' }}</small></td><td>{{ $item->condition->label() }} · {{ $item->is_required ? 'Wajib' : 'Opsional' }}</td><td>{{ $item->sort_order }}</td><td>{{ $item->is_active ? 'Aktif' : 'Nonaktif' }}</td><td>@if ($item->is_active)<form method="post" action="{{ route('admin.requirements.applicabilities.deactivate', $item) }}" onsubmit="return confirm('Nonaktifkan penerapan ini? Riwayat tetap disimpan.')">@csrf @method('PATCH')<button class="btn btn-sm btn-outline-danger" type="submit">Nonaktifkan</button></form>@else — @endif</td>
                </tr>@empty<tr><td colspan="7" class="text-center text-secondary">Belum ada penerapan persyaratan.</td></tr>@endforelse</tbody>
            </table></div>
        </div>
    </section>
@endsection
