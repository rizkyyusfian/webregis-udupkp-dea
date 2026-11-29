@extends('layouts.admin')
@section('title', 'Akun Peserta | Administrator')
@section('content')
<section class="admin-page" aria-labelledby="accounts-title">
    <div class="admin-page-heading"><div><h1 id="accounts-title">Data Akun Peserta</h1><p>Cari peserta untuk mengoreksi NIP, mengatur akses, atau membantu pemulihan kata sandi.</p></div></div>
    @if($errors->any())
        <div class="alert alert-danger" role="alert" tabindex="-1">
            <strong>Perubahan akun belum disimpan.</strong>
            <ul class="mb-0">@foreach($errors->messages() as $field => $messages)<li><a href="#{{ $field }}-{{ session('account_error_context._account_id') }}">{{ $messages[0] }}</a></li>@endforeach</ul>
        </div>
    @endif
    <form class="row g-2 mb-4">
        <div class="col-md-8"><label class="form-label" for="q">Cari nama atau NIP</label><input id="q" name="q" type="search" autocomplete="off" value="{{ $search }}" class="form-control" placeholder="Contoh: nama peserta atau 18 digit NIP…"></div>
        <div class="col-md-4 d-flex align-items-end"><button class="btn btn-primary">Cari peserta</button></div>
    </form>
    <div class="table-responsive"><table class="table admin-table align-middle account-table"><thead><tr><th scope="col">Peserta</th><th scope="col">Status</th><th scope="col">Tindakan</th></tr></thead><tbody>
    @forelse($participants as $participant)
        @php
            $failed = $errors->any() && (string) session('account_error_context._account_id') === (string) $participant->id;
        @endphp
        <tr><td><strong>{{ $participant->name ?: 'Profil belum lengkap' }}</strong><br><span class="text-secondary text-nowrap">NIP {{ $participant->nip }}</span></td>
        <td>{{ $participant->aktif ? 'Aktif' : 'Nonaktif' }}@if($participant->wajib_ganti_password)<br><span class="badge text-bg-warning">Wajib ganti kata sandi</span>@endif</td>
        <td><div class="account-actions">
            @foreach(['nip' => 'Koreksi NIP', 'password' => 'Reset kata sandi'] as $action => $label)
                @php $reopen = $failed && session('account_error_context._account_action') === $action; @endphp
                <details @if($reopen) open @endif>
                    <summary class="btn btn-sm btn-outline-primary">{{ $label }}</summary>
                    <form method="post" action="{{ route('admin.participants.'.$action, $participant) }}" class="mt-3 account-edit-form">
                        @csrf @method('PATCH')
                        <p class="small">{{ $label }} untuk <strong>{{ $participant->name ?: $participant->nip }}</strong>.</p>
                        @if($action === 'password')<p class="small text-secondary" id="password-help-{{ $participant->id }}">Minimal 12 karakter, berisi huruf besar, huruf kecil, angka, dan simbol. Peserta wajib menggantinya setelah masuk.</p>@endif
                        @foreach(($action === 'nip' ? ['nip' => 'NIP baru', 'reason' => 'Alasan koreksi'] : ['temporary_password' => 'Kata sandi sementara', 'temporary_password_confirmation' => 'Ketik ulang kata sandi']) as $field => $fieldLabel)
                            @php $invalid = $reopen && $errors->has($field); $id = $field.'-'.$participant->id; @endphp
                            <label class="form-label" for="{{ $id }}">{{ $fieldLabel }}</label>
                            @if($field === 'reason')
                                <textarea id="{{ $id }}" name="{{ $field }}" class="form-control mb-2" maxlength="2000" required @if($invalid) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>{{ $reopen ? old($field) : '' }}</textarea>
                            @else
                                <input id="{{ $id }}" name="{{ $field }}" type="{{ $action === 'password' ? 'password' : 'text' }}" class="form-control mb-2" required
                                    @if($action === 'nip') inputmode="numeric" pattern="[0-9]{18}" maxlength="18" value="{{ $reopen ? old($field) : '' }}"
                                    @else autocomplete="new-password" minlength="12" maxlength="72" @endif
                                    @if($invalid) aria-invalid="true" @endif
                                    aria-describedby="{{ $action === 'password' ? 'password-help-'.$participant->id : '' }} {{ $invalid ? $id.'-error' : '' }}">
                            @endif
                            @if($invalid)<p class="text-danger small" id="{{ $id }}-error">{{ $errors->first($field) }}</p>@endif
                        @endforeach
                        <button class="btn btn-primary mt-2">{{ $action === 'nip' ? 'Simpan koreksi' : 'Tetapkan kata sandi' }}</button>
                    </form>
                </details>
            @endforeach
            <form method="post" action="{{ $participant->aktif ? route('admin.participants.deactivate', $participant) : route('admin.participants.activate', $participant) }}" onsubmit="return confirm('Yakin melanjutkan perubahan status akun ini?')">@csrf @method('PATCH')<button class="btn btn-sm btn-outline-secondary">{{ $participant->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>
        </div></td></tr>
    @empty<tr><td colspan="3">Tidak ada peserta yang cocok. Coba nama atau NIP lain.</td></tr>@endforelse
    </tbody></table></div>
    {{ $participants->links() }}
</section>
@endsection
