<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CorrectParticipantNipRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['nip' => ['required', 'digits:18', Rule::unique('users', 'nip')->ignore($this->route('participant'))], 'reason' => ['required', 'string', 'max:2000']];
    }
}
