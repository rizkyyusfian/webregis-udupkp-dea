@extends('pdf.layout')

@section('pdf-footer', 'Dokumen ini dibuat secara otomatis oleh sistem.')

@section('content')
    <h1>Bukti Registrasi</h1>
    <p class="subtitle">Ujian Dinas dan Ujian Penyesuaian Kenaikan Pangkat</p>
    <table class="data-table">
        <tr>
            <th>Kode pengajuan</th><td><strong>{{ $registration_code }}</strong></td>
            @if ($photo_data_uri)
                <td class="proof-photo" rowspan="4"><img src="{{ $photo_data_uri }}" alt="Pas foto peserta"></td>
            @endif
        </tr>
        <tr><th>Nama lengkap beserta gelar</th><td>{{ $display_name }}</td></tr>
        <tr><th>NIP</th><td>{{ $nip }}</td></tr>
        <tr><th>Instansi</th><td>{{ $institution }}</td></tr>
        <tr><th>Unit kerja</th><td @if($photo_data_uri) colspan="2" @endif>{{ $work_unit }}</td></tr>
        <tr><th>Periode</th><td @if($photo_data_uri) colspan="2" @endif>{{ $period }}</td></tr>
        <tr><th>Kategori</th><td @if($photo_data_uri) colspan="2" @endif>{{ $category }}</td></tr>
        @if ($level)<tr><th>Jenjang UPKP</th><td @if($photo_data_uri) colspan="2" @endif>{{ $level }}</td></tr>@endif
        <tr><th>Administrator BKDD</th><td @if($photo_data_uri) colspan="2" @endif>{{ $verifier_name }}</td></tr>
    </table>
    <p class="proof-status">Status pengajuan: <strong>{{ $status }}</strong><br>Tanggal verifikasi: {{ $verification_date }}</p>
@endsection
