<?php

namespace App\Http\Requests\Admin;

use App\Enums\CouponType;
use App\Models\Coupon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CouponRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('code'))) {
            $this->merge(['code' => Coupon::normalize($this->input('code'))]);
        }
    }

    public function rules(): array
    {
        $coupon = $this->route('coupon');
        $isPercent = $this->input('type') === CouponType::Percent->value;

        return [
            'code' => [
                'required', 'string', 'max:40', 'regex:/^[A-Z0-9_-]+$/',
                Rule::unique('coupons', 'code')->ignore($coupon?->id),
            ],
            'description' => ['nullable', 'string', 'max:191'],
            'type' => ['required', Rule::enum(CouponType::class)],
            'value' => ['required', 'numeric', 'gt:0', $isPercent ? 'max:100' : 'max:100000000'],
            'min_subtotal' => ['nullable', 'numeric', 'min:0'],
            'max_discount' => ['nullable', 'numeric', 'gt:0'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'per_user_limit' => ['nullable', 'integer', 'min:1'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after:starts_at'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return collect([
            'code', 'description', 'type', 'value', 'min_subtotal', 'max_discount',
            'usage_limit', 'per_user_limit', 'starts_at', 'expires_at',
        ])->mapWithKeys(fn (string $field) => [$field => __("shop.coupons.fields.{$field}")])->all();
    }

    /** Validated data with checkbox and empty-string handling normalised for the model. */
    public function couponData(): array
    {
        $data = $this->validated();
        $data['is_active'] = $this->boolean('is_active');
        $data['min_subtotal'] = $data['min_subtotal'] ?? 0;
        foreach (['max_discount', 'usage_limit', 'per_user_limit', 'starts_at', 'expires_at', 'description'] as $key) {
            $data[$key] = ($data[$key] ?? null) === '' ? null : ($data[$key] ?? null);
        }
        if ($data['type'] === CouponType::Fixed->value) {
            $data['max_discount'] = null;
        }

        return $data;
    }
}
