<?php

namespace App\Http\Requests;

use App\Enums\OrderPriority;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends FormRequest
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
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_contact' => ['required', 'string', 'max:60'],
            'customer_address' => ['required', 'string', 'max:500'],
            'category_id' => [
                'required',
                'integer',
                Rule::exists('categories', 'id')->where('is_active', true),
            ],
            'weight_kg' => ['required', 'numeric', 'gt:0', 'max:500'],
            'priority' => ['required', Rule::enum(OrderPriority::class)],
            'estimated_pickup_date' => ['nullable', 'date', 'after_or_equal:today'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'category_id.exists' => 'Please select an active laundry category.',
            'weight_kg.gt' => 'Laundry weight must be greater than zero.',
        ];
    }
}
