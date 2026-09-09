<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\RegistrationPeriodFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RegistrationPeriod extends Model
{
    protected $table = 'periode_pendaftaran';

    /** @use HasFactory<RegistrationPeriodFactory> */
    use HasFactory;

    protected $fillable = [
        'nama',
        'dibuka_pada',
        'ditutup_pada',
        'aktif',
        'dinonaktifkan_pada',
        'dinonaktifkan_oleh',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $period): void {
            $period->slot_aktif = $period->aktif ? 'registration' : null;
        });
    }

    protected function casts(): array
    {
        return [
            'dibuka_pada' => 'datetime',
            'ditutup_pada' => 'datetime',
            'aktif' => 'boolean',
            'dinonaktifkan_pada' => 'datetime',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('aktif', true);
    }

    public function isOpenAt(CarbonInterface $moment): bool
    {
        return $this->aktif
            && $moment->betweenIncluded($this->dibuka_pada, $this->ditutup_pada);
    }
}
