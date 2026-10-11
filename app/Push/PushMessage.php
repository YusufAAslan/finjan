<?php

namespace App\Push;

/**
 * Payload contract shared with public/sw.js (see docs/web-push.md).
 * Text must already be in the recipient's language.
 */
final readonly class PushMessage
{
    public function __construct(
        public string $title,
        public string $body = '',
        public ?string $url = null,
        public ?string $tag = null,
        public ?string $lang = null,
    ) {}

    public function toArray(): array
    {
        return array_filter([
            'title' => $this->title,
            'body' => $this->body,
            'url' => $this->url,
            'tag' => $this->tag,
            'lang' => $this->lang,
            'dir' => match ($this->lang) {
                'ar' => 'rtl',
                'en' => 'ltr',
                default => null,
            },
        ], fn ($value) => $value !== null && $value !== '');
    }
}
