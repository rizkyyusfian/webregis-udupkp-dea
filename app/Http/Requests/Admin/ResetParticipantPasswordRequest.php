<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class ResetParticipantPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['temporary_password' => ['required', 'confirmed', Password::min(12)->letters()->mixedCase()->numbers()->symbols(), 'max:72']];
    }
}
