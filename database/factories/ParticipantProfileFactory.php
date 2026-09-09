<?php

namespace Database\Factories;

use App\Models\Institution;
use App\Models\ParticipantProfile;
use App\Models\User;
use App\Models\WorkUnit;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ParticipantProfile> */
class ParticipantProfileFactory extends Factory
{
    public function definition(): array
    {
        return [
            'pengguna_id' => User::factory()->participant(),
            'nama_lengkap' => fake()->name(),
            'gelar' => 'S.E.',
            'tempat_lahir' => 'Sorong',
            'tanggal_lahir' => '1990-01-01',
            'pendidikan_terakhir' => 'S-1',
            'pangkat' => 'Penata Muda',
            'golongan' => 'III/a',
            'nomor_sk_pangkat' => 'SK-'.fake()->unique()->numerify('####/2020'),
            'tanggal_sk_pangkat' => '2020-12-01',
            'tmt_pangkat' => '2021-01-01',
            'penandatangan_sk_pangkat' => 'Bupati Sorong',
            'jabatan' => 'Analis Kepegawaian',
            'menduduki_jabatan' => true,
            'tmt_jabatan' => '2022-01-01',
            'eselon' => 'IV/a',
            'jenis_asal' => ParticipantProfile::ORIGIN_SORONG,
            'instansi_id' => Institution::factory(),
            'unit_kerja_id' => fn (array $attributes) => WorkUnit::factory()->create([
                'instansi_id' => $attributes['instansi_id'],
            ])->id,
            'nama_instansi_luar' => null,
            'nama_unit_kerja_luar' => null,
            'nomor_whatsapp' => '081234567890',
            'pegawai_baru_mutasi' => false,
        ];
    }

    public function outside(): static
    {
        return $this->state(fn (): array => [
            'jenis_asal' => ParticipantProfile::ORIGIN_OUTSIDE,
            'instansi_id' => null,
            'unit_kerja_id' => null,
            'nama_instansi_luar' => 'Pemerintah Kabupaten Fakfak',
            'nama_unit_kerja_luar' => 'Badan Kepegawaian Daerah',
        ]);
    }
}
