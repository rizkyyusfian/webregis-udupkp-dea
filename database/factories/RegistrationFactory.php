<?php

namespace Database\Factories;

use App\Domain\Applications\Enums\ApplicationStatus;
use App\Models\ExamCategory;
use App\Models\Registration;
use App\Models\RegistrationPeriod;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Registration> */
class RegistrationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'peserta_id' => User::factory()->participant(),
            'periode_id' => RegistrationPeriod::factory(),
            'kategori_id' => ExamCategory::factory(),
            'jenjang_upkp_id' => null,
            'status' => ApplicationStatus::Draft,
            'data_draf' => [],
            'konfirmasi_peringatan_luar' => false,
        ];
    }
}
