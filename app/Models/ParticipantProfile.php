<?php

namespace App\Models;

use App\Support\DisplayName;
use Database\Factories\ParticipantProfileFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ParticipantProfile extends Model
{
    protected $table = 'profil_peserta';

    /** @use HasFactory<ParticipantProfileFactory> */
    use HasFactory;

    public const ORIGIN_SORONG = 'sorong';

    public const ORIGIN_OUTSIDE = 'outside';

    public const PROFILE_FIELDS = [
        'nama_lengkap',
        'gelar',
        'tempat_lahir',
        'tanggal_lahir',
        'pendidikan_terakhir',
        'jenjang_pendidikan_id',
        'pangkat',
        'golongan',
        'pangkat_golongan_id',
        'nomor_sk_pangkat',
        'tanggal_sk_pangkat',
        'tmt_pangkat',
        'penandatangan_sk_pangkat',
        'jabatan',
        'menduduki_jabatan',
        'tmt_jabatan',
        'eselon',
        'eselon_id',
        'jenis_asal',
        'instansi_id',
        'unit_kerja_id',
        'nama_instansi_luar',
        'nama_unit_kerja_luar',
        'nomor_whatsapp',
        'pegawai_baru_mutasi',
    ];

    public const SNAPSHOT_FIELDS = [
        'nama_lengkap',
        'gelar',
        'tempat_lahir',
        'tanggal_lahir',
        'pendidikan_terakhir',
        'pangkat',
        'golongan',
        'nomor_sk_pangkat',
        'tanggal_sk_pangkat',
        'tmt_pangkat',
        'penandatangan_sk_pangkat',
        'jabatan',
        'menduduki_jabatan',
        'tmt_jabatan',
        'eselon',
        'jenis_asal',
        'instansi_id',
        'institution_name',
        'unit_kerja_id',
        'work_unit_name',
        'nama_instansi_luar',
        'nama_unit_kerja_luar',
        'nomor_whatsapp',
        'pegawai_baru_mutasi',
    ];

    protected $fillable = self::PROFILE_FIELDS;

    protected $appends = ['display_name'];

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date:Y-m-d',
            'tanggal_sk_pangkat' => 'date:Y-m-d',
            'tmt_pangkat' => 'date:Y-m-d',
            'tmt_jabatan' => 'date:Y-m-d',
            'menduduki_jabatan' => 'boolean',
            'pegawai_baru_mutasi' => 'boolean',
        ];
    }

    protected function displayName(): Attribute
    {
        return Attribute::get(fn (): string => DisplayName::combine($this->nama_lengkap, $this->gelar));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengguna_id');
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class, 'instansi_id');
    }

    public function workUnit(): BelongsTo
    {
        return $this->belongsTo(WorkUnit::class, 'unit_kerja_id');
    }

    public function educationLevel(): BelongsTo
    {
        return $this->belongsTo(EducationLevel::class, 'jenjang_pendidikan_id');
    }

    public function rankGrade(): BelongsTo
    {
        return $this->belongsTo(RankGrade::class, 'pangkat_golongan_id');
    }

    public function echelonReference(): BelongsTo
    {
        return $this->belongsTo(Echelon::class, 'eselon_id');
    }

    /** @return array<string, mixed> */
    public function snapshot(): array
    {
        $snapshot = ['nip' => $this->user->nip];

        foreach (self::SNAPSHOT_FIELDS as $field) {
            $value = match ($field) {
                'institution_name' => $this->jenis_asal === self::ORIGIN_SORONG
                    ? $this->institution?->nama
                    : $this->nama_instansi_luar,
                'work_unit_name' => $this->jenis_asal === self::ORIGIN_SORONG
                    ? $this->workUnit?->nama
                    : $this->nama_unit_kerja_luar,
                default => $this->getAttribute($field),
            };
            $snapshot[$field] = $value instanceof \DateTimeInterface
                ? $value->format('Y-m-d')
                : $value;
        }

        return $snapshot;
    }

    public function isComplete(): bool
    {
        $required = [
            'nama_lengkap', 'tempat_lahir', 'tanggal_lahir', 'pendidikan_terakhir', 'pangkat', 'golongan',
            'nomor_sk_pangkat', 'tanggal_sk_pangkat', 'tmt_pangkat', 'penandatangan_sk_pangkat',
            'jabatan', 'jenis_asal', 'nomor_whatsapp',
        ];

        if (collect($required)->contains(fn (string $field): bool => blank($this->getAttribute($field)))) {
            return false;
        }

        if ($this->menduduki_jabatan && (blank($this->tmt_jabatan) || blank($this->eselon))) {
            return false;
        }

        if ($this->jenis_asal === self::ORIGIN_SORONG) {
            if (blank($this->instansi_id) || blank($this->unit_kerja_id)) {
                return false;
            }

            return $this->institution()
                ->where('aktif', true)
                ->exists()
                && $this->workUnit()
                    ->active()
                    ->where('instansi_id', $this->instansi_id)
                    ->exists();
        }

        return $this->jenis_asal === self::ORIGIN_OUTSIDE
                && filled($this->nama_instansi_luar)
                && filled($this->nama_unit_kerja_luar);
    }
}
