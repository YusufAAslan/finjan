<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            // Unicode-safe: allows letters (Arabic/Latin), spaces, digits — blocks script tags
            'name'     => ['required', 'string', 'max:255', 'regex:/^[\pL\s\d]+$/u'],
            'email'    => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            // Mandatory — digits, spaces, hyphens, plus sign, and parentheses only
            'phone'    => ['required', 'string', 'regex:/^([0-9\s\-\+\(\)]+)$/', 'min:10', 'max:20'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'      => __('validation.custom.name.required'),
            'name.max'           => __('validation.custom.name.max'),
            'name.regex'         => __('validation.custom.name.regex'),
            'email.required'     => __('validation.custom.email.required'),
            'email.email'        => __('validation.custom.email.email'),
            'email.max'          => __('validation.custom.email.max'),
            'email.unique'       => __('validation.custom.email.unique'),
            'phone.required'     => __('validation.custom.phone.required'),
            'phone.min'          => __('validation.custom.phone.min'),
            'phone.max'          => __('validation.custom.phone.max'),
            'phone.regex'        => __('validation.custom.phone.regex'),
            'password.required'  => __('validation.custom.password.required'),
            'password.confirmed' => __('validation.custom.password.confirmed'),
            'password.min'       => __('validation.custom.password.min'),
        ];
    }

    public function attributes(): array
    {
        return [
            'name'                  => __('validation.attributes.name'),
            'email'                 => __('validation.attributes.email'),
            'phone'                 => __('validation.attributes.phone'),
            'password'              => __('validation.attributes.password'),
            'password_confirmation' => __('validation.attributes.password_confirmation'),
        ];
    }
}
