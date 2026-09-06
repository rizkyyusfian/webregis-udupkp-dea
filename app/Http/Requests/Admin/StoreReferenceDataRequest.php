<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreReferenceDataRequest extends FormRequest
{
    public function getErrorBag(): string
    {
        return match ($this->route()->getActionMethod()) {
            'storeCategory' => 'category-create',
            'storeLevel' => 'level-create',
            'storeInstitution' => 'institution-create',
            'updateInstitution' => 'institution-'.$this->route('institution')?->getKey(),
            'storeWorkUnit' => 'work-unit-create',
            'updateWorkUnit' => 'work-unit-'.$this->route('workUnit')?->getKey(),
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
        return [
            'code' => ['sometimes', 'required', 'string', 'max:20'],
            'name' => ['required', 'string', 'max:255'],
            'institution_id' => ['sometimes', 'required', 'integer', 'exists:institutions,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.required' => 'Kode wajib dipilih.',
            'name.required' => 'Nama wajib diisi.',
            'institution_id.required' => 'Instansi wajib dipilih.',
            'institution_id.exists' => 'Instansi yang dipilih tidak tersedia.',
        ];
    }
}
