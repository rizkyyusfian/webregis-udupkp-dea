<?php

namespace App\Http\Requests\Participant;

use Illuminate\Validation\Rule;

final class CheckRegistrationEligibilityRequest extends UpdateProfileRequest
{
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        if ($this->has('degree_matches_position')) {
            $this->merge(['degree_matches_position' => $this->boolean('degree_matches_position')]);
        }
    }

    public function rules(): array
    {
        return [
            ...parent::rules(),
            'period_id' => ['required', 'integer', Rule::exists('registration_periods', 'id')->where('is_active', true)],
            'category_id' => ['required', 'integer', Rule::exists('exam_categories', 'id')->where('is_active', true)],
            'category_data' => ['nullable', 'array', 'max:10'],
            'category_data.paper_title' => ['nullable', 'string', 'max:2000'],
            'degree_matches_position' => ['nullable', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            ...parent::attributes(),
            'period_id' => 'Periode registrasi',
            'category_id' => 'Jenis ujian',
            'category_data.paper_title' => 'Judul makalah',
            'degree_matches_position' => 'Kesesuaian ijazah dengan jabatan',
        ];
    }
}
