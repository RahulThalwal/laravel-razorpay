<?php

declare(strict_types=1);

use Illuminate\Testing\TestResponse;
use RahulThalwal\LaravelRazorpay\Facades\Razorpay;
use RahulThalwal\LaravelRazorpay\RazorpayClient;
use RahulThalwal\LaravelRazorpay\Tests\Fakes\FakeApi;
use RahulThalwal\LaravelRazorpay\Tests\TestCase;
use Razorpay\Api\Entity;

uses(TestCase::class)->in('Feature', 'Unit');

/**
 * Swap the container's RazorpayClient for one backed by a FakeApi.
 *
 * @param  array<string, object>  $entities
 */
function fakeRazorpay(array $entities = []): RazorpayClient
{
    $client = new RazorpayClient(
        TestCase::KEY,
        TestCase::SECRET,
        TestCase::WEBHOOK_SECRET,
        'INR',
        new FakeApi($entities),
    );

    app()->instance(RazorpayClient::class, $client);
    Razorpay::clearResolvedInstance(RazorpayClient::class);

    return $client;
}

/**
 * Build a real SDK entity (Order, Payment, Refund, ...) from attributes.
 *
 * @template T of Entity
 *
 * @param  class-string<T>  $class
 * @param  array<string, mixed>  $attributes
 * @return T
 */
function entity(string $class, array $attributes): Entity
{
    $entity = new $class;
    $entity->fill($attributes);

    return $entity;
}

/**
 * A realistic Razorpay webhook body.
 *
 * @param  array<string, mixed>  $entities  e.g. ['payment' => [...], 'order' => [...]]
 * @return array<string, mixed>
 */
function webhookPayload(string $event, array $entities = []): array
{
    $entities += ['payment' => paymentEntity()];

    return [
        'entity' => 'event',
        'account_id' => 'acc_TestAccount01',
        'event' => $event,
        'contains' => array_keys($entities),
        'payload' => array_map(fn (array $entity): array => ['entity' => $entity], $entities),
        'created_at' => 1735689600,
    ];
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function paymentEntity(array $overrides = []): array
{
    return array_merge([
        'id' => 'pay_TestPayment001',
        'entity' => 'payment',
        'amount' => 49999,
        'currency' => 'INR',
        'status' => 'captured',
        'order_id' => 'order_TestOrder001',
        'method' => 'upi',
        'email' => 'customer@example.com',
        'contact' => '+919999999999',
        'notes' => ['cart_id' => '42'],
    ], $overrides);
}

function signWebhook(string $body, string $secret = TestCase::WEBHOOK_SECRET): string
{
    return hash_hmac('sha256', $body, $secret);
}

/**
 * POST a webhook body to the package route, signed unless a signature is given.
 *
 * @param  array<string, mixed>|string  $payload
 */
function postWebhook(array|string $payload, ?string $eventId = 'evt_TestEvent001', ?string $signature = null): TestResponse
{
    $body = is_string($payload) ? $payload : json_encode($payload, JSON_THROW_ON_ERROR);

    $server = ['CONTENT_TYPE' => 'application/json'];
    $server['HTTP_X_RAZORPAY_SIGNATURE'] = $signature ?? signWebhook($body);

    if ($eventId !== null) {
        $server['HTTP_X_RAZORPAY_EVENT_ID'] = $eventId;
    }

    return test()->call('POST', '/razorpay/webhook', [], [], [], $server, $body);
}

function migrateRazorpayTable(): void
{
    (require __DIR__.'/../database/migrations/create_razorpay_payments_table.php')->up();
}
