<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0b2545">
    <title>@yield('title', 'Portal Peserta | Registrasi UD-UPKP')</title>
    <link rel="icon" href="/images/logo-kabupaten-sorong.png" type="image/png">
    @vite('resources/js/app.js')
</head>
<body class="participant-app">
    <a class="skip-link btn btn-primary" href="#main-content">Lewati ke konten utama</a>
    <header class="site-header participant-nav">
        <nav class="navbar navbar-expand-lg navbar-light" aria-label="Navigasi peserta">
            <div class="container">
                <a class="site-brand navbar-brand d-flex align-items-center gap-3" href="{{ route('participant.dashboard') }}">
                    <img class="institutional-logo" src="{{ asset('images/logo-kabupaten-sorong.png') }}" width="688" height="720" alt="Lambang Kabupaten Sorong">
                    <span><strong class="d-block">Registrasi UD-UPKP</strong><span class="site-brand__caption brand-caption">BKDD Kabupaten Sorong</span></span>
                </a>
                <div class="participant-header-actions d-flex align-items-center gap-2">
                    <x-notification-list :notifications="$headerNotifications" :unread-count="$unreadNotificationCount" />
                    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#participantNavigation" aria-controls="participantNavigation" aria-expanded="false" aria-label="Buka navigasi peserta"><span class="navbar-toggler-icon"></span></button>
                </div>
                <div class="collapse navbar-collapse" id="participantNavigation">
                    <ul class="navbar-nav ms-auto gap-lg-3">
                        @foreach (['participant.dashboard' => ['Dasbor', 'participant.dashboard'], 'participant.pendaftaran.create' => ['Registrasi', 'participant.pendaftaran.*,participant.revisions.*,participant.profile.*']] as $route => [$label, $pattern])
                            @php $active = request()->routeIs(...explode(',', $pattern)); @endphp
                            <li class="nav-item"><a @class(['nav-link', 'active' => $active]) @if($active) aria-current="page" @endif href="{{ route($route) }}">{{ $label }}</a></li>
                        @endforeach
                    </ul>
                    <form method="post" action="{{ route('logout') }}" class="ms-lg-4 py-2">@csrf<button class="btn btn-outline-primary btn-sm" type="submit">Keluar</button></form>
                </div>
            </div>
        </nav>
    </header>
    <main id="main-content" tabindex="-1">
        @if(session('status'))<div class="container pt-4"><div class="alert alert-info mb-0" role="status">{{ session('status') }}</div></div>@endif
        @yield('content')
    </main>
    <footer class="participant-footer"><div class="container d-flex flex-wrap justify-content-between gap-2"><span>BKDD Kabupaten Sorong · Portal peserta</span><a href="{{ route('home') }}">Informasi layanan</a></div></footer>
</body>
</html>
