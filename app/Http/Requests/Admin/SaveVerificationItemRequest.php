<?php

namespace App\Http\Requests\Admin;

use App\Domain\Applications\Enums\VerificationResult;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SaveVerificationItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'snapshot_key' => ['required', 'string', 'max:128'],
            'result' => ['required', Rule::enum(VerificationResult::class)],
            'note' => ['nullable', 'string', 'max:2000', 'required_if:result,'.VerificationResult::RevisionRequired->value],
        ];
    }
}
