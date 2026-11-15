<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <x-pwa-meta />
    <meta name="theme-color" content="#0b2545">
    <title>@yield('title', 'Administrator | Registrasi UD-UPKP')</title>
    <link rel="icon" href="/images/logo-kabupaten-sorong.png" type="image/png">
    @vite('resources/js/app.js')
</head>
<body class="admin-app">
    <a class="skip-link btn btn-primary" href="#main-content">Lewati ke konten utama</a>
    <div class="admin-shell" data-admin-shell data-sidebar-state="expanded">
        <aside class="admin-sidebar" id="adminSidebar" data-admin-sidebar aria-label="Navigasi administrator">
            <a class="admin-brand" href="{{ route('home') }}" aria-label="Registrasi UD-UPKP, beranda">
                <img class="institutional-logo" src="{{ asset('images/logo-kabupaten-sorong.png') }}" width="688" height="720" alt="Lambang Kabupaten Sorong">
                <span class="admin-nav-label"><strong>Registrasi UD-UPKP</strong><small>Administrator BKDD</small></span>
            </a>
            <nav class="admin-nav" data-admin-navigation>
                @foreach([
                    ['admin.dashboard', 'admin.dashboard', 'Dashboard', 'home'],
                    ['admin.periods.index', 'admin.periods.*', 'Data Periode', 'calendar'],
                    ['admin.applications.index', 'admin.applications.*', 'Data Pendaftaran Peserta', 'clipboard'],
                    ['admin.reports.index', 'admin.reports.*', 'Laporan', 'report'],
                    ['admin.participants.index', 'admin.participants.*', 'Data Akun Peserta', 'users'],
                    ['admin.references.index', 'admin.references.*', 'Data Referensi', 'database'],
                ] as [$route, $pattern, $label, $icon])
                    @php $active = request()->routeIs($pattern); @endphp
                    <a @class(['admin-nav-link', 'active' => $active]) @if($active) aria-current="page" @endif href="{{ route($route) }}" title="{{ $label }}">
                        <span class="admin-nav-icon" aria-hidden="true">@include('components.icon', ['name' => $icon])</span>
                        <span class="admin-nav-label">{{ $label }}</span>
                    </a>
                @endforeach
            </nav>
            <button class="admin-sidebar-collapse" type="button" data-sidebar-toggle aria-controls="adminSidebar" aria-expanded="true" aria-label="Ciutkan sidebar" title="Ciutkan sidebar">
                <span class="admin-nav-icon" aria-hidden="true">@include('components.icon', ['name' => 'chevron-left'])</span>
            </button>
        </aside>
        <button class="admin-sidebar-backdrop" type="button" data-sidebar-backdrop aria-label="Tutup navigasi" hidden></button>

        <header class="admin-topbar" data-admin-header>
            <div class="admin-topbar-start">
                <button class="btn btn-outline-primary admin-mobile-menu" type="button" data-sidebar-mobile-toggle aria-controls="adminSidebar" aria-expanded="false">
                    @include('components.icon', ['name' => 'menu'])
                    <span>Menu</span>
                </button>
                <div><strong>Administrator</strong><small>BKDD Kabupaten Sorong</small></div>
            </div>
            <div class="admin-topbar-actions">
                <a class="btn btn-outline-primary" href="{{ route('home') }}">@include('components.icon', ['name' => 'home'])<span>Buka halaman utama</span></a>
                <form method="post" action="{{ route('logout') }}">@csrf<button class="btn btn-primary">Keluar</button></form>
            </div>
        </header>

        <main id="main-content" tabindex="-1">
            @if(session('status'))<div class="admin-flash"><div class="alert alert-info mb-0" role="status">{{ session('status') }}</div></div>@endif
            @yield('content')
        </main>
    </div>
</body>
</html>
