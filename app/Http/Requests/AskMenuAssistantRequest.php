<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AskMenuAssistantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // Short questions only: keeps the cost per request low and leaves little room for prompt stuffing.
        return [
            'question' => ['required', 'string', 'min:2', 'max:300'],
        ];
    }

    public function attributes(): array
    {
        return ['question' => __('assistant.question')];
    }
}
