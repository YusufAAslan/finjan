<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StorePushCampaignRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'title_ar' => ['required', 'string', 'max:80'],
            'title_en' => ['required', 'string', 'max:80'],
            'body_ar' => ['required', 'string', 'max:240'],
            'body_en' => ['required', 'string', 'max:240'],
            // Same-origin path only (the service worker enforces this too).
            'url' => ['nullable', 'string', 'max:255', 'regex:#^/(?![/\\\\])[^\s]*$#'],
        ];
    }

    public function attributes(): array
    {
        return [
            'title_ar' => __('campaigns.fields.title_ar'),
            'title_en' => __('campaigns.fields.title_en'),
            'body_ar' => __('campaigns.fields.body_ar'),
            'body_en' => __('campaigns.fields.body_en'),
            'url' => __('campaigns.fields.url'),
        ];
    }
}
