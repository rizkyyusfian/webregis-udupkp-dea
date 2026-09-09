<?php

namespace App\Models;

use Database\Factories\InstitutionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Institution extends Model
{
    /** @use HasFactory<InstitutionFactory> */
    use HasFactory;

    protected $table = 'instansi';

    protected $fillable = ['nama', 'aktif', 'dinonaktifkan_pada', 'dinonaktifkan_oleh'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean', 'dinonaktifkan_pada' => 'datetime'];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('aktif', true);
    }

    public function workUnits(): HasMany
    {
        return $this->hasMany(WorkUnit::class, 'instansi_id');
    }
}
