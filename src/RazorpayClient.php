<?php

declare(strict_types=1);

namespace RahulThalwal\LaravelRazorpay;

use RahulThalwal\LaravelRazorpay\Exceptions\RazorpayException;
use RahulThalwal\LaravelRazorpay\Support\Amount;
use Razorpay\Api\Api;
use Razorpay\Api\Order;
use Razorpay\Api\Payment;
use Razorpay\Api\Refund;

/**
 * Thin, typed wrapper around the official Razorpay SDK.
 *
 * Amounts passed to this class are always in rupees (major units) and are
 * converted to paise before they are sent to Razorpay.
 */
class RazorpayClient
{
    private ?Api $api;

    public function __construct(
        private readonly ?string $key,
        private readonly ?string $secret,
        private readonly ?string $webhookSecret = null,
        private readonly string $currency = 'INR',
        ?Api $api = null,
    ) {
        $this->api = $api;
    }

    /**
     * Create an order. Pass the order id to Checkout to collect the payment.
     *
     * @param  array<string, scalar>  $notes  Up to 15 key/value pairs stored on the order.
     *
     * @throws RazorpayException
     */
    public function createOrder(
        float $amountInRupees,
        ?string $receipt = null,
        array $notes = [],
        ?string $currency = null,
    ): Order {
        $attributes = [
            'amount' => Amount::toPaise($amountInRupees),
            'currency' => $currency ?? $this->currency,
        ];

        if ($receipt !== null) {
            $attributes['receipt'] = $receipt;
        }

        if ($notes !== []) {
            $attributes['notes'] = $notes;
        }

        return $this->api()->order->create($attributes);
    }

    /**
     * Verify the signature Checkout returns after a successful payment.
     *
     * @throws RazorpayException when the key secret is not configured
     */
    public function verifyPayment(string $orderId, string $paymentId, string $signature): bool
    {
        if (blank($this->secret)) {
            throw RazorpayException::missingSecret();
        }

        $expected = hash_hmac('sha256', $orderId.'|'.$paymentId, (string) $this->secret);

        return hash_equals($expected, $signature);
    }

    /**
     * Verify the X-Razorpay-Signature header of a webhook request against the raw body.
     *
     * @throws RazorpayException when the webhook secret is not configured
     */
    public function verifyWebhookSignature(string $payload, string $signature): bool
    {
        if (blank($this->webhookSecret)) {
            throw RazorpayException::missingWebhookSecret();
        }

        $expected = hash_hmac('sha256', $payload, (string) $this->webhookSecret);

        return hash_equals($expected, $signature);
    }

    /**
     * @throws RazorpayException
     */
    public function fetchPayment(string $paymentId): Payment
    {
        return $this->api()->payment->fetch($paymentId);
    }

    /**
     * Capture an authorized payment. The amount must equal the authorized amount.
     *
     * @throws RazorpayException
     */
    public function capturePayment(string $paymentId, float $amount, ?string $currency = null): Payment
    {
        $attributes = [
            'amount' => Amount::toPaise($amount),
            'currency' => $currency ?? $this->currency,
        ];

        return $this->fetchPayment($paymentId)->capture($attributes);
    }

    /**
     * Refund a captured payment. Pass null to refund the full amount.
     *
     * @throws RazorpayException
     */
    public function refund(string $paymentId, ?float $amount = null): Refund
    {
        $attributes = $amount === null ? [] : ['amount' => Amount::toPaise($amount)];

        return $this->fetchPayment($paymentId)->refund($attributes);
    }

    /**
     * The underlying SDK instance, for any endpoint this wrapper does not cover.
     *
     * @throws RazorpayException when the API key or secret is not configured
     */
    public function api(): Api
    {
        if ($this->api !== null) {
            return $this->api;
        }

        if (blank($this->key) || blank($this->secret)) {
            throw RazorpayException::missingCredentials();
        }

        return $this->api = new Api((string) $this->key, (string) $this->secret);
    }

    public function key(): ?string
    {
        return $this->key;
    }

    public function currency(): string
    {
        return $this->currency;
    }
}
