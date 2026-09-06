@extends('layouts.public')

@section('title', 'Dasbor Administrator | Registrasi UD-UPKP')

@section('content')
    <section class="py-5" aria-labelledby="admin-dashboard-title">
        <div class="container py-lg-4">
            <p class="section-kicker mb-2">Administrator BKDD</p>
            <h1 class="display-6 fw-bold text-primary" id="admin-dashboard-title">Dasbor administrator</h1>
            <p class="lead text-secondary">Kelola konfigurasi dasar layanan registrasi UD-UPKP.</p>
            <div class="row g-3 my-4">
                <div class="col-md-6"><a class="card info-card text-decoration-none p-4" href="{{ route('admin.periods.index') }}"><strong class="h5">Periode registrasi</strong><span>Atur jadwal dan periode aktif.</span></a></div>
                <div class="col-md-6"><a class="card info-card text-decoration-none p-4" href="{{ route('admin.references.index') }}"><strong class="h5">Data referensi</strong><span>Atur kategori, jenjang, instansi, dan unit kerja.</span></a></div>
                <div class="col-md-6"><a class="card info-card text-decoration-none p-4" href="{{ route('admin.requirements.index') }}"><strong class="h5">Persyaratan</strong><span>Atur definisi, versi, dan penerapan persyaratan per periode.</span></a></div>
                <div class="col-md-6"><a class="card info-card text-decoration-none p-4" href="{{ route('admin.applications.index') }}"><strong class="h5">Pengajuan peserta</strong><span>Periksa dokumen, minta perbaikan, dan tetapkan hasil registrasi.</span></a></div>
                <div class="col-md-6"><a class="card info-card text-decoration-none p-4" href="{{ route('admin.reports.index') }}"><strong class="h5">Master data dan laporan</strong><span>Filter data, lihat ringkasan, serta ekspor Excel atau PDF.</span></a></div>
                <div class="col-md-6"><a class="card info-card text-decoration-none p-4" href="{{ route('admin.content.index') }}"><strong class="h5">Konten publik</strong><span>Kelola pengumuman, informasi layanan, kontak, dasar hukum, dan unduhan.</span></a></div>
                <div class="col-md-6"><a class="card info-card text-decoration-none p-4" href="{{ route('admin.participants.index') }}"><strong class="h5">Akun peserta</strong><span>Koreksi NIP, reset kata sandi, serta aktifkan atau nonaktifkan akun.</span></a></div>
                <div class="col-md-6"><a class="card info-card text-decoration-none p-4" href="{{ route('admin.audit.index') }}"><strong class="h5">Log aktivitas</strong><span>Lihat jejak tindakan administratif tanpa mengubah riwayat.</span></a></div>
            </div>
            <form method="post" action="{{ route('logout') }}">@csrf<button class="btn btn-outline-primary" type="submit">Keluar</button></form>
        </div>
    </section>
@endsection
