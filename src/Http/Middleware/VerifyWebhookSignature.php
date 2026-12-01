<?php

declare(strict_types=1);

namespace RahulThalwal\LaravelRazorpay\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use RahulThalwal\LaravelRazorpay\RazorpayClient;
use Symfony\Component\HttpFoundation\Response;

/**
 * Rejects webhook requests whose X-Razorpay-Signature header does not match
 * an HMAC-SHA256 of the raw request body signed with the webhook secret.
 */
final class VerifyWebhookSignature
{
    public const HEADER = 'X-Razorpay-Signature';

    public function __construct(private readonly RazorpayClient $razorpay) {}

    public function handle(Request $request, Closure $next): Response
    {
        $signature = (string) $request->header(self::HEADER, '');

        if ($signature === '' || ! $this->razorpay->verifyWebhookSignature($request->getContent(), $signature)) {
            return response()->json(['message' => 'Invalid Razorpay webhook signature.'], 400);
        }

        return $next($request);
    }
}
