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
            // Only digits, spaces, hyphens, plus, and parentheses — prevents float/text abuse
            'phone'    => ['nullable', 'string', 'regex:/^([0-9\s\-\+\(\)]*)$/', 'min:10', 'max:20'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ];
    }
}
