<?php

namespace App\Models;

use App\Domain\Applications\Enums\ApplicationStatus;
use Database\Factories\RegistrationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Registration extends Model
{
    /** @use HasFactory<RegistrationFactory> */
    use HasFactory;

    protected $fillable = [
        'period_id', 'category_id', 'upkp_level_id', 'status', 'code', 'code_sequence',
        'draft_data', 'outside_warning_confirmed', 'degree_matches_position', 'eligibility_result',
        'eligibility_checked_at', 'eligibility_fingerprint', 'submitted_at',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $registration): void {
            $status = $registration->status instanceof ApplicationStatus
                ? $registration->status
                : ApplicationStatus::from($registration->status);
            $registration->active_slot = $status->occupiesPeriodSlot() ? 'occupied' : null;
        });
    }

    protected function casts(): array
    {
        return [
            'status' => ApplicationStatus::class,
            'code_sequence' => 'integer',
            'draft_data' => 'array',
            'outside_warning_confirmed' => 'boolean',
            'degree_matches_position' => 'boolean',
            'eligibility_result' => 'array',
            'eligibility_checked_at' => 'datetime',
            'submitted_at' => 'datetime',
        ];
    }

    public function participant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'participant_id');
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

    public function submissions(): HasMany
    {
        return $this->hasMany(RegistrationSubmission::class);
    }

    public function latestSubmission(): HasOne
    {
        return $this->hasOne(RegistrationSubmission::class)->latestOfMany('sequence');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(StatusHistory::class);
    }

    public function hasCurrentEligibility(string $fingerprint): bool
    {
        return $this->eligibility_checked_at !== null
            && (bool) data_get($this->eligibility_result, 'eligible')
            && is_string($this->eligibility_fingerprint)
            && hash_equals($this->eligibility_fingerprint, $fingerprint);
    }
}
