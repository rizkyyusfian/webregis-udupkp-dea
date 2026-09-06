<?php

namespace App\Models;

use App\Domain\Applications\Enums\ApplicationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class StatusHistory extends Model
{
    protected $fillable = ['from_status', 'to_status', 'actor_id', 'reason', 'changed_at'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Riwayat status tidak dapat diubah.'));
        static::deleting(fn () => throw new LogicException('Riwayat status tidak dapat dihapus.'));
    }

    protected function casts(): array
    {
        return [
            'from_status' => ApplicationStatus::class,
            'to_status' => ApplicationStatus::class,
            'changed_at' => 'datetime',
        ];
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
