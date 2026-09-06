@extends('layouts.participant')

@section('title', 'Pengajuan Registrasi | Registrasi UD-UPKP')

@section('content')
    @php
        $selectedCategory = (int) old('category_id', $registration?->category_id);
        $selectedLevel = (int) old('upkp_level_id', $registration?->upkp_level_id);
    @endphp
    <section class="participant-header py-5" aria-labelledby="registration-title">
        <div class="container">
            <h1 class="display-6 fw-bold text-primary" id="registration-title">Pengajuan registrasi UD-UPKP</h1>
            <p class="lead text-secondary mb-0">Lengkapi pilihan, periksa profil, unggah dokumen, lalu kirim pernyataan kebenaran data.</p>
        </div>
    </section>

    <section class="pb-5"><div class="container">
        @if ($errors->any())
            <div class="alert alert-danger" role="alert" tabindex="-1"><strong>Pengajuan belum dapat diproses.</strong><ul class="mb-0 mt-2">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif

        @unless ($period && $period->isOpenAt(now()))
            <div class="alert alert-warning">Belum ada periode registrasi aktif. Silakan kembali setelah Administrator BKDD membuka periode.</div>
        @else
            <div class="row g-4">
                <div class="col-12"><aside class="workflow-summary"><div>
                    <h2 class="h5 text-primary">Langkah pengajuan</h2>
                    <nav class="workflow-nav" aria-label="Bagian pengajuan"><a href="#registration-selection">1. Pilihan</a><a href="#registration-profile">2. Profil</a><a href="#registration-documents">3. Dokumen</a><a href="#registration-review">4. Kirim</a></nav>
                    <p>{{ $registration ? 'Draf tersimpan' : 'Belum disimpan' }}</p>
                    @if($registration)<p class="small text-secondary">{{ $requirements->filter(fn ($item) => $item->is_required && $item->requirement->code !== 'biodata' && $documents->has($item->id))->count() }} dari {{ $requirements->filter(fn ($item) => $item->is_required && $item->requirement->code !== 'biodata')->count() }} dokumen wajib sudah tersimpan. Kelengkapan akan diperiksa kembali saat pengiriman.</p>@endif

                </div></aside></div>

                <div class="col-12">
                    <form id="registration-draft-form" class="vstack gap-4" method="post" action="{{ route('participant.registrations.draft') }}" data-registration-form data-registration-id="{{ $registration?->id }}" data-category-id="{{ $registration?->category_id }}" data-level-id="{{ $registration?->upkp_level_id }}">
                        @csrf
                        <input type="hidden" name="step" value="6">
                        <input type="hidden" name="request_token" value="{{ $requestToken }}">
                        <input type="hidden" name="declaration_version" value="truth-v1">

                        <article class="card info-card" id="registration-selection"><div class="card-body p-4">
                            <span class="service-number" aria-hidden="true">1</span>
                            <h2 class="h4 text-primary mt-3">Periode dan kategori</h2>
                            <input type="hidden" name="period_id" value="{{ $period->id }}">
                            <p class="text-secondary">Periode aktif: <strong>{{ $period->name }}</strong></p>
                            <label class="form-label" for="registration-category">Kategori ujian</label>
                            <select @class(['form-select', 'is-invalid' => $errors->has('category_id')]) id="registration-category" name="category_id" required @if ($errors->has('category_id')) aria-invalid="true" aria-describedby="registration-category-error" @endif>
                                <option value="">Pilih kategori</option>
                                @foreach ($categories as $category)<option value="{{ $category->id }}" data-code="{{ $category->code }}" @selected($selectedCategory === $category->id)>{{ $category->name }}</option>@endforeach
                            </select>
                            @error('category_id')<div class="invalid-feedback" id="registration-category-error">{{ $message }}</div>@enderror
                            <div class="mt-3" data-upkp-level>
                                <label class="form-label" for="registration-level">Jenjang UPKP</label>
                                <select @class(['form-select', 'is-invalid' => $errors->has('upkp_level_id')]) id="registration-level" name="upkp_level_id" @if ($errors->has('upkp_level_id')) aria-invalid="true" aria-describedby="registration-level-error" @endif>
                                    <option value="">Pilih jenjang</option>
                                    @foreach ($levels as $level)<option value="{{ $level->id }}" @selected($selectedLevel === $level->id)>{{ $level->name }}</option>@endforeach
                                </select>
                                @error('upkp_level_id')<div class="invalid-feedback" id="registration-level-error">{{ $message }}</div>@enderror
                            </div>
                        </div></article>

                        <article class="card info-card" id="registration-profile"><div class="card-body p-4">
                            <span class="service-number" aria-hidden="true">2</span>
                            <h2 class="h4 text-primary mt-3">Profil dan data kategori</h2>
                            <p class="text-secondary">Pastikan profil kepegawaian telah benar. Data profil pada pengajuan akan dikunci setelah dikirim.</p>
                            <a class="btn btn-outline-primary mb-3" href="{{ route('participant.profile.edit') }}">Periksa profil</a>
                            <label class="form-label" for="paper-title">Judul makalah, jika dipersyaratkan</label>
                            <input class="form-control" id="paper-title" name="category_data[paper_title]" maxlength="2000" value="{{ old('category_data.paper_title', $registration?->draft_data['paper_title'] ?? '') }}">
                            <div class="form-check mt-3">
                                <input @class(['form-check-input', 'is-invalid' => $errors->has('outside_warning_confirmed')]) type="checkbox" id="outside-warning" name="outside_warning_confirmed" value="1" @checked(old('outside_warning_confirmed', $registration?->outside_warning_confirmed)) @if ($errors->has('outside_warning_confirmed')) aria-invalid="true" aria-describedby="outside-warning-error" @endif>
                                <label class="form-check-label" for="outside-warning">Saya memahami bahwa peserta instansi luar wajib memenuhi dokumen tambahan sesuai konfigurasi periode.</label>
                                @error('outside_warning_confirmed')<div class="invalid-feedback" id="outside-warning-error">{{ $message }}</div>@enderror
                            </div>
                        </div></article>

                        <div><button class="btn btn-outline-primary" type="submit">Simpan draf</button><p class="small text-secondary mt-3" data-autosave-status>{{ $registration ? 'Draf tersimpan. Perubahan disimpan otomatis.' : 'Pilih kategori, lalu simpan draf untuk menampilkan dokumen.' }}</p></div>
                    </form>

                    <article class="card info-card mt-4" id="registration-documents"><div class="card-body p-4">
                        <span class="service-number" aria-hidden="true">3</span>
                        <h2 class="h4 text-primary mt-3">Dokumen persyaratan</h2>
                        @if (! $registration)
                            <p class="text-secondary mb-0">Simpan draf terlebih dahulu agar daftar dokumen dapat ditentukan.</p>
                        @else
                            <p class="text-secondary">Maksimum setiap berkas 2 MB. Kompres berkas sebelum memilihnya jika ukurannya terlalu besar.</p>
                            <div class="vstack gap-3">
                                @forelse ($requirements as $item)
                                    <div class="document-row">
                                        <div class="d-flex justify-content-between gap-3"><strong>{{ $item->requirement->name }}</strong><span>{{ $item->is_required ? 'Wajib' : 'Opsional' }}</span></div>
                                        <p class="small text-secondary">{{ $item->requirement->instructions }} Format: {{ implode(', ', $item->requirement->accepted_extensions) }}. Maksimum {{ $item->requirement->max_size_kb }} KB.</p>
                                        @if ($item->requirement->code === 'biodata')
                                            <span class="badge text-bg-info">Dihasilkan otomatis oleh sistem</span>
                                        @else
                                            @if ($documents->has($item->id))<p class="small text-success">Versi {{ $documents->get($item->id)->version }} sudah tersimpan.</p>@endif
                                            <form class="d-flex flex-wrap gap-2" method="post" enctype="multipart/form-data" action="{{ route('participant.documents.store', $item) }}">
                                                @csrf
                                                <label class="visually-hidden" for="document-{{ $item->id }}">Pilih {{ $item->requirement->name }}</label>
                                                <input class="form-control" id="document-{{ $item->id }}" type="file" name="document" accept="{{ collect($item->requirement->accepted_extensions)->map(fn ($extension) => '.'.$extension)->implode(',') }}" required>
                                                <button class="btn btn-outline-primary" type="submit">Unggah</button>
                                            </form>
                                        @endif
                                    </div>
                                @empty
                                    <p class="text-secondary mb-0">Belum ada persyaratan yang diterapkan pada pilihan ini.</p>
                                @endforelse
                            </div>
                        @endif
                    </div></article>
                        <article class="card registration-review" id="registration-review"><div class="card-body p-4">
                            <span class="service-number" aria-hidden="true">4</span>
                            <h2 class="h4 text-primary mt-3">Ringkasan dan pernyataan</h2>
                            <p class="text-secondary">Periksa kembali semua data dan dokumen. Pastikan data sudah tersimpan sebelum mengirim. Data pengajuan yang dikirim tidak dapat diubah kecuali diminta oleh administrator.</p>
                            <div class="form-check mb-3">
                                <input @class(['form-check-input', 'is-invalid' => $errors->has('declaration_accepted')]) type="checkbox" id="truth-declaration" form="registration-draft-form" name="declaration_accepted" value="1" @if ($errors->has('declaration_accepted')) aria-invalid="true" aria-describedby="truth-declaration-error" @endif>
                                <label class="form-check-label" for="truth-declaration">Saya menyatakan bahwa seluruh data dan dokumen yang saya sampaikan adalah benar dan dapat dipertanggungjawabkan.</label>
                                @error('declaration_accepted')<div class="invalid-feedback" id="truth-declaration-error">{{ $message }}</div>@enderror
                            </div>
                            <p class="small text-secondary" data-autosave-status aria-live="polite">{{ $registration ? 'Draf tersimpan.' : 'Simpan draf sebelum mengirim.' }}</p>
                            <div class="d-flex flex-wrap gap-2">
                                <button class="btn btn-primary" type="submit" form="registration-draft-form" data-submit-registration formaction="{{ $registration ? route('participant.registrations.submit', $registration) : '' }}" @disabled(! $registration)>Kirim pengajuan</button>
                            </div>
                        </div></article>
                </div>
            </div>
        @endunless
    </div></section>
@endsection
