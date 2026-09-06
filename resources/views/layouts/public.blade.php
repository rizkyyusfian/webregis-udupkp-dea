<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Layanan registrasi Ujian Dinas dan Ujian Penyesuaian Kenaikan Pangkat BKDD Kabupaten Sorong.">
    <meta name="theme-color" content="#073b70">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" href="/images/logo-kabupaten-sorong.png" type="image/png">
    <title>@yield('title', 'Registrasi UD-UPKP | BKDD Kabupaten Sorong')</title>
    @vite('resources/js/app.js')
</head>
<body>
    <a class="skip-link btn btn-warning fw-semibold" href="#main-content">Lewati ke konten utama</a>

    <div class="institutional-bar" aria-hidden="true"></div>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary sticky-top shadow-sm" aria-label="Navigasi utama">
        <div class="container py-2">
            <a class="navbar-brand d-flex align-items-center gap-3" href="{{ route('home') }}" aria-label="Registrasi UD-UPKP, beranda">
                <img class="institutional-logo" src="{{ asset('images/logo-kabupaten-sorong.png') }}" width="688" height="720" alt="Lambang Kabupaten Sorong">
                <span class="d-flex flex-column lh-sm">
                    <strong>Registrasi UD-UPKP</strong>
                    <small>BKDD Kabupaten Sorong</small>
                </span>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#publicNavigation" aria-controls="publicNavigation" aria-expanded="false" aria-label="Buka navigasi">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="publicNavigation">
                <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-1 pt-3 pt-lg-0">
                    <li class="nav-item"><a class="nav-link" href="{{ route('home') }}#layanan">Layanan</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('home') }}#persyaratan">Persyaratan</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('home') }}#periode">Periode</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('home') }}#dasar-hukum">Dasar Hukum</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('home') }}#kontak">Kontak</a></li>
                    @guest
                        <li class="nav-item ms-lg-2"><a class="btn btn-outline-light" href="{{ route('participant.login') }}">Masuk</a></li>
                        <li class="nav-item"><a class="btn btn-warning fw-semibold" href="{{ route('participant.register') }}">Daftar</a></li>
                    @endguest
                </ul>
            </div>
        </div>
    </nav>

    <main id="main-content" tabindex="-1">
        @if (session('status'))
            <div class="container pt-4">
                <div class="alert alert-info mb-0" role="status">{{ session('status') }}</div>
            </div>
        @endif
        @yield('content')
    </main>

    <footer class="bg-primary text-white mt-auto" id="kontak">
        <div class="container py-5">
            <div class="row g-4 align-items-start">
                <div class="col-lg-7">
                    <p class="eyebrow mb-2">Layanan Pemerintah Kabupaten Sorong</p>
                    <h2 class="h5 mb-3">BKDD Kabupaten Sorong</h2>
                    <p class="mb-0 text-white-50">Sistem Informasi Registrasi Digital Ujian Dinas dan Ujian Penyesuaian Kenaikan Pangkat.</p>
                </div>
                <div class="col-lg-5">
                    <h2 class="h6 text-uppercase">Kontak layanan</h2>
                    @if(isset($content))
                        @foreach(($content['contact'] ?? []) as $item)<p class="mb-2"><strong>{{ $item->title }}</strong><br><span class="text-white-50">{{ $item->body }}</span></p>@endforeach
                        @foreach(($content['address'] ?? []) as $item)<p class="mb-2"><strong>{{ $item->title }}</strong><br><span class="text-white-50">{{ $item->body }}</span></p>@endforeach
                    @endif
                    @if(!isset($content) || (($content['contact'] ?? collect())->isEmpty() && ($content['address'] ?? collect())->isEmpty()))<p class="mb-0 text-white-50">Informasi alamat dan jadwal layanan akan ditampilkan setelah diterbitkan oleh Administrator BKDD.</p>@endif
                </div>
            </div>
            <hr class="border-light opacity-25 my-4">
            <p class="small text-white-50 mb-0">&copy; {{ date('Y') }} BKDD Kabupaten Sorong. Layanan ini berjalan secara mandiri untuk registrasi UD-UPKP.</p>
        </div>
    </footer>
</body>
</html>
