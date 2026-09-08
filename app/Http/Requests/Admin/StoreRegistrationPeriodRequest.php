<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

class StoreRegistrationPeriodRequest extends FormRequest
{
    public function getErrorBag(): string
    {
        $period = $this->route('registrationPeriod');

        return $period ? 'period-'.$period->getKey() : 'period-create';
    }

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->errorBag = $this->getErrorBag();
        $dates = [];
        foreach (['opens_at' => 'startOfDay', 'closes_at' => 'endOfDay'] as $field => $boundary) {
            $value = (string) $this->input($field);
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1) {
                try {
                    $date = Carbon::createFromFormat('!Y-m-d', $value, 'Asia/Jayapura');
                    if ($date && $date->format('Y-m-d') === $value) {
                        $dates[$field] = $date->{$boundary}();
                    }
                } catch (\Throwable) {
                    // Keep the original value so the date validation rule reports it.
                }
            }
        }
        $this->merge([...$dates, 'is_active' => $this->boolean('is_active')]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'opens_at' => ['required', 'date'],
            'closes_at' => ['required', 'date', 'after:opens_at'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama periode wajib diisi.',
            'opens_at.required' => 'Tanggal pembukaan wajib diisi.',
            'opens_at.date' => 'Tanggal pembukaan tidak valid.',
            'closes_at.required' => 'Tanggal penutupan wajib diisi.',
            'closes_at.date' => 'Tanggal penutupan tidak valid.',
            'closes_at.after' => 'Tanggal penutupan harus setelah tanggal pembukaan.',
        ];
    }
}
