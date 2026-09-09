<?php

namespace App\Http\Requests\Admin;

use App\Domain\Applications\Enums\ApplicationStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ApplicationReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'periode_id' => ['nullable', 'integer', 'exists:periode_pendaftaran,id'],
            'kategori_id' => ['nullable', 'integer', 'exists:kategori_ujian,id'],
            'jenjang_upkp_id' => ['nullable', 'integer', 'exists:jenjang_upkp,id'],
            'status' => ['nullable', Rule::enum(ApplicationStatus::class)],
            'institution' => ['nullable', 'string', 'max:255'],
            'submitted_from' => ['nullable', 'date'],
            'submitted_to' => ['nullable', 'date', 'after_or_equal:submitted_from'],
        ];
    }

    public function messages(): array
    {
        return ['submitted_to.after_or_equal' => 'Tanggal akhir tidak boleh mendahului tanggal awal.'];
    }
}
