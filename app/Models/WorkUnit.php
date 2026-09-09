<?php

namespace App\Models;

use Database\Factories\WorkUnitFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkUnit extends Model
{
    /** @use HasFactory<WorkUnitFactory> */
    use HasFactory;

    protected $table = 'unit_kerja';

    protected $fillable = ['instansi_id', 'nama', 'aktif', 'dinonaktifkan_pada', 'dinonaktifkan_oleh'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean', 'dinonaktifkan_pada' => 'datetime'];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query
            ->where($this->qualifyColumn('aktif'), true)
            ->whereHas('institution', fn (Builder $institution) => $institution->where('aktif', true));
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class, 'instansi_id');
    }
}
