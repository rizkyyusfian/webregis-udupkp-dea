@extends('layouts.public')

@section('title', 'Daftar Akun Peserta | Registrasi UD-UPKP')
@section('compact-footer', true)

@section('content')
    <x-auth-shell
        context="Pendaftaran peserta"
        title="Buat akun peserta"
        description="Gunakan NIP untuk memulai pendaftaran."
        aside-title="Mulai registrasi UD-UPKP."
        labelledby="register-title"
    >
        @if ($errors->any())
            <div class="alert alert-danger" role="alert" tabindex="-1">
                <strong>Periksa kembali data berikut:</strong>
                <ul class="mb-0 mt-2">
                    @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
        @endif

        <form method="post" action="{{ route('participant.register.store') }}" novalidate>
            @csrf
            <div class="mb-4">
                <label class="form-label" for="nip">NIP</label>
                <input class="form-control form-control-lg @error('nip') is-invalid @enderror" id="nip" name="nip" value="{{ old('nip') }}" inputmode="numeric" autocomplete="username" maxlength="18" pattern="[0-9]{18}" aria-invalid="{{ $errors->has('nip') ? 'true' : 'false' }}" aria-describedby="nip-help{{ $errors->has('nip') ? ' nip-error' : '' }}" required>
                <div class="form-text" id="nip-help">Masukkan tepat 18 digit tanpa spasi atau tanda baca.</div>
                @error('nip')<div class="invalid-feedback" id="nip-error">{{ $message }}</div>@enderror
            </div>
            <div class="mb-4">
                <label class="form-label" for="registration-password">Kata sandi</label>
                <div class="password-field">
                    <input class="form-control form-control-lg @error('password') is-invalid @enderror" id="registration-password" name="password" type="password" autocomplete="new-password" minlength="8" maxlength="72" aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}" aria-describedby="password-help{{ $errors->has('password') ? ' password-error' : '' }}" required>
                    <x-password-toggle target="registration-password" />
                    @error('password')<div class="invalid-feedback" id="password-error">{{ $message }}</div>@enderror
                </div>
                <div class="form-text" id="password-help">Gunakan 8–72 karakter yang memuat huruf dan angka.</div>
            </div>
            <div class="mb-4">
                <label class="form-label" for="password_confirmation">Konfirmasi kata sandi</label>
                <div class="password-field">
                    <input class="form-control form-control-lg" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" maxlength="72" required>
                    <x-password-toggle target="password_confirmation" />
                </div>
            </div>
            <div class="auth-consent form-check mb-4">
                <input class="form-check-input @error('privacy_consent') is-invalid @enderror" id="privacy_consent" name="privacy_consent" type="checkbox" value="1" aria-invalid="{{ $errors->has('privacy_consent') ? 'true' : 'false' }}" aria-describedby="{{ $errors->has('privacy_consent') ? 'privacy-consent-error' : '' }}" @checked(old('privacy_consent')) required>
                <label class="form-check-label" for="privacy_consent">Saya telah membaca <a href="{{ route('privacy') }}" target="_blank" rel="noopener noreferrer">pemberitahuan privasi</a> dan menyetujui penggunaan data untuk registrasi dan verifikasi administrasi UD-UPKP.</label>
                @error('privacy_consent')<div class="invalid-feedback" id="privacy-consent-error">{{ $message }}</div>@enderror
            </div>
            <button class="btn btn-primary btn-lg w-100" type="submit">Buat akun peserta</button>
        </form>

        <div class="auth-secondary-action">
            <span>Sudah mempunyai akun?</span>
            <a href="{{ route('participant.login') }}">Masuk sebagai peserta</a>
        </div>
    </x-auth-shell>
@endsection
