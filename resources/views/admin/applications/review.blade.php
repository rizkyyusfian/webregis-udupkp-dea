@extends('layouts.admin')

@section('title', ($readOnly ?? false) ? 'Detail Pegawai | Administrator BKDD' : 'Verifikasi Pendaftaran | Administrator BKDD')

@section('content')
@php
    $readOnly = $readOnly ?? false;
    $profileSnapshot = $submission?->snapshot_profil ?? $registration->participant->participantProfile?->snapshot() ?? ['nip' => $registration->participant->nip, 'nama_lengkap' => $registration->participant->name];
    $registrationSnapshot = $submission?->snapshot_pendaftaran ?? ['category_name' => $registration->category->nama, 'upkp_level_name' => $registration->upkpLevel?->nama];
    $historyParameters = $readOnly ? ['registration' => $registration, 'from' => 'reports'] : ['registration' => $registration];
    $groups = [
        'Identitas pribadi' => ['nama_lengkap' => 'Nama lengkap', 'gelar' => 'Gelar', 'tempat_lahir' => 'Tempat lahir', 'tanggal_lahir' => 'Tanggal lahir', 'pendidikan_terakhir' => 'Pendidikan terakhir'],
        'Kepegawaian' => ['pangkat' => 'Pangkat', 'golongan' => 'Golongan', 'nomor_sk_pangkat' => 'Nomor SK pangkat', 'tanggal_sk_pangkat' => 'Tanggal SK pangkat', 'tmt_pangkat' => 'TMT pangkat', 'penandatangan_sk_pangkat' => 'Pejabat penandatangan SK', 'jabatan' => 'Jabatan', 'menduduki_jabatan' => 'Menduduki jabatan struktural', 'tmt_jabatan' => 'TMT jabatan', 'eselon' => 'Eselon'],
        'OPD dan kontak' => ['jenis_asal' => 'Asal instansi', 'instansi_id' => 'Instansi', 'unit_kerja_id' => 'OPD / unit kerja', 'nama_instansi_luar' => 'Instansi luar', 'nama_unit_kerja_luar' => 'Unit kerja luar', 'nomor_whatsapp' => 'Nomor WhatsApp', 'pegawai_baru_mutasi' => 'Pegawai baru mutasi'],
    ];
    $values = [...$profileSnapshot, 'instansi_id' => $profileSnapshot['institution_name'] ?? null, 'unit_kerja_id' => $profileSnapshot['work_unit_name'] ?? null];
    $canDecide = !$readOnly && $registration->status->needsVerification();
@endphp
<section class="admin-page review-page" aria-labelledby="review-title">
    <div class="admin-page-heading">
        <div><a class="back-link" href="{{ route($readOnly ? 'admin.reports.index' : 'admin.applications.index') }}">&larr; {{ $readOnly ? 'Laporan registrasi' : 'Data Pendaftaran Peserta' }}</a><h1 id="review-title">{{ $readOnly ? 'Detail pegawai' : ($registration->kode ?? 'Pendaftaran peserta') }}</h1><p>{{ $registration->kode ?? 'Belum berkode' }} · {{ $submission ? 'Pengiriman ke-'.$submission->urutan : 'Belum pernah dikirim' }} · {{ $registration->period->nama }}</p></div>
        <div class="d-flex align-items-center gap-2"><span class="status-pill status-{{ $registration->status->value }}">{{ $registration->status->label() }}</span><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.applications.history', $historyParameters) }}">Riwayat</a></div>
    </div>

    @if ($errors->any())<div class="alert alert-danger" role="alert" tabindex="-1"><strong>Tindakan belum dapat diproses.</strong><ul class="mb-0 mt-2">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

    <div class="review-layout">
        <aside class="review-sidebar">
            <div class="card admin-section-card"><div class="card-body">
