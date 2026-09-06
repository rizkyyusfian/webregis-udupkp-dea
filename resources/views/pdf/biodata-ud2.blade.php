@extends('pdf.layout')

@section('content')
    <h1>Biodata Peserta Ujian Dinas Tingkat II</h1>
    <p class="subtitle">Data berasal dari snapshot pengajuan yang telah dikirim.</p>
    @include('pdf.partials.biodata-common')
    <h2>Jabatan dan Makalah</h2>
    <table class="data-table">
        <tr><th>TMT jabatan</th><td>{{ filled($profile['position_tmt'] ?? null) ? \Illuminate\Support\Carbon::parse($profile['position_tmt'])->locale('id')->translatedFormat('d F Y') : '—' }}</td></tr>
        <tr><th>Eselon</th><td>{{ $profile['echelon'] ?? '—' }}</td></tr>
        <tr><th>Judul makalah</th><td>{{ $paper_title ?: '—' }}</td></tr>
        <tr><th>Dokumen makalah</th><td>{{ $paper_document ? 'Tersimpan - versi '.($paper_document['document_version'] ?? '—') : 'Tidak dipersyaratkan' }}</td></tr>
    </table>
@endsection
