@props([
    'context',
    'title',
    'description',
    'asideTitle',
    'variant' => 'participant',
])

<section class="account-section" aria-labelledby="{{ $attributes->get('labelledby') }}">
    <div class="container account-section__container">
        <div {{ $attributes->except('labelledby')->class(['auth-shell', 'auth-shell--admin' => $variant === 'admin']) }}>
            <aside class="auth-shell__aside" aria-label="Informasi {{ strtolower($context) }}">
                <a class="auth-brand" href="{{ route('home') }}" aria-label="Registrasi UD-UPKP, kembali ke beranda">
                    <img src="{{ asset('images/logo-kabupaten-sorong.png') }}" width="688" height="720" alt="">
                    <span>
                        <strong>Registrasi UD-UPKP</strong>
                        <small>BKDD Kabupaten Sorong</small>
                    </span>
                </a>

                <div class="auth-shell__intro">
                    <h2>{{ $asideTitle }}</h2>
                </div>

                <a class="auth-home-link" href="{{ route('home') }}">
                    <x-icon name="chevron-left" aria-hidden="true" />
                    Kembali ke halaman utama
                </a>
            </aside>

            <article class="auth-shell__content">
                <header class="auth-heading">
                    <h1 id="{{ $attributes->get('labelledby') }}">{{ $title }}</h1>
                    <p>{{ $description }}</p>
                </header>

                {{ $slot }}
            </article>
        </div>
    </div>
</section>
