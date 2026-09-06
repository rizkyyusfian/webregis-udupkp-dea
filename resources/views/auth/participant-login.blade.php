@extends('layouts.public')

@section('title', 'Masuk Peserta | Registrasi UD-UPKP')

@section('content')
    <section class="account-section py-5" aria-labelledby="login-title">
        <div class="container py-lg-4">
            <div class="account-card bg-white rounded-4 shadow-lg p-4 p-lg-5 mx-auto">
                <p class="section-kicker mb-2">Portal peserta</p>
                <h1 class="h2 fw-bold text-primary" id="login-title">Masuk dengan NIP</h1>
                <p class="text-secondary mb-4">Lanjutkan pengajuan dan pantau hasil pemeriksaan administrasi Anda.</p>
                @if ($errors->any())
                    <div class="alert alert-danger" role="alert"><strong>Gagal masuk.</strong> {{ $errors->first('credentials') ?: $errors->first() }}</div>
                @endif
                <form method="post" action="{{ route('participant.login.store') }}">
                    @csrf
                    <div class="mb-4">
                        <label class="form-label fw-semibold" for="nip">NIP</label>
                        <input class="form-control form-control-lg @error('nip') is-invalid @enderror" id="nip" name="nip" value="{{ old('nip') }}" inputmode="numeric" autocomplete="username" maxlength="18" aria-invalid="{{ $errors->has('nip') ? 'true' : 'false' }}" aria-describedby="{{ $errors->has('nip') ? 'participant-nip-error' : '' }}" required>
                        @error('nip')<div class="invalid-feedback" id="participant-nip-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="password">Kata sandi</label>
                        <input class="form-control form-control-lg @error('password') is-invalid @enderror" id="password" name="password" type="password" autocomplete="current-password" aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}" aria-describedby="{{ $errors->has('password') ? 'participant-password-error' : '' }}" required>
                        @error('password')<div class="invalid-feedback" id="participant-password-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="d-flex justify-content-end mb-4"><a href="{{ route('password.forgot') }}">Lupa kata sandi?</a></div>
                    <button class="btn btn-primary btn-lg w-100" type="submit">Masuk ke dasbor peserta</button>
                </form>
                <div class="account-divider"><span>atau</span></div>
                <a class="btn btn-outline-primary w-100" href="{{ route('participant.register') }}">Buat akun peserta</a>
            </div>
        </div>
    </section>
@endsection
