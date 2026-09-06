<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

final class LoginParticipantRequest extends FormRequest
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
            'nip' => ['required', 'digits:18'],
            'password' => ['required', 'string', 'max:72'],
        ];
    }
}
