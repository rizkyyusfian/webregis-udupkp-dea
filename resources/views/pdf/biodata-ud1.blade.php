@extends('pdf.layout')

@section('content')
    <h1>Biodata Peserta Ujian Dinas Tingkat I</h1>
    <p class="subtitle">Data berasal dari snapshot pengajuan yang telah dikirim.</p>
    @include('pdf.partials.biodata-common')
    <div class="notice small">Biodata ini digunakan untuk kelengkapan administrasi {{ $category }}.</div>
@endsection
