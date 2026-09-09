<!doctype html>
<html lang="id"><head><meta charset="utf-8"><title>Laporan Rekap Data Peserta UD-UPKP</title><style>
    @page { margin: 14mm 10mm 15mm; }
    body { color: #17243f; font-family: "DejaVu Sans", sans-serif; font-size: 7.5pt; margin: 0; }
    .footer { bottom: -10mm; color: #64748b; font-size: 7pt; left: 0; position: fixed; right: 0; text-align: center; }
    .footer .page::after { content: counter(page); }
    h1 { color: #173f73; font-size: 15pt; margin: 0 0 3px; }
    .meta { color: #64748b; margin: 0 0 10px; }
    table { border-collapse: collapse; width: 100%; }
    thead { display: table-header-group; }
    tr { page-break-inside: avoid; }
    th { background: #173f73; color: #fff; font-weight: bold; padding: 5px 4px; text-align: left; }
    td { border-bottom: 1px solid #d7dee8; padding: 4px; vertical-align: top; }
    .center { text-align: center; }
</style></head><body>
<div class="footer">Laporan Rekap Data Peserta UD-UPKP Kabupaten Sorong · Halaman <span class="page"></span></div>
<h1>Laporan Rekap Data Peserta UD-UPKP</h1><p class="meta">Dibuat {{ $generatedAt }} · Total {{ $summary['total'] }} pengajuan</p>
<table><thead><tr><th>No.</th><th>Kode</th><th>Nama / NIP</th><th>Instansi / Unit Kerja</th><th>Periode</th><th>Kategori / Jenjang</th><th>Status</th><th>Dikirim</th></tr></thead><tbody>
@forelse ($rows as $index => $row)<tr><td class="center">{{ $index + 1 }}</td><td>{{ $row['kode'] }}</td><td>{{ $row['display_name'] }}<br>{{ $row['nip'] }}</td><td>{{ $row['institution'] }}<br>{{ $row['work_unit'] }}</td><td>{{ $row['period'] }}</td><td>{{ $row['category'] }}<br>{{ $row['level'] ?? '' }}</td><td>{{ $row['status'] }}</td><td>{{ $row['dikirim_pada']?->timezone('Asia/Jayapura')->format('d-m-Y H.i') }} WIT</td></tr>@empty<tr><td colspan="8" class="center">Tidak ada data sesuai filter.</td></tr>@endforelse
</tbody></table></body></html>
