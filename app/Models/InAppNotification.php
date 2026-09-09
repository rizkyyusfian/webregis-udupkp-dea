<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InAppNotification extends Model
{
    protected $table = 'notifikasi_aplikasi';

    protected $fillable = ['pengguna_id', 'pendaftaran_id', 'jenis', 'judul', 'pesan', 'dibaca_pada'];

    protected function casts(): array
    {
        return ['dibaca_pada' => 'datetime'];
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
