<?php

namespace Tests\Feature\Audit;

use Illuminate\Http\Middleware\TrustHosts;
use Illuminate\Http\Request;
use Tests\AuditTestCase;

class TrustedProxiesAndHostsTest extends AuditTestCase
{
    protected function tearDown(): void
    {
        Request::setTrustedHosts([]); // static on the request class, so it would leak into later tests

        parent::tearDown();
    }

    public function test_forged_forwarded_host_cannot_change_the_password_reset_link(): void
    {
        $link = $this->requestResetLink(['X-Forwarded-Host' => 'evil.example']);

        $this->assertStringStartsWith(config('app.url').'/reset-password/', $link);
    }

    public function test_forwarded_proto_from_the_proxy_still_produces_an_https_link(): void
    {
        $link = $this->requestResetLink(['X-Forwarded-Proto' => 'https']);

        $this->assertStringStartsWith('https://localhost/reset-password/', $link);
    }

    public function test_forged_forwarded_for_cannot_get_around_the_rate_limit(): void
    {
        foreach (range(1, 5) as $attempt) {
            $this->withHeaders(['X-Forwarded-For' => "203.0.113.{$attempt}"])
                ->post(route('password.email'), ['email' => 'nobody@example.com'])
                ->assertRedirect();
        }

        $this->withHeaders(['X-Forwarded-For' => '203.0.113.6'])
            ->post(route('password.email'), ['email' => 'nobody@example.com'])
            ->assertTooManyRequests();
    }

    public function test_a_host_outside_the_application_url_is_rejected(): void
    {
        // Laravel skips host checks while running tests, so switch them on for this one.
        $this->app->instance(TrustHosts::class, new class($this->app) extends TrustHosts
        {
            protected function shouldSpecifyTrustedHosts()
            {
                return true;
            }
        });

        $this->get('http://evil.example/forgot-password')->assertStatus(400);
        $this->get('http://localhost/forgot-password')->assertOk();
    }

    /** Requests a reset email and returns the link inside it. */
    private function requestResetLink(array $headers): string
    {
        $this->makeUser(['email' => 'reset@example.com']);

        $this->withHeaders($headers)
            ->post(route('password.email'), ['email' => 'reset@example.com'])
            ->assertSessionHas('status', __('passwords.sent'));

        $messages = app('mailer')->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);

        $body = $messages->first()->getOriginalMessage()->getTextBody();
        $this->assertSame(1, preg_match('#https?://\S+/reset-password/\S+#', $body, $matches));

        return $matches[0];
    }
}
