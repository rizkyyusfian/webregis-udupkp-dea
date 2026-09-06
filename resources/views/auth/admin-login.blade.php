@extends('layouts.public')

@section('title', 'Masuk Administrator BKDD | Registrasi UD-UPKP')

@section('content')
    <section class="account-section py-5" aria-labelledby="admin-login-title">
        <div class="container py-lg-4">
            <div class="account-card admin-card bg-white rounded-4 shadow-lg p-4 p-lg-5 mx-auto">
                <span class="admin-seal" aria-hidden="true">BKDD</span>
                <p class="section-kicker mb-2">Akses internal</p>
                <h1 class="h2 fw-bold text-primary" id="admin-login-title">Administrator BKDD</h1>
                <p class="text-secondary mb-4">Halaman ini khusus untuk pengelolaan dan verifikasi administrasi.</p>
                @if ($errors->any())
                    <div class="alert alert-danger" role="alert"><strong>Gagal masuk.</strong> {{ $errors->first('credentials') ?: $errors->first() }}</div>
                @endif
                <form method="post" action="{{ route('admin.login.store') }}">
                    @csrf
                    <div class="mb-4">
                        <label class="form-label fw-semibold" for="username">Nama pengguna</label>
                        <input class="form-control form-control-lg @error('username') is-invalid @enderror" id="username" name="username" value="{{ old('username') }}" autocomplete="username" aria-invalid="{{ $errors->has('username') ? 'true' : 'false' }}" aria-describedby="{{ $errors->has('username') ? 'admin-username-error' : '' }}" required>
                        @error('username')<div class="invalid-feedback" id="admin-username-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-semibold" for="password">Kata sandi</label>
                        <input class="form-control form-control-lg @error('password') is-invalid @enderror" id="password" name="password" type="password" autocomplete="current-password" aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}" aria-describedby="{{ $errors->has('password') ? 'admin-password-error' : '' }}" required>
                        @error('password')<div class="invalid-feedback" id="admin-password-error">{{ $message }}</div>@enderror
                    </div>
                    <button class="btn btn-primary btn-lg w-100" type="submit">Masuk sebagai administrator</button>
                </form>
            </div>
        </div>
    </section>
@endsection
