<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('products', 'id')->where('is_active', true),
            ],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000'],
            'customer_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where('role', 'member')->where('is_active', true),
            ],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'cash_received' => ['required', 'numeric', 'gt:0'],
        ];
    }
}
