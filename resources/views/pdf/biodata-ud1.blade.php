@extends('pdf.layout')

@section('content')
    @include('pdf.partials.biodata-common')
    <div class="notice small">Biodata ini digunakan untuk kelengkapan administrasi {{ $category }}.</div>
@endsection
