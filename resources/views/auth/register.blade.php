@extends('layouts.public')

@section('title', 'Daftar Akun Peserta | Registrasi UD-UPKP')

@section('content')
    <section class="account-section py-5" aria-labelledby="register-title">
        <div class="container py-lg-4">
            <div class="account-shell row g-0 mx-auto overflow-hidden rounded-4 shadow-lg">
                <aside class="account-aside col-lg-5 p-4 p-lg-5 text-white">
                    <p class="eyebrow">Akun peserta</p>
                    <h1 class="display-6 fw-bold" id="register-title">Mulai registrasi dengan NIP Anda.</h1>
                    <p class="text-white-50 mb-0">Akun digunakan untuk menyimpan draf, mengunggah persyaratan, dan memantau pemeriksaan administrasi.</p>
                </aside>
                <div class="col-lg-7 bg-white p-4 p-lg-5">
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
                            <label class="form-label fw-semibold" for="nip">NIP</label>
                            <input class="form-control form-control-lg @error('nip') is-invalid @enderror" id="nip" name="nip" value="{{ old('nip') }}" inputmode="numeric" autocomplete="username" maxlength="18" aria-invalid="{{ $errors->has('nip') ? 'true' : 'false' }}" aria-describedby="nip-help{{ $errors->has('nip') ? ' nip-error' : '' }}" required>
                            <div class="form-text" id="nip-help">Masukkan tepat 18 digit tanpa spasi atau tanda baca.</div>
                            @error('nip')<div class="invalid-feedback" id="nip-error">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-semibold" for="password">Kata sandi</label>
                            <input class="form-control form-control-lg @error('password') is-invalid @enderror" id="password" name="password" type="password" autocomplete="new-password" aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}" aria-describedby="password-help{{ $errors->has('password') ? ' password-error' : '' }}" required>
                            <div class="form-text" id="password-help">Gunakan 8–72 karakter yang memuat huruf dan angka.</div>
                            @error('password')<div class="invalid-feedback" id="password-error">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-semibold" for="password_confirmation">Ketik ulang password</label>
                            <input class="form-control form-control-lg" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
                        </div>
                        <div class="form-check mb-4">
                            <input class="form-check-input @error('privacy_consent') is-invalid @enderror" id="privacy_consent" name="privacy_consent" type="checkbox" value="1" aria-invalid="{{ $errors->has('privacy_consent') ? 'true' : 'false' }}" aria-describedby="{{ $errors->has('privacy_consent') ? 'privacy-consent-error' : '' }}" @checked(old('privacy_consent')) required>
                            <label class="form-check-label" for="privacy_consent">Saya telah membaca <a href="{{ route('privacy') }}" target="_blank">pemberitahuan privasi</a> dan menyetujui penggunaan data untuk proses registrasi dan verifikasi administrasi UD-UPKP.</label>
                            @error('privacy_consent')<div class="invalid-feedback" id="privacy-consent-error">{{ $message }}</div>@enderror
                        </div>
                        <button class="btn btn-warning btn-lg fw-semibold w-100" type="submit">Buat akun peserta</button>
                    </form>
                    <p class="text-center text-secondary mt-4 mb-0">Sudah mempunyai akun? <a href="{{ route('participant.login') }}">Masuk sebagai peserta</a>.</p>
                </div>
            </div>
        </div>
    </section>
@endsection
