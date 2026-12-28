<?php

namespace Tests\Unit\AI;

use App\AI\AssistantUnavailable;
use App\AI\GroqAssistantModel;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class GroqAssistantModelTest extends TestCase
{
    private function model(?string $apiKey = 'test-key'): GroqAssistantModel
    {
        return new GroqAssistantModel($apiKey, 'openai/gpt-oss-120b');
    }

    private function successfulResponse(string $content): array
    {
        return [
            'choices' => [
                ['message' => ['content' => $content]],
            ],
            'usage' => ['prompt_tokens' => 28, 'completion_tokens' => 44],
        ];
    }

    public function test_it_sends_the_groq_chat_completion_request_and_decodes_json(): void
    {
        Http::fake(fn () => Http::response($this->successfulResponse(
            '{"reply":"Try the cardamom coffee.","product_ids":[],"follow_ups":[]}'
        )));
        Log::shouldReceive('info')
            ->once()
            ->with('Menu assistant token usage', ['prompt_tokens' => 28, 'completion_tokens' => 44]);

        $answer = $this->model()->answer('SYSTEM TEXT', 'Something strong?');

        $this->assertSame(
            ['reply' => 'Try the cardamom coffee.', 'product_ids' => [], 'follow_ups' => []],
            $answer,
        );
        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.groq.com/openai/v1/chat/completions'
            && $request->method() === 'POST'
            && $request->hasHeader('Authorization', 'Bearer test-key')
            && $request['model'] === 'openai/gpt-oss-120b'
            && count($request['messages']) === 2
            && $request['messages'][0]['role'] === 'system'
            && str_contains($request['messages'][0]['content'], 'SYSTEM TEXT')
            && $request['messages'][1] === ['role' => 'user', 'content' => 'Something strong?']
            && $request['response_format']['type'] === 'json_schema'
            && $request['response_format']['json_schema']['strict'] === true
            && $request['response_format']['json_schema']['schema']['required'] === ['reply', 'product_ids', 'follow_ups']
            && $request['max_completion_tokens'] === 700
            && $request['reasoning_effort'] === 'low');
    }

    public function test_it_sends_conversation_history_before_the_current_question(): void
    {
        Http::fake(fn () => Http::response($this->successfulResponse(
            '{"reply":"The cheaper waffle is a good option.","product_ids":[],"follow_ups":[]}'
        )));
        Log::shouldReceive('info')->once();

        $history = [
            ['role' => 'user', 'content' => 'I want a chocolate waffle.'],
            ['role' => 'assistant', 'content' => 'Try the Chocolate Waffle.'],
        ];

        $this->model()->answer('SYSTEM TEXT', 'Is there a cheaper one?', $history);

        Http::assertSent(fn (Request $request): bool => $request['messages'] === [
            ['role' => 'system', 'content' => 'SYSTEM TEXT'],
            ...$history,
            ['role' => 'user', 'content' => 'Is there a cheaper one?'],
        ]);
    }

    public function test_it_rejects_models_outside_the_free_tier_allowlist_without_falling_back(): void
    {
        Http::fake();

        try {
            (new GroqAssistantModel('test-key', 'meta-llama/llama-3.3-70b-versatile'))
                ->answer('SYSTEM', 'Hello?');
            $this->fail('Expected an unsupported model to be rejected.');
        } catch (AssistantUnavailable $exception) {
            $this->assertStringContainsString('free-tier model', $exception->getMessage());
        }

        Http::assertNothingSent();
    }

    public function test_it_accepts_the_other_free_tier_model(): void
    {
        Http::fake(fn () => Http::response($this->successfulResponse(
            '{"reply":"Try the tea.","product_ids":[],"follow_ups":[]}'
        )));
        Log::shouldReceive('info')
            ->once()
            ->with('Menu assistant token usage', ['prompt_tokens' => 28, 'completion_tokens' => 44]);

        (new GroqAssistantModel('test-key', 'openai/gpt-oss-20b'))
            ->answer('SYSTEM', 'Recommend tea');

        Http::assertSent(fn (Request $request): bool => $request['model'] === 'openai/gpt-oss-20b');
    }

    public function test_an_api_error_becomes_assistant_unavailable_without_exposing_the_key(): void
    {
        Http::fake(fn () => Http::response([
            'error' => ['message' => 'Internal error mentions test-key', 'code' => 'model_not_found'],
        ], 400));

        try {
            $this->model()->answer('SYSTEM', 'Hello?');
            $this->fail('Expected the API error to be reported as unavailable.');
        } catch (AssistantUnavailable $exception) {
            $this->assertStringNotContainsString('test-key', $exception->getMessage());
            $this->assertStringContainsString('HTTP 400 (model_not_found)', $exception->getMessage());
        }
    }

    public function test_a_timeout_becomes_assistant_unavailable_without_exposing_the_key(): void
    {
        Http::fake(fn () => throw new ConnectionException('Connection timed out'));

        try {
            $this->model()->answer('SYSTEM', 'Hello?');
            $this->fail('Expected the timeout to be reported as unavailable.');
        } catch (AssistantUnavailable $exception) {
            $this->assertStringNotContainsString('test-key', $exception->getMessage());
            $this->assertStringContainsString('ConnectionException', $exception->getMessage());
        }
    }

    public function test_invalid_json_becomes_assistant_unavailable(): void
    {
        Http::fake(fn () => Http::response($this->successfulResponse('not JSON')));

        $this->expectException(AssistantUnavailable::class);

        $this->model()->answer('SYSTEM', 'Hello?');
    }

    public function test_json_without_the_required_fields_becomes_assistant_unavailable(): void
    {
        Http::fake(fn () => Http::response($this->successfulResponse('{"reply":"Only a reply","product_ids":[]}')));

        $this->expectException(AssistantUnavailable::class);

        $this->model()->answer('SYSTEM', 'Hello?');
    }

    public function test_a_missing_api_key_fails_without_sending_a_request(): void
    {
        Http::fake(fn () => Http::response([]));

        $this->expectException(AssistantUnavailable::class);

        $this->model(null)->answer('SYSTEM', 'Hello?');
    }
}
