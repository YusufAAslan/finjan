<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CupReadingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // The page shrinks photos to 1024 px first. These limits stop huge images from filling the server's memory.
        return [
            'idempotency_key' => ['required', 'uuid'],
            'photo' => ['required', 'image', 'mimes:jpeg,png,webp', 'max:4096', 'dimensions:max_width=2048,max_height=2048'],
        ];
    }

    public function attributes(): array
    {
        return ['photo' => __('cup.photo')];
    }
}
