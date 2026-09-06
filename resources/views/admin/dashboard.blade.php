@extends('layouts.admin')
@section('title', 'Dasbor Administrator | Registrasi UD-UPKP')
@section('content')
<section class="py-5"><div class="container">
    <h1 class="display-6 fw-bold text-primary">Dasbor administrator</h1>
    <p class="text-secondary mb-4">Periksa pengajuan peserta dan kelola layanan registrasi.</p>
    <a class="btn btn-primary mb-5" href="{{ route('admin.applications.index') }}">Periksa pengajuan peserta</a>
    <div class="row g-4">
        <section class="col-lg-5" aria-labelledby="daily-tasks"><h2 class="h4" id="daily-tasks">Pelayanan peserta</h2><ul class="admin-task-list">
            <li><a href="{{ route('admin.reports.index') }}"><strong>Laporan</strong><span>Filter pengajuan dan unduh laporan Excel atau PDF.</span></a></li>
            <li><a href="{{ route('admin.participants.index') }}"><strong>Akun peserta</strong><span>Bantu koreksi NIP dan pemulihan akses.</span></a></li>
            <li><a href="{{ route('admin.audit.index') }}"><strong>Log aktivitas</strong><span>Telusuri riwayat tindakan administrator.</span></a></li>
        </ul></section>
        <section class="col-lg-6 offset-lg-1" aria-labelledby="service-settings"><h2 class="h4" id="service-settings">Pengaturan layanan</h2><ul class="admin-task-list">
            <li><a href="{{ route('admin.periods.index') }}"><strong>Periode registrasi</strong><span>Atur jadwal pembukaan dan penutupan.</span></a></li>
            <li><a href="{{ route('admin.requirements.index') }}"><strong>Persyaratan</strong><span>Atur dokumen dan ketentuan setiap periode.</span></a></li>
            <li><a href="{{ route('admin.references.index') }}"><strong>Data referensi</strong><span>Kelola kategori, jenjang, instansi, dan unit kerja.</span></a></li>
            <li><a href="{{ route('admin.content.index') }}"><strong>Konten publik</strong><span>Perbarui pengumuman, kontak, dan informasi layanan.</span></a></li>
        </ul></section>
    </div>
</div></section>
@endsection
