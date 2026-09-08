@extends('layouts.public')

@section('title', 'Lupa Kata Sandi | Registrasi UD-UPKP')

@section('content')
    <section class="account-section py-5" aria-labelledby="forgot-title">
        <div class="container py-lg-5">
            <article class="account-card auth-panel bg-white rounded-3 p-4 p-lg-5 mx-auto">
                <h1 class="h2 fw-bold text-primary" id="forgot-title">Pengaturan ulang kata sandi</h1>
                <div class="status-panel rounded-3 p-4 my-4">
                    <p class="mb-0">Untuk melakukan pengaturan ulang kata sandi, silakan datang langsung ke kantor BKDD Kabupaten Sorong dengan membawa kartu identitas kepegawaian yang sah. Petugas akan melakukan verifikasi identitas sebelum membantu proses pengaturan ulang kata sandi.</p>
                </div>
                <a class="btn btn-outline-primary" href="{{ route('participant.login') }}">Kembali ke login peserta</a>
            </article>
        </div>
    </section>
@endsection
