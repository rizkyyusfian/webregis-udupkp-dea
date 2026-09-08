<?php

namespace App\Http\Requests\Participant;

use App\Models\Echelon;
use App\Models\EducationLevel;
use App\Models\ParticipantProfile;
use App\Models\RankGrade;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $trimmed = [];

        foreach ([
            'full_name', 'title', 'birth_place', 'last_education', 'rank', 'grade',
            'rank_decree_number', 'rank_decree_signatory', 'position', 'echelon',
            'outside_institution_name', 'outside_work_unit_name', 'whatsapp',
        ] as $field) {
            if ($this->has($field)) {
                $trimmed[$field] = trim((string) $this->input($field));
            }
        }

        if ($this->has('whatsapp')) {
            $whatsapp = preg_replace('/^\+/', '', $trimmed['whatsapp'] ?? '') ?? '';
            $whatsapp = preg_replace('/[\s().-]+/u', '', $whatsapp) ?? '';

            if (preg_match('/^0[1-9]/', $whatsapp) === 1) {
                $whatsapp = '62'.substr($whatsapp, 1);
            }

            $trimmed['whatsapp'] = $whatsapp;
        }

        if (! $this->filled('education_level_id') && filled($trimmed['last_education'] ?? null)) {
            $trimmed['education_level_id'] = EducationLevel::active()->where('name', $trimmed['last_education'])->value('id');
        }
        if (! $this->filled('rank_grade_id') && filled($trimmed['rank'] ?? null)) {
            $trimmed['rank_grade_id'] = RankGrade::active()->where('name', $trimmed['rank'])->where('grade', $trimmed['grade'] ?? '')->value('id');
        }
        if ($this->boolean('holds_position') && ! $this->filled('echelon_id') && filled($trimmed['echelon'] ?? null)) {
            $trimmed['echelon_id'] = Echelon::active()->where('code', $trimmed['echelon'])->value('id');
        }

        $this->merge($trimmed);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $isSorong = $this->string('origin_type')->toString() === ParticipantProfile::ORIGIN_SORONG;
        $isOutside = $this->string('origin_type')->toString() === ParticipantProfile::ORIGIN_OUTSIDE;
        $holdsPosition = $this->boolean('holds_position');
        $institutionId = $this->integer('institution_id');

        return [
            'full_name' => ['required', 'string', 'max:255'],
            'title' => ['nullable', 'string', 'max:100'],
            'birth_place' => ['required', 'string', 'max:255'],
            'birth_date' => ['required', 'date', 'before_or_equal:today'],
            'last_education' => ['nullable', 'string', 'max:255'],
            'education_level_id' => ['required', 'integer', Rule::exists('education_levels', 'id')->where('is_active', true)],
            'rank' => ['nullable', 'string', 'max:100'],
            'grade' => ['nullable', 'string', 'max:30'],
            'rank_grade_id' => ['required', 'integer', Rule::exists('rank_grades', 'id')->where('is_active', true)],
            'rank_decree_number' => ['required', 'string', 'max:255'],
            'rank_decree_date' => ['required', 'date'],
            'rank_tmt' => ['required', 'date'],
            'rank_decree_signatory' => ['required', 'string', 'max:255'],
            'position' => ['required', 'string', 'max:255'],
            'holds_position' => ['required', 'boolean'],
            'position_tmt' => [Rule::excludeIf(! $holdsPosition), 'nullable', Rule::requiredIf($holdsPosition), 'date'],
            'echelon' => [Rule::excludeIf(! $holdsPosition), 'nullable', 'string', 'max:50'],
            'echelon_id' => [Rule::excludeIf(! $holdsPosition), 'nullable', Rule::requiredIf($holdsPosition), 'integer', Rule::exists('echelons', 'id')->where('is_active', true)],
            'origin_type' => ['required', Rule::in([
                ParticipantProfile::ORIGIN_SORONG,
                ParticipantProfile::ORIGIN_OUTSIDE,
            ])],
            'institution_id' => [
                Rule::excludeIf(! $isSorong),
                'nullable',
                Rule::requiredIf($isSorong),
                'integer',
                Rule::exists('institutions', 'id')->where(fn (Builder $query) => $query->where('is_active', true)),
            ],
            'work_unit_id' => [
                Rule::excludeIf(! $isSorong),
                'nullable',
                Rule::requiredIf($isSorong),
                'integer',
                Rule::exists('work_units', 'id')->where(fn (Builder $query) => $query
                    ->where('is_active', true)
                    ->where('institution_id', $institutionId)
                    ->whereExists(fn (Builder $institutions) => $institutions
                        ->selectRaw('1')
                        ->from('institutions')
                        ->whereColumn('institutions.id', 'work_units.institution_id')
                        ->where('institutions.is_active', true))),
            ],
            'outside_institution_name' => [Rule::excludeIf(! $isOutside), 'nullable', Rule::requiredIf($isOutside), 'string', 'max:255'],
            'outside_work_unit_name' => [Rule::excludeIf(! $isOutside), 'nullable', Rule::requiredIf($isOutside), 'string', 'max:255'],
            'whatsapp' => ['required', 'string', 'regex:/^[1-9][0-9]{7,14}$/'],
            'is_newly_transferred' => ['required', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'date' => ':attribute harus berupa tanggal yang sah.',
            'birth_date.before_or_equal' => 'Tanggal lahir tidak boleh melewati hari ini.',
            'boolean' => ':attribute harus dipilih.',
            'institution_id.exists' => 'Instansi yang dipilih tidak aktif atau tidak tersedia.',
            'work_unit_id.exists' => 'Unit kerja harus aktif dan berasal dari instansi yang dipilih.',
            'origin_type.in' => 'Asal instansi harus dipilih.',
            'whatsapp.regex' => 'Nomor WhatsApp harus terdiri dari 8 sampai 15 digit dan diawali angka selain nol.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'full_name' => 'Nama lengkap',
            'title' => 'Gelar',
            'birth_place' => 'Tempat lahir',
            'birth_date' => 'Tanggal lahir',
            'last_education' => 'Pendidikan terakhir',
            'education_level_id' => 'Pendidikan terakhir',
            'rank' => 'Pangkat',
            'grade' => 'Golongan',
            'rank_grade_id' => 'Pangkat dan golongan',
            'rank_decree_number' => 'Nomor SK pangkat',
            'rank_decree_date' => 'Tanggal SK pangkat',
            'rank_tmt' => 'TMT pangkat',
            'rank_decree_signatory' => 'Pejabat penandatangan SK pangkat',
            'position' => 'Jabatan',
            'holds_position' => 'Status jabatan',
            'position_tmt' => 'TMT jabatan',
            'echelon' => 'Eselon',
            'echelon_id' => 'Eselon',
            'origin_type' => 'Asal instansi',
            'institution_id' => 'Instansi',
            'work_unit_id' => 'Unit kerja',
            'outside_institution_name' => 'Nama instansi luar',
            'outside_work_unit_name' => 'Nama unit kerja luar',
            'whatsapp' => 'Nomor WhatsApp',
            'is_newly_transferred' => 'Status mutasi',
        ];
    }

    /** @return array<string, mixed> */
    public function normalized(): array
    {
        $data = $this->validated();
        $data['holds_position'] = $this->boolean('holds_position');
        $data['is_newly_transferred'] = $this->boolean('is_newly_transferred');
        $education = EducationLevel::query()->findOrFail($data['education_level_id']);
        $rankGrade = RankGrade::query()->findOrFail($data['rank_grade_id']);
        $data['last_education'] = $education->name;
        $data['rank'] = $rankGrade->name;
        $data['grade'] = $rankGrade->grade;

        foreach (['title', 'position_tmt', 'echelon', 'outside_institution_name', 'outside_work_unit_name'] as $field) {
            $data[$field] = filled($data[$field] ?? null) ? $data[$field] : null;
        }

        if (! $data['holds_position']) {
            $data['position_tmt'] = null;
            $data['echelon'] = null;
            $data['echelon_id'] = null;
        } else {
            $data['echelon'] = Echelon::query()->findOrFail($data['echelon_id'])->code;
        }

        if ($data['origin_type'] === ParticipantProfile::ORIGIN_SORONG) {
            $data['outside_institution_name'] = null;
            $data['outside_work_unit_name'] = null;
        } else {
            $data['institution_id'] = null;
            $data['work_unit_id'] = null;
        }

        return $data;
    }
}
