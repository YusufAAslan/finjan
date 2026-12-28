<?php

namespace App\AI;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use JsonException;

final class GroqAssistantModel implements AssistantModel
{
    private const ENDPOINT = 'https://api.groq.com/openai/v1/chat/completions';

    private const FREE_TIER_MODELS = [
        'openai/gpt-oss-120b',
        'openai/gpt-oss-20b',
    ];

    public function __construct(
        #[\SensitiveParameter]
        private readonly ?string $apiKey,
        private readonly string $model,
    ) {}

    public function answer(string $system, string $question): array
    {
        if (! filled($this->apiKey)) {
            throw new AssistantUnavailable('Groq API key is not configured.');
        }

        if (! in_array($this->model, self::FREE_TIER_MODELS, true)) {
            throw new AssistantUnavailable('Configured Groq model is not on the free-tier model allowlist.');
        }

        try {
            $response = Http::withToken($this->apiKey)
                ->acceptJson()
                ->connectTimeout(5)
                ->timeout(25)
                ->post(self::ENDPOINT, [
                    'model' => $this->model,
                    'messages' => [
                        [
                            'role' => 'system',
                            'content' => $system."\n\nReturn only a JSON object with exactly these fields: "
                                .'"reply" (string) and "products" (array of objects with "name" and "category"). '
                                .'Do not include markdown or any text outside the JSON object.',
                        ],
                        ['role' => 'user', 'content' => $question],
                    ],
                    'response_format' => [
                        'type' => 'json_schema',
                        'json_schema' => [
                            'name' => 'ask_finjan_response',
                            'strict' => true,
                            'schema' => [
                                'type' => 'object',
                                'properties' => [
                                    'reply' => ['type' => 'string'],
                                    'products' => [
                                        'type' => 'array',
                                        'items' => [
                                            'type' => 'object',
                                            'properties' => [
                                                'name' => ['type' => 'string'],
                                                'category' => ['type' => 'string'],
                                            ],
                                            'required' => ['name', 'category'],
                                            'additionalProperties' => false,
                                        ],
                                    ],
                                ],
                                'required' => ['reply', 'products'],
                                'additionalProperties' => false,
                            ],
                        ],
                    ],
                    'max_completion_tokens' => 700,
                    'reasoning_effort' => 'low',
                ])
                ->throw();
        } catch (RequestException $e) {
            $reason = 'Groq request failed with HTTP '.$e->response->status();
            $errorCode = $e->response->json('error.code');

            if (is_string($errorCode) && preg_match('/\A[a-zA-Z0-9_-]{1,80}\z/', $errorCode) === 1) {
                $reason .= ' ('.$errorCode.')';
            }

            throw new AssistantUnavailable($reason, previous: $e);
        } catch (ConnectionException $e) {
            throw new AssistantUnavailable('Groq connection failed: '.$e::class, previous: $e);
        }

        $promptTokens = $response->json('usage.prompt_tokens');
        $completionTokens = $response->json('usage.completion_tokens');
        Log::info('Menu assistant token usage', [
            'prompt_tokens' => is_int($promptTokens) ? $promptTokens : null,
            'completion_tokens' => is_int($completionTokens) ? $completionTokens : null,
        ]);

        $content = $response->json('choices.0.message.content');
        if (! is_string($content)) {
            throw new AssistantUnavailable('Groq returned no message content.');
        }

        try {
            $answer = json_decode($content, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new AssistantUnavailable('Groq returned invalid JSON.', previous: $e);
        }

        if (! is_array($answer)
            || ! is_string($answer['reply'] ?? null)
            || ! is_array($answer['products'] ?? null)) {
            throw new AssistantUnavailable('Groq returned an invalid answer shape.');
        }

        return $answer;
    }
}
