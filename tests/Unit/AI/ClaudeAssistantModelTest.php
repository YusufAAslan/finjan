<?php

namespace Tests\Unit\AI;

use App\AI\AssistantUnavailable;
use App\AI\ClaudeAssistantModel;
use GuzzleHttp\Client as Guzzle;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;

/**
 * Runs the real Anthropic SDK against a mocked HTTP transport: it checks the
 * request Finjan sends and how each kind of response is handled, offline.
 */
class ClaudeAssistantModelTest extends TestCase
{
    /** @var list<array{request: RequestInterface}> */
    private array $history = [];

    private function model(Response ...$responses): ClaudeAssistantModel
    {
        $stack = HandlerStack::create(new MockHandler($responses));
        $stack->push(Middleware::history($this->history));

        return new ClaudeAssistantModel(
            apiKey: 'test-key',
            model: 'claude-opus-5-5',
            requestOptions: ['transporter' => new Guzzle(['handler' => $stack]), 'maxRetries' => 0],
        );
    }

    private function message(array $content, string $stopReason = 'end_turn'): Response
    {
        return new Response(200, ['Content-Type' => 'application/json'], json_encode([
            'id' => 'msg_test',
            'type' => 'message',
            'role' => 'assistant',
            'model' => 'claude-opus-5-5',
            'content' => $content,
            'stop_reason' => $stopReason,
            'stop_sequence' => null,
            'usage' => ['input_tokens' => 10, 'output_tokens' => 5],
        ]));
    }

    private function textMessage(string $text): Response
    {
        return $this->message([['type' => 'text', 'text' => $text]]);
    }

    public function test_it_returns_the_structured_answer(): void
    {
        $model = $this->model($this->textMessage('{"reply":"Try the cardamom coffee.","product_ids":[3]}'));

        $this->assertSame(
            ['reply' => 'Try the cardamom coffee.', 'product_ids' => [3]],
            $model->answer('SYSTEM', 'Something strong?'),
        );
    }

    public function test_it_sends_the_question_as_the_user_turn_and_asks_for_json(): void
    {
        $this->model($this->textMessage('{"reply":"ok","product_ids":[]}'))
            ->answer('SYSTEM TEXT', 'Something strong?');

        $request = $this->history[0]['request'];
        $body = json_decode((string) $request->getBody(), true);

        $this->assertSame('claude-opus-5-5', $body['model']);
        $this->assertSame([['role' => 'user', 'content' => 'Something strong?']], $body['messages']);
        $this->assertSame('SYSTEM TEXT', $body['system'][0]['text']);
        $this->assertSame('json_schema', $body['output_config']['format']['type']);
        $this->assertSame(['reply', 'product_ids'], $body['output_config']['format']['schema']['required']);
        $this->assertSame('low', $body['output_config']['effort']);
        $this->assertSame('default', $body['fallbacks']);
        $this->assertStringContainsString('server-side-fallback-2026-07-01', $request->getHeaderLine('anthropic-beta'));
        // SDK 1.x sends the API key as a bearer token.
        $this->assertSame('Bearer test-key', $request->getHeaderLine('Authorization'));
    }

    public function test_an_api_error_becomes_assistant_unavailable(): void
    {
        $model = $this->model(new Response(500, ['Content-Type' => 'application/json'], json_encode([
            'type' => 'error',
            'error' => ['type' => 'api_error', 'message' => 'Internal error'],
        ])));

        $this->expectException(AssistantUnavailable::class);

        $model->answer('SYSTEM', 'Hello?');
    }

    public function test_a_refusal_becomes_assistant_unavailable(): void
    {
        $model = $this->model($this->message([], 'refusal'));

        $this->expectException(AssistantUnavailable::class);

        $model->answer('SYSTEM', 'Hello?');
    }

    public function test_text_that_is_not_json_becomes_assistant_unavailable(): void
    {
        $model = $this->model($this->textMessage('Sorry, I cannot do that.'));

        $this->expectException(AssistantUnavailable::class);

        $model->answer('SYSTEM', 'Hello?');
    }
}
