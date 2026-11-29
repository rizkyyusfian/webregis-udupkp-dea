<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentUpload extends Model
{
    protected $table = 'unggahan_dokumen';

    protected $fillable = [
        'persyaratan_periode_id',
        'versi',
        'terbaru',
        'media_penyimpanan',
        'jalur',
        'nama_asli',
        'ekstensi',
        'tipe_mime',
        'ukuran_bita',
        'lebar',
        'tinggi',
        'hash_sha256',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $document): void {
            $document->slot_terbaru = $document->terbaru
                ? $document->pemilik_id.':'.$document->persyaratan_periode_id
                : null;
        });
    }

    protected function casts(): array
    {
        return [
            'versi' => 'integer',
            'terbaru' => 'boolean',
            'ukuran_bita' => 'integer',
            'lebar' => 'integer',
            'tinggi' => 'integer',
        ];
    }

    public function scopeLatest(Builder $query): Builder
    {
        return $query->where('terbaru', true);
    }

    public function canPreview(): bool
    {
        return in_array($this->tipe_mime, ['application/pdf', 'image/jpeg', 'image/png'], true);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pemilik_id');
    }

    public function periodRequirement(): BelongsTo
    {
        return $this->belongsTo(PeriodRequirement::class, 'persyaratan_periode_id');
    }
}
