<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\RegistrationPeriodFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RegistrationPeriod extends Model
{
    /** @use HasFactory<RegistrationPeriodFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'opens_at',
        'closes_at',
        'is_active',
        'deactivated_at',
        'deactivated_by',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $period): void {
            $period->active_slot = $period->is_active ? 'registration' : null;
        });
    }

    protected function casts(): array
    {
        return [
            'opens_at' => 'datetime',
            'closes_at' => 'datetime',
            'is_active' => 'boolean',
            'deactivated_at' => 'datetime',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function isOpenAt(CarbonInterface $moment): bool
    {
        return $this->is_active
            && $moment->betweenIncluded($this->opens_at, $this->closes_at);
    }
}
