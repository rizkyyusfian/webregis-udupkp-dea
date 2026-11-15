@extends('pdf.layout')

@section('content')
    @include('pdf.partials.biodata-common')
    <h2>Data UPKP dan Dokumen Pendidikan</h2>
    <table class="data-table">
        <thead><tr><th>Data / dokumen</th><td><strong>Keterangan</strong></td></tr></thead>
        <tbody>
            <tr><th>Jenjang UPKP</th><td>{{ $level ?: '—' }}</td></tr>
            @foreach ($upkp_documents as $document)
                <tr><th>{{ $document['nama'] }}</th><td>{{ ($document['unggahan_dokumen_id'] ?? null) ? 'Tersimpan - versi '.($document['document_version'] ?? '—') : 'Dihasilkan sistem / tidak ada unggahan' }}</td></tr>
            @endforeach
            @if ($upkp_documents->contains(fn($document) => in_array($document['kode'], ['makalah', 'paper'], true)))<tr><th>Judul makalah</th><td>{{ $paper_title ?: '—' }}</td></tr>@endif
        </tbody>
    </table>
@endsection
