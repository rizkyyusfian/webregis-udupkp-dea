<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0b2545">
    <title>@yield('title', 'Administrator | Registrasi UD-UPKP')</title>
    <link rel="icon" href="/images/logo-kabupaten-sorong.png" type="image/png">
    @vite('resources/js/app.js')
</head>
<body class="admin-app">
    <a class="skip-link btn btn-primary" href="#main-content">Lewati ke konten utama</a>
    <header class="admin-header"><div class="container-fluid d-flex flex-wrap align-items-center justify-content-between gap-3 py-3">
        <a class="navbar-brand d-flex align-items-center gap-3" href="{{ route('admin.dashboard') }}"><img class="institutional-logo" src="{{ asset('images/logo-kabupaten-sorong.png') }}" width="688" height="720" alt="Lambang Kabupaten Sorong"><span><strong class="d-block">Registrasi UD-UPKP</strong><small class="brand-caption">Administrator BKDD Kabupaten Sorong</small></span></a>
        <form method="post" action="{{ route('logout') }}">@csrf<button class="btn btn-outline-primary">Keluar</button></form>
    </div></header>
    <div class="admin-workspace">
        <nav class="admin-navigation navbar navbar-expand-lg" aria-label="Navigasi administrator">
            <button class="navbar-toggler m-3" type="button" data-bs-toggle="collapse" data-bs-target="#adminNavigation" aria-controls="adminNavigation" aria-expanded="false">Menu administrator</button>
            <div class="collapse navbar-collapse" id="adminNavigation"><ul class="nav flex-column w-100">
                @foreach([
                    'admin.dashboard' => ['Dasbor', 'admin.dashboard'],
                    'admin.applications.index' => ['Pengajuan peserta', 'admin.applications.*'],
                    'admin.reports.index' => ['Laporan', 'admin.reports.*'],
                    'admin.participants.index' => ['Akun peserta', 'admin.participants.*'],
                    'admin.periods.index' => ['Periode registrasi', 'admin.periods.*'],
                    'admin.requirements.index' => ['Persyaratan', 'admin.requirements.*'],
                    'admin.references.index' => ['Data referensi', 'admin.references.*'],
                    'admin.content.index' => ['Konten publik', 'admin.content.*'],
                    'admin.audit.index' => ['Log aktivitas', 'admin.audit.*'],
                ] as $route => [$label, $pattern])
                    @php $active = request()->routeIs($pattern); @endphp
                    <li class="nav-item"><a @class(['nav-link', 'active' => $active]) @if($active) aria-current="page" @endif href="{{ route($route) }}">{{ $label }}</a></li>
                @endforeach
                <li class="nav-item mt-3"><a class="nav-link" href="{{ route('home') }}">Lihat informasi publik</a></li>
            </ul></div>
        </nav>
        <main id="main-content" tabindex="-1">
            @if(session('status'))<div class="container pt-4"><div class="alert alert-info mb-0" role="status">{{ session('status') }}</div></div>@endif
            @yield('content')
        </main>
    </div>
</body>
</html>
