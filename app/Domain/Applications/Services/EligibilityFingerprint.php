<?php

namespace App\Domain\Applications\Services;

use App\Models\ParticipantProfile;
use App\Models\Registration;

final class EligibilityFingerprint
{
    public function for(ParticipantProfile $profile, Registration $registration): string
    {
        return hash('sha256', json_encode([
            'kategori_id' => $registration->kategori_id,
            'jenjang_pendidikan_id' => $profile->jenjang_pendidikan_id,
            'pangkat_golongan_id' => $profile->pangkat_golongan_id,
            'tmt_pangkat' => $profile->tmt_pangkat?->format('Y-m-d'),
            'jabatan' => $profile->jabatan,
            'menduduki_jabatan' => $profile->menduduki_jabatan,
            'eselon_id' => $profile->eselon_id,
            'jenis_asal' => $profile->jenis_asal,
            'pegawai_baru_mutasi' => $profile->pegawai_baru_mutasi,
            'paper_title' => trim((string) data_get($registration->data_draf, 'paper_title')),
            'pendidikan_sesuai_jabatan' => $registration->pendidikan_sesuai_jabatan,
        ], JSON_THROW_ON_ERROR));
    }
}
