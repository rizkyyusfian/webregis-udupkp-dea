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

    protected function failedValidation(\Illuminate\Contracts\Validation\Validator $validator)
    {
        $this->session()->flash('account_error_context', [
            '_account_id' => $this->route('participant')->getKey(),
            '_account_action' => 'password',
        ]);

        parent::failedValidation($validator);
    }

    public function rules(): array
    {
        return ['temporary_password' => ['required', 'confirmed', Password::min(12)->letters()->mixedCase()->numbers()->symbols(), 'max:72']];
    }
}
