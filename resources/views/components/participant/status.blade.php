@props(['status'])
@php
    $tone = match ($status->value) {
        'verified' => 'success',
        'revision_required' => 'warning',
        'ineligible' => 'danger',
        'submitted', 'under_review', 'resubmitted' => 'info',
        default => 'secondary',
    };
@endphp
<span class="badge text-bg-{{ $tone }} px-3 py-2">{{ $status->label() }}</span>
