<?php

namespace Tests\Unit;

use App\Http\Middleware\VerifyWebhookSignature;
use Illuminate\Http\Request;
use Tests\TestCase;

class VerifyWebhookSignatureTest extends TestCase
{
    public function test_valid_nmi_signature_and_timestamp_are_accepted(): void
    {
        $body = '{"event_type":"transaction.sale.success"}';
        $timestamp = (string) time();
        config()->set('services.webhooks.nmi', [
            'secret' => 'test-secret',
            'signature_header' => 'Webhook-Signature',
            'format' => 'nmi',
            'tolerance' => 300,
        ]);
        $signature = hash_hmac('sha256', $timestamp . '.' . $body, 'test-secret');
        $request = Request::create('/webhook', 'POST', [], [], [], [
            'HTTP_WEBHOOK_SIGNATURE' => "t={$timestamp},s={$signature}",
        ], $body);

        $response = (new VerifyWebhookSignature())->handle(
            $request,
            fn () => response()->json(['accepted' => true]),
            'nmi'
        );

        $this->assertSame(200, $response->getStatusCode());
    }

    public function test_invalid_nmi_signature_is_rejected(): void
    {
        config()->set('services.webhooks.nmi', [
            'secret' => 'test-secret',
            'signature_header' => 'Webhook-Signature',
            'format' => 'nmi',
            'tolerance' => 300,
        ]);
        $request = Request::create('/webhook', 'POST', [], [], [], [
            'HTTP_WEBHOOK_SIGNATURE' => 't=' . time() . ',s=' . str_repeat('0', 64),
        ], '{}');

        $response = (new VerifyWebhookSignature())->handle($request, fn () => response()->json([]), 'nmi');

        $this->assertSame(401, $response->getStatusCode());
    }

    public function test_expired_nmi_timestamp_is_rejected(): void
    {
        $body = '{}';
        $timestamp = (string) (time() - 3600);
        config()->set('services.webhooks.nmi', [
            'secret' => 'test-secret',
            'signature_header' => 'Webhook-Signature',
            'format' => 'nmi',
            'tolerance' => 300,
        ]);
        $signature = hash_hmac('sha256', $timestamp . '.' . $body, 'test-secret');
        $request = Request::create('/webhook', 'POST', [], [], [], [
            'HTTP_WEBHOOK_SIGNATURE' => "t={$timestamp},s={$signature}",
        ], $body);

        $response = (new VerifyWebhookSignature())->handle($request, fn () => response()->json([]), 'nmi');

        $this->assertSame(401, $response->getStatusCode());
    }

    public function test_missing_webhook_configuration_fails_closed(): void
    {
        config()->set('services.webhooks.esignature', []);
        $request = Request::create('/webhook', 'POST', [], [], [], [], '{}');

        $response = (new VerifyWebhookSignature())->handle($request, fn () => response()->json([]), 'esignature');

        $this->assertSame(503, $response->getStatusCode());
    }
}
