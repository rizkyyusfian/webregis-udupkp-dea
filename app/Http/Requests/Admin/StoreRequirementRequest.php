<?php

namespace App\Http\Requests\Admin;

use App\Domain\Applications\Enums\RequirementCondition;
use App\Models\ExamCategory;
use App\Models\Requirement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreRequirementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->errorBag = $this->getErrorBag();

        if (in_array($this->route()->getActionMethod(), ['store', 'revise'], true)) {
            $this->merge([
                'code' => str($this->input('code', ''))->lower()->trim()->replaceMatches('/[^a-z0-9]+/', '_')->trim('_')->toString(),
                'accepted_extensions' => $this->csvValues('accepted_extensions'),
                'accepted_mime_types' => $this->csvValues('accepted_mime_types'),
            ]);
        }

        if ($this->route()->getActionMethod() === 'storeApplicability') {
            $this->merge([
                'is_required' => $this->boolean('is_required'),
                'category_id' => $this->filled('category_id') ? $this->integer('category_id') : null,
                'upkp_level_id' => $this->filled('upkp_level_id') ? $this->integer('upkp_level_id') : null,
            ]);
        }
    }

    public function rules(): array
    {
        return match ($this->route()->getActionMethod()) {
            'store', 'revise' => $this->definitionRules(),
            'storeApplicability' => $this->applicabilityRules(),
            default => [],
        };
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($this->route()->getActionMethod() !== 'storeApplicability' || $validator->errors()->isNotEmpty()) {
                return;
            }

            $categoryId = $this->integer('category_id');
            $levelId = $this->integer('upkp_level_id');

            if ($levelId && ! ExamCategory::query()->whereKey($categoryId)->where('code', 'upkp')->exists()) {
                $validator->errors()->add('upkp_level_id', 'Jenjang hanya dapat dipilih untuk kategori UPKP.');
            }
        }];
    }

    public function getErrorBag(): string
    {
        return match ($this->route()->getActionMethod()) {
            'store' => 'requirement-create',
            'revise' => 'requirement-'.$this->route('requirement')?->getKey(),
            'storeApplicability' => 'applicability-create',
            default => 'requirements',
        };
    }

    public function messages(): array
    {
        return [
            'code.required' => 'Kode persyaratan wajib diisi.',
            'code.unique' => 'Kode persyaratan aktif sudah digunakan.',
            'name.required' => 'Nama persyaratan wajib diisi.',
            'accepted_extensions.required' => 'Minimal satu ekstensi wajib diisi.',
            'accepted_mime_types.required' => 'Minimal satu MIME type wajib diisi.',
            'max_size_kb.max' => 'Ukuran maksimum berkas tidak boleh melebihi 2 MB (2048 KB).',
            'period_id.required' => 'Periode wajib dipilih.',
            'requirement_id.required' => 'Persyaratan wajib dipilih.',
            'requirement_id.exists' => 'Persyaratan aktif yang dipilih tidak tersedia.',
            'condition.required' => 'Kondisi penerapan wajib dipilih.',
            'condition.enum' => 'Kondisi penerapan tidak valid.',
            'sort_order.required' => 'Urutan tampilan wajib diisi.',
            'sort_order.integer' => 'Urutan tampilan harus berupa angka bulat.',
            'sort_order.max' => 'Urutan tampilan tidak boleh melebihi 1000.',
        ];
    }

    /** @return array<string, mixed> */
    private function definitionRules(): array
    {
        $requirement = $this->route('requirement');

        return [
            'code' => [
                'required',
                'string',
                'max:64',
                'regex:/^[a-z0-9]+(?:_[a-z0-9]+)*$/',
                Rule::unique('requirements', 'active_code')->ignore($requirement instanceof Requirement ? $requirement->id : null),
            ],
            'name' => ['required', 'string', 'max:255'],
            'instructions' => ['nullable', 'string', 'max:2000'],
            'accepted_extensions' => ['required', 'array', 'min:1'],
            'accepted_extensions.*' => ['required', 'string', 'max:16', 'regex:/^[a-z0-9]+$/'],
            'accepted_mime_types' => ['required', 'array', 'min:1'],
            'accepted_mime_types.*' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9.+-]+\/[a-z0-9.+-]+$/i'],
            'max_size_kb' => ['required', 'integer', 'min:1', 'max:2048'],
        ];
    }

    /** @return array<string, mixed> */
    private function applicabilityRules(): array
    {
        return [
            'period_id' => ['required', 'integer', 'exists:registration_periods,id'],
            'category_id' => ['nullable', 'integer', 'exists:exam_categories,id'],
            'upkp_level_id' => ['nullable', 'integer', 'exists:upkp_levels,id'],
            'requirement_id' => ['required', 'integer', Rule::exists('requirements', 'id')->where('is_active', true)],
            'condition' => ['required', Rule::enum(RequirementCondition::class)],
            'is_required' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:1000'],
        ];
    }

    /** @return list<string> */
    private function csvValues(string $key): array
    {
        return collect(explode(',', (string) $this->input($key)))
            ->map(fn (string $value): string => str($value)->lower()->trim()->toString())
            ->filter()
            ->unique()
            ->values()
            ->all();
    }
}
