<?php

namespace App\Http\Requests\Participant;

use Illuminate\Validation\Rule;

final class CheckRegistrationEligibilityRequest extends UpdateProfileRequest
{
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        if ($this->has('pendidikan_sesuai_jabatan')) {
            $this->merge(['pendidikan_sesuai_jabatan' => $this->boolean('pendidikan_sesuai_jabatan')]);
        }
    }

    public function rules(): array
    {
        return [
            ...parent::rules(),
            'periode_id' => ['required', 'integer', Rule::exists('periode_pendaftaran', 'id')->where('aktif', true)],
            'kategori_id' => ['required', 'integer', Rule::exists('kategori_ujian', 'id')->where('aktif', true)],
            'category_data' => ['nullable', 'array', 'max:10'],
            'category_data.paper_title' => ['nullable', 'string', 'max:2000'],
            'pendidikan_sesuai_jabatan' => ['nullable', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            ...parent::attributes(),
            'periode_id' => 'Periode registrasi',
            'kategori_id' => 'Jenis ujian',
            'category_data.paper_title' => 'Judul makalah',
            'pendidikan_sesuai_jabatan' => 'Kesesuaian ijazah dengan jabatan',
        ];
    }
}