<h2>{{ $profileSnapshot['nama_lengkap'] ?? '—' }} {{ $profileSnapshot['gelar'] ?? '' }}</h2>
                <dl class="summary-definition">
                    <div><dt>NIP</dt><dd>{{ $profileSnapshot['nip'] ?? '—' }}</dd></div>
                    <div><dt>OPD</dt><dd>{{ $profileSnapshot['work_unit_name'] ?? $profileSnapshot['nama_unit_kerja_luar'] ?? '—' }}</dd></div>
                    <div><dt>Kategori</dt><dd>{{ $registrationSnapshot['category_name'] ?? '—' }}</dd></div>
                    <div><dt>Jenjang</dt><dd>{{ $registrationSnapshot['upkp_level_name'] ?? 'Tidak menggunakan jenjang' }}</dd></div>
                    @if(filled($registrationSnapshot['judul_makalah'] ?? null))<div><dt>Judul makalah</dt><dd>{{ $registrationSnapshot['judul_makalah'] }}</dd></div>@endif
                </dl>
            </div></div>

            @if($canDecide)
                <div class="card admin-section-card review-decision"><div class="card-body">
                    <h2>Keputusan verifikasi</h2><p>Baca seluruh data dan dokumen, lalu tetapkan hasil pendaftaran.</p>
                    <div class="d-grid gap-2">
                        <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#verifyModal">Verifikasi</button>
                        <button class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#revisionModal">Perbaikan</button>
                        <button class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#ineligibleModal">Tidak memenuhi syarat</button>
                        <button class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#adminCancelModal">Batalkan pendaftaran</button>
                    </div>
                </div></div>
            @endif
        </aside>

        <div class="review-content">
            @php $eligibilitySnapshot = data_get($registrationSnapshot, 'eligibility_snapshot'); @endphp
            @if(is_array($eligibilitySnapshot))
                <section class="card admin-section-card review-group"><div class="card-body">
                    <div class="section-heading"><div><h2>Kelayakan saat pengiriman</h2><p>Hasil pemeriksaan otomatis saat peserta mengirim pendaftaran.</p></div><span class="status-pill {{ data_get($eligibilitySnapshot, 'eligible') ? 'status-verified' : 'status-ineligible' }}">{{ data_get($eligibilitySnapshot, 'eligible') ? 'Memenuhi syarat' : 'Belum memenuhi syarat' }}</span></div>
                    <div class="review-field-list">@foreach(data_get($eligibilitySnapshot, 'rules', []) as $rule)<article class="review-field"><div><span>{{ data_get($rule, 'passed') ? 'Sesuai' : 'Tidak sesuai' }}</span><strong>{{ data_get($rule, 'message', '—') }}</strong></div></article>@endforeach</div>
                </div></section>
            @endif

            @foreach($groups as $group => $fields)
                <section class="card admin-section-card review-group"><div class="card-body">
                    <div class="section-heading"><div><h2>{{ $group }}</h2></div></div>
                    <dl class="review-field-list mb-0">
                        @foreach($fields as $field => $label)
                            @continue(!array_key_exists($field, $profileSnapshot))
                            @php $value = $values[$field] ?? null; $display = $field === 'jenis_asal' ? (['sorong' => 'Kabupaten Sorong', 'outside' => 'Instansi luar Kabupaten Sorong'][$value] ?? '—') : (is_bool($value) ? ($value ? 'Ya' : 'Tidak') : ($value ?: '—')); @endphp
                            <div class="review-field"><dt>{{ $label }}</dt><dd>{{ $display }}</dd></div>
                        @endforeach
                    </dl>
                </div></section>
            @endforeach

            <section class="card admin-section-card review-documents"><div class="card-body">
                <div class="section-heading"><div><h2>Dokumen persyaratan</h2><p>Dokumen yang dikirim bersama pengajuan ini.</p></div></div>
                <div class="review-document-list">
                    @forelse(($submission?->snapshot_persyaratan ?? []) as $snapshot)
                        <article class="review-document"><div class="review-document-heading"><div><h3>{{ $snapshot['nama'] }}</h3><p>{{ $snapshot['condition_label'] ?? 'Semua peserta' }}</p></div><span class="status-pill">{{ $snapshot['wajib'] ? 'Wajib' : 'Opsional' }}</span></div>
                        @if($snapshot['unggahan_dokumen_id'] ?? null)<a class="btn btn-sm btn-outline-primary" target="_blank" rel="noopener" href="{{ route('documents.show', $snapshot['unggahan_dokumen_id']) }}">Buka dokumen versi {{ $snapshot['document_version'] }}</a>@else<span class="text-secondary small">Tidak ada berkas unggahan.</span>@endif</article>
                    @empty<div class="empty-state compact"><strong>Belum ada dokumen</strong></div>@endforelse
                </div>
            </div></section>
        </div>
    </div>
</section>

@if($canDecide)
@foreach([
    ['revisionModal', 'Minta peserta melakukan perbaikan?', route('admin.applications.request-revision', $registration), 'Kirim catatan perbaikan', true, 'Jelaskan data atau dokumen yang perlu diperbaiki.'],
    ['verifyModal', 'Verifikasi pendaftaran ini?', route('admin.applications.verify', $registration), 'Verifikasi', false, null],
    ['ineligibleModal', 'Tetapkan tidak memenuhi syarat?', route('admin.applications.ineligible', $registration), 'Tetapkan keputusan', true, 'Jelaskan alasan peserta tidak memenuhi syarat.'],
    ['adminCancelModal', 'Batalkan pendaftaran?', route('admin.applications.cancel', $registration), 'Batalkan pendaftaran', true, 'Jelaskan alasan pembatalan pendaftaran.'],
] as [$modalId, $title, $action, $button, $needsReason, $placeholder])
<div class="modal fade" id="{{ $modalId }}" tabindex="-1" aria-labelledby="{{ $modalId }}Title" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-dialog-scrollable"><div class="modal-content"><div class="modal-header"><h2 class="modal-title fs-5" id="{{ $modalId }}Title">{{ $title }}</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div><form method="post" action="{{ $action }}">@csrf<div class="modal-body">@if($needsReason)<label class="form-label" for="{{ $modalId }}Reason">Catatan</label><textarea class="form-control" id="{{ $modalId }}Reason" name="reason" maxlength="2000" rows="4" placeholder="{{ $placeholder }}" required></textarea>@else<p class="mb-0">Pendaftaran akan ditetapkan sebagai terverifikasi dan keputusan disimpan dalam riwayat.</p>@endif</div><div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Kembali</button><button class="btn btn-primary">{{ $button }}</button></div></form></div></div></div>
@endforeach
@endif
@endsection
