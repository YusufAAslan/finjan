<?php

namespace App\AI;

use Anthropic\Client;
use Anthropic\Core\Exceptions\AnthropicException;
use BackedEnum;

/**
 * Asks Claude through the official Anthropic PHP SDK and returns its
 * structured answer. The SDK client is built on first use, so resolving this
 * class costs nothing when the assistant is switched off.
 */
class ClaudeAssistantModel implements AssistantModel
{
    /** JSON shape Claude must answer in (structured outputs). */
    private const RESPONSE_SCHEMA = [
        'type' => 'object',
        'properties' => [
            'reply' => ['type' => 'string'],
            'product_ids' => ['type' => 'array', 'items' => ['type' => 'integer']],
        ],
        'required' => ['reply', 'product_ids'],
        'additionalProperties' => false,
    ];

    private ?Client $client = null;

    /**
     * @param  array<string, mixed>  $requestOptions  SDK request options (timeout, maxRetries, transporter).
     */
    public function __construct(
        #[\SensitiveParameter]
        private readonly ?string $apiKey,
        private readonly string $model,
        private readonly array $requestOptions = [],
    ) {}

    public function answer(string $system, string $question): array
    {
        try {
            $message = $this->client()->beta->messages->create(
                maxTokens: 4096,
                messages: [['role' => 'user', 'content' => $question]],
                model: $this->model,
                // The instructions and menu stay the same between questions: cache them.
                system: [['type' => 'text', 'text' => $system, 'cacheControl' => ['type' => 'ephemeral']]],
                outputConfig: [
                    'effort' => 'low',
                    'format' => ['type' => 'json_schema', 'schema' => self::RESPONSE_SCHEMA],
                ],
                // If the model declines for policy reasons, let the API retry on its default fallback.
                fallbacks: 'default',
                betas: ['server-side-fallback-2026-07-01'],
            );
        } catch (AnthropicException $e) {
            throw new AssistantUnavailable('Claude request failed: '.$e::class, previous: $e);
        }

        $stopReason = $message->stopReason instanceof BackedEnum ? $message->stopReason->value : $message->stopReason;
        if ($stopReason !== 'end_turn') {
            throw new AssistantUnavailable("Claude stopped with: {$stopReason}");
        }

        foreach ($message->content as $block) {
            if ($block->type === 'text') {
                $data = json_decode($block->text, true);

                if (is_array($data)) {
                    return $data;
                }

                break;
            }
        }

        throw new AssistantUnavailable('Claude returned no structured answer.');
    }

    private function client(): Client
    {
        return $this->client ??= new Client(apiKey: $this->apiKey, requestOptions: $this->requestOptions);
    }
}
