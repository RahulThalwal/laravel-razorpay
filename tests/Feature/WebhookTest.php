<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use RahulThalwal\LaravelRazorpay\Events\OrderPaid;
use RahulThalwal\LaravelRazorpay\Events\PaymentCaptured;
use RahulThalwal\LaravelRazorpay\Events\PaymentFailed;
use RahulThalwal\LaravelRazorpay\Events\RefundProcessed;
use RahulThalwal\LaravelRazorpay\Events\WebhookReceived;
use RahulThalwal\LaravelRazorpay\Models\RazorpayPayment;

const PACKAGE_EVENTS = [
    WebhookReceived::class,
    PaymentCaptured::class,
    PaymentFailed::class,
    OrderPaid::class,
    RefundProcessed::class,
];

describe('signature middleware', function (): void {
    beforeEach(fn () => Event::fake(PACKAGE_EVENTS));

    it('accepts a correctly signed webhook', function (): void {
        postWebhook(webhookPayload('payment.captured'))
            ->assertOk()
            ->assertJson(['status' => 'processed']);
    });

    it('rejects a webhook with an invalid signature', function (): void {
        postWebhook(webhookPayload('payment.captured'), signature: 'invalid-signature')
            ->assertStatus(400);

        Event::assertNothingDispatched();
    });

    it('rejects a webhook signed with a different secret', function (): void {
        $body = json_encode(webhookPayload('payment.captured'));

        postWebhook($body, signature: signWebhook($body, 'some-other-secret'))->assertStatus(400);

        Event::assertNothingDispatched();
    });

    it('rejects a webhook without a signature header', function (): void {
        $this->postJson('/razorpay/webhook', webhookPayload('payment.captured'))->assertStatus(400);

        Event::assertNothingDispatched();
    });

    it('rejects a tampered body', function (): void {
        $body = json_encode(webhookPayload('payment.captured'));
        $tampered = str_replace('49999', '1', $body);

        postWebhook($tampered, signature: signWebhook($body))->assertStatus(400);
    });

    it('rejects a signed body that is not a valid webhook payload', function (): void {
        postWebhook('not json')->assertStatus(400);
        postWebhook(['foo' => 'bar'])->assertStatus(400);

        Event::assertNothingDispatched();
    });
});

describe('event dispatching', function (): void {
    beforeEach(fn () => Event::fake(PACKAGE_EVENTS));

    it('dispatches the specific event and WebhookReceived', function (string $name, string $eventClass): void {
        $payload = webhookPayload($name);

        postWebhook($payload, eventId: 'evt_'.$name)->assertOk();

        Event::assertDispatched($eventClass, fn ($event): bool => $event->payload === $payload && $event->eventId === 'evt_'.$name);
        Event::assertDispatched(WebhookReceived::class, fn (WebhookReceived $event): bool => $event->event() === $name);
    })->with([
        ['payment.captured', PaymentCaptured::class],
        ['payment.failed', PaymentFailed::class],
        ['order.paid', OrderPaid::class],
        ['refund.processed', RefundProcessed::class],
    ]);

    it('exposes the payload entities on the event', function (): void {
        postWebhook(webhookPayload('order.paid', ['order' => ['id' => 'order_TestOrder001', 'status' => 'paid']]))->assertOk();

        Event::assertDispatched(OrderPaid::class, function (OrderPaid $event): bool {
            return $event->order()['id'] === 'order_TestOrder001'
                && $event->payment()['id'] === 'pay_TestPayment001'
                && $event->event() === 'order.paid';
        });
    });

    it('only dispatches WebhookReceived for other events', function (): void {
        postWebhook(webhookPayload('payment.authorized'))->assertOk();

        Event::assertDispatched(WebhookReceived::class);
        Event::assertNotDispatched(PaymentCaptured::class);
        Event::assertNotDispatched(PaymentFailed::class);
        Event::assertNotDispatched(OrderPaid::class);
        Event::assertNotDispatched(RefundProcessed::class);
    });
});

