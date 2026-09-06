<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

final class RegisterParticipantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['nip' => trim((string) $this->input('nip'))]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'nip' => ['required', 'digits:18', Rule::unique('users', 'nip')],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers(), 'max:72'],
            'privacy_consent' => ['accepted'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'nip' => 'NIP',
            'password' => 'kata sandi',
            'privacy_consent' => 'persetujuan privasi',
        ];
    }
}
