<?php

declare(strict_types=1);

use RahulThalwal\LaravelRazorpay\Exceptions\RazorpayException;
use RahulThalwal\LaravelRazorpay\Facades\Razorpay;
use RahulThalwal\LaravelRazorpay\RazorpayClient;
use RahulThalwal\LaravelRazorpay\Tests\TestCase;
use Razorpay\Api\Order;
use Razorpay\Api\Payment;
use Razorpay\Api\Refund;

describe('createOrder', function (): void {
    it('creates an order with the amount converted to paise', function (): void {
        $created = entity(Order::class, ['id' => 'order_123', 'entity' => 'order', 'amount' => 49999, 'currency' => 'INR']);

        $orders = Mockery::mock(Order::class);
        $orders->shouldReceive('create')->once()->with([
            'amount' => 49999,
            'currency' => 'INR',
            'receipt' => 'rcpt_1',
            'notes' => ['user_id' => '7'],
        ])->andReturn($created);

        fakeRazorpay(['order' => $orders]);

        $order = Razorpay::createOrder(499.99, 'rcpt_1', ['user_id' => '7']);

        expect($order)->toBe($created)
            ->and($order->id)->toBe('order_123');
    });

    it('omits empty optional fields and uses the configured currency', function (): void {
        $orders = Mockery::mock(Order::class);
        $orders->shouldReceive('create')->once()
            ->with(['amount' => 10000, 'currency' => 'INR'])
            ->andReturn(new Order);

        fakeRazorpay(['order' => $orders]);

        Razorpay::createOrder(100);
    });

    it('allows overriding the currency', function (): void {
        $orders = Mockery::mock(Order::class);
        $orders->shouldReceive('create')->once()
            ->with(['amount' => 2550, 'currency' => 'USD'])
            ->andReturn(new Order);

        fakeRazorpay(['order' => $orders]);

        Razorpay::createOrder(25.50, currency: 'USD');
    });

    it('rejects non-positive amounts before calling the API', function (): void {
        fakeRazorpay();

        Razorpay::createOrder(0);
    })->throws(RazorpayException::class);
});

describe('verifyPayment', function (): void {
    it('accepts a valid checkout signature', function (): void {
        $signature = hash_hmac('sha256', 'order_123|pay_456', TestCase::SECRET);

        expect(Razorpay::verifyPayment('order_123', 'pay_456', $signature))->toBeTrue();
    });

    it('rejects an invalid checkout signature', function (string $orderId, string $paymentId, string $signature): void {
        expect(Razorpay::verifyPayment($orderId, $paymentId, $signature))->toBeFalse();
    })->with([
        'tampered payment id' => ['order_123', 'pay_999', hash_hmac('sha256', 'order_123|pay_456', TestCase::SECRET)],
        'wrong secret' => ['order_123', 'pay_456', hash_hmac('sha256', 'order_123|pay_456', 'not-the-secret')],
        'garbage' => ['order_123', 'pay_456', 'invalid'],
        'empty' => ['order_123', 'pay_456', ''],
    ]);

    it('throws when the key secret is missing', function (): void {
        (new RazorpayClient(TestCase::KEY, null))->verifyPayment('order_1', 'pay_1', 'sig');
    })->throws(RazorpayException::class, 'RAZORPAY_KEY_SECRET');
});

describe('payments', function (): void {
    it('fetches a payment', function (): void {
        $payment = entity(Payment::class, paymentEntity());

        $payments = Mockery::mock(Payment::class);
        $payments->shouldReceive('fetch')->once()->with('pay_TestPayment001')->andReturn($payment);

        fakeRazorpay(['payment' => $payments]);

        expect(Razorpay::fetchPayment('pay_TestPayment001'))->toBe($payment);
    });

    it('captures a payment in paise', function (): void {
        $captured = entity(Payment::class, paymentEntity(['status' => 'captured']));

        $authorized = Mockery::mock(Payment::class);
        $authorized->shouldReceive('capture')->once()
            ->with(['amount' => 49999, 'currency' => 'INR'])
            ->andReturn($captured);

        $payments = Mockery::mock(Payment::class);
        $payments->shouldReceive('fetch')->once()->with('pay_1')->andReturn($authorized);

        fakeRazorpay(['payment' => $payments]);

        expect(Razorpay::capturePayment('pay_1', 499.99))->toBe($captured);
    });

    it('refunds the full amount when no amount is given', function (): void {
        $refund = entity(Refund::class, ['id' => 'rfnd_1', 'entity' => 'refund']);

        $payment = Mockery::mock(Payment::class);
        $payment->shouldReceive('refund')->once()->with([])->andReturn($refund);

        $payments = Mockery::mock(Payment::class);
        $payments->shouldReceive('fetch')->once()->with('pay_1')->andReturn($payment);

        fakeRazorpay(['payment' => $payments]);

        expect(Razorpay::refund('pay_1'))->toBe($refund);
    });

    it('refunds a partial amount in paise', function (): void {
        $payment = Mockery::mock(Payment::class);
        $payment->shouldReceive('refund')->once()->with(['amount' => 15050])->andReturn(new Refund);

        $payments = Mockery::mock(Payment::class);
        $payments->shouldReceive('fetch')->once()->andReturn($payment);

        fakeRazorpay(['payment' => $payments]);

        Razorpay::refund('pay_1', 150.50);
    });
});

describe('verifyWebhookSignature', function (): void {
    it('validates the HMAC of the raw body', function (): void {
        $body = '{"event":"payment.captured"}';

        expect(Razorpay::verifyWebhookSignature($body, signWebhook($body)))->toBeTrue()
            ->and(Razorpay::verifyWebhookSignature($body.' ', signWebhook($body)))->toBeFalse();
    });

    it('throws when the webhook secret is missing', function (): void {
        (new RazorpayClient(TestCase::KEY, TestCase::SECRET, null))->verifyWebhookSignature('{}', 'sig');
    })->throws(RazorpayException::class, 'RAZORPAY_WEBHOOK_SECRET');
});
