<?php

namespace App\Http\Requests\Participant;

use Illuminate\Foundation\Http\FormRequest;

final class SubmitRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->id === $this->route('registration')?->participant_id;
    }

    public function rules(): array
    {
        return [
            'declaration_accepted' => ['accepted'],
            'declaration_version' => ['required', 'string', 'in:truth-v1'],
            'request_token' => ['required', 'string', 'min:16', 'max:128'],
        ];
    }
}
