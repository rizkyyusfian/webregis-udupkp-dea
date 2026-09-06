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
            'user_id' => User::factory()->participant(),
            'full_name' => fake()->name(),
            'title' => 'S.E.',
            'birth_place' => 'Sorong',
            'birth_date' => '1990-01-01',
            'last_education' => 'S-1',
            'rank' => 'Penata Muda',
            'grade' => 'III/a',
            'rank_decree_number' => 'SK-'.fake()->unique()->numerify('####/2020'),
            'rank_decree_date' => '2020-12-01',
            'rank_tmt' => '2021-01-01',
            'rank_decree_signatory' => 'Bupati Sorong',
            'position' => 'Analis Kepegawaian',
            'holds_position' => true,
            'position_tmt' => '2022-01-01',
            'echelon' => 'IV/a',
            'origin_type' => ParticipantProfile::ORIGIN_SORONG,
            'institution_id' => Institution::factory(),
            'work_unit_id' => fn (array $attributes) => WorkUnit::factory()->create([
                'institution_id' => $attributes['institution_id'],
            ])->id,
            'outside_institution_name' => null,
            'outside_work_unit_name' => null,
            'whatsapp' => '081234567890',
            'is_newly_transferred' => false,
        ];
    }

    public function outside(): static
    {
        return $this->state(fn (): array => [
            'origin_type' => ParticipantProfile::ORIGIN_OUTSIDE,
            'institution_id' => null,
            'work_unit_id' => null,
            'outside_institution_name' => 'Pemerintah Kabupaten Fakfak',
            'outside_work_unit_name' => 'Badan Kepegawaian Daerah',
        ]);
    }
}
