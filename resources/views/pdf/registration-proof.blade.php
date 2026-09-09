@extends('pdf.layout')

@section('content')
    <h1>Bukti Registrasi</h1>
    <p class="subtitle">Ujian Dinas dan Ujian Penyesuaian Kenaikan Pangkat</p>
    <p style="text-align: center"><span class="status-pill">{{ $status }}</span></p>
    <table class="data-table">
        <tr><th>Kode pengajuan</th><td><strong>{{ $registration_code }}</strong></td></tr>
        <tr><th>Nama lengkap beserta gelar</th><td>{{ $display_name }}</td></tr>
        <tr><th>NIP</th><td>{{ $nip }}</td></tr>
        <tr><th>Instansi</th><td>{{ $institution }}</td></tr>
        <tr><th>Unit kerja</th><td>{{ $work_unit }}</td></tr>
        <tr><th>Periode</th><td>{{ $period }}</td></tr>
        <tr><th>Kategori</th><td>{{ $category }}</td></tr>
        @if ($level)<tr><th>Jenjang UPKP</th><td>{{ $level }}</td></tr>@endif
        <tr><th>Tanggal verifikasi</th><td>{{ $diverifikasi_pada }}</td></tr>
        <tr><th>Administrator BKDD</th><td>{{ $verifier_name }}</td></tr>
        <tr><th>Waktu pemeriksaan selesai</th><td>{{ $diverifikasi_pada }}</td></tr>
    </table>
    <div class="notice">Proses registrasi peserta telah diselesaikan dan pengajuan dinyatakan <strong>Terverifikasi</strong>.</div>
    <table class="signature-table"><tr><td></td><td>Kabupaten Sorong, __________________<br>Administrator BKDD<div class="signature-space"></div><strong>{{ $verifier_name }}</strong><br><span class="muted small">Tanda tangan dan stempel</span></td></tr></table>
    <p class="small muted" style="margin-top: 24px; text-align: center">Dokumen ini dibuat secara otomatis oleh sistem.</p>
@endsection
