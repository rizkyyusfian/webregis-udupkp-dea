<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CorrectParticipantNipRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function failedValidation(Validator $validator)
    {
        $this->session()->flash('account_error_context', [
            '_account_id' => $this->route('participant')->getKey(),
            '_account_action' => 'nip',
        ]);

        parent::failedValidation($validator);
    }

    public function rules(): array
    {
        return ['nip' => ['required', 'digits:18', Rule::unique('users', 'nip')->ignore($this->route('participant'))], 'reason' => ['required', 'string', 'max:2000']];
    }
}
