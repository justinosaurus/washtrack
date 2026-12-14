<?php

namespace App\Http\Requests;

use App\Enums\ExpressPremiumType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateExpressPricingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->isAdministrator();
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'express_premium_type' => ['required', Rule::enum(ExpressPremiumType::class)],
            'express_premium_value' => ['required', 'numeric', 'min:0', 'max:99999.99'],
        ];
    }
}
