<?php

namespace App\Models;

use Database\Factories\ExamCategoryFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExamCategory extends Model
{
    /** @use HasFactory<ExamCategoryFactory> */
    use HasFactory;

    public const DEFINITIONS = [
        'ud-i' => 'Ujian Dinas Tingkat I',
        'ud-ii' => 'Ujian Dinas Tingkat II',
        'upkp' => 'Ujian Penyesuaian Kenaikan Pangkat',
    ];

    protected $fillable = ['code', 'name', 'sort_order', 'is_active', 'deactivated_at', 'deactivated_by'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'deactivated_at' => 'datetime'];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
