<div class="d-flex align-items-center gap-2">
    <span class="badge {{ $item->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $item->is_active ? 'Aktif' : 'Nonaktif' }}</span>
    <form method="post" action="{{ route($item->is_active ? $deactivateRoute : $activateRoute, $item) }}" @if ($item->is_active) onsubmit="return confirm('Nonaktifkan referensi ini? Data yang sudah menggunakannya tetap disimpan.')" @endif>
        @csrf @method('PATCH')
        <button class="btn btn-sm {{ $item->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}" type="submit">{{ $item->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
    </form>
</div>