describe('idempotency', function (): void {
    beforeEach(fn () => Event::fake(PACKAGE_EVENTS));

    it('ignores a webhook whose event id was already processed', function (): void {
        $payload = webhookPayload('payment.captured');

        postWebhook($payload, eventId: 'evt_dup')->assertJson(['status' => 'processed']);
        postWebhook($payload, eventId: 'evt_dup')->assertOk()->assertJson(['status' => 'duplicate']);

        Event::assertDispatchedTimes(PaymentCaptured::class, 1);
        Event::assertDispatchedTimes(WebhookReceived::class, 1);
    });

    it('processes different event ids independently', function (): void {
        postWebhook(webhookPayload('payment.captured'), eventId: 'evt_a')->assertJson(['status' => 'processed']);
        postWebhook(webhookPayload('payment.captured'), eventId: 'evt_b')->assertJson(['status' => 'processed']);

        Event::assertDispatchedTimes(PaymentCaptured::class, 2);
    });

});

it('releases the event id when processing fails so a retry is processed', function (): void {
    $calls = 0;

    Event::listen(PaymentCaptured::class, function () use (&$calls): void {
        if (++$calls === 1) {
            throw new RuntimeException('Listener failed');
        }
    });

    $payload = webhookPayload('payment.captured');

    postWebhook($payload, eventId: 'evt_retry')->assertServerError();
    postWebhook($payload, eventId: 'evt_retry')->assertOk()->assertJson(['status' => 'processed']);

    expect($calls)->toBe(2);
});

describe('database storage', function (): void {
    beforeEach(function (): void {
        migrateRazorpayTable();
        config(['razorpay.store_payments' => true]);
    });

    it('creates a payment row from a webhook', function (): void {
        postWebhook(webhookPayload('payment.captured'))->assertOk();

        $payment = RazorpayPayment::query()->sole();

        expect($payment->payment_id)->toBe('pay_TestPayment001')
            ->and($payment->order_id)->toBe('order_TestOrder001')
            ->and($payment->amount)->toBe(49999)
            ->and($payment->amountInRupees())->toBe(499.99)
            ->and($payment->currency)->toBe('INR')
            ->and($payment->status)->toBe('captured')
            ->and($payment->method)->toBe('upi')
            ->and($payment->email)->toBe('customer@example.com')
            ->and($payment->contact)->toBe('+919999999999')
            ->and($payment->notes)->toBe(['cart_id' => '42'])
            ->and($payment->payload['event'])->toBe('payment.captured')
            ->and($payment->isCaptured())->toBeTrue();
    });

    it('updates the same row as the payment moves through states', function (): void {
        postWebhook(webhookPayload('payment.failed', ['payment' => paymentEntity(['status' => 'failed'])]), eventId: 'evt_1');
        expect(RazorpayPayment::query()->sole()->status)->toBe('failed');

        postWebhook(webhookPayload('payment.captured'), eventId: 'evt_2');
        postWebhook(webhookPayload('refund.processed', [
            'refund' => ['id' => 'rfnd_1', 'payment_id' => 'pay_TestPayment001'],
            'payment' => paymentEntity(['status' => 'refunded']),
        ]), eventId: 'evt_3');

        expect(RazorpayPayment::query()->count())->toBe(1)
            ->and(RazorpayPayment::query()->sole()->status)->toBe('refunded');
    });

    it('does not store duplicate deliveries twice', function (): void {
        postWebhook(webhookPayload('payment.captured'), eventId: 'evt_same');
        postWebhook(webhookPayload('payment.captured', ['payment' => paymentEntity(['status' => 'refunded'])]), eventId: 'evt_same');

        expect(RazorpayPayment::query()->sole()->status)->toBe('captured');
    });

    it('stores nothing when the toggle is off', function (): void {
        config(['razorpay.store_payments' => false]);

        postWebhook(webhookPayload('payment.captured'))->assertOk();

        expect(RazorpayPayment::query()->count())->toBe(0);
    });

    it('ignores webhooks without a payment entity', function (): void {
        $payload = webhookPayload('subscription.activated');
        unset($payload['payload']['payment']);

        postWebhook($payload)->assertOk();

        expect(RazorpayPayment::query()->count())->toBe(0);
    });
});
