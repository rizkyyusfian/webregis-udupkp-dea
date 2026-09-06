@extends('layouts.participant')

@section('title', 'Profil Peserta | Registrasi UD-UPKP')

@section('content')
    @php
        $fieldValue = fn (string $field, mixed $fallback = '') => old($field, $profile?->{$field} ?? $fallback);
        $origin = old('origin_type', $profile?->origin_type ?? 'sorong');
        $holdsPosition = (string) old('holds_position', $profile?->holds_position ? '1' : '0');
        $newlyTransferred = (string) old('is_newly_transferred', $profile?->is_newly_transferred ? '1' : '0');
        $selectedInstitution = (string) old('institution_id', $profile?->institution_id);
        $selectedWorkUnit = (string) old('work_unit_id', $profile?->work_unit_id);
        $whatsappDescribedBy = $errors->has('whatsapp') ? 'whatsapp-help whatsapp-error' : 'whatsapp-help';
        $identityFields = [
            ['full_name', 'Nama lengkap', 'text', 'Nama sesuai dokumen kepegawaian', 8],
            ['title', 'Gelar', 'text', 'Contoh: S.E.', 4],
            ['birth_place', 'Tempat lahir', 'text', '', 7],
            ['birth_date', 'Tanggal lahir', 'date', '', 5],
            ['last_education', 'Pendidikan terakhir', 'text', 'Contoh: S-1 Administrasi Publik', 12],
        ];
        $rankFields = [
            ['rank', 'Pangkat', 'text', 'Contoh: Penata Muda', 8],
            ['grade', 'Golongan', 'text', 'Contoh: III/a', 4],
            ['rank_decree_number', 'Nomor SK pangkat', 'text', '', 6],
            ['rank_decree_signatory', 'Pejabat penandatangan SK pangkat', 'text', '', 6],
            ['rank_decree_date', 'Tanggal SK pangkat', 'date', '', 6],
            ['rank_tmt', 'TMT pangkat', 'date', '', 6],
        ];
    @endphp

    <section class="participant-header py-5" aria-labelledby="profile-title">
        <div class="container py-lg-3">
            <a class="small fw-semibold text-decoration-none" href="{{ route('participant.dashboard') }}">&larr; Kembali ke dasbor</a>
            <h1 class="display-6 fw-bold text-primary mb-3" id="profile-title">Profil dan data kepegawaian</h1>
            <p class="lead text-secondary mb-0">Pastikan data sesuai dokumen kepegawaian terbaru sebelum membuat pengajuan.</p>
        </div>
    </section>

    <section class="pb-5">
        <div class="container pb-lg-4">
            @if ($errors->any())
                <div class="alert alert-danger profile-error-summary" id="profile-error-summary" role="alert" tabindex="-1">
                    <h2 class="h5">Profil belum dapat disimpan</h2>
                    <p class="mb-2">Periksa kembali bagian yang ditandai berikut.</p>
                    <ul class="mb-0">@foreach ($errors->messages() as $field => $messages) @foreach($messages as $error)<li><a href="#{{ match($field) { 'holds_position' => 'holds_position_0', 'is_newly_transferred' => 'is_newly_transferred_0', 'origin_type' => 'office-heading', default => $field } }}">{{ $error }}</a></li>@endforeach @endforeach</ul>
                </div>
            @endif

            <nav class="workflow-nav" aria-label="Bagian profil"><a href="#identity-heading">Identitas</a><a href="#rank-heading">Pangkat</a><a href="#position-heading">Jabatan</a><a href="#office-heading">Instansi dan kontak</a></nav>
            <form method="post" action="{{ route('participant.profile.update') }}" class="profile-form" data-profile-form novalidate>
                @csrf
                @method('PUT')

                <section class="card profile-section mb-4" aria-labelledby="identity-heading">
                    <div class="card-header"><h2 class="h4 mb-0" id="identity-heading">Identitas pribadi</h2></div>
                    <div class="card-body p-4 p-lg-5">
                        <div class="nip-lock mb-4" aria-label="NIP akun terkunci">
                            <span class="small text-uppercase fw-bold text-secondary">NIP</span>
                            <strong class="d-block fs-5 text-primary">{{ auth()->user()->nip }}</strong>
                            <span class="small text-secondary">NIP mengikuti akun dan tidak dapat diubah sendiri.</span>
                        </div>
                        <div class="row g-4">
                            @foreach ($identityFields as [$field, $label, $type, $placeholder, $columns])
                                @php($errorId = str_replace('_', '-', $field).'-error')
                                <div class="col-md-{{ $columns }}">
                                    <label class="form-label fw-semibold" for="{{ $field }}">{{ $label }} @if ($field !== 'title')<span aria-hidden="true">*</span>@endif</label>
                                    <input class="form-control @error($field) is-invalid @enderror" type="{{ $type }}" id="{{ $field }}" name="{{ $field }}" value="{{ $fieldValue($field) }}" placeholder="{{ $placeholder }}" @if ($field !== 'title') required @endif @error($field) aria-invalid="true" aria-describedby="{{ $errorId }}" @enderror>
                                    @error($field)<div class="invalid-feedback" id="{{ $errorId }}">{{ $message }}</div>@enderror
                                </div>
                            @endforeach
                        </div>
                    </div>
                </section>

                <section class="card profile-section mb-4" aria-labelledby="rank-heading">
                    <div class="card-header"><h2 class="h4 mb-0" id="rank-heading">Pangkat dan SK terakhir</h2></div>
                    <div class="card-body p-4 p-lg-5">
                        <div class="row g-4">
                            @foreach ($rankFields as [$field, $label, $type, $placeholder, $columns])
                                @php($errorId = str_replace('_', '-', $field).'-error')
                                <div class="col-md-{{ $columns }}">
                                    <label class="form-label fw-semibold" for="{{ $field }}">{{ $label }} <span aria-hidden="true">*</span></label>
                                    <input class="form-control @error($field) is-invalid @enderror" type="{{ $type }}" id="{{ $field }}" name="{{ $field }}" value="{{ $fieldValue($field) }}" placeholder="{{ $placeholder }}" required @error($field) aria-invalid="true" aria-describedby="{{ $errorId }}" @enderror>
                                    @error($field)<div class="invalid-feedback" id="{{ $errorId }}">{{ $message }}</div>@enderror
                                </div>
                            @endforeach
                        </div>
                    </div>
                </section>

                <section class="card profile-section mb-4" aria-labelledby="position-heading">
                    <div class="card-header"><h2 class="h4 mb-0" id="position-heading">Jabatan</h2></div>
                    <div class="card-body p-4 p-lg-5"><div class="row g-4">
                        <div class="col-12">
                            <label class="form-label fw-semibold" for="position">Jabatan saat ini <span aria-hidden="true">*</span></label>
                            <input class="form-control @error('position') is-invalid @enderror" id="position" name="position" value="{{ $fieldValue('position') }}" required @error('position') aria-invalid="true" aria-describedby="position-error" @enderror>
                            @error('position')<div class="invalid-feedback" id="position-error">{{ $message }}</div>@enderror
                        </div>
                        <fieldset class="col-12">
                            <legend class="form-label fw-semibold fs-6">Apakah Anda menduduki jabatan struktural? <span aria-hidden="true">*</span></legend>
                            <div class="d-flex flex-wrap gap-4">
                                @foreach (['1' => 'Ya', '0' => 'Tidak'] as $value => $label)
                                    <div class="form-check"><input class="form-check-input" type="radio" name="holds_position" id="holds_position_{{ $value }}" value="{{ $value }}" @checked($holdsPosition === $value) required @error('holds_position') aria-invalid="true" aria-describedby="holds-position-error" @enderror><label class="form-check-label" for="holds_position_{{ $value }}">{{ $label }}</label></div>
                                @endforeach
                            </div>
                            @error('holds_position')<div class="text-danger small mt-1" id="holds-position-error">{{ $message }}</div>@enderror
                        </fieldset>
                        @foreach ([['position_tmt', 'TMT jabatan', 'date'], ['echelon', 'Eselon', 'text']] as [$field, $label, $type])
                            @php($errorId = str_replace('_', '-', $field).'-error')
                            <div class="col-md-6" data-position-detail>
                                <label class="form-label fw-semibold" for="{{ $field }}">{{ $label }} <span aria-hidden="true">*</span></label>
                                <input class="form-control @error($field) is-invalid @enderror" type="{{ $type }}" id="{{ $field }}" name="{{ $field }}" value="{{ $fieldValue($field) }}" @error($field) aria-invalid="true" aria-describedby="{{ $errorId }}" @enderror>
                                @error($field)<div class="invalid-feedback" id="{{ $errorId }}">{{ $message }}</div>@enderror
                            </div>
                        @endforeach
                    </div></div>
                </section>

                <section class="card profile-section mb-4" aria-labelledby="office-heading">
                    <div class="card-header"><h2 class="h4 mb-0" id="office-heading">Asal instansi dan kontak</h2></div>
                    <div class="card-body p-4 p-lg-5">
                        <fieldset class="mb-4">
                            <legend class="form-label fw-semibold fs-6">Asal instansi <span aria-hidden="true">*</span></legend>
                            <div class="row g-3">
                                @foreach (['sorong' => 'Pemerintah Kabupaten Sorong', 'outside' => 'Instansi di luar Pemerintah Kabupaten Sorong'] as $value => $label)
                                    <div class="col-md-6"><label class="origin-option d-flex gap-3 h-100"><input class="form-check-input mt-1" type="radio" name="origin_type" value="{{ $value }}" @checked($origin === $value) required @error('origin_type') aria-invalid="true" aria-describedby="origin-type-error" @enderror><span><strong class="d-block text-primary">{{ $label }}</strong><small class="text-secondary">{{ $value === 'sorong' ? 'Pilih referensi aktif.' : 'Isi instansi dan unit kerja manual.' }}</small></span></label></div>
                                @endforeach
                            </div>
                            @error('origin_type')<div class="text-danger small mt-2" id="origin-type-error">{{ $message }}</div>@enderror
                        </fieldset>

                        <div class="row g-4" data-sorong-fields>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold" for="institution_id">Instansi <span aria-hidden="true">*</span></label>
                                <select class="form-select @error('institution_id') is-invalid @enderror" id="institution_id" name="institution_id" @error('institution_id') aria-invalid="true" aria-describedby="institution-id-error" @enderror><option value="">Pilih instansi</option>@foreach ($institutions as $institution)<option value="{{ $institution->id }}" @selected($selectedInstitution === (string) $institution->id)>{{ $institution->name }}</option>@endforeach</select>
                                @error('institution_id')<div class="invalid-feedback" id="institution-id-error">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold" for="work_unit_id">Unit kerja <span aria-hidden="true">*</span></label>
                                <select class="form-select @error('work_unit_id') is-invalid @enderror" id="work_unit_id" name="work_unit_id" @error('work_unit_id') aria-invalid="true" aria-describedby="work-unit-id-error" @enderror><option value="">Pilih unit kerja</option>@foreach ($workUnits as $workUnit)<option value="{{ $workUnit->id }}" data-institution="{{ $workUnit->institution_id }}" @selected($selectedWorkUnit === (string) $workUnit->id)>{{ $workUnit->name }}</option>@endforeach</select>
                                @error('work_unit_id')<div class="invalid-feedback" id="work-unit-id-error">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <div class="row g-4" data-outside-fields>
                            @foreach ([['outside_institution_name', 'Nama instansi luar'], ['outside_work_unit_name', 'Nama unit kerja luar']] as [$field, $label])
                                @php($errorId = str_replace('_', '-', $field).'-error')
                                <div class="col-md-6"><label class="form-label fw-semibold" for="{{ $field }}">{{ $label }} <span aria-hidden="true">*</span></label><input class="form-control @error($field) is-invalid @enderror" id="{{ $field }}" name="{{ $field }}" value="{{ $fieldValue($field) }}" @error($field) aria-invalid="true" aria-describedby="{{ $errorId }}" @enderror>@error($field)<div class="invalid-feedback" id="{{ $errorId }}">{{ $message }}</div>@enderror</div>
                            @endforeach
                        </div>

                        <hr class="my-4">
                        <div class="row g-4">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold" for="whatsapp">Nomor WhatsApp aktif <span aria-hidden="true">*</span></label>
                                <input class="form-control @error('whatsapp') is-invalid @enderror" type="tel" id="whatsapp" name="whatsapp" value="{{ $fieldValue('whatsapp') }}" autocomplete="tel" inputmode="tel" placeholder="Contoh: 0812 3456 7890" aria-describedby="{{ $whatsappDescribedBy }}" required @error('whatsapp') aria-invalid="true" @enderror>
                                <div class="form-text" id="whatsapp-help">Masukkan 8–15 digit. Awalan 0 otomatis disimpan sebagai kode Indonesia 62; spasi dan tanda baca akan dihapus. Sistem tidak mengirim pesan otomatis.</div>
                                @error('whatsapp')<div class="invalid-feedback" id="whatsapp-error">{{ $message }}</div>@enderror
                            </div>
                            <fieldset class="col-md-6">
                                <legend class="form-label fw-semibold fs-6">Apakah Anda pegawai yang baru mutasi? <span aria-hidden="true">*</span></legend>
                                <div class="d-flex flex-wrap gap-4 pt-2">@foreach (['1' => 'Ya', '0' => 'Tidak'] as $value => $label)<div class="form-check"><input class="form-check-input" type="radio" name="is_newly_transferred" id="is_newly_transferred_{{ $value }}" value="{{ $value }}" @checked($newlyTransferred === $value) required @error('is_newly_transferred') aria-invalid="true" aria-describedby="is-newly-transferred-error" @enderror><label class="form-check-label" for="is_newly_transferred_{{ $value }}">{{ $label }}</label></div>@endforeach</div>
                                @error('is_newly_transferred')<div class="text-danger small mt-1" id="is-newly-transferred-error">{{ $message }}</div>@enderror
                            </fieldset>
                        </div>
                    </div>
                </section>

                <div class="profile-actions d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3">
                    <p class="small text-secondary mb-0"><span aria-hidden="true">*</span> Wajib diisi. Perubahan berikutnya tidak mengubah snapshot pengajuan yang sudah dikirim.</p>
                    <button class="btn btn-primary btn-lg px-5" type="submit">Simpan profil</button>
                </div>
            </form>
        </div>
    </section>
@endsection
