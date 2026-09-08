@extends('layouts.admin')

@section('title', 'Pemeriksaan Pendaftaran | Administrator BKDD')

@section('content')
@php
    $items = $submission->verificationItems->keyBy('requirement_snapshot_key');
    $groups = [
        'Identitas pribadi' => ['full_name' => 'Nama lengkap', 'title' => 'Gelar', 'birth_place' => 'Tempat lahir', 'birth_date' => 'Tanggal lahir', 'last_education' => 'Pendidikan terakhir'],
        'Kepegawaian' => ['rank' => 'Pangkat', 'grade' => 'Golongan', 'rank_decree_number' => 'Nomor SK pangkat', 'rank_decree_date' => 'Tanggal SK pangkat', 'rank_tmt' => 'TMT pangkat', 'rank_decree_signatory' => 'Pejabat penandatangan SK', 'position' => 'Jabatan', 'holds_position' => 'Menduduki jabatan struktural', 'position_tmt' => 'TMT jabatan', 'echelon' => 'Eselon'],
        'OPD dan kontak' => ['origin_type' => 'Asal instansi', 'institution_id' => 'Instansi', 'work_unit_id' => 'OPD / unit kerja', 'outside_institution_name' => 'Instansi luar', 'outside_work_unit_name' => 'Unit kerja luar', 'whatsapp' => 'Nomor WhatsApp', 'is_newly_transferred' => 'Pegawai baru mutasi'],
    ];
    $values = [...$submission->profile_snapshot, 'institution_id' => $submission->profile_snapshot['institution_name'] ?? null, 'work_unit_id' => $submission->profile_snapshot['work_unit_name'] ?? null];
    $underReview = $registration->status->value === 'under_review';
