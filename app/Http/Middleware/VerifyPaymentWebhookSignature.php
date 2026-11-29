<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyPaymentWebhookSignature
{
    public function handle(Request $request, Closure $next): Response
    {
        $secret = config('services.payment.webhook_secret');

        if (! is_string($secret) || $secret === '') {
            return response()->json(['message' => 'Payment webhook is not configured.'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        $signature = $request->header('X-Signature');

        if (! is_string($signature) || $signature === '') {
            return response()->json(['message' => 'Missing payment signature.'], Response::HTTP_UNAUTHORIZED);
        }

        $expected = hash_hmac('sha256', $request->getContent(), $secret);

        if (! hash_equals($expected, $this->normalizeSignature($signature))) {
            return response()->json(['message' => 'Invalid payment signature.'], Response::HTTP_UNAUTHORIZED);
        }

        return $next($request);
    }

    /**
     * Accept a plain hex digest or a prefixed form such as "sha256=<hex>".
     */
    private function normalizeSignature(string $signature): string
    {
        if (str_contains($signature, '=')) {
            [, $value] = explode('=', $signature, 2);

            return trim($value);
        }

        return trim($signature);
    }
}