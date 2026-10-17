<?php

namespace App\Http\Requests\Shop;

use App\Enums\FulfillmentType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PlaceOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'fulfillment_type' => ['required', Rule::enum(FulfillmentType::class)],
            // Ownership of the address is enforced inside the checkout transaction.
            'address_id' => ['nullable', 'integer'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function attributes(): array
    {
        return [
            'fulfillment_type' => __('shop.fields.fulfillment_type'),
            'address_id' => __('shop.fields.address'),
            'note' => __('shop.fields.note'),
        ];
    }
}
