<?php

namespace App\Domain\Applications\Enums;

enum RequirementCondition: string
{
    case Always = 'always';
    case NewlyTransferred = 'newly_transferred';
    case HoldsPosition = 'menduduki_jabatan';
    case OutsideInstitution = 'outside_institution';

    public function label(): string
    {
        return match ($this) {
            self::Always => 'Semua peserta',
            self::NewlyTransferred => 'Pegawai yang baru pindah',
            self::HoldsPosition => 'Peserta yang menduduki jabatan',
            self::OutsideInstitution => 'Peserta instansi luar',
        };
    }
}
