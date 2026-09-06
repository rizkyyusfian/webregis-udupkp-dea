@extends('layouts.admin')

@section('title', 'Konten Publik | Administrator')

@section('content')
<section class="py-5" aria-labelledby="content-title"><div class="container">
    <a href="{{ route('admin.dashboard') }}" class="text-decoration-none">&larr; Dasbor administrator</a>
    <h1 class="display-6 fw-bold text-primary mt-3" id="content-title">Konten publik</h1>
    <p class="text-secondary">Kelola informasi ringkas pada beranda. Konten lama dinonaktifkan, bukan dihapus.</p>

    @if ($errors->any())<div class="alert alert-danger" role="alert"><strong>Periksa kembali isian:</strong><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

    <div class="card shadow-sm border-0 mb-4"><div class="card-body">
        <h2 class="h5">Tambah konten</h2>
        <form method="post" action="{{ route('admin.content.store') }}" enctype="multipart/form-data" class="row g-3">@csrf
            <div class="col-md-4"><label class="form-label" for="key">Jenis</label><select class="form-select" id="key" name="key" required>@foreach(\App\Models\PublicContent::TYPES as $type)<option value="{{ $type }}">{{ str($type)->replace('_', ' ')->title() }}</option>@endforeach</select></div>
            <div class="col-md-8"><label class="form-label" for="title">Judul</label><input class="form-control" id="title" name="title" maxlength="255" required></div>
            <div class="col-12"><label class="form-label" for="body">Isi</label><textarea class="form-control" id="body" name="body" rows="3" maxlength="5000"></textarea></div>
            <div class="col-md-6"><label class="form-label" for="url">Tautan HTTP/HTTPS (opsional)</label><input class="form-control" id="url" name="url" type="url"></div>
            <div class="col-md-4"><label class="form-label" for="file">Berkas unduhan (maks. 2 MB)</label><input class="form-control" id="file" name="file" type="file" accept=".pdf,.doc,.docx,.xls,.xlsx"></div>
            <div class="col-md-2"><label class="form-label" for="sort_order">Urutan</label><input class="form-control" id="sort_order" name="sort_order" type="number" min="0" max="9999" value="0"></div>
            <div class="col-12"><input type="hidden" name="is_active" value="0"><div class="form-check"><input class="form-check-input" id="is_active" name="is_active" type="checkbox" value="1" checked><label class="form-check-label" for="is_active">Langsung aktif</label></div></div>
            <div class="col-12"><button class="btn btn-primary">Simpan konten</button></div>
        </form>
    </div></div>

    <div class="table-responsive"><table class="table table-striped align-middle"><thead><tr><th>Jenis</th><th>Judul dan isi</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
    @forelse($items as $item)<tr><td>{{ str($item->key)->replace('_', ' ')->title() }}</td><td><strong>{{ $item->title }}</strong><div class="small text-secondary">{{ $item->body }}</div>@if($item->file_name)<span class="badge text-bg-light">{{ $item->file_name }}</span>@endif</td><td>{{ $item->is_active ? 'Aktif' : 'Nonaktif' }}</td><td>
        <details><summary class="btn btn-sm btn-outline-primary">Ubah</summary><form method="post" action="{{ route('admin.content.update', $item) }}" enctype="multipart/form-data" class="mt-3" style="min-width:20rem">@csrf @method('PUT')
            <input type="hidden" name="key" value="{{ $item->key }}"><input type="hidden" name="is_active" value="{{ $item->is_active ? 1 : 0 }}">
            <label class="form-label" for="title-{{ $item->id }}">Judul</label><input class="form-control mb-2" id="title-{{ $item->id }}" name="title" value="{{ $item->title }}" required>
            <label class="form-label" for="body-{{ $item->id }}">Isi</label><textarea class="form-control mb-2" id="body-{{ $item->id }}" name="body">{{ $item->body }}</textarea>
            <label class="form-label" for="url-{{ $item->id }}">Tautan</label><input class="form-control mb-2" id="url-{{ $item->id }}" name="url" type="url" value="{{ $item->url }}">
            <label class="form-label" for="file-{{ $item->id }}">Ganti berkas (opsional)</label><input class="form-control mb-2" id="file-{{ $item->id }}" name="file" type="file">
            <label class="form-label" for="sort-order-{{ $item->id }}">Urutan</label><input id="sort-order-{{ $item->id }}" name="sort_order" type="number" min="0" max="9999" value="{{ $item->sort_order }}" class="form-control mb-2"><button class="btn btn-primary btn-sm">Simpan</button>
        </form></details>
        <form method="post" class="mt-2" action="{{ $item->is_active ? route('admin.content.deactivate', $item) : route('admin.content.activate', $item) }}">@csrf @method('PATCH')<button class="btn btn-sm btn-outline-secondary">{{ $item->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>
    </td></tr>@empty<tr><td colspan="4" class="text-center text-secondary">Belum ada konten.</td></tr>@endforelse
    </tbody></table></div>
</div></section>
@endsection
