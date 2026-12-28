<?php

namespace Tests\Fakes;

use App\AI\AssistantModel;
use Throwable;

/**
 * Stands in for the language model in tests: records each call and returns a canned
 * answer (or throws), so no test ever reaches the network.
 */
final class FakeAssistantModel implements AssistantModel
{
    /** @var list<array{system: string, question: string, history: list<array{role: string, content: string}>}> */
    public array $calls = [];

    public function __construct(private readonly array|Throwable $result) {}

    public function answer(string $system, string $question, array $history = []): array
    {
        $this->calls[] = ['system' => $system, 'question' => $question, 'history' => $history];

        if ($this->result instanceof Throwable) {
            throw $this->result;
        }

        return $this->result;
    }
}