@endphp
<section class="admin-page review-page" aria-labelledby="review-title">
    <div class="admin-page-heading">
        <div><a class="back-link" href="{{ route('admin.applications.index') }}">&larr; Data Pendaftaran Peserta</a><h1 id="review-title">{{ $registration->code ?? 'Pendaftaran peserta' }}</h1><p>Pengiriman ke-{{ $submission->sequence }} · {{ $registration->period->name }}</p></div>
        <span class="status-pill status-{{ $registration->status->value }}">{{ $registration->status->label() }}</span>
    </div>

    @if ($errors->any())<div class="alert alert-danger" role="alert" tabindex="-1"><strong>Tindakan belum dapat diproses.</strong><ul class="mb-0 mt-2">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

    <div class="review-layout">
        <aside class="review-sidebar" data-review-summary>
            <div class="card admin-section-card"><div class="card-body">
                <p class="eyebrow">Peserta</p>
                <h2>{{ $submission->profile_snapshot['full_name'] ?? '—' }} {{ $submission->profile_snapshot['title'] ?? '' }}</h2>
                <dl class="summary-definition">
                    <div><dt>NIP</dt><dd>{{ $submission->profile_snapshot['nip'] ?? '—' }}</dd></div>
                    <div><dt>OPD</dt><dd>{{ $submission->profile_snapshot['work_unit_name'] ?? $submission->profile_snapshot['outside_work_unit_name'] ?? '—' }}</dd></div>
                    <div><dt>Kategori</dt><dd>{{ $submission->application_snapshot['category_name'] ?? '—' }}</dd></div>
                    <div><dt>Jenjang</dt><dd>{{ $submission->application_snapshot['upkp_level_name'] ?? 'Tidak menggunakan jenjang' }}</dd></div>
                </dl>
            </div></div>

            @if(in_array($registration->status->value, ['submitted', 'resubmitted'], true))
                <button class="btn btn-primary w-100" data-bs-toggle="modal" data-bs-target="#startReviewModal">Mulai pemeriksaan</button>
            @endif

            @if($underReview)
                <div class="card admin-section-card review-decision"><div class="card-body">
                    <h2>Keputusan</h2><p>Selesaikan penilaian item, lalu pilih hasil akhir.</p>
                    <div class="d-grid gap-2">
                        <button class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#revisionModal">Minta perbaikan</button>
                        <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#verifyModal">Tetapkan terverifikasi</button>
                        <button class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#ineligibleModal">Tidak memenuhi syarat</button>
                        <button class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#adminCancelModal">Batalkan pendaftaran</button>
                    </div>
                </div></div>
            @endif
        </aside>

        <div class="review-content">
            @php $eligibilitySnapshot = data_get($submission->application_snapshot, 'eligibility_snapshot'); @endphp
            @if(is_array($eligibilitySnapshot))
                <section class="card admin-section-card review-group" aria-labelledby="eligibility-title">
                    <div class="card-body">
                        <div class="section-heading"><div><h2 id="eligibility-title">Kelayakan saat pengiriman</h2><p>Hasil otomatis disimpan bersama pengajuan dan tidak berubah ketika data referensi diperbarui.</p></div><span class="status-pill {{ data_get($eligibilitySnapshot, 'eligible') ? 'status-verified' : 'status-ineligible' }}">{{ data_get($eligibilitySnapshot, 'eligible') ? 'Memenuhi syarat' : 'Belum memenuhi syarat' }}</span></div>
                        <div class="review-field-list">
                            @foreach(data_get($eligibilitySnapshot, 'rules', []) as $rule)
                                <article class="review-field"><div><span>{{ data_get($rule, 'passed') ? 'Sesuai' : 'Tidak sesuai' }}</span><strong>{{ data_get($rule, 'message', '—') }}</strong></div></article>
                            @endforeach
                        </div>
                    </div>
                </section>
            @endif
            @foreach($groups as $group => $fields)
                <section class="card admin-section-card review-group" aria-labelledby="group-{{ $loop->index }}">
                    <div class="card-body"><div class="section-heading"><div><h2 id="group-{{ $loop->index }}">{{ $group }}</h2><p>Data tersimpan saat peserta mengirim pendaftaran.</p></div></div>
                        <div class="review-field-list">
                            @foreach($fields as $field => $label)
                                @continue(!array_key_exists($field, $submission->profile_snapshot))
                                @php
                                    $key = 'profile:'.$field; $item = $items->get($key); $value = $values[$field] ?? null;
                                    $display = is_bool($value) ? ($value ? 'Ya' : 'Tidak') : ($value ?: '—');
                                @endphp
                                <article class="review-field">
                                    <div><span>{{ $label }}</span><strong>{{ $display }}</strong></div>
                                    @if($underReview)
                                        <form method="post" action="{{ route('admin.applications.items.save', $registration) }}">@csrf @method('PUT')
                                            <input type="hidden" name="snapshot_key" value="{{ $key }}">
                                            <label class="visually-hidden" for="result-{{ $field }}">Hasil {{ $label }}</label>
                                            <select class="form-select form-select-sm" id="result-{{ $field }}" name="result" required>
                                                <option value="compliant" @selected($item?->result?->value === 'compliant')>Sesuai</option>
                                                <option value="revision_required" @selected($item?->result?->value === 'revision_required')>Perlu perbaikan</option>
                                            </select>
                                            <label class="visually-hidden" for="note-{{ $field }}">Catatan {{ $label }}</label>
                                            <textarea class="form-control form-control-sm" id="note-{{ $field }}" name="note" rows="2" placeholder="Catatan jika perlu perbaikan">{{ $item?->note }}</textarea>
                                            <button class="btn btn-sm btn-outline-primary">Simpan penilaian</button>
                                        </form>
                                    @elseif($item)
                                        <p class="review-result"><strong>{{ $item->result->label() }}</strong>@if($item->note)<span>{{ $item->note }}</span>@endif</p>
                                    @endif
                                </article>
                            @endforeach
                        </div>
                    </div>
                </section>
            @endforeach

            <section class="card admin-section-card review-documents" aria-labelledby="documents-title"><div class="card-body">
                <div class="section-heading"><div><h2 id="documents-title">Dokumen persyaratan</h2><p>Periksa versi dokumen yang dikirim bersama pendaftaran ini.</p></div></div>
                <div class="review-document-list">
                    @forelse($submission->requirement_snapshot as $snapshot)
                        @php $item = $items->get($snapshot['code']); @endphp
                        <article class="review-document">
                            <div class="review-document-heading"><div><h3>{{ $snapshot['name'] }}</h3><p>{{ $snapshot['condition_label'] ?? 'Semua peserta' }}</p></div><span class="status-pill">{{ $snapshot['is_required'] ? 'Wajib' : 'Opsional' }}</span></div>
                            @if($snapshot['document_upload_id'] ?? null)<a class="btn btn-sm btn-outline-primary" target="_blank" rel="noopener" href="{{ route('documents.show', $snapshot['document_upload_id']) }}">Buka dokumen versi {{ $snapshot['document_version'] }}</a>@else<span class="text-secondary small">Tidak ada berkas unggahan.</span>@endif
                            @if($underReview)
                                <form method="post" action="{{ route('admin.applications.items.save', $registration) }}">@csrf @method('PUT')
                                    <input type="hidden" name="snapshot_key" value="{{ $snapshot['code'] }}">
                                    <div><label class="form-label" for="document-result-{{ $loop->index }}">Hasil pemeriksaan</label><select class="form-select" id="document-result-{{ $loop->index }}" name="result" required>@foreach(['compliant' => 'Sesuai', 'revision_required' => 'Perlu Perbaikan', 'not_applicable' => 'Tidak Berlaku'] as $value => $label)<option value="{{ $value }}" @selected($item?->result?->value === $value)>{{ $label }}</option>@endforeach</select></div>
                                    <div><label class="form-label" for="document-note-{{ $loop->index }}">Catatan</label><textarea class="form-control" id="document-note-{{ $loop->index }}" name="note" rows="2">{{ $item?->note }}</textarea></div>
                                    <button class="btn btn-outline-primary">Simpan penilaian</button>
                                </form>
                            @elseif($item)<p class="review-result"><strong>{{ $item->result->label() }}</strong>@if($item->note)<span>{{ $item->note }}</span>@endif</p>@endif
                        </article>
                    @empty<div class="empty-state compact"><strong>Belum ada dokumen</strong><p>Pengiriman ini tidak memiliki persyaratan terkonfigurasi.</p></div>@endforelse
                </div>
            </div></section>

            <section class="card admin-section-card history-panel" id="riwayat" aria-labelledby="history-title"><div class="card-body">
                <div class="section-heading"><div><h2 id="history-title">Riwayat pendaftaran</h2><p>Perubahan status tersimpan terpisah dari log aktivitas admin.</p></div></div>
                <ol class="history-timeline">
                    @forelse($registration->statusHistories->sortByDesc('changed_at') as $history)
                        <li><span class="history-marker" aria-hidden="true"></span><div><strong>{{ $history->to_status->label() }}</strong><p>{{ $history->from_status?->label() ?? 'Pendaftaran dibuat' }} → {{ $history->to_status->label() }}</p>@if($history->reason)<blockquote>{{ $history->reason }}</blockquote>@endif<small>{{ $history->actor?->name ?? 'Sistem' }} · {{ $history->changed_at->timezone('Asia/Jayapura')->format('d M Y, H.i') }} WIT</small></div></li>
                    @empty<li><div><strong>Belum ada perubahan status</strong></div></li>@endforelse
                </ol>
            </div></section>
        </div>
    </div>
