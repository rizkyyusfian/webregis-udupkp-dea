<?php

namespace App\Models;

use App\Domain\Applications\Enums\ApplicationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class StatusHistory extends Model
{
    protected $table = 'riwayat_status';

    protected $fillable = ['status_asal', 'status_tujuan', 'pelaku_id', 'alasan', 'diubah_pada'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Riwayat status tidak dapat diubah.'));
        static::deleting(fn () => throw new LogicException('Riwayat status tidak dapat dihapus.'));
    }

    protected function casts(): array
    {
        return [
            'status_asal' => ApplicationStatus::class,
            'status_tujuan' => ApplicationStatus::class,
            'diubah_pada' => 'datetime',
        ];
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class, 'pendaftaran_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pelaku_id');
    }
}
