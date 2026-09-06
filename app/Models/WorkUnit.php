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

    protected $fillable = ['institution_id', 'name', 'is_active', 'deactivated_at', 'deactivated_by'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'deactivated_at' => 'datetime'];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query
            ->where($this->qualifyColumn('is_active'), true)
            ->whereHas('institution', fn (Builder $institution) => $institution->where('is_active', true));
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }
}
