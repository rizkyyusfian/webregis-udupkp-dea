<?php

namespace App\Http\Requests\Participant;

use App\Domain\Applications\Enums\ApplicationStatus;
use App\Domain\Applications\Services\RevisionScope;
use App\Models\Echelon;
use App\Models\EducationLevel;
use App\Models\RankGrade;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class SubmitRevisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $registration = $this->route('registration');

        return $registration?->participant_id === $this->user()?->id
            && $registration?->status === ApplicationStatus::RevisionRequired;
    }

    protected function prepareForValidation(): void
    {
        $values = [];

        foreach ($this->allowedProfileFields() as $field) {
            if ($this->has($field) && is_string($this->input($field))) {
                $values[$field] = trim($this->input($field));
            }
        }

        if (array_key_exists('whatsapp', $values)) {
            $whatsapp = preg_replace('/^\+/', '', $values['whatsapp']) ?? '';
            $whatsapp = preg_replace('/[\s().-]+/u', '', $whatsapp) ?? '';
            $values['whatsapp'] = preg_match('/^0[1-9]/', $whatsapp) === 1 ? '62'.substr($whatsapp, 1) : $whatsapp;
        }

        $this->merge($values);
    }

    public function rules(): array
    {
        return match ($this->route()->getActionMethod()) {
            'update' => collect($this->allowedProfileFields())->mapWithKeys(fn (string $field): array => [$field => $this->fieldRules($field)])->all(),
            'uploadDocument' => ['document' => ['required', 'file']],
            default => [],
        };
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($this->route()->getActionMethod() !== 'update') {
                return;
            }

            $allowed = $this->allowedProfileFields();
            $submitted = collect(array_keys($this->except(['_token', '_method'])));

            $submitted->diff($allowed)->each(fn (string $field) => $validator->errors()->add($field, 'Bagian ini tidak ditandai untuk diperbaiki.'));

            if ($submitted->intersect($allowed)->isEmpty()) {
                $validator->errors()->add('revision', 'Minimal satu bagian yang ditandai harus diperbarui.');
            }
        }];
    }

    /** @return array<string, mixed> */
    public function revisionData(): array
    {
        $data = collect($this->validated())->only($this->allowedProfileFields())->all();

        if (array_key_exists('last_education', $data)) {
            $education = EducationLevel::active()->where('name', $data['last_education'])->firstOrFail();
            $data['education_level_id'] = $education->id;
            $data['last_education'] = $education->name;
        }
        if (array_key_exists('rank', $data)) {
            $rankGrade = RankGrade::active()->where('name', $data['rank'])->firstOrFail();
            $data['rank_grade_id'] = $rankGrade->id;
            $data['rank'] = $rankGrade->name;
            $data['grade'] = $rankGrade->grade;
        }
        if (array_key_exists('echelon', $data) && filled($data['echelon'])) {
            $echelon = Echelon::active()->where('code', $data['echelon'])->firstOrFail();
            $data['echelon_id'] = $echelon->id;
            $data['echelon'] = $echelon->code;
        }
        if (array_key_exists('holds_position', $data) && ! $this->boolean('holds_position')) {
            $data['position_tmt'] = null;
            $data['echelon'] = null;
            $data['echelon_id'] = null;
        }

        return $data;
    }

    /** @return list<string> */
    private function allowedProfileFields(): array
    {
        $registration = $this->route('registration');

        return $registration ? app(RevisionScope::class)->for($registration)['profile']->keys()->all() : [];
    }

    /** @return list<mixed> */
    private function fieldRules(string $field): array
    {
        return match ($field) {
            'title', 'outside_institution_name', 'outside_work_unit_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'last_education' => ['sometimes', 'required', 'string', Rule::exists('education_levels', 'name')->where('is_active', true)],
            'rank' => ['sometimes', 'required', 'string', Rule::exists('rank_grades', 'name')->where('is_active', true)],
            'grade' => ['sometimes', 'required', 'string', Rule::exists('rank_grades', 'grade')->where('is_active', true)],
            'echelon' => ['sometimes', 'nullable', 'string', Rule::exists('echelons', 'code')->where('is_active', true)],
            'birth_date' => ['sometimes', 'required', 'date', 'before_or_equal:today'],
            'rank_decree_date', 'rank_tmt' => ['sometimes', 'required', 'date'],
            'position_tmt' => ['sometimes', 'nullable', 'date'],
            'holds_position', 'is_newly_transferred' => ['sometimes', 'required', 'boolean'],
            'institution_id' => ['sometimes', 'required', 'integer', Rule::exists('institutions', 'id')->where('is_active', true)],
            'work_unit_id' => ['sometimes', 'required', 'integer', Rule::exists('work_units', 'id')->where('is_active', true)],
            'origin_type' => ['sometimes', 'required', Rule::in(['sorong', 'outside'])],
            'whatsapp' => ['sometimes', 'required', 'string', 'regex:/^[1-9][0-9]{7,14}$/'],
            'full_name' => ['sometimes', 'required', 'string', 'max:255'],
            default => ['sometimes', 'required', 'string', 'max:255'],
        };
    }
}
