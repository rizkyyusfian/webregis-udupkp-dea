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
        foreach (['dibuka_pada' => 'startOfDay', 'ditutup_pada' => 'endOfDay'] as $field => $boundary) {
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
        $this->merge([...$dates, 'aktif' => $this->boolean('aktif')]);
    }

    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:255'],
            'dibuka_pada' => ['required', 'date'],
            'ditutup_pada' => ['required', 'date', 'after:dibuka_pada'],
            'aktif' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama.required' => 'Nama periode wajib diisi.',
            'dibuka_pada.required' => 'Tanggal pembukaan wajib diisi.',
            'dibuka_pada.date' => 'Tanggal pembukaan tidak valid.',
            'ditutup_pada.required' => 'Tanggal penutupan wajib diisi.',
            'ditutup_pada.date' => 'Tanggal penutupan tidak valid.',
            'ditutup_pada.after' => 'Tanggal penutupan harus setelah tanggal pembukaan.',
        ];
    }
}
