<?php

namespace App\Models;

use App\Domain\Applications\Enums\RequirementCondition;
use Database\Factories\PeriodRequirementFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PeriodRequirement extends Model
{
    /** @use HasFactory<PeriodRequirementFactory> */
    use HasFactory;

    protected $fillable = [
        'period_id',
        'category_id',
        'upkp_level_id',
        'requirement_id',
        'condition',
        'is_required',
        'sort_order',
        'is_active',
        'deactivated_at',
        'deactivated_by',
    ];

    protected function casts(): array
    {
        return [
            'condition' => RequirementCondition::class,
            'is_required' => 'boolean',
            'is_active' => 'boolean',
            'deactivated_at' => 'datetime',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(RegistrationPeriod::class, 'period_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ExamCategory::class, 'category_id');
    }

    public function upkpLevel(): BelongsTo
    {
        return $this->belongsTo(UpkpLevel::class, 'upkp_level_id');
    }

    public function requirement(): BelongsTo
    {
        return $this->belongsTo(Requirement::class);
    }
}
