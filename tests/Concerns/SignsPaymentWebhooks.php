<?php

namespace Tests\Concerns;

use Illuminate\Testing\TestResponse;

trait SignsPaymentWebhooks
{
    /**
     * Signs the exact JSON body Laravel's test client will send.
     *
     * @param  array<string, mixed>  $payload
     */
    protected function postPaymentWebhook(array $payload, ?string $signature = null): TestResponse
    {
        $body = json_encode($payload, JSON_THROW_ON_ERROR);
        $secret = config('services.payment.webhook_secret', 'test-webhook-secret');
        $signature ??= hash_hmac('sha256', $body, $secret);

        return $this->call(
            'POST',
            '/api/webhooks/payment',
            server: $this->transformHeadersToServerVars([
                'CONTENT_TYPE' => 'application/json',
                'HTTP_ACCEPT' => 'application/json',
                'HTTP_X_SIGNATURE' => $signature,
            ]),
            content: $body,
        );
    }
}