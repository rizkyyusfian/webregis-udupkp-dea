<?php

namespace App\Models;

use Database\Factories\RequirementFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Requirement extends Model
{
    public const MAX_UPLOAD_KB = 2048;

    protected $table = 'persyaratan';

    /** @use HasFactory<RequirementFactory> */
    use HasFactory;

    protected $fillable = [
        'kode',
        'versi',
        'nama',
        'petunjuk',
        'ekstensi_diizinkan',
        'tipe_mime_diizinkan',
        'ukuran_maksimal_kb',
        'aktif',
        'persyaratan_sebelumnya_id',
        'dinonaktifkan_pada',
        'dinonaktifkan_oleh',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $requirement): void {
            $requirement->kode_aktif = $requirement->aktif ? $requirement->kode : null;
        });
    }

    protected function casts(): array
    {
        return [
            'ekstensi_diizinkan' => 'array',
            'tipe_mime_diizinkan' => 'array',
            'ukuran_maksimal_kb' => 'integer',
            'aktif' => 'boolean',
            'dinonaktifkan_pada' => 'datetime',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('aktif', true);
    }

    public function maxUploadSizeKb(): int
    {
        return min(self::MAX_UPLOAD_KB, max(1, $this->ukuran_maksimal_kb));
    }

    public function uploadExtensions(): array
    {
        return array_values(array_unique([...$this->ekstensi_diizinkan, ...($this->kode === 'pddikti' ? ['pdf'] : [])]));
    }

    public function uploadMimeTypes(): array
    {
        return array_values(array_unique([...$this->tipe_mime_diizinkan, ...($this->kode === 'pddikti' ? ['application/pdf'] : [])]));
    }

    public function periodRequirements(): HasMany
    {
        return $this->hasMany(PeriodRequirement::class, 'persyaratan_id');
    }

    public function supersedes(): BelongsTo
    {
        return $this->belongsTo(self::class, 'persyaratan_sebelumnya_id');
    }
}
