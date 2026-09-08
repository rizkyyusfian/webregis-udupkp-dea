<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Echelon extends Model
{
    protected $fillable = ['code', 'minimum_grade', 'maximum_grade', 'sort_order', 'is_active', 'deactivated_at', 'deactivated_by'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'deactivated_at' => 'datetime'];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
