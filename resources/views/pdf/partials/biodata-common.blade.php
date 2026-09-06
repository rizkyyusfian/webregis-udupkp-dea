<table class="profile-grid"><tr><td class="profile-content">
    <table class="data-table">
        <tr><th>Nama lengkap beserta gelar</th><td><strong>{{ $display_name }}</strong></td></tr>
        <tr><th>NIP</th><td>{{ $profile['nip'] }}</td></tr>
        <tr><th>Tempat, tanggal lahir</th><td>{{ $profile['birth_place'] ?? '—' }}, {{ filled($profile['birth_date'] ?? null) ? \Illuminate\Support\Carbon::parse($profile['birth_date'])->locale('id')->translatedFormat('d F Y') : '—' }}</td></tr>
        <tr><th>Pendidikan terakhir</th><td>{{ $profile['last_education'] ?? '—' }}</td></tr>
        <tr><th>Nomor WhatsApp</th><td>{{ $profile['whatsapp'] ?? '—' }}</td></tr>
    </table>
</td><td style="width: 90px">
    <div class="photo-box">@if ($photo_data_uri)<img src="{{ $photo_data_uri }}" alt="Pas foto peserta">@else<div class="photo-placeholder">PAS FOTO<br>3 x 4</div>@endif</div>
</td></tr></table>

<h2>Data Kepegawaian</h2>
<table class="data-table">
    <tr><th>Pangkat / Golongan</th><td>{{ $profile['rank'] ?? '—' }} / {{ $profile['grade'] ?? '—' }}</td></tr>
    <tr><th>Nomor dan tanggal SK pangkat</th><td>{{ $profile['rank_decree_number'] ?? '—' }} / {{ filled($profile['rank_decree_date'] ?? null) ? \Illuminate\Support\Carbon::parse($profile['rank_decree_date'])->locale('id')->translatedFormat('d F Y') : '—' }}</td></tr>
    <tr><th>TMT pangkat</th><td>{{ filled($profile['rank_tmt'] ?? null) ? \Illuminate\Support\Carbon::parse($profile['rank_tmt'])->locale('id')->translatedFormat('d F Y') : '—' }}</td></tr>
    <tr><th>Pejabat penandatangan SK</th><td>{{ $profile['rank_decree_signatory'] ?? '—' }}</td></tr>
    <tr><th>Jabatan</th><td>{{ $profile['position'] ?? '—' }}</td></tr>
    <tr><th>Instansi</th><td>{{ $profile['institution_name'] ?? '—' }}</td></tr>
    <tr><th>Unit kerja</th><td>{{ $profile['work_unit_name'] ?? '—' }}</td></tr>
</table>
