<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <x-pwa-meta />
    <meta name="description" content="Layanan registrasi Ujian Dinas dan Ujian Penyesuaian Kenaikan Pangkat BKDD Kabupaten Sorong.">
    <meta name="theme-color" content="#073b70">
    <link rel="icon" href="/images/logo-kabupaten-sorong.png" type="image/png">
    <title>@yield('title', 'Registrasi UD-UPKP | BKDD Kabupaten Sorong')</title>
    @vite('resources/js/app.js')
</head>
<body>
    <a class="skip-link btn btn-warning fw-semibold" href="#main-content">Lewati ke konten utama</a>

    <div class="institutional-bar" aria-hidden="true"></div>
    <nav class="site-header navbar navbar-expand-xl navbar-light sticky-top" aria-label="Navigasi utama">
        <div class="container py-2">
            <a class="site-brand navbar-brand d-flex align-items-center gap-3" href="{{ route('home') }}" aria-label="Registrasi UD-UPKP, beranda">
                <img class="institutional-logo" src="{{ asset('images/logo-kabupaten-sorong.png') }}" width="688" height="720" alt="Lambang Kabupaten Sorong">
                <span class="d-flex flex-column lh-sm">
                    <strong>Registrasi UD-UPKP</strong>
                    <small class="site-brand__caption">BKDD Kabupaten Sorong</small>
                </span>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#publicNavigation" aria-controls="publicNavigation" aria-expanded="false" aria-label="Buka navigasi">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="publicNavigation">
                <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-1 pt-3 pt-lg-0">
                    <li class="nav-item"><a class="nav-link" href="{{ route('home') }}">Beranda</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('home') }}#informasi">Informasi</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('home') }}#persyaratan">Persyaratan</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('home') }}#unduh-dokumen">Unduhan</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('home') }}#dasar-hukum">Dasar Hukum</a></li>
                    @if(($offlinePublic ?? false) || auth()->guest())
                        <li class="nav-item ms-lg-2"><a class="btn btn-outline-primary" href="{{ route('participant.login') }}">Masuk</a></li>
                        <li class="nav-item"><a class="btn btn-warning fw-semibold" href="{{ route('participant.register') }}">Daftar</a></li>
                    @else
                        @if(auth()->user()->peran === \App\Domain\Accounts\Enums\UserRole::Participant)
                            <li class="nav-item ms-lg-2"><a class="btn btn-primary" href="{{ route('participant.dashboard') }}">Dashboard</a></li>
                        @endif
                    @endif
                </ul>
            </div>
        </div>
    </nav>

    <main id="main-content" tabindex="-1">
        @if (!($offlinePublic ?? false) && session('status'))
            <div class="container pt-4">
                <div class="alert alert-info mb-0" role="status">{{ session('status') }}</div>
            </div>
        @endif
        @if($offlinePublic ?? false)
            <div class="container pt-4">
                <div class="alert alert-warning" role="status">
                    <strong>Anda sedang melihat salinan offline.</strong> Informasi mungkin belum diperbarui.
                    Login, registrasi, unduhan, dan tautan eksternal memerlukan internet.
                    <a href="{{ request()->is('pwa/privasi') ? route('privacy') : route('home') }}" class="alert-link">Coba muat ulang</a>
                </div>
            </div>
        @endif
        @yield('content')
    </main>

    @hasSection('compact-footer')
        <footer class="auth-footer">
            <div class="container d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2 py-4">
                <p class="mb-0">&copy; {{ date('Y') }} BKDD Kabupaten Sorong</p>
                <a href="{{ route('privacy') }}">Informasi privasi</a>
            </div>
        </footer>
    @else
    <footer class="site-footer bg-primary text-white mt-auto" id="kontak">
        <div class="container py-5 py-lg-6">
            <div class="footer-grid">
                <section aria-labelledby="footer-identity-title">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <img class="footer-logo" src="{{ asset('images/logo-kabupaten-sorong.png') }}" width="688" height="720" alt="Lambang Kabupaten Sorong">
                        <div><h2 class="h5 mb-1" id="footer-identity-title">Registrasi UD-UPKP</h2><p class="footer-context mb-0">BKDD Kabupaten Sorong</p></div>
                    </div>
                    <p class="footer-copy mb-0">Layanan registrasi digital Ujian Dinas dan Ujian Penyesuaian Kenaikan Pangkat bagi ASN Kabupaten Sorong.</p>
                </section>
                <nav aria-labelledby="footer-menu-title">
                    <h2 class="h6 text-uppercase mb-3" id="footer-menu-title">Menu</h2>
                    <ul class="footer-menu list-unstyled mb-0">
                        <li><a class="footer-link" href="{{ route('home') }}">Beranda</a></li>
                        <li><a class="footer-link" href="{{ route('home') }}#informasi">Informasi</a></li>
                        <li><a class="footer-link" href="{{ route('home') }}#persyaratan">Persyaratan</a></li>
                        <li><a class="footer-link" href="{{ route('home') }}#unduh-dokumen">Unduhan</a></li>
                        <li><a class="footer-link" href="{{ route('home') }}#dasar-hukum">Dasar Hukum</a></li>
                        <li><a class="footer-link" href="{{ route('privacy') }}">Informasi Privasi</a></li>
                    </ul>
                </nav>
                <section aria-labelledby="footer-information-title">
                    <h2 class="h6 text-uppercase mb-3" id="footer-information-title">Informasi</h2>
                    <address class="footer-contact mb-4">
                        <strong class="d-block text-white mb-3">Badan Kepegawaian, Pendidikan dan Pelatihan Daerah Kabupaten Sorong</strong>
                        <ul class="list-unstyled vstack gap-2 mb-0">
                            <li><a class="footer-link" href="mailto:bkdsorongkab@yahoo.com">bkdsorongkab@yahoo.com</a><br><a class="footer-link" href="mailto:bkppdkabupatensorong@gmail.com">bkppdkabupatensorong@gmail.com</a></li>
                            <li><a class="footer-link" href="tel:+6282227094945">+62 822-2709-4945</a></li>
                            <li>Kantor Bupati Jl. Klamono Aimas II Km. 24 Sorong</li>
                        </ul>
                    </address>
                    @unless($offlinePublic ?? false)
                    <div class="footer-map">
                        <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d5308.575427568114!2d131.36373197496525!3d-0.9897689990006812!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2d5bfbd0b25471f1%3A0x31236e2d812f2e6d!2sBKD%20Kabupaten%20Sorong!5e1!3m2!1sen!2sid!4v1788790061107!5m2!1sen!2sid" title="Lokasi BKDD Kabupaten Sorong" width="600" height="450" style="border:0" allowfullscreen loading="lazy" referrerpolicy="strict-origin-when-cross-origin"></iframe>
                    </div>
                    @endunless
                </section>
            </div>
            <hr class="border-light opacity-25 my-4">
            <p class="small footer-copy text-center mb-0">&copy; {{ date('Y') }} BKDD Kabupaten Sorong.</p>
        </div>
    </footer>
    @endif
</body>
</html>
