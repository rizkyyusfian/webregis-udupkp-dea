@extends('layouts.participant')

@section('title', 'Registrasi UD-UPKP | BKDD Kabupaten Sorong')

@section('content')
    @php
        $profile = $profile ?? auth()->user()->participantProfile;
        $fieldValue = function (string $field, mixed $fallback = '') use ($profile) {
            $value = old($field, $profile?->{$field} ?? $fallback);

            return $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : $value;
        };
        $selectedCategory = (string) old('kategori_id', $registration?->kategori_id);
        $origin = old('jenis_asal', $profile?->jenis_asal ?? 'sorong');
        $holdsPosition = (string) old('menduduki_jabatan', $profile?->menduduki_jabatan ? '1' : '0');
        $newlyTransferred = (string) old('pegawai_baru_mutasi', $profile?->pegawai_baru_mutasi ? '1' : '0');
        $selectedWorkUnit = (string) old('unit_kerja_id', $profile?->unit_kerja_id);
        $selectedEducation = (string) old('jenjang_pendidikan_id', $profile?->jenjang_pendidikan_id);
        $selectedRankGrade = (string) old('pangkat_golongan_id', $profile?->pangkat_golongan_id);
        $selectedEchelon = (string) old('eselon_id', $profile?->eselon_id);
        $identityFields = [
            ['nama_lengkap', 'Nama lengkap', 'text', 'Nama sesuai dokumen kepegawaian', 8],
            ['gelar', 'Gelar', 'text', 'Contoh: S.E.', 4],
            ['tempat_lahir', 'Tempat lahir', 'text', 'Contoh: Aimas', 7],
            ['tanggal_lahir', 'Tanggal lahir', 'date', '', 5],
        ];
        $rankFields = [
            ['nomor_sk_pangkat', 'Nomor SK pangkat', 'text', 'Contoh: 821.2/123/BKDD', 6],
            ['penandatangan_sk_pangkat', 'Pejabat penandatangan SK pangkat', 'text', 'Contoh: Bupati Sorong', 6],
            ['tanggal_sk_pangkat', 'Tanggal SK pangkat', 'date', '', 6],
            ['tmt_pangkat', 'TMT pangkat', 'date', '', 6],
        ];
        $upkpMappings = \App\Domain\Applications\Services\EligibilityEvaluator::UPKP_BY_EDUCATION;
        $upkpLabels = $educationLevels->mapWithKeys(function ($education) use ($upkpMappings) {
            $target = $upkpMappings[$education->kode]['level'] ?? null;

            return [$education->kode => $target
                ? 'UPKP '.(\App\Models\UpkpLevel::DEFINITIONS[$target] ?? strtoupper($target))
                : 'Tidak ada jenjang UPKP lanjutan'];
        })->all();
        $upkpTargetCodes = $educationLevels->mapWithKeys(fn ($education) => [
            $education->kode => $upkpMappings[$education->kode]['level'] ?? '',
        ])->all();
        $eligibility = $registration?->hasil_kelayakan;
    @endphp

    <section class="participant-header" aria-labelledby="registration-title"><div class="container">
        <h1 class="display-6 fw-bold text-primary" id="registration-title">Registrasi UD-UPKP</h1>
        <p class="lead text-secondary mb-0">Pilih ujian, lengkapi data, periksa kelayakan, lalu unggah dokumen.</p>
    </div></section>

    <section class="pb-5"><div class="container">
        @if ($errors->any() && (!session('upload_error_requirement') || !$eligibilityIsCurrent))
            <div class="alert alert-danger profile-error-summary" role="alert" tabindex="-1"><strong>Data belum dapat diperiksa.</strong><ul class="mb-0 mt-2">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif

        @unless($period && $period->isOpenAt(now()))
            <div class="alert alert-warning">Belum ada periode registrasi yang sedang dibuka.</div>
        @else
            <div class="registration-period mb-4"><span>Periode aktif</span><strong>{{ $period->nama }}</strong></div>
            <form method="post" action="{{ route('participant.pendaftaran.check') }}" data-registration-check-form data-profile-form novalidate>
                @csrf
                <input type="hidden" name="periode_id" value="{{ $period->id }}">

                <section class="card registration-choice mb-4" aria-labelledby="exam-choice-title">
                    <div class="card-header"><h2 class="h4 mb-0" id="exam-choice-title">1. Pilih jenis ujian</h2></div>
                    <div class="card-body p-4 p-lg-5">
                        <label class="form-label fw-semibold" for="registration-category">Jenis ujian <span class="text-danger" aria-hidden="true">*</span></label>
                        <select class="form-select @error('kategori_id') is-invalid @enderror" id="registration-category" name="kategori_id" required>
                            <option value="">Pilih jenis ujian</option>
                            @foreach($categories as $category)<option value="{{ $category->id }}" data-code="{{ $category->kode }}" @selected($selectedCategory === (string) $category->id)>{{ $category->nama }}</option>@endforeach
                        </select>
                        @error('kategori_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </section>

                @include('participant.registrations._participant-fields')

                <div class="alert alert-warning" role="status" data-eligibility-stale hidden>Data berubah. Periksa kembali kelayakan sebelum mengunggah atau mengirim dokumen.</div>
                <div class="registration-check-action mb-4">
                    <div><h2 class="h4 text-primary mb-1">3. Periksa kelayakan</h2><p class="text-secondary mb-0">Pemeriksaan dilakukan dari data di atas sebelum dokumen dapat diunggah.</p></div>
                    <button class="btn btn-primary btn-lg" type="submit">Periksa kelayakan</button>
                </div>
            </form>

            @if($eligibility)
                <section class="eligibility-panel {{ data_get($eligibility, 'eligible') ? 'eligibility-panel--passed' : 'eligibility-panel--failed' }} mb-4" id="kelayakan" aria-labelledby="eligibility-title" data-eligibility-result>
                    <div><p class="section-label mb-1">Hasil pemeriksaan</p><h2 class="h4 mb-1" id="eligibility-title">{{ data_get($eligibility, 'eligible') ? 'Anda memenuhi syarat' : 'Anda belum memenuhi syarat' }}</h2>@unless(data_get($eligibility, 'eligible'))<p class="mb-0">Perbarui data atau pilih jenis ujian yang sesuai.</p>@endunless</div>
                    <ul class="eligibility-rules">@foreach(data_get($eligibility, 'rules', []) as $rule)<li class="{{ data_get($rule, 'passed') ? 'is-passed' : 'is-failed' }}"><span aria-hidden="true"></span>{{ data_get($rule, 'message') }}</li>@endforeach</ul>
                </section>
            @endif

            @if($registration && $eligibilityIsCurrent)
                <section class="card registration-documents" id="registration-documents" aria-labelledby="registration-documents-title">
                    <div class="card-header"><h2 class="h4 mb-0" id="registration-documents-title">4. Unggah dokumen</h2></div>
                    <div class="card-body p-4 p-lg-5"><div class="vstack">
                        @forelse($persyaratan->reject(fn($item) => $item->requirement->kode === 'biodata') as $item)
                            @php($uploadedDocument = $documents->get($item->id))
                            <div @class(['document-row', 'document-row--uploaded' => $uploadedDocument]) id="upload-row-{{ $item->id }}" data-document-row>
                                <div class="d-flex justify-content-between gap-3"><strong>{{ $item->requirement->nama }}</strong><span class="document-requirement">{{ $item->wajib ? 'Wajib' : 'Opsional' }}</span></div>
                                <p class="document-guidance">{{ strtoupper(implode(', ', $item->requirement->uploadExtensions())) }} · Maks. {{ $item->requirement->maxUploadSizeKb() >= 1024 ? rtrim(rtrim(number_format($item->requirement->maxUploadSizeKb() / 1024, 1), '0'), '.').' MB' : $item->requirement->maxUploadSizeKb().' KB' }}</p>
                                <x-document-upload-state :document="$uploadedDocument" />
                                <form class="document-upload" data-document-upload method="post" enctype="multipart/form-data" action="{{ route('participant.documents.store', $item) }}">@csrf<label class="visually-hidden" for="document-{{ $item->id }}">Pilih {{ $item->requirement->nama }}</label><input class="form-control" id="document-{{ $item->id }}" type="file" name="document" aria-describedby="upload-feedback-{{ $item->id }}" accept="{{ collect($item->requirement->uploadExtensions())->map(fn($extension) => '.'.$extension)->implode(',') }}" required><button class="btn btn-outline-primary" type="submit">{{ $uploadedDocument ? 'Ganti dokumen' : 'Unggah' }}</button></form>
                                <p id="upload-feedback-{{ $item->id }}" class="upload-feedback mb-0 mt-2 {{ session('upload_error_requirement') == $item->id ? 'text-danger' : 'text-secondary' }}" role="status" aria-live="polite" data-upload-feedback>{{ session('upload_error_requirement') == $item->id ? $errors->first('document') : '' }}</p>
                            </div>
                        @empty<p class="text-secondary mb-0">Tidak ada dokumen untuk pilihan ini.</p>@endforelse
                    </div></div>
                </section>

                <form class="registration-submit-panel" method="post" action="{{ route('participant.pendaftaran.submit', $registration) }}" aria-labelledby="registration-review-title" data-final-submission>
                    @csrf
                    <input type="hidden" name="request_token" value="{{ $requestToken }}">
                    <input type="hidden" name="versi_pernyataan" value="truth-v1">
                    <div><h2 class="h4 text-primary" id="registration-review-title">5. Kirim pengajuan</h2><div class="form-check"><input class="form-check-input" type="checkbox" id="truth-declaration" name="declaration_accepted" value="1" required><label class="form-check-label" for="truth-declaration">Saya menyatakan seluruh data dan dokumen yang disampaikan benar.</label></div></div>
                    <button class="btn btn-primary" type="submit" data-submit-registration>Kirim pengajuan</button>
                </form>
            @endif
        @endunless
    </div></section>

    <div class="modal fade" id="eligibility-modal" tabindex="-1" aria-labelledby="eligibility-modal-title" aria-hidden="true" data-eligibility-modal data-open="{{ session('show_eligibility_modal') ? 'true' : 'false' }}">
        <div class="modal-dialog modal-dialog-centered"><div class="modal-content"><div class="modal-header"><h2 class="modal-title h4" id="eligibility-modal-title">Informasi kelayakan</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div><div class="modal-body">
            @if($eligibility && !data_get($eligibility, 'eligible'))
                <p>Pengajuan belum dapat dilanjutkan karena:</p><ul>@foreach(data_get($eligibility, 'rules', []) as $rule)@unless(data_get($rule, 'passed'))<li>{{ data_get($rule, 'message') }}</li>@endunless @endforeach</ul>
            @else
                <div data-guidance="ud-i" hidden><p>UD I memerlukan pangkat II/d dengan masa pangkat minimal 2 tahun dan pendidikan di bawah D-IV/S-1.</p></div>
                <div data-guidance="ud-ii" hidden><p>UD II memerlukan jabatan struktural Eselon III/IV, pangkat III/d minimal 4 tahun, dan makalah.</p></div>
                <div data-guidance="upkp" hidden><p>UPKP ditentukan otomatis dari pendidikan terakhir dan batas pangkat yang berlaku.</p></div>
            @endif
        </div><div class="modal-footer"><button type="button" class="btn btn-primary" data-bs-dismiss="modal">Saya mengerti</button></div></div></div>
    </div>
@endsection
