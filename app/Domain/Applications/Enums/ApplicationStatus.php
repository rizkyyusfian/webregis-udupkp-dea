<?php

namespace App\Domain\Applications\Enums;

enum ApplicationStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case UnderReview = 'under_review';
    case RevisionRequired = 'revision_required';
    case Resubmitted = 'resubmitted';
    case Verified = 'verified';
    case Ineligible = 'ineligible';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Submitted => 'Diajukan',
            self::UnderReview => 'Sedang Diverifikasi',
            self::RevisionRequired => 'Perlu Perbaikan',
            self::Resubmitted => 'Diajukan Kembali',
            self::Verified => 'Terverifikasi',
            self::Ineligible => 'Tidak Memenuhi Syarat',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function occupiesPeriodSlot(): bool
    {
        return $this !== self::Cancelled;
    }
}
