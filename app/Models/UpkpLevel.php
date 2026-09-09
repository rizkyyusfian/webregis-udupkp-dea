<?php

namespace App\Models;

use Database\Factories\UpkpLevelFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UpkpLevel extends Model
{
    protected $table = 'jenjang_upkp';

    /** @use HasFactory<UpkpLevelFactory> */
    use HasFactory;

    public const DEFINITIONS = [
        'sltp' => 'SMP/SLTP',
        'slta' => 'SMA/SLTA',
        'd-i' => 'D-I',
        'd-ii' => 'D-II',
        'd-iii' => 'D-III',
        'd-iv' => 'D-IV',
        's-1' => 'S-1',
        's-2' => 'S-2',
        's-3' => 'S-3',
    ];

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
