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

    protected $table = 'kategori_ujian';

    protected $fillable = ['kode', 'nama', 'urutan', 'aktif', 'dinonaktifkan_pada', 'dinonaktifkan_oleh'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean', 'dinonaktifkan_pada' => 'datetime'];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('aktif', true);
    }
}
