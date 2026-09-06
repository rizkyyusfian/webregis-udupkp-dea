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
        $prefix = match ($category->code) {
            'ud-i' => 'UD1',
            'ud-ii' => 'UD2',
            'upkp' => 'UPKP',
            default => throw new LogicException('Kode kategori tidak mendukung pembuatan kode pengajuan.'),
        };
        $sequence = ((int) Registration::query()
            ->where('period_id', $period->id)
            ->where('category_id', $category->id)
            ->max('code_sequence')) + 1;

        return sprintf('%s-%d-%04d', $prefix, $period->opens_at->year, $sequence);
    }
}
