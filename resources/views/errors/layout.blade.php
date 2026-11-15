@extends('layouts.public')

@section('title', $statusCode.' — '.$heading.' | Registrasi UD-UPKP')
@section('compact-footer', 'true')

@section('content')
    @php
        $dashboardRoute = match (auth()->user()?->peran) {
            \App\Domain\Accounts\Enums\UserRole::Admin => 'admin.dashboard',
            \App\Domain\Accounts\Enums\UserRole::Participant => 'participant.dashboard',
            default => null,
        };
    @endphp
    <section class="error-page" aria-labelledby="error-title">
        <div class="container">
            <div class="error-page-content">
                <p class="error-page-code"><span class="visually-hidden">Kode error </span>{{ $statusCode }}</p>
                <h1 id="error-title">{{ $heading }}</h1>
                <p class="error-page-description">{{ $description }}</p>
                <div class="error-page-actions">
                    @if($dashboardRoute)
                        <a class="btn btn-primary" href="{{ route($dashboardRoute) }}">Kembali ke dasbor</a>
                        <a class="btn btn-outline-primary" href="{{ route('home') }}">Ke beranda</a>
                    @elseif($statusCode === 403)
                        <a class="btn btn-primary" href="{{ route('participant.login') }}">Masuk ke akun</a>
                        <a class="btn btn-outline-primary" href="{{ route('home') }}">Ke beranda</a>
                    @else
                        <a class="btn btn-primary" href="{{ route('home') }}">Kembali ke beranda</a>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endsection
