<div class="d-flex align-items-center gap-2">
    <span class="badge {{ $item->aktif ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $item->aktif ? 'Aktif' : 'Nonaktif' }}</span>
    <form method="post" action="{{ route($item->aktif ? $deactivateRoute : $activateRoute, $item) }}" @if ($item->aktif) onsubmit="return confirm('Nonaktifkan referensi ini? Data yang sudah menggunakannya tetap disimpan.')" @endif>
        @csrf @method('PATCH')
        <button class="btn btn-sm {{ $item->aktif ? 'btn-outline-danger' : 'btn-outline-success' }}" type="submit">{{ $item->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button>
    </form>
</div>
