@extends('pdf.layout')

@section('content')
    <h1>Biodata Peserta UPKP</h1>
    <p class="subtitle">Jenjang {{ $level ?: '—' }} - data berasal dari snapshot pengajuan yang telah dikirim.</p>
    @include('pdf.partials.biodata-common')
    <h2>Data UPKP dan Dokumen Pendidikan</h2>
    <table class="data-table">
        <thead><tr><th>Jenis dokumen</th><td><strong>Status snapshot</strong></td></tr></thead>
        <tbody>
            <tr><th>Jenjang UPKP</th><td>{{ $level ?: '—' }}</td></tr>
            @foreach ($upkp_documents as $document)
                <tr><th>{{ $document['nama'] }}</th><td>{{ ($document['unggahan_dokumen_id'] ?? null) ? 'Tersimpan - versi '.($document['document_version'] ?? '—') : 'Dihasilkan sistem / tidak ada unggahan' }}</td></tr>
            @endforeach
            @if ($upkp_documents->contains('code', 'paper'))<tr><th>Judul makalah</th><td>{{ $paper_title ?: '—' }}</td></tr>@endif
        </tbody>
    </table>
@endsection
