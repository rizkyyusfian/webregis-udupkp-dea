<?php

namespace App\Models;

use Database\Factories\RequirementFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Requirement extends Model
{
    /** @use HasFactory<RequirementFactory> */
    use HasFactory;

    protected $fillable = [
        'code',
        'version',
        'name',
        'instructions',
        'accepted_extensions',
        'accepted_mime_types',
        'max_size_kb',
        'is_active',
        'supersedes_id',
        'deactivated_at',
        'deactivated_by',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $requirement): void {
            $requirement->active_code = $requirement->is_active ? $requirement->code : null;
        });
    }

    protected function casts(): array
    {
        return [
            'accepted_extensions' => 'array',
            'accepted_mime_types' => 'array',
            'max_size_kb' => 'integer',
            'is_active' => 'boolean',
            'deactivated_at' => 'datetime',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function periodRequirements(): HasMany
    {
        return $this->hasMany(PeriodRequirement::class);
    }

    public function supersedes(): BelongsTo
    {
        return $this->belongsTo(self::class, 'supersedes_id');
    }
}
