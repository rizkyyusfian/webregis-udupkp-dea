<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class RegistrationSubmission extends Model
{
    protected $table = 'pengajuan_pendaftaran';

    protected $fillable = [
        'urutan', 'kunci_idempotensi', 'snapshot_profil', 'snapshot_pendaftaran',
        'snapshot_persyaratan', 'versi_pernyataan', 'pernyataan_disetujui_pada',
        'dikirim_pada', 'dikirim_oleh',
    ];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Snapshot submission tidak dapat diubah.'));
        static::deleting(fn () => throw new LogicException('Snapshot submission tidak dapat dihapus.'));
    }

    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
            'snapshot_profil' => 'array',
            'snapshot_pendaftaran' => 'array',
            'snapshot_persyaratan' => 'array',
            'pernyataan_disetujui_pada' => 'datetime',
            'dikirim_pada' => 'datetime',
        ];
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class, 'pendaftaran_id');
    }
}
