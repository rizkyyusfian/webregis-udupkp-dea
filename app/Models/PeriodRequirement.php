<?php

namespace App\Models;

use App\Domain\Applications\Enums\RequirementCondition;
use Database\Factories\PeriodRequirementFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PeriodRequirement extends Model
{
    public const MAX_UPLOAD_KB = 2048;

    protected $table = 'persyaratan_periode';

    /** @use HasFactory<PeriodRequirementFactory> */
    use HasFactory;

    protected $fillable = [
        'periode_id',
        'kategori_id',
        'jenjang_upkp_id',
        'kode',
        'versi',
        'nama',
        'petunjuk',
        'ekstensi_diizinkan',
        'tipe_mime_diizinkan',
        'ukuran_maksimal_kb',
        'kondisi',
        'wajib',
        'urutan',
        'aktif',
        'dinonaktifkan_pada',
        'dinonaktifkan_oleh',
    ];

    protected function casts(): array
    {
        return [
            'versi' => 'integer',
            'ekstensi_diizinkan' => 'array',
            'tipe_mime_diizinkan' => 'array',
            'ukuran_maksimal_kb' => 'integer',
            'kondisi' => RequirementCondition::class,
            'wajib' => 'boolean',
            'aktif' => 'boolean',
            'dinonaktifkan_pada' => 'datetime',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('aktif', true);
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(RegistrationPeriod::class, 'periode_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ExamCategory::class, 'kategori_id');
    }

    public function upkpLevel(): BelongsTo
    {
        return $this->belongsTo(UpkpLevel::class, 'jenjang_upkp_id');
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

    /** @return array<string, mixed> */
    public function snapshot(?DocumentUpload $document): array
    {
        return [
            'persyaratan_periode_id' => $this->id,
            'kode' => $this->kode,
            'nama' => $this->nama,
            'requirement_version' => $this->versi,
            'wajib' => $this->wajib,
            'kondisi' => $this->kondisi->value,
            'condition_label' => $this->kondisi->label(),
            'ekstensi_diizinkan' => $this->ekstensi_diizinkan,
            'tipe_mime_diizinkan' => $this->tipe_mime_diizinkan,
            'ukuran_maksimal_kb' => $this->ukuran_maksimal_kb,
            'unggahan_dokumen_id' => $document?->id,
            'document_version' => $document?->versi,
            'document_checksum' => $document?->hash_sha256,
        ];
    }
}
