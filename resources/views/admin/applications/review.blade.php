@extends('layouts.admin')

@section('title', 'Pemeriksaan Pengajuan | Administrator BKDD')

@section('content')
    @php
        $items = $submission->verificationItems->keyBy('requirement_snapshot_key');
        $profileLabels = [
            'full_name' => 'Nama lengkap', 'title' => 'Gelar', 'birth_place' => 'Tempat lahir', 'birth_date' => 'Tanggal lahir',
            'last_education' => 'Pendidikan terakhir', 'rank' => 'Pangkat', 'grade' => 'Golongan',
            'rank_decree_number' => 'Nomor SK pangkat', 'rank_decree_date' => 'Tanggal SK pangkat', 'rank_tmt' => 'TMT pangkat',
            'rank_decree_signatory' => 'Pejabat penandatangan SK', 'position' => 'Jabatan', 'holds_position' => 'Menduduki jabatan struktural',
            'position_tmt' => 'TMT jabatan', 'echelon' => 'Eselon', 'origin_type' => 'Asal instansi',
            'institution_id' => 'Instansi', 'work_unit_id' => 'Unit kerja', 'outside_institution_name' => 'Nama instansi luar',
            'outside_work_unit_name' => 'Nama unit kerja luar', 'whatsapp' => 'Nomor WhatsApp', 'is_newly_transferred' => 'Pegawai baru mutasi',
        ];
        $profileValues = [
            ...$submission->profile_snapshot,
            'institution_id' => $submission->profile_snapshot['institution_name'] ?? null,
            'work_unit_id' => $submission->profile_snapshot['work_unit_name'] ?? null,
        ];
    @endphp
    <section class="py-5" aria-labelledby="review-title"><div class="container">
        <div class="d-flex flex-wrap justify-content-between gap-3 mb-4"><div><p class="section-kicker mb-2">Ruang pemeriksaan</p><h1 class="h2 text-primary" id="review-title">{{ $registration->code ?? 'Pengajuan peserta' }}</h1><p class="text-secondary mb-0">{{ $registration->status->label() }} · Pengiriman ke-{{ $submission->sequence }}</p></div><a class="btn btn-outline-primary align-self-start" href="{{ route('admin.applications.index') }}">Kembali ke daftar</a></div>
        @if ($errors->any())<div class="alert alert-danger" role="alert" tabindex="-1"><strong>Tindakan belum dapat diproses.</strong><ul class="mb-0 mt-2">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

        @if (in_array($registration->status, [\App\Domain\Applications\Enums\ApplicationStatus::Submitted, \App\Domain\Applications\Enums\ApplicationStatus::Resubmitted], true))
            <button class="btn btn-primary mb-4" data-bs-toggle="modal" data-bs-target="#startReviewModal">Mulai Verifikasi</button>
        @endif

        <div class="row g-4">
            <div class="col-lg-5"><div class="card info-card sticky-lg-top" style="top: 7rem"><div class="card-body p-4"><h2 class="h4 text-primary">Data peserta saat dikirim</h2><dl class="row small mb-0">
                <dt class="col-5">Nama</dt><dd class="col-7">{{ $submission->profile_snapshot['full_name'] ?? '—' }} {{ $submission->profile_snapshot['title'] ?? '' }}</dd>
                <dt class="col-5">NIP</dt><dd class="col-7">{{ $submission->profile_snapshot['nip'] ?? '—' }}</dd>
                <dt class="col-5">Instansi</dt><dd class="col-7">{{ $submission->profile_snapshot['institution_name'] ?? '—' }}</dd>
                <dt class="col-5">Unit kerja</dt><dd class="col-7">{{ $submission->profile_snapshot['work_unit_name'] ?? '—' }}</dd>
                <dt class="col-5">Kategori</dt><dd class="col-7">{{ $submission->application_snapshot['category_name'] ?? '—' }}</dd>
                <dt class="col-5">Jenjang</dt><dd class="col-7">{{ $submission->application_snapshot['upkp_level_name'] ?? '—' }}</dd>
            </dl></div></div></div>
            <div class="col-lg-7"><div class="vstack gap-3"><h2 class="h4 text-primary">Pemeriksaan data peserta</h2>
                <div class="accordion" id="profileReviewAccordion"><div class="accordion-item"><h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#profileReview" aria-expanded="false" aria-controls="profileReview">Data profil dan kepegawaian</button></h3><div id="profileReview" class="accordion-collapse collapse" data-bs-parent="#profileReviewAccordion"><div class="accordion-body"><div class="vstack gap-3">
                    @foreach ($profileLabels as $field => $label)
                        @continue(! array_key_exists($field, $submission->profile_snapshot))
                        @php $profileKey = 'profile:'.$field; $profileItem = $items->get($profileKey); $profileValue = $profileValues[$field] ?? null; @endphp
                        <div class="border-bottom pb-3"><div class="row g-3 align-items-start"><div class="col-md-5"><span class="small text-secondary d-block">{{ $label }}</span><strong>{{ is_bool($profileValue) ? ($profileValue ? 'Ya' : 'Tidak') : ($profileValue ?: '—') }}</strong></div><div class="col-md-7">
                            @if ($registration->status === \App\Domain\Applications\Enums\ApplicationStatus::UnderReview)
                                <form method="post" action="{{ route('admin.applications.items.save', $registration) }}">@csrf @method('PUT')<input type="hidden" name="snapshot_key" value="{{ $profileKey }}"><label class="form-label visually-hidden" for="profile-result-{{ $field }}">Hasil pemeriksaan {{ $label }}</label><select class="form-select form-select-sm mb-2" id="profile-result-{{ $field }}" name="result" required><option value="{{ \App\Domain\Applications\Enums\VerificationResult::Compliant->value }}" @selected($profileItem?->result === \App\Domain\Applications\Enums\VerificationResult::Compliant)>Sesuai</option><option value="{{ \App\Domain\Applications\Enums\VerificationResult::RevisionRequired->value }}" @selected($profileItem?->result === \App\Domain\Applications\Enums\VerificationResult::RevisionRequired)>Perlu Perbaikan</option></select><label class="form-label visually-hidden" for="profile-note-{{ $field }}">Catatan {{ $label }}</label><textarea class="form-control form-control-sm mb-2" id="profile-note-{{ $field }}" name="note" rows="2" placeholder="Catatan wajib jika perlu perbaikan">{{ $profileItem?->note }}</textarea><button class="btn btn-sm btn-outline-primary" type="submit">Simpan</button></form>
                            @elseif ($profileItem)<p class="small mb-0"><strong>{{ $profileItem->result->label() }}</strong>{{ $profileItem->note ? ' · '.$profileItem->note : '' }}</p>@endif
                        </div></div></div>
                    @endforeach
                </div></div></div></div></div>
                <h2 class="h4 text-primary mt-2">Checklist persyaratan</h2>
                @forelse ($submission->requirement_snapshot as $snapshot)
                    @php $item = $items->get($snapshot['code']); @endphp
                    <article class="card border-0 shadow-sm"><div class="card-body p-4"><div class="d-flex justify-content-between gap-3"><h3 class="h5">{{ $snapshot['name'] }}</h3><span>{{ $snapshot['is_required'] ? 'Wajib' : 'Opsional' }}</span></div><p class="small text-secondary">{{ $snapshot['condition_label'] ?? 'Semua peserta' }}</p>
                        @if ($snapshot['document_upload_id'] ?? null)<a class="btn btn-sm btn-outline-primary mb-3" target="_blank" rel="noopener" href="{{ route('documents.show', $snapshot['document_upload_id']) }}">Buka dokumen versi {{ $snapshot['document_version'] }}</a>@else<span class="badge text-bg-info mb-3">Dokumen sistem/tidak ada unggahan</span>@endif
                        @if ($registration->status === \App\Domain\Applications\Enums\ApplicationStatus::UnderReview)
                            <form method="post" action="{{ route('admin.applications.items.save', $registration) }}">@csrf @method('PUT')<input type="hidden" name="snapshot_key" value="{{ $snapshot['code'] }}"><label class="form-label" for="result-{{ $loop->index }}">Hasil pemeriksaan</label><select class="form-select mb-2" id="result-{{ $loop->index }}" name="result" required>@foreach (\App\Domain\Applications\Enums\VerificationResult::cases() as $result)<option value="{{ $result->value }}" @selected($item?->result === $result)>{{ $result->label() }}</option>@endforeach</select><label class="form-label" for="note-{{ $loop->index }}">Catatan</label><textarea class="form-control mb-2" id="note-{{ $loop->index }}" name="note" rows="2">{{ $item?->note }}</textarea><button class="btn btn-outline-primary" type="submit">Simpan hasil</button></form>
                        @elseif ($item)<p class="mb-0"><strong>{{ $item->result->label() }}</strong>{{ $item->note ? ' · '.$item->note : '' }}</p>@endif
                    </div></article>
                @empty<div class="alert alert-info">Submission ini tidak memiliki persyaratan terkonfigurasi.</div>@endforelse
            </div></div>
        </div>

        @if ($registration->status === \App\Domain\Applications\Enums\ApplicationStatus::UnderReview)
            <div class="card info-card mt-4"><div class="card-body p-4"><h2 class="h4 text-primary">Keputusan pemeriksaan</h2><div class="d-flex flex-wrap gap-2"><button class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#revisionModal">Minta perbaikan</button><button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#verifyModal">Tetapkan Terverifikasi</button><button class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#ineligibleModal">Tidak Memenuhi Syarat</button><button class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#adminCancelModal">Batalkan pengajuan</button></div></div></div>
        @endif
    </div></section>

    @foreach ([
        ['startReviewModal', 'Mulai verifikasi?', route('admin.applications.start-review', $registration), 'Mulai Verifikasi', false],
        ['revisionModal', 'Kirim permintaan perbaikan?', route('admin.applications.request-revision', $registration), 'Kirim Permintaan', true],
        ['verifyModal', 'Tetapkan pengajuan Terverifikasi?', route('admin.applications.verify', $registration), 'Tetapkan Terverifikasi', false],
        ['ineligibleModal', 'Tetapkan Tidak Memenuhi Syarat?', route('admin.applications.ineligible', $registration), 'Tetapkan Keputusan', true],
        ['adminCancelModal', 'Batalkan pengajuan?', route('admin.applications.cancel', $registration), 'Batalkan Pengajuan', true],
    ] as [$modalId, $title, $action, $button, $needsReason])
        <div class="modal fade" id="{{ $modalId }}" tabindex="-1" aria-labelledby="{{ $modalId }}Title" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><div class="modal-header"><h2 class="modal-title fs-5" id="{{ $modalId }}Title">{{ $title }}</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div><form method="post" action="{{ $action }}">@csrf<div class="modal-body">@if ($needsReason)<label class="form-label" for="{{ $modalId }}Reason">Alasan</label><textarea class="form-control" id="{{ $modalId }}Reason" name="reason" maxlength="2000" required></textarea>@else Tindakan ini akan dicatat pada riwayat status pengajuan. @endif</div><div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Kembali</button><button class="btn btn-primary" type="submit">{{ $button }}</button></div></form></div></div></div>
    @endforeach
@endsection
