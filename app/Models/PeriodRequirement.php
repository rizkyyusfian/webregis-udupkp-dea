<?php

namespace App\Models;

use App\Domain\Applications\Enums\RequirementCondition;
use Database\Factories\PeriodRequirementFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PeriodRequirement extends Model
{
    protected $table = 'persyaratan_periode';

    /** @use HasFactory<PeriodRequirementFactory> */
    use HasFactory;

    protected $fillable = [
        'periode_id',
        'kategori_id',
        'jenjang_upkp_id',
        'persyaratan_id',
        'kondisi',
        'wajib',
        'urutan',
        'aktif',
        'dinonaktifkan_pada',
        'dinonaktifkan_oleh',
    ];

    protected function casts(): array
    {
        return [
            'kondisi' => RequirementCondition::class,
            'wajib' => 'boolean',
            'aktif' => 'boolean',
            'dinonaktifkan_pada' => 'datetime',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('aktif', true);
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(RegistrationPeriod::class, 'periode_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ExamCategory::class, 'kategori_id');
    }

    public function upkpLevel(): BelongsTo
    {
        return $this->belongsTo(UpkpLevel::class, 'jenjang_upkp_id');
    }

    public function requirement(): BelongsTo
    {
        return $this->belongsTo(Requirement::class, 'persyaratan_id');
    }
}
