<?php

namespace App\Http\Requests\Participant;

use App\Models\ExamCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class SaveRegistrationDraftRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['outside_warning_confirmed' => $this->boolean('outside_warning_confirmed')]);
    }

    public function rules(): array
    {
        return [
            'step' => ['required', 'integer', 'between:1,6'],
            'period_id' => ['required', 'integer', Rule::exists('registration_periods', 'id')->where('is_active', true)],
            'category_id' => ['required', 'integer', Rule::exists('exam_categories', 'id')->where('is_active', true)],
            'upkp_level_id' => ['nullable', 'integer', Rule::exists('upkp_levels', 'id')->where('is_active', true)],
            'category_data' => ['nullable', 'array', 'max:50'],
            'category_data.*' => ['nullable', 'string', 'max:2000'],
            'outside_warning_confirmed' => ['required', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $isUpkp = ExamCategory::query()->whereKey($this->integer('category_id'))->where('code', 'upkp')->exists();

            if ($isUpkp && ! $this->filled('upkp_level_id')) {
                $validator->errors()->add('upkp_level_id', 'Jenjang UPKP wajib dipilih.');
            }

            if (! $isUpkp && $this->filled('upkp_level_id')) {
                $validator->errors()->add('upkp_level_id', 'Jenjang hanya dapat dipilih untuk kategori UPKP.');
            }
        }];
    }
}
