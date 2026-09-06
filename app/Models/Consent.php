<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class Consent extends Model
{
    protected $fillable = ['user_id', 'registration_id', 'type', 'text_version', 'accepted_at'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Catatan persetujuan tidak dapat diubah.'));
        static::deleting(fn () => throw new LogicException('Catatan persetujuan tidak dapat dihapus.'));
    }

    protected function casts(): array
    {
        return ['accepted_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }
}
