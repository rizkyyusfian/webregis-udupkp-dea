@extends('layouts.public')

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
    <section class="participant-header py-5" aria-labelledby="revision-title"><div class="container"><p class="section-kicker mb-2">Perbaikan pengajuan</p><h1 class="display-6 fw-bold text-primary" id="revision-title">{{ $registration->code }}</h1><p class="lead text-secondary mb-0">Ubah hanya bagian yang ditandai oleh Administrator BKDD.</p></div></section>
    <section class="pb-5"><div class="container">
        @if ($errors->any())<div class="alert alert-danger" role="alert" tabindex="-1"><strong>Perbaikan belum dapat diproses.</strong><ul class="mb-0 mt-2">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <div class="row g-4"><div class="col-lg-7">
            <article class="card info-card mb-4"><div class="card-body p-4"><h2 class="h4 text-primary">Data profil</h2>
                @if ($scope['profile']->isNotEmpty())
                    <form class="row g-3" method="post" action="{{ route('participant.revisions.update', $registration) }}">@csrf @method('PATCH')
                        @foreach ($scope['submission']->profile_snapshot as $field => $value)
                            @continue(in_array($field, ['nip', 'institution_name', 'work_unit_name'], true))
                            <div class="col-md-6"><label class="form-label" for="revision-{{ $field }}">{{ $labels[$field] ?? str($field)->headline() }}</label>
                                @if ($scope['profile']->has($field))
                                    @if (in_array($field, $booleanFields, true))
                                        <select @class(['form-select', 'is-invalid' => $errors->has($field)]) id="revision-{{ $field }}" name="{{ $field }}"><option value="1" @selected((string) old($field, $profile->getAttribute($field) ? '1' : '0') === '1')>Ya</option><option value="0" @selected((string) old($field, $profile->getAttribute($field) ? '1' : '0') === '0')>Tidak</option></select>
                                    @elseif ($field === 'origin_type')
                                        <select @class(['form-select', 'is-invalid' => $errors->has($field)]) id="revision-{{ $field }}" name="{{ $field }}"><option value="sorong" @selected(old($field, $profile->origin_type) === 'sorong')>Pemerintah Kabupaten Sorong</option><option value="outside" @selected(old($field, $profile->origin_type) === 'outside')>Instansi luar</option></select>
                                    @elseif ($field === 'institution_id')
                                        <select @class(['form-select', 'is-invalid' => $errors->has($field)]) id="revision-{{ $field }}" name="{{ $field }}"><option value="">Pilih instansi</option>@foreach ($institutions as $institution)<option value="{{ $institution->id }}" @selected((string) old($field, $profile->institution_id) === (string) $institution->id)>{{ $institution->name }}</option>@endforeach</select>
                                    @elseif ($field === 'work_unit_id')
                                        <select @class(['form-select', 'is-invalid' => $errors->has($field)]) id="revision-{{ $field }}" name="{{ $field }}"><option value="">Pilih unit kerja</option>@foreach ($workUnits as $workUnit)<option value="{{ $workUnit->id }}" @selected((string) old($field, $profile->work_unit_id) === (string) $workUnit->id)>{{ $workUnit->name }}</option>@endforeach</select>
                                    @else
                                        <input @class(['form-control', 'is-invalid' => $errors->has($field)]) id="revision-{{ $field }}" type="{{ in_array($field, $dateFields, true) ? 'date' : 'text' }}" name="{{ $field }}" value="{{ old($field, $profile->getAttribute($field)) }}" @if ($errors->has($field)) aria-invalid="true" aria-describedby="revision-{{ $field }}-error" @endif>
                                    @endif
                                    <div class="form-text text-danger">{{ $scope['profile']->get($field)->note }}</div>@error($field)<div class="invalid-feedback" id="revision-{{ $field }}-error">{{ $message }}</div>@enderror
                                @else
                                    <div class="form-control bg-light" aria-readonly="true">{{ is_bool($value) ? ($value ? 'Ya' : 'Tidak') : ($value ?: '—') }}</div><div class="form-text">Bagian ini sudah dikunci.</div>
                                @endif
                            </div>
                        @endforeach
                        <div class="col-12"><button class="btn btn-outline-primary" type="submit">Simpan perubahan profil</button></div>
                    </form>
                @else<p class="text-secondary mb-0">Tidak ada data profil yang diminta untuk diperbaiki.</p>@endif
            </div></article>
            <article class="card info-card"><div class="card-body p-4"><h2 class="h4 text-primary">Dokumen</h2><div class="vstack gap-3">
                @foreach ($scope['submission']->requirement_snapshot as $snapshot)
                    @php $flagged = $scope['documents']->get($snapshot['code']); $history = $documentHistory->get($snapshot['period_requirement_id'], collect()); @endphp
                    <div class="border rounded-3 p-3"><div class="d-flex justify-content-between"><strong>{{ $snapshot['name'] }}</strong><span>{{ $flagged ? 'Perlu diperbaiki' : 'Terkunci' }}</span></div>
                        @if ($flagged)<p class="small text-danger mt-2">{{ $flagged['item']->note }}</p><form method="post" enctype="multipart/form-data" action="{{ route('participant.revisions.document', [$registration, $snapshot['code']]) }}">@csrf<label class="form-label" for="replacement-{{ $loop->index }}">Pilih dokumen pengganti</label><input class="form-control mb-2" id="replacement-{{ $loop->index }}" type="file" name="document" required><button class="btn btn-outline-primary" type="submit">Unggah versi baru</button></form>@endif
                        @if ($history->isNotEmpty())<ul class="small mt-3 mb-0">@foreach ($history as $document)<li>Versi {{ $document->version }} · {{ $document->created_at->timezone('Asia/Jayapura')->format('d-m-Y H.i') }} WIT @if ($document->is_latest)<strong>(terbaru)</strong>@endif</li>@endforeach</ul>@endif
                    </div>
                @endforeach
            </div></div></article>
        </div><div class="col-lg-5"><aside class="card border-0 shadow-sm sticky-lg-top" style="top: 7rem"><div class="card-body p-4"><h2 class="h4 text-primary">Kirim perbaikan</h2><p class="text-secondary">Pastikan semua data dan dokumen yang ditandai telah diperbaiki. Submission lama dan hasil pemeriksaannya tetap disimpan.</p><form method="post" action="{{ route('participant.revisions.submit', $registration) }}">@csrf<button class="btn btn-primary w-100" type="submit">Kirim Perbaikan</button></form></div></aside></div></div>
    </div></section>
@endsection
