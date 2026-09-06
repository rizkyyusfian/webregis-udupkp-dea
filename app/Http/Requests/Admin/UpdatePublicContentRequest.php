<?php

namespace App\Http\Requests\Admin;

use App\Models\PublicContent;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePublicContentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }

    public function rules(): array
    {
        return [
            'key' => ['required', Rule::in(PublicContent::TYPES)],
            'title' => ['required', 'string', 'max:255'],
            'body' => ['nullable', 'string', 'max:5000'],
            'url' => ['nullable', 'url:http,https', 'max:2048'],
            'file' => ['nullable', 'file', 'max:2048', 'mimes:pdf,doc,docx,xls,xlsx'],
            'is_active' => ['required', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ];
    }

    public function messages(): array
    {
        return [
            'key.in' => 'Jenis konten tidak didukung.',
            'file.max' => 'Ukuran berkas maksimal 2 MB.',
            'file.mimes' => 'Berkas unduhan harus berupa PDF, Word, atau Excel.',
            'url.url' => 'Tautan harus menggunakan alamat HTTP atau HTTPS yang valid.',
        ];
    }
}
