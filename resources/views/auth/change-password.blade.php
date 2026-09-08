@extends('layouts.public')
@section('title', 'Ubah Kata Sandi | Registrasi UD-UPKP')
@section('content')
<section class="account-section py-5" aria-labelledby="change-password-title"><div class="container"><div class="account-card auth-panel bg-white rounded-3 mx-auto"><div class="card-body p-4 p-lg-5"><h1 class="h2 text-primary" id="change-password-title">Tetapkan kata sandi baru</h1><p class="text-secondary">Akun menggunakan kata sandi sementara. Tetapkan kata sandi pribadi sebelum melanjutkan.</p>
@if($errors->any())<div class="alert alert-danger" role="alert" tabindex="-1"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<form method="post" action="{{ route('password.change.update') }}">@csrf @method('PUT')<div class="mb-3"><label class="form-label" for="new-password">Kata sandi baru</label><input class="form-control" id="new-password" name="password" type="password" autocomplete="new-password" required><div class="form-text">Minimal 12 karakter, dengan huruf besar, huruf kecil, angka, dan simbol.</div></div><div class="mb-4"><label class="form-label" for="new-password-confirmation">Ketik ulang kata sandi baru</label><input class="form-control" id="new-password-confirmation" name="password_confirmation" type="password" autocomplete="new-password" required></div><button class="btn btn-primary w-100">Simpan kata sandi baru</button></form>
<form method="post" action="{{ route('logout') }}" class="mt-3">@csrf<button class="btn btn-outline-secondary w-100">Keluar</button></form></div></div></div></section>
@endsection
