@extends('layouts.public')

@section('title', 'Masuk Peserta | Registrasi UD-UPKP')
@section('compact-footer', true)

@section('content')
    <x-auth-shell
        context="Akses peserta"
        title="Masuk ke akun peserta"
        description="Masukkan NIP dan kata sandi Anda."
        aside-title="Lanjutkan pendaftaran UD-UPKP."
        labelledby="login-title"
    >
        @if ($errors->any())
            <div class="alert alert-danger" role="alert" tabindex="-1"><strong>Gagal masuk.</strong> {{ $errors->first('credentials') ?: $errors->first() }}</div>
        @endif

        <form method="post" action="{{ route('participant.login.store') }}">
            @csrf
            <div class="mb-4">
                <label class="form-label" for="nip">NIP</label>
                <input class="form-control form-control-lg @error('nip') is-invalid @enderror" id="nip" name="nip" value="{{ old('nip') }}" inputmode="numeric" autocomplete="username" maxlength="18" pattern="[0-9]{18}" aria-invalid="{{ $errors->has('nip') ? 'true' : 'false' }}" aria-describedby="{{ $errors->has('nip') ? 'participant-nip-error' : 'participant-nip-help' }}" required>
                <div class="form-text" id="participant-nip-help">Masukkan 18 digit NIP tanpa spasi.</div>
                @error('nip')<div class="invalid-feedback" id="participant-nip-error">{{ $message }}</div>@enderror
            </div>
            <div class="mb-2">
                <label class="form-label" for="participant-password">Kata sandi</label>
                <div class="password-field">
                    <input class="form-control form-control-lg @error('password') is-invalid @enderror" id="participant-password" name="password" type="password" autocomplete="current-password" aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}" aria-describedby="{{ $errors->has('password') ? 'participant-password-error' : '' }}" required>
                    <x-password-toggle target="participant-password" />
                    @error('password')<div class="invalid-feedback" id="participant-password-error">{{ $message }}</div>@enderror
                </div>
            </div>
            <button class="btn btn-primary btn-lg w-100 mt-4" type="submit">Masuk ke dasbor peserta</button>
            <div class="auth-recovery-action"><a href="{{ route('password.forgot') }}">Lupa kata sandi?</a></div>
        </form>

        <div class="auth-secondary-action">
            <span>Belum mempunyai akun?</span>
            <a href="{{ route('participant.register') }}">Buat akun peserta</a>
        </div>
    </x-auth-shell>
@endsection
