<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreReferenceDataRequest extends FormRequest
{
    public function getErrorBag(): string
    {
        return match ($this->route()->getActionMethod()) {
            'storeOpd' => 'opd-create',
            'updateOpd' => 'opd-'.$this->route('workUnit')?->getKey(),
            'storeRankGrade' => 'rank-grade-create',
            'updateRankGrade' => 'rank-grade-'.$this->route('rankGrade')?->getKey(),
            'storeEchelon' => 'echelon-create',
            'updateEchelon' => 'echelon-'.$this->route('eselon')?->getKey(),
            'storeEducation' => 'education-create',
            'updateEducation' => 'education-'.$this->route('educationLevel')?->getKey(),
            default => 'reference',
        };
    }

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->errorBag = $this->getErrorBag();
    }

    public function rules(): array
    {
        return match ($this->route()->getActionMethod()) {
            'storeOpd', 'updateOpd' => ['nama' => ['required', 'string', 'max:255']],
            'storeRankGrade', 'updateRankGrade' => [
                'kode' => ['required', 'string', 'max:30'], 'nama' => ['required', 'string', 'max:255'],
                'golongan' => ['required', 'string', 'max:30'], 'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
            ],
            'storeEchelon', 'updateEchelon' => [
                'kode' => ['required', 'string', 'max:30'], 'golongan_minimum' => ['required', 'string', 'max:30'],
                'golongan_maksimum' => ['required', 'string', 'max:30'], 'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
            ],
            'storeEducation', 'updateEducation' => [
                'kode' => ['required', 'string', 'max:30'], 'nama' => ['required', 'string', 'max:255'],
                'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
            ],
            default => [],
        };
    }

    public function messages(): array
    {
        return [
            'kode.required' => 'Kode wajib dipilih.',
            'nama.required' => 'Nama wajib diisi.',
            'golongan.required' => 'Golongan wajib diisi.',
            'golongan_minimum.required' => 'Golongan terendah wajib diisi.',
            'golongan_maksimum.required' => 'Golongan tertinggi wajib diisi.',
        ];
    }
}
