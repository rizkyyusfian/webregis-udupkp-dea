<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

final class FinalizeVerificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $reasonRequired = in_array($this->route()->getActionMethod(), ['requestRevision', 'markIneligible', 'cancel'], true);

        return ['reason' => [$reasonRequired ? 'required' : 'nullable', 'string', 'max:2000']];
    }
}
