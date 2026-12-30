<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyWebhookSignature
{
    public function handle(Request $request, Closure $next, string $provider): Response
    {
        $config = config("services.webhooks.{$provider}", []);
        $secret = $config['secret'] ?? null;
        $header = $config['signature_header'] ?? 'X-Webhook-Signature';
        $signature = $request->headers->get($header);

        // Never accept unsigned webhooks because configuration is incomplete.
        if (! $secret || ! $signature) {
            return response()->json([
                'success' => false,
                'message' => 'Webhook authentication is not configured.',
            ], 503);
        }

        $body = $request->getContent();
        $timestamp = null;

        if (($config['format'] ?? null) === 'nmi') {
            if (! preg_match('/^t=([^,]+),s=([a-f0-9]{64})$/i', trim($signature), $matches)) {
                return response()->json(['success' => false, 'message' => 'Invalid webhook signature format.'], 401);
            }

            $timestamp = $matches[1];
            $provided = strtolower($matches[2]);
            $expected = hash_hmac('sha256', $timestamp . '.' . $body, $secret);
        } else {
            $expected = hash_hmac('sha256', $body, $secret);
            $provided = preg_replace('/^sha256=/i', '', trim($signature));
        }

        if (! is_string($provided) || ! hash_equals($expected, $provided)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid webhook signature.',
            ], 401);
        }

        $timestampHeader = $config['timestamp_header'] ?? null;
        if ($timestamp !== null || $timestampHeader) {
            $timestamp ??= $request->headers->get($timestampHeader);
            $tolerance = (int) ($config['tolerance'] ?? 300);

            if (! $timestamp || ! ctype_digit($timestamp) || abs(time() - (int) $timestamp) > $tolerance) {
                return response()->json([
                    'success' => false,
                    'message' => 'Webhook timestamp is invalid or expired.',
                ], 401);
            }
        }

        return $next($request);
    }
}
