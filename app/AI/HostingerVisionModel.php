<?php

namespace App\AI;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

/** The only class that calls Hostinger AI Router: one photo in, one JSON answer and its cost out. */
final class HostingerVisionModel
{
    private const ENDPOINT = 'https://router.hostinger.com/v1/chat/completions';

    /** Allowed models, with their price in credits per million [input, output] tokens (hPanel, January 2027). */
    private const PRICES = [
        'gpt-6-luna' => [12, 60],
        'claude-haiku-5.5' => [24, 120],
    ];

    private const MAX_OUTPUT_TOKENS = 2000;

    /** Comfortably above a 1024 px photo plus the instructions and menu (under 2,000 tokens in trials). */
    private const MAX_INPUT_TOKENS = 6000;

    /** Needs a key and a model whose price is known, because spending is counted from it. */
    public static function configured(): bool
    {
        return filled(config('services.hostinger_ai.key')) && isset(self::PRICES[config('services.hostinger_ai.model')]);
    }

    /** The most one request can cost. */
    public function maxCredits(): float
    {
        return $this->credits(self::MAX_INPUT_TOKENS, self::MAX_OUTPUT_TOKENS);
    }

    /**
     * @param  array<string, mixed>  $schema  JSON schema of the answer. Not every model follows it, so callers must validate.
     * @return array{answer: array<string, mixed>, credits: float}
     *
     * @throws AssistantUnavailable
     */
    public function read(string $system, string $jpeg, array $schema): array
    {
        try {
            $response = Http::withToken(config('services.hostinger_ai.key'))
                ->acceptJson()
                ->connectTimeout(5)
                ->timeout(40)
                ->post(self::ENDPOINT, [
                    'model' => config('services.hostinger_ai.model'),
                    'messages' => [
                        ['role' => 'system', 'content' => $system],
                        ['role' => 'user', 'content' => [
                            ['type' => 'image_url', 'image_url' => ['url' => 'data:image/jpeg;base64,'.base64_encode($jpeg)]],
                        ]],
                    ],
                    'response_format' => [
                        'type' => 'json_schema',
                        'json_schema' => ['name' => 'cup_reading', 'strict' => true, 'schema' => $schema],
                    ],
                    'max_completion_tokens' => self::MAX_OUTPUT_TOKENS,
                ])
                ->throw();
        } catch (RequestException $e) {
            throw new AssistantUnavailable('Hostinger AI request failed with HTTP '.$e->response->status(), previous: $e);
        } catch (ConnectionException $e) {
            throw new AssistantUnavailable('Hostinger AI connection failed: '.$e::class, previous: $e);
        }

        // Some models wrap the JSON in a code fence, so take the outermost object.
        $content = $response->json('choices.0.message.content');
        $answer = is_string($content) && preg_match('/\{.*\}/s', $content, $match) === 1
            ? json_decode($match[0], true)
            : null;
        if (! is_array($answer)) {
            throw new AssistantUnavailable('Hostinger AI returned an invalid answer.');
        }

        $input = $response->json('usage.prompt_tokens');
        $output = $response->json('usage.completion_tokens');

        return [
            'answer' => $answer,
            // Without usage numbers, assume the worst so spending is never under-counted.
            'credits' => is_int($input) && is_int($output) ? $this->credits($input, $output) : $this->maxCredits(),
        ];
    }

    private function credits(int $input, int $output): float
    {
        [$inputPrice, $outputPrice] = self::PRICES[config('services.hostinger_ai.model')];

        return ($input * $inputPrice + $output * $outputPrice) / 1_000_000;
    }
}
