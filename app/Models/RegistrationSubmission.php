<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class RegistrationSubmission extends Model
{
    protected $fillable = [
        'sequence', 'idempotency_key', 'profile_snapshot', 'application_snapshot',
        'requirement_snapshot', 'declaration_version', 'declaration_accepted_at',
        'submitted_at', 'submitted_by',
    ];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Snapshot submission tidak dapat diubah.'));
        static::deleting(fn () => throw new LogicException('Snapshot submission tidak dapat dihapus.'));
    }

    protected function casts(): array
    {
        return [
            'sequence' => 'integer',
            'profile_snapshot' => 'array',
            'application_snapshot' => 'array',
            'requirement_snapshot' => 'array',
            'declaration_accepted_at' => 'datetime',
            'submitted_at' => 'datetime',
        ];
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    public function verificationItems(): HasMany
    {
        return $this->hasMany(VerificationItem::class);
    }
}
