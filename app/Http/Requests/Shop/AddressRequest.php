<?php

namespace App\Http\Requests\Shop;

use Illuminate\Foundation\Http\FormRequest;

class AddressRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:50'],
            'recipient_name' => ['required', 'string', 'max:120'],
            // Same format as registration: digits, spaces, + - ( )
            'phone' => ['required', 'string', 'regex:/^([0-9\s\-\+\(\)]+)$/', 'min:7', 'max:30'],
            'city' => ['required', 'string', 'max:100'],
            'area' => ['nullable', 'string', 'max:100'],
            'street' => ['required', 'string', 'max:191'],
            'building' => ['nullable', 'string', 'max:100'],
            'instructions' => ['nullable', 'string', 'max:255'],
            'is_default' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return collect(['label', 'recipient_name', 'phone', 'city', 'area', 'street', 'building', 'instructions'])
            ->mapWithKeys(fn (string $field) => [$field => __("shop.fields.{$field}")])
            ->all();
    }
}
