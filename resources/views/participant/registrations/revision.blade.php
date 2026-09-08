@extends('layouts.participant')

@section('title', 'Perbaikan Pengajuan | Registrasi UD-UPKP')

@section('content')
    @php
        $labels = [
            'full_name' => 'Nama lengkap', 'title' => 'Gelar', 'birth_place' => 'Tempat lahir', 'birth_date' => 'Tanggal lahir',
            'last_education' => 'Pendidikan terakhir', 'rank' => 'Pangkat', 'grade' => 'Golongan',
            'rank_decree_number' => 'Nomor SK pangkat', 'rank_decree_date' => 'Tanggal SK pangkat', 'rank_tmt' => 'TMT pangkat',
            'rank_decree_signatory' => 'Pejabat penandatangan SK', 'position' => 'Jabatan', 'position_tmt' => 'TMT jabatan',
            'holds_position' => 'Menduduki jabatan struktural', 'echelon' => 'Eselon', 'origin_type' => 'Asal instansi',
            'institution_id' => 'Instansi', 'work_unit_id' => 'Unit kerja', 'outside_institution_name' => 'Instansi luar',
            'outside_work_unit_name' => 'Unit kerja luar', 'whatsapp' => 'WhatsApp', 'is_newly_transferred' => 'Status mutasi',
        ];
        $dateFields = ['birth_date', 'rank_decree_date', 'rank_tmt', 'position_tmt'];
        $booleanFields = ['holds_position', 'is_newly_transferred'];
        $profile = $registration->participant->participantProfile;
    @endphp
    <section class="participant-header py-5" aria-labelledby="revision-title"><div class="container"><h1 class="display-6 fw-bold text-primary" id="revision-title">{{ $registration->code }}</h1><p class="lead text-secondary mb-0">Ubah hanya bagian yang ditandai oleh Administrator BKDD.</p></div></section>
    <section class="pb-5"><div class="container">
        @if ($errors->any())<div class="alert alert-danger" role="alert" tabindex="-1"><strong>Perbaikan belum dapat diproses.</strong><ul class="mb-0 mt-2">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <div class="row g-4"><div class="col-12">
            <article class="card info-card mb-4"><div class="card-body p-4"><h2 class="h4 text-primary">Data profil</h2>
                @if ($scope['profile']->isNotEmpty())
                    <form class="row g-3" method="post" action="{{ route('participant.revisions.update', $registration) }}">@csrf @method('PATCH')
                        @foreach (collect($scope['submission']->profile_snapshot)->filter(fn ($value, $field) => $scope['profile']->has($field)) as $field => $value)
                            @continue(in_array($field, ['nip', 'institution_name', 'work_unit_name'], true))
                            <div class="col-md-6">@unless(in_array($field, ['work_unit_id', 'last_education', 'rank', 'echelon'], true))<label class="form-label" for="revision-{{ $field }}">{{ $labels[$field] ?? str($field)->headline() }}</label>@endunless
                                @if ($scope['profile']->has($field))
                                    @if (in_array($field, $booleanFields, true))
                                        <select @class(['form-select', 'is-invalid' => $errors->has($field)]) id="revision-{{ $field }}" name="{{ $field }}" aria-describedby="revision-{{ $field }}-note @if($errors->has($field)) revision-{{ $field }}-error @endif" @if($errors->has($field)) aria-invalid="true" @endif><option value="1" @selected((string) old($field, $profile->getAttribute($field) ? '1' : '0') === '1')>Ya</option><option value="0" @selected((string) old($field, $profile->getAttribute($field) ? '1' : '0') === '0')>Tidak</option></select>
                                    @elseif ($field === 'origin_type')
                                        <select @class(['form-select', 'is-invalid' => $errors->has($field)]) id="revision-{{ $field }}" name="{{ $field }}" aria-describedby="revision-{{ $field }}-note @if($errors->has($field)) revision-{{ $field }}-error @endif" @if($errors->has($field)) aria-invalid="true" @endif><option value="sorong" @selected(old($field, $profile->origin_type) === 'sorong')>Pemerintah Kabupaten Sorong</option><option value="outside" @selected(old($field, $profile->origin_type) === 'outside')>Instansi luar</option></select>
                                    @elseif ($field === 'institution_id')
                                        <select @class(['form-select', 'is-invalid' => $errors->has($field)]) id="revision-{{ $field }}" name="{{ $field }}" aria-describedby="revision-{{ $field }}-note @if($errors->has($field)) revision-{{ $field }}-error @endif" @if($errors->has($field)) aria-invalid="true" @endif><option value="">Pilih instansi</option>@foreach ($institutions as $institution)<option value="{{ $institution->id }}" @selected((string) old($field, $profile->institution_id) === (string) $institution->id)>{{ $institution->name }}</option>@endforeach</select>
                                    @elseif ($field === 'work_unit_id')
                                        <x-combobox :name="$field" :id="'revision-'.$field" label="OPD" :selected="old($field, $profile->work_unit_id)" placeholder="Cari OPD" :required="true" :error="$errors->first($field)" :options="$workUnits->map(fn($item) => ['value' => $item->id, 'label' => $item->name])->all()" />
                                    @elseif ($field === 'last_education')
                                        <x-combobox :name="$field" :id="'revision-'.$field" label="Pendidikan terakhir" :selected="old($field, $profile->last_education)" placeholder="Cari pendidikan" :required="true" :error="$errors->first($field)" :options="$educationLevels->map(fn($item) => ['value' => $item->name, 'label' => $item->name])->all()" />
                                    @elseif ($field === 'rank')
                                        <x-combobox :name="$field" :id="'revision-'.$field" label="Pangkat" :selected="old($field, $profile->rank)" placeholder="Cari pangkat" :required="true" :error="$errors->first($field)" :options="$rankGrades->map(fn($item) => ['value' => $item->name, 'label' => $item->name.' — '.$item->grade])->all()" />
                                    @elseif ($field === 'echelon')
                                        <x-combobox :name="$field" :id="'revision-'.$field" label="Eselon" :selected="old($field, $profile->echelon)" placeholder="Cari eselon" :required="true" :error="$errors->first($field)" :options="$echelons->map(fn($item) => ['value' => $item->code, 'label' => $item->code.' — '.$item->minimum_grade.' s.d. '.$item->maximum_grade])->all()" />
                                    @else
                                        <input @class(['form-control', 'is-invalid' => $errors->has($field)]) id="revision-{{ $field }}" type="{{ in_array($field, $dateFields, true) ? 'date' : 'text' }}" name="{{ $field }}" value="{{ old($field, $profile->getAttribute($field)) }}" aria-describedby="revision-{{ $field }}-note @if($errors->has($field)) revision-{{ $field }}-error @endif" @if ($errors->has($field)) aria-invalid="true" @endif>
                                    @endif
                                    <div class="form-text text-danger" id="revision-{{ $field }}-note">{{ $scope['profile']->get($field)->note }}</div>@error($field)<div class="invalid-feedback" id="revision-{{ $field }}-error">{{ $message }}</div>@enderror
                                @else
                                    <div class="form-control bg-light" role="textbox" aria-readonly="true">{{ is_bool($value) ? ($value ? 'Ya' : 'Tidak') : ($value ?: '—') }}</div>
                                @endif
                            </div>
                        @endforeach
                        <div class="col-12"><button class="btn btn-outline-primary" type="submit">Simpan perubahan profil</button></div>
                    </form>
                @else<p class="text-secondary mb-0">Tidak ada data profil yang diminta untuk diperbaiki.</p>@endif
                <details class="mt-3"><summary>Data profil yang terkunci</summary><dl class="row mt-3">
                    @foreach($scope['submission']->profile_snapshot as $field => $value)
                        @continue($scope['profile']->has($field) || in_array($field, ['institution_id', 'work_unit_id'], true))
                        <dt class="col-md-4">{{ $field === 'nip' ? 'NIP' : ($labels[$field] ?? str($field)->headline()) }}</dt><dd class="col-md-8">{{ is_bool($value) ? ($value ? 'Ya' : 'Tidak') : ($value ?: '—') }}</dd>
                    @endforeach
                </dl></details>
            </div></article>
            <article class="card info-card"><div class="card-body p-4"><h2 class="h4 text-primary" id="revision-documents-title">Dokumen</h2><div class="vstack gap-3">
                @forelse (collect($scope['submission']->requirement_snapshot)->sortBy(fn ($snapshot) => $scope['documents']->has($snapshot['code']) ? 0 : 1) as $snapshot)
                    @php $flagged = $scope['documents']->get($snapshot['code']); $history = $documentHistory->get($snapshot['period_requirement_id'], collect()); @endphp
                    <div class="document-row"><div class="d-flex justify-content-between"><strong>{{ $snapshot['name'] }}</strong><span>{{ $flagged ? 'Perlu diperbaiki' : 'Terkunci' }}</span></div>
                        @if ($flagged)<p class="small text-danger mt-2" id="replacement-{{ $loop->index }}-note">{{ $flagged['item']->note }}</p><form method="post" enctype="multipart/form-data" action="{{ route('participant.revisions.document', [$registration, $snapshot['code']]) }}">@csrf<label class="form-label" for="replacement-{{ $loop->index }}">Pilih dokumen pengganti</label><input class="form-control mb-2" id="replacement-{{ $loop->index }}" type="file" name="document" aria-describedby="replacement-{{ $loop->index }}-note" required><button class="btn btn-outline-primary" type="submit">Unggah versi baru</button></form>@endif
                        @if ($history->isNotEmpty())<ul class="small mt-3 mb-0">@foreach ($history as $document)<li>Versi {{ $document->version }} · {{ $document->created_at->timezone('Asia/Jayapura')->format('d-m-Y H.i') }} WIT @if ($document->is_latest)<strong>(terbaru)</strong>@endif</li>@endforeach</ul>@endif
                    </div>
                @empty<p class="text-secondary mb-0">Tidak ada dokumen pada daftar persyaratan pengajuan ini.</p>@endforelse
            </div></div></article>
        </div><div class="col-12 revision-submit"><aside class="card"><div class="card-body p-4"><h2 class="h4 text-primary">Kirim perbaikan</h2><p class="text-secondary">Pastikan semua data dan dokumen yang ditandai telah diperbaiki. Pengajuan sebelumnya dan hasil pemeriksaannya tetap tersimpan.</p><form method="post" action="{{ route('participant.revisions.submit', $registration) }}">@csrf<button class="btn btn-primary" type="submit">Kirim Perbaikan</button></form></div></aside></div></div>
    </div></section>
@endsection
