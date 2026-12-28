<?php

namespace App\AI;

/**
 * The language model behind the menu assistant. Tests swap in a fake so they never call the network.
 */
interface AssistantModel
{
    /**
     * Answer one customer question.
     *
     * @param  list<array{role: 'user'|'assistant', content: string}>  $history
     * @return array<string, mixed> The decoded structured answer ({reply, product_ids, follow_ups}).
     *                              Callers must validate it: it comes from the model.
     *
     * @throws AssistantUnavailable When the model cannot give a usable answer.
     */
    public function answer(string $system, string $question, array $history = []): array;
}
