<?php

namespace App\Domain\Applications\Enums;

enum VerificationResult: string
{
    case Compliant = 'compliant';
    case RevisionRequired = 'revision_required';
    case NotApplicable = 'not_applicable';

    public function label(): string
    {
        return match ($this) {
            self::Compliant => 'Sesuai',
            self::RevisionRequired => 'Perlu Perbaikan',
            self::NotApplicable => 'Tidak Berlaku',
        };
    }
}
