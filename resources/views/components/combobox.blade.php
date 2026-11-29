@props([
    'name',
    'id',
    'label',
    'options' => [],
    'selected' => '',
    'placeholder' => 'Pilih data',
    'required' => false,
    'error' => null,
])
@php
    $listboxId = $id.'-listbox';
    $selectedOption = collect($options)->first(fn ($option) => (string) $option['value'] === (string) $selected);
@endphp
<div class="combobox" data-combobox>
    <label class="form-label fw-semibold" for="{{ $id }}-search">{{ $label }} @if($required)<span class="text-danger" aria-hidden="true">*</span>@endif</label>
    <input
        class="form-control combobox-search @if($error) is-invalid @endif"
        id="{{ $id }}-search"
        type="search"
        value="{{ $selectedOption['label'] ?? '' }}"
        placeholder="{{ $placeholder }}"
        role="combobox"
        aria-autocomplete="list"
        aria-controls="{{ $listboxId }}"
        aria-expanded="false"
        autocomplete="off"
        data-combobox-input
        @if($required) required @endif
        hidden
    >
    <select class="form-select @if($error) is-invalid @endif" id="{{ $id }}" name="{{ $name }}" data-combobox-select @if($required) required @endif>
        <option value="">{{ $placeholder }}</option>
        @foreach($options as $option)
            <option value="{{ $option['value'] }}" @selected((string) $selected === (string) $option['value']) @foreach(($option['data'] ?? []) as $key => $value) data-{{ $key }}="{{ $value }}" @endforeach>{{ $option['label'] }}</option>
        @endforeach
    </select>
    <div class="combobox-listbox" id="{{ $listboxId }}" role="listbox" data-combobox-listbox hidden></div>
    @if($error)<div class="invalid-feedback d-block">{{ $error }}</div>@endif
</div>
