<?php

namespace App\Models;

use App\Support\DisplayName;
use Database\Factories\ParticipantProfileFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ParticipantProfile extends Model
{
    /** @use HasFactory<ParticipantProfileFactory> */
    use HasFactory;

    public const ORIGIN_SORONG = 'sorong';

    public const ORIGIN_OUTSIDE = 'outside';

    public const PROFILE_FIELDS = [
        'full_name',
        'title',
        'birth_place',
        'birth_date',
        'last_education',
        'education_level_id',
        'rank',
        'grade',
        'rank_grade_id',
        'rank_decree_number',
        'rank_decree_date',
        'rank_tmt',
        'rank_decree_signatory',
        'position',
        'holds_position',
        'position_tmt',
        'echelon',
        'echelon_id',
        'origin_type',
        'institution_id',
        'work_unit_id',
        'outside_institution_name',
        'outside_work_unit_name',
        'whatsapp',
        'is_newly_transferred',
    ];

    public const SNAPSHOT_FIELDS = [
        'full_name',
        'title',
        'birth_place',
        'birth_date',
        'last_education',
        'rank',
        'grade',
        'rank_decree_number',
        'rank_decree_date',
        'rank_tmt',
        'rank_decree_signatory',
        'position',
        'holds_position',
        'position_tmt',
        'echelon',
        'origin_type',
        'institution_id',
        'institution_name',
        'work_unit_id',
        'work_unit_name',
        'outside_institution_name',
        'outside_work_unit_name',
        'whatsapp',
        'is_newly_transferred',
    ];

    protected $fillable = self::PROFILE_FIELDS;

    protected $appends = ['display_name'];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date:Y-m-d',
            'rank_decree_date' => 'date:Y-m-d',
            'rank_tmt' => 'date:Y-m-d',
            'position_tmt' => 'date:Y-m-d',
            'holds_position' => 'boolean',
            'is_newly_transferred' => 'boolean',
        ];
    }

    protected function displayName(): Attribute
    {
        return Attribute::get(fn (): string => DisplayName::combine($this->full_name, $this->title));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function workUnit(): BelongsTo
    {
        return $this->belongsTo(WorkUnit::class);
    }

    public function educationLevel(): BelongsTo
    {
        return $this->belongsTo(EducationLevel::class);
    }

    public function rankGrade(): BelongsTo
    {
        return $this->belongsTo(RankGrade::class);
    }

    public function echelonReference(): BelongsTo
    {
        return $this->belongsTo(Echelon::class, 'echelon_id');
    }

    /** @return array<string, mixed> */
    public function snapshot(): array
    {
        $snapshot = ['nip' => $this->user->nip];

        foreach (self::SNAPSHOT_FIELDS as $field) {
            $value = match ($field) {
                'institution_name' => $this->origin_type === self::ORIGIN_SORONG
                    ? $this->institution?->name
                    : $this->outside_institution_name,
                'work_unit_name' => $this->origin_type === self::ORIGIN_SORONG
                    ? $this->workUnit?->name
                    : $this->outside_work_unit_name,
                default => $this->getAttribute($field),
            };
            $snapshot[$field] = $value instanceof \DateTimeInterface
                ? $value->format('Y-m-d')
                : $value;
        }

        return $snapshot;
    }

    public function isComplete(): bool
    {
        $required = [
            'full_name', 'birth_place', 'birth_date', 'last_education', 'rank', 'grade',
            'rank_decree_number', 'rank_decree_date', 'rank_tmt', 'rank_decree_signatory',
            'position', 'origin_type', 'whatsapp',
        ];

        if (collect($required)->contains(fn (string $field): bool => blank($this->getAttribute($field)))) {
            return false;
        }

        if ($this->holds_position && (blank($this->position_tmt) || blank($this->echelon))) {
            return false;
        }

        if ($this->origin_type === self::ORIGIN_SORONG) {
            if (blank($this->institution_id) || blank($this->work_unit_id)) {
                return false;
            }

            return $this->institution()
                ->where('is_active', true)
                ->exists()
                && $this->workUnit()
                    ->active()
                    ->where('institution_id', $this->institution_id)
                    ->exists();
        }

        return $this->origin_type === self::ORIGIN_OUTSIDE
                && filled($this->outside_institution_name)
                && filled($this->outside_work_unit_name);
    }
}