</section>

@foreach([
    ['startReviewModal', 'Mulai pemeriksaan?', route('admin.applications.start-review', $registration), 'Mulai pemeriksaan', false],
    ['revisionModal', 'Kirim permintaan perbaikan?', route('admin.applications.request-revision', $registration), 'Kirim permintaan', true],
    ['verifyModal', 'Tetapkan pendaftaran terverifikasi?', route('admin.applications.verify', $registration), 'Tetapkan terverifikasi', false],
    ['ineligibleModal', 'Tetapkan tidak memenuhi syarat?', route('admin.applications.ineligible', $registration), 'Tetapkan keputusan', true],
    ['adminCancelModal', 'Batalkan pendaftaran?', route('admin.applications.cancel', $registration), 'Batalkan pendaftaran', true],
] as [$modalId, $title, $action, $button, $needsReason])
<div class="modal fade" id="{{ $modalId }}" tabindex="-1" aria-labelledby="{{ $modalId }}Title" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><div class="modal-header"><h2 class="modal-title fs-5" id="{{ $modalId }}Title">{{ $title }}</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div><form method="post" action="{{ $action }}">@csrf<div class="modal-body">@if($needsReason)<label class="form-label" for="{{ $modalId }}Reason">Alasan</label><textarea class="form-control" id="{{ $modalId }}Reason" name="reason" maxlength="2000" required></textarea>@else Tindakan ini akan disimpan pada riwayat pendaftaran. @endif</div><div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Kembali</button><button class="btn btn-primary">{{ $button }}</button></div></form></div></div></div>
@endforeach
@endsection
