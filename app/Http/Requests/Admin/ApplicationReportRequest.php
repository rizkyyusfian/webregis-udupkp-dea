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
            'period_id' => ['nullable', 'integer', 'exists:registration_periods,id'],
            'category_id' => ['nullable', 'integer', 'exists:exam_categories,id'],
            'upkp_level_id' => ['nullable', 'integer', 'exists:upkp_levels,id'],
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
