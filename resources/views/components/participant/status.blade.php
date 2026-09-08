@props(['status'])
@php
    $tone = match ($status->value) {
        'verified' => 'success',
        'revision_required' => 'warning',
        'ineligible' => 'danger',
        'submitted', 'under_review', 'resubmitted' => 'info',
        default => 'secondary',
    };
    $label = $status->value === 'draft' ? 'Belum dikirim' : $status->label();
@endphp
<span class="participant-status participant-status--{{ $tone }}"><span aria-hidden="true"></span>{{ $label }}</span>
