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
            'updateEchelon' => 'echelon-'.$this->route('echelon')?->getKey(),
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
            'storeOpd', 'updateOpd' => ['name' => ['required', 'string', 'max:255']],
            'storeRankGrade', 'updateRankGrade' => [
                'code' => ['required', 'string', 'max:30'], 'name' => ['required', 'string', 'max:255'],
                'grade' => ['required', 'string', 'max:30'], 'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            ],
            'storeEchelon', 'updateEchelon' => [
                'code' => ['required', 'string', 'max:30'], 'minimum_grade' => ['required', 'string', 'max:30'],
                'maximum_grade' => ['required', 'string', 'max:30'], 'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            ],
            'storeEducation', 'updateEducation' => [
                'code' => ['required', 'string', 'max:30'], 'name' => ['required', 'string', 'max:255'],
                'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            ],
            default => [],
        };
    }

    public function messages(): array
    {
        return [
            'code.required' => 'Kode wajib dipilih.',
            'name.required' => 'Nama wajib diisi.',
            'grade.required' => 'Golongan wajib diisi.',
            'minimum_grade.required' => 'Golongan terendah wajib diisi.',
            'maximum_grade.required' => 'Golongan tertinggi wajib diisi.',
        ];
    }
}
