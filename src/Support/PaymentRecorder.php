<?php

declare(strict_types=1);

namespace RahulThalwal\LaravelRazorpay\Support;

use Illuminate\Support\Arr;
use RahulThalwal\LaravelRazorpay\Models\RazorpayPayment;

/**
 * Creates or updates a RazorpayPayment row from a webhook payload.
 */
final class PaymentRecorder
{
    /**
     * Persist the payment entity contained in the payload, if any.
     *
     * Every payment-related webhook (payment.*, order.paid, refund.*) carries
     * the latest state of the payment, so the row always reflects it.
     *
     * @param  array<string, mixed>  $payload
     */
    public function record(array $payload): ?RazorpayPayment
    {
        $payment = Arr::get($payload, 'payload.payment.entity');

        if (! is_array($payment) || empty($payment['id'])) {
            return null;
        }

        return RazorpayPayment::query()->updateOrCreate(
            ['payment_id' => $payment['id']],
            [
                'order_id' => $payment['order_id'] ?? Arr::get($payload, 'payload.order.entity.id'),
                'amount' => (int) ($payment['amount'] ?? 0),
                'currency' => $payment['currency'] ?? config('razorpay.currency', 'INR'),
                'status' => $payment['status'] ?? null,
                'method' => $payment['method'] ?? null,
                'email' => $payment['email'] ?? null,
                'contact' => $payment['contact'] ?? null,
                'notes' => (array) ($payment['notes'] ?? []),
                'payload' => $payload,
            ],
        );
    }
}
