<?php

namespace Tests\Fixtures\Push;

use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Minishlink\WebPush\MessageSentReport;
use Minishlink\WebPush\SubscriptionInterface;
use Minishlink\WebPush\WebPush;

/** Records deliveries and answers with a scripted push-service status. Never sends. */
class FakeWebPush extends WebPush
{
    /** @var list<array{subscription: SubscriptionInterface, payload: ?string}> */
    public array $sent = [];

    /** HTTP status to answer with; null simulates a network failure. */
    public ?int $status = 201;

    public function __construct()
    {
        parent::__construct();
    }

    public function sendOneNotification(SubscriptionInterface $subscription, ?string $payload = null, array $options = [], array $auth = []): MessageSentReport
    {
        $this->sent[] = ['subscription' => $subscription, 'payload' => $payload];

        $request = new Request('POST', $subscription->getEndpoint());
        $response = $this->status === null ? null : new Response($this->status);
        $success = $this->status !== null && $this->status >= 200 && $this->status < 300;

        return new MessageSentReport($request, $response, $success, $success ? 'OK' : 'Failed');
    }
}
