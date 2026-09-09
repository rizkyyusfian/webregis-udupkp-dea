<?php

namespace App\Models;

use App\Domain\Applications\Enums\ApplicationStatus;
use Database\Factories\RegistrationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Registration extends Model
{
    protected $table = 'pendaftaran';

    /** @use HasFactory<RegistrationFactory> */
    use HasFactory;

    protected $fillable = [
        'periode_id', 'kategori_id', 'jenjang_upkp_id', 'status', 'kode', 'urutan_kode',
        'data_draf', 'konfirmasi_peringatan_luar', 'pendidikan_sesuai_jabatan', 'hasil_kelayakan',
        'kelayakan_diperiksa_pada', 'sidik_kelayakan', 'dikirim_pada',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $registration): void {
            $status = $registration->status instanceof ApplicationStatus
                ? $registration->status
                : ApplicationStatus::from($registration->status);
            $registration->slot_aktif = $status->occupiesPeriodSlot() ? 'occupied' : null;
        });
    }

    protected function casts(): array
    {
        return [
            'status' => ApplicationStatus::class,
            'urutan_kode' => 'integer',
            'data_draf' => 'array',
            'konfirmasi_peringatan_luar' => 'boolean',
            'pendidikan_sesuai_jabatan' => 'boolean',
            'hasil_kelayakan' => 'array',
            'kelayakan_diperiksa_pada' => 'datetime',
            'dikirim_pada' => 'datetime',
        ];
    }

    public function participant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'peserta_id');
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

    public function submissions(): HasMany
    {
        return $this->hasMany(RegistrationSubmission::class, 'pendaftaran_id');
    }

    public function latestSubmission(): HasOne
    {
        return $this->hasOne(RegistrationSubmission::class, 'pendaftaran_id')->latestOfMany('urutan');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(StatusHistory::class, 'pendaftaran_id');
    }

    public function hasCurrentEligibility(string $fingerprint): bool
    {
        return $this->kelayakan_diperiksa_pada !== null
            && (bool) data_get($this->hasil_kelayakan, 'eligible')
            && is_string($this->sidik_kelayakan)
            && hash_equals($this->sidik_kelayakan, $fingerprint);
    }
}
