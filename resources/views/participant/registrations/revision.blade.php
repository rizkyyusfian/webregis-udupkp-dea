@extends('layouts.participant')

@section('title', 'Perbaikan Pengajuan | Registrasi UD-UPKP')

@section('content')
    @php
        $labels = [
            'nama_lengkap' => 'Nama lengkap', 'gelar' => 'Gelar', 'tempat_lahir' => 'Tempat lahir', 'tanggal_lahir' => 'Tanggal lahir',
            'pendidikan_terakhir' => 'Pendidikan terakhir', 'pangkat' => 'Pangkat', 'golongan' => 'Golongan',
            'nomor_sk_pangkat' => 'Nomor SK pangkat', 'tanggal_sk_pangkat' => 'Tanggal SK pangkat', 'tmt_pangkat' => 'TMT pangkat',
            'penandatangan_sk_pangkat' => 'Pejabat penandatangan SK', 'jabatan' => 'Jabatan', 'tmt_jabatan' => 'TMT jabatan',
            'menduduki_jabatan' => 'Menduduki jabatan struktural', 'eselon' => 'Eselon', 'jenis_asal' => 'Asal instansi',
            'instansi_id' => 'Instansi', 'unit_kerja_id' => 'Unit kerja', 'nama_instansi_luar' => 'Instansi luar',
            'nama_unit_kerja_luar' => 'Unit kerja luar', 'nomor_whatsapp' => 'WhatsApp', 'pegawai_baru_mutasi' => 'Status mutasi',
        ];
        $dateFields = ['tanggal_lahir', 'tanggal_sk_pangkat', 'tmt_pangkat', 'tmt_jabatan'];
        $booleanFields = ['menduduki_jabatan', 'pegawai_baru_mutasi'];
        $profile = $registration->participant->participantProfile;
    @endphp
    <section class="participant-header py-5" aria-labelledby="revision-title"><div class="container"><h1 class="display-6 fw-bold text-primary" id="revision-title">Perbaikan {{ $registration->kode }}</h1><p class="lead text-secondary mb-0">Perbarui data atau dokumen sesuai catatan Administrator BKDD.</p></div></section>
    <section class="pb-5"><div class="container">
        @if ($errors->any() && !session('upload_error_snapshot'))<div class="alert alert-danger" role="alert" tabindex="-1"><strong>Perbaikan belum dapat diproses.</strong><ul class="mb-0 mt-2">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        @if(filled($scope['note']))<div class="alert alert-warning"><strong>Catatan Administrator BKDD</strong><p class="mb-0 mt-2">{{ $scope['note'] }}</p></div>@endif
        <div class="row g-4"><div class="col-12">
            <article class="card info-card mb-4"><div class="card-body p-4"><h2 class="h4 text-primary">Data profil</h2>
                @if ($scope['profile']->isNotEmpty())
                    <form class="row g-3" method="post" action="{{ route('participant.revisions.update', $registration) }}">@csrf @method('PATCH')
                        @foreach (collect($scope['submission']->snapshot_profil)->filter(fn ($value, $field) => $scope['profile']->has($field)) as $field => $value)
                            @continue(in_array($field, ['nip', 'institution_name', 'work_unit_name'], true))
                            <div class="col-md-6">@unless(in_array($field, ['unit_kerja_id', 'pendidikan_terakhir', 'pangkat', 'eselon'], true))<label class="form-label" for="revision-{{ $field }}">{{ $labels[$field] ?? str($field)->headline() }}</label>@endunless
                                @if ($scope['profile']->has($field))
                                    @if (in_array($field, $booleanFields, true))
                                        <select @class(['form-select', 'is-invalid' => $errors->has($field)]) id="revision-{{ $field }}" name="{{ $field }}" @if($errors->has($field)) aria-invalid="true" aria-describedby="revision-{{ $field }}-error" @endif><option value="1" @selected((string) old($field, $profile->getAttribute($field) ? '1' : '0') === '1')>Ya</option><option value="0" @selected((string) old($field, $profile->getAttribute($field) ? '1' : '0') === '0')>Tidak</option></select>
                                    @elseif ($field === 'jenis_asal')
                                        <select @class(['form-select', 'is-invalid' => $errors->has($field)]) id="revision-{{ $field }}" name="{{ $field }}" @if($errors->has($field)) aria-invalid="true" aria-describedby="revision-{{ $field }}-error" @endif><option value="sorong" @selected(old($field, $profile->jenis_asal) === 'sorong')>Pemerintah Kabupaten Sorong</option><option value="outside" @selected(old($field, $profile->jenis_asal) === 'outside')>Instansi luar</option></select>
                                    @elseif ($field === 'instansi_id')
                                        <select @class(['form-select', 'is-invalid' => $errors->has($field)]) id="revision-{{ $field }}" name="{{ $field }}" @if($errors->has($field)) aria-invalid="true" aria-describedby="revision-{{ $field }}-error" @endif><option value="">Pilih instansi</option>@foreach ($instansi as $institution)<option value="{{ $institution->id }}" @selected((string) old($field, $profile->instansi_id) === (string) $institution->id)>{{ $institution->nama }}</option>@endforeach</select>
                                    @elseif ($field === 'unit_kerja_id')
                                        <x-combobox :name="$field" :id="'revision-'.$field" label="OPD" :selected="old($field, $profile->unit_kerja_id)" placeholder="Cari OPD" :required="true" :error="$errors->first($field)" :options="$workUnits->map(fn($item) => ['value' => $item->id, 'label' => $item->nama])->all()" />
                                    @elseif ($field === 'pendidikan_terakhir')
                                        <x-combobox :name="$field" :id="'revision-'.$field" label="Pendidikan terakhir" :selected="old($field, $profile->pendidikan_terakhir)" placeholder="Cari pendidikan" :required="true" :error="$errors->first($field)" :options="$educationLevels->map(fn($item) => ['value' => $item->nama, 'label' => $item->nama])->all()" />
                                    @elseif ($field === 'pangkat')
                                        <x-combobox :name="$field" :id="'revision-'.$field" label="Pangkat" :selected="old($field, $profile->pangkat)" placeholder="Cari pangkat" :required="true" :error="$errors->first($field)" :options="$rankGrades->map(fn($item) => ['value' => $item->nama, 'label' => $item->nama.' — '.$item->golongan])->all()" />
                                    @elseif ($field === 'eselon')
                                        <x-combobox :name="$field" :id="'revision-'.$field" label="Eselon" :selected="old($field, $profile->eselon)" placeholder="Cari eselon" :required="true" :error="$errors->first($field)" :options="$eselon->map(fn($item) => ['value' => $item->kode, 'label' => $item->kode.' — '.$item->golongan_minimum.' s.d. '.$item->golongan_maksimum])->all()" />
                                    @else
                                        <input @class(['form-control', 'is-invalid' => $errors->has($field)]) id="revision-{{ $field }}" type="{{ in_array($field, $dateFields, true) ? 'date' : 'text' }}" name="{{ $field }}" value="{{ old($field, $profile->getAttribute($field)) }}" @if ($errors->has($field)) aria-invalid="true" aria-describedby="revision-{{ $field }}-error" @endif>
                                    @endif
                                    @error($field)<div class="invalid-feedback" id="revision-{{ $field }}-error">{{ $message }}</div>@enderror
                                @else
                                    <div class="form-control bg-light" role="textbox" aria-readonly="true">{{ is_bool($value) ? ($value ? 'Ya' : 'Tidak') : ($value ?: '—') }}</div>
                                @endif
                            </div>
                        @endforeach
                        <div class="col-12"><button class="btn btn-outline-primary" type="submit">Simpan perubahan profil</button></div>
                    </form>
                @else<p class="text-secondary mb-0">Tidak ada data profil yang dapat diperbarui.</p>@endif
            </div></article>
            <article class="card info-card"><div class="card-body p-4"><h2 class="h4 text-primary" id="revision-documents-title">Dokumen</h2><div class="vstack gap-3">
                @forelse (collect($scope['submission']->snapshot_persyaratan)->reject(fn($snapshot) => $snapshot['kode'] === 'biodata') as $snapshot)
                    @php
                        $history = $documentHistory->get($snapshot['persyaratan_periode_id'], collect());
                        $uploadedDocument = $history->firstWhere('terbaru', true);
                    @endphp
                    <div @class(['document-row', 'document-row--uploaded' => $uploadedDocument]) id="revision-upload-{{ $snapshot['kode'] }}" data-document-row><div class="d-flex justify-content-between"><strong>{{ $snapshot['nama'] }}</strong><span>Dapat diganti</span></div>
                        <p class="document-guidance">{{ strtoupper(implode(', ', array_unique(array_merge($snapshot['ekstensi_diizinkan'] ?? [], $snapshot['kode'] === 'pddikti' ? ['pdf'] : [])))) }} · Maks. 2 MB</p>
                        <x-document-upload-state :document="$uploadedDocument" />
                        <form class="mt-3 document-upload" data-document-upload method="post" enctype="multipart/form-data" action="{{ route('participant.revisions.document', [$registration, $snapshot['kode']]) }}">@csrf<label class="visually-hidden" for="replacement-{{ $loop->index }}">Pilih dokumen baru</label><input class="form-control" id="replacement-{{ $loop->index }}" type="file" name="document" accept="{{ collect(array_unique(array_merge($snapshot['ekstensi_diizinkan'] ?? [], $snapshot['kode'] === 'pddikti' ? ['pdf'] : [])))->map(fn($extension) => '.'.$extension)->implode(',') }}" aria-describedby="revision-upload-feedback-{{ $loop->index }}" required><button class="btn btn-outline-primary" type="submit">Unggah versi baru</button></form>
                        <p id="revision-upload-feedback-{{ $loop->index }}" class="upload-feedback mt-2 mb-0 {{ session('upload_error_snapshot') === $snapshot['kode'] ? 'text-danger' : 'text-secondary' }}" role="status" aria-live="polite" data-upload-feedback>{{ session('upload_error_snapshot') === $snapshot['kode'] ? $errors->first('document') : '' }}</p>
                        @if ($history->isNotEmpty())<ul class="small mt-3 mb-0" data-document-history>@foreach ($history as $document)<li>Versi {{ $document->versi }} · {{ $document->created_at->timezone('Asia/Jayapura')->format('d-m-Y H.i') }} WIT @if ($document->terbaru)<strong data-current-version>(terbaru)</strong>@endif</li>@endforeach</ul>@endif
                    </div>
                @empty<p class="text-secondary mb-0">Tidak ada dokumen pada daftar persyaratan pengajuan ini.</p>@endforelse
            </div></div></article>
        </div><div class="col-12 revision-submit"><aside class="card"><div class="card-body p-4"><h2 class="h4 text-primary">Kirim perbaikan</h2><p class="text-secondary">Pastikan perubahan sudah sesuai dengan catatan Administrator BKDD.</p><form data-final-submission method="post" action="{{ route('participant.revisions.submit', $registration) }}">@csrf<button class="btn btn-primary" type="submit">Kirim perbaikan</button></form></div></aside></div></div>
    </div></section>
@endsection
