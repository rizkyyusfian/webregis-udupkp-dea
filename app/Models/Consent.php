<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class Consent extends Model
{
    protected $table = 'persetujuan';

    protected $fillable = ['pengguna_id', 'pendaftaran_id', 'jenis', 'versi_teks', 'disetujui_pada'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Catatan persetujuan tidak dapat diubah.'));
        static::deleting(fn () => throw new LogicException('Catatan persetujuan tidak dapat dihapus.'));
    }

    protected function casts(): array
    {
        return ['disetujui_pada' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengguna_id');
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class, 'pendaftaran_id');
    }
}
