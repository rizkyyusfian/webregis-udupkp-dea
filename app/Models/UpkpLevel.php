<?php

namespace App\Models;

use Database\Factories\UpkpLevelFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UpkpLevel extends Model
{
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
