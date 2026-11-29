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
        .data-table .proof-photo { width: 26mm; padding: 0 0 0 4mm; border: 0; vertical-align: middle; text-align: right; }
        .proof-photo img { display: block; margin-left: auto; max-width: 21mm; max-height: 28mm; }
        .proof-status { margin-top: 12px; }
        .biodata { color: #171717; font-size: 9.5pt; line-height: 1.4; }
        .biodata .letterhead { border-bottom: 1px solid #404040; margin-bottom: 7mm; padding-bottom: 4mm; }
        .biodata .letterhead h1 { color: #171717; font-size: 14pt; margin: 0; }
        .biodata h2 { background: none; border: 0; border-bottom: 1px solid #9a9a9a; color: #171717; font-size: 10pt; margin: 5mm 0 2mm; padding: 0 0 1.5mm; page-break-after: avoid; }
        .biodata .data-table th, .biodata .data-table td { border-bottom: 1px solid #dedede; padding: 1.5mm 0; }
        .biodata .data-table th { color: #404040; padding-right: 3mm; width: 60mm; }
        .biodata .profile-grid { min-height: 42mm; position: relative; page-break-inside: avoid; }
        .biodata .profile-content { padding: 0; width: 143mm; }
        .biodata .profile-photo { padding: 0; position: absolute; right: 0; top: 1.5mm; width: 30mm; }
        .biodata .photo-box { border: 1px solid #9a9a9a; height: 40mm; width: 30mm; }
        .biodata .photo-box img { display: block; height: 40mm; width: 30mm; }
        .biodata .photo-placeholder { color: #666; padding-top: 16mm; }
    </style>
</head>
<body class="{{ ($is_biodata ?? false) ? 'biodata' : '' }}">
    @unless($is_biodata ?? false)<div class="page-footer">@hasSection('pdf-footer')@yield('pdf-footer')@else Sistem Registrasi UD-UPKP Kabupaten Sorong - Halaman <span class="page-number"></span>@endif</div>@endunless
    <header class="letterhead">
        @if($is_biodata ?? false)
        <h1>{{ $biodata_heading }}</h1>
        @else
        <div class="government">Pemerintah Kabupaten Sorong</div>
        <div class="agency">BADAN KEPEGAWAIAN DAN PENGEMBANGAN SUMBER DAYA MANUSIA</div>
        @endif
    </header>
    @yield('content')
</body>
</html>
