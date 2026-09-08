@props(['target'])

<button
    class="password-toggle"
    type="button"
    data-password-toggle="{{ $target }}"
    aria-controls="{{ $target }}"
    aria-label="Tampilkan kata sandi"
    aria-pressed="false"
>
    <x-icon name="eye" data-password-icon="show" aria-hidden="true" />
    <x-icon name="eye-off" data-password-icon="hide" aria-hidden="true" hidden />
    <span class="visually-hidden" data-password-label>Tampilkan kata sandi</span>
</button>
