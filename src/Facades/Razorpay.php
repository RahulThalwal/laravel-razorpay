<?php

declare(strict_types=1);

namespace RahulThalwal\LaravelRazorpay\Facades;

use Illuminate\Support\Facades\Facade;
use RahulThalwal\LaravelRazorpay\RazorpayClient;

/**
 * @method static \Razorpay\Api\Order createOrder(float $amountInRupees, ?string $receipt = null, array $notes = [], ?string $currency = null)
 * @method static bool verifyPayment(string $orderId, string $paymentId, string $signature)
 * @method static bool verifyWebhookSignature(string $payload, string $signature)
 * @method static \Razorpay\Api\Payment fetchPayment(string $paymentId)
 * @method static \Razorpay\Api\Payment capturePayment(string $paymentId, float $amount, ?string $currency = null)
 * @method static \Razorpay\Api\Refund refund(string $paymentId, ?float $amount = null)
 * @method static \Razorpay\Api\Api api()
 * @method static string|null key()
 * @method static string currency()
 *
 * @see RazorpayClient
 */
final class Razorpay extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return RazorpayClient::class;
    }
}
