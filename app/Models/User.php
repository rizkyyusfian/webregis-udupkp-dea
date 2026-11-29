<?php

namespace App\Models;

use App\Domain\Accounts\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'nip',
        'username',
        'password',
        'peran',
        'aktif',
        'wajib_ganti_password',
        'password_diubah_pada',
        'versi_privasi_disetujui',
        'privasi_disetujui_pada',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'peran' => UserRole::class,
            'aktif' => 'boolean',
            'wajib_ganti_password' => 'boolean',
            'password_diubah_pada' => 'datetime',
            'privasi_disetujui_pada' => 'datetime',
        ];
    }

    public function participantProfile(): HasOne
    {
        return $this->hasOne(ParticipantProfile::class, 'pengguna_id');
    }

    public function documentUploads(): HasMany
    {
        return $this->hasMany(DocumentUpload::class, 'pemilik_id');
    }

    public function pendaftaran(): HasMany
    {
        return $this->hasMany(Registration::class, 'peserta_id');
    }

    public function inAppNotifications(): HasMany
    {
        return $this->hasMany(InAppNotification::class, 'pengguna_id');
    }
}
