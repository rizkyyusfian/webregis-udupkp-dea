<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $document_title }}</title>
    <style>
        @page { margin: 15mm 16mm 16mm; }
        * { box-sizing: border-box; }
        body { margin: 0; color: #17243f; font-family: "DejaVu Sans", sans-serif; font-size: 9pt; line-height: 1.3; }
        .page-footer { position: fixed; right: 0; bottom: -10mm; left: 0; color: #64748b; font-size: 7.5pt; text-align: center; }
        .page-footer .page-number::after { content: counter(page); }
        .letterhead { border-bottom: 2px solid #173f73; margin-bottom: 12px; padding-bottom: 8px; text-align: center; }
        .letterhead .agency { color: #173f73; font-size: 12pt; font-weight: bold; letter-spacing: .2px; }
        .letterhead .government { font-size: 8.5pt; font-weight: bold; letter-spacing: .8px; text-transform: uppercase; }
        h1 { color: #173f73; font-size: 14pt; margin: 0 0 3px; text-align: center; text-transform: uppercase; }
        .subtitle { color: #475569; font-size: 8pt; margin: 0 0 10px; text-align: center; }
        h2 { background: #eef4fb; border-left: 4px solid #d7a829; color: #173f73; font-size: 10pt; margin: 10px 0 5px; padding: 5px 7px; }
        table { border-collapse: collapse; width: 100%; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        .data-table th, .data-table td { border-bottom: 1px solid #d7dee8; padding: 4px 6px; text-align: left; vertical-align: top; }
        .data-table th { color: #475569; font-weight: normal; width: 34%; }
        .profile-grid { width: 100%; }
        .profile-grid td { vertical-align: top; }
        .profile-content { padding-right: 10px; }
        .photo-box { border: 1px solid #94a3b8; height: 120px; overflow: hidden; text-align: center; width: 90px; }
        .photo-box img { height: 120px; object-fit: cover; width: 90px; }
        .photo-placeholder { color: #64748b; font-size: 7.5pt; padding-top: 48px; }
        .status-pill { background: #e7f6ed; border: 1px solid #68a77f; color: #245b39; display: inline-block; font-weight: bold; padding: 4px 10px; }
        .notice { background: #f7f9fc; border: 1px solid #d7dee8; margin-top: 10px; padding: 7px 9px; }
        .signature-table { margin-top: 18px; page-break-inside: avoid; }
        .signature-table td { text-align: center; vertical-align: top; width: 50%; }
        .signature-space { height: 46px; }
        .muted { color: #64748b; }
        .small { font-size: 7.5pt; }
    </style>
</head>
<body>
    <div class="page-footer">Sistem Registrasi UD-UPKP Kabupaten Sorong - Halaman <span class="page-number"></span></div>
    <header class="letterhead">
        <div class="government">Pemerintah Kabupaten Sorong</div>
        <div class="agency">BADAN KEPEGAWAIAN DAN PENGEMBANGAN SUMBER DAYA MANUSIA</div>
    </header>
    @yield('content')
</body>
</html>
