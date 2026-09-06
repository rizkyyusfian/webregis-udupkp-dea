<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentUpload extends Model
{
    protected $fillable = [
        'period_requirement_id',
        'version',
        'is_latest',
        'disk',
        'path',
        'original_name',
        'extension',
        'mime_type',
        'size_bytes',
        'width',
        'height',
        'checksum_sha256',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $document): void {
            $document->latest_slot = $document->is_latest
                ? $document->owner_id.':'.$document->period_requirement_id
                : null;
        });
    }

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'is_latest' => 'boolean',
            'size_bytes' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
        ];
    }

    public function scopeLatest(Builder $query): Builder
    {
        return $query->where('is_latest', true);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function periodRequirement(): BelongsTo
    {
        return $this->belongsTo(PeriodRequirement::class);
    }
}
