<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReprintClaimStubRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->is_active;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'mode' => ['required', Rule::in(['standard', 'lost_original'])],
            'identity_verified' => ['required_if:mode,lost_original', 'accepted'],
            'verification_note' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'identity_verified.required_if' => 'You must confirm customer identity verification before reprinting a lost claim stub.',
            'identity_verified.accepted' => 'You must confirm customer identity verification before reprinting a lost claim stub.',
        ];
    }
}
