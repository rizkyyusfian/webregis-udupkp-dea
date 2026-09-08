@extends('layouts.public')

@section('title', 'Masuk Administrator BKDD | Registrasi UD-UPKP')
@section('compact-footer', true)

@section('content')
    <x-auth-shell
        context="Akses administrator"
        title="Masuk sebagai administrator"
        description="Masukkan nama pengguna dan kata sandi Anda."
        aside-title="Ruang kerja administrator BKDD."
        variant="admin"
        labelledby="admin-login-title"
    >
        @if ($errors->any())
            <div class="alert alert-danger" role="alert" tabindex="-1"><strong>Gagal masuk.</strong> {{ $errors->first('credentials') ?: $errors->first() }}</div>
        @endif

        <form method="post" action="{{ route('admin.login.store') }}">
            @csrf
            <div class="mb-4">
                <label class="form-label" for="username">Nama pengguna</label>
                <input class="form-control form-control-lg @error('username') is-invalid @enderror" id="username" name="username" value="{{ old('username') }}" autocomplete="username" autocapitalize="none" spellcheck="false" aria-invalid="{{ $errors->has('username') ? 'true' : 'false' }}" aria-describedby="{{ $errors->has('username') ? 'admin-username-error' : '' }}" required>
                @error('username')<div class="invalid-feedback" id="admin-username-error">{{ $message }}</div>@enderror
            </div>
            <div class="mb-4">
                <label class="form-label" for="admin-password">Kata sandi</label>
                <div class="password-field">
                    <input class="form-control form-control-lg @error('password') is-invalid @enderror" id="admin-password" name="password" type="password" autocomplete="current-password" aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}" aria-describedby="{{ $errors->has('password') ? 'admin-password-error' : '' }}" required>
                    <x-password-toggle target="admin-password" />
                    @error('password')<div class="invalid-feedback" id="admin-password-error">{{ $message }}</div>@enderror
                </div>
            </div>
            <button class="btn btn-primary btn-lg w-100" type="submit">Masuk sebagai administrator</button>
        </form>
    </x-auth-shell>
@endsection
