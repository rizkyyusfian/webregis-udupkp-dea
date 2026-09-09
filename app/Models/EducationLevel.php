<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class EducationLevel extends Model
{
    protected $table = 'jenjang_pendidikan';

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
