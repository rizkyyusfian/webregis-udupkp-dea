<?php

namespace App\Domain\Applications\Services;

use App\Models\ExamCategory;
use App\Models\Registration;
use App\Models\RegistrationPeriod;
use LogicException;

final class ApplicationCodeGenerator
{
    public function next(RegistrationPeriod $period, ExamCategory $category): string
    {
        $prefix = match ($category->kode) {
            'ud-i' => 'UD1',
            'ud-ii' => 'UD2',
            'upkp' => 'UPKP',
            default => throw new LogicException('Kode kategori tidak mendukung pembuatan kode pengajuan.'),
        };
        $sequence = ((int) Registration::query()
            ->where('periode_id', $period->id)
            ->where('kategori_id', $category->id)
            ->max('urutan_kode')) + 1;

        return sprintf('%s-%d-%04d', $prefix, $period->dibuka_pada->year, $sequence);
    }
}
