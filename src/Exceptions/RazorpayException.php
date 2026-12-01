<?php

declare(strict_types=1);

namespace RahulThalwal\LaravelRazorpay\Exceptions;

use RuntimeException;

final class RazorpayException extends RuntimeException
{
    public static function missingCredentials(): self
    {
        return new self(
            'Razorpay API credentials are missing. Set RAZORPAY_KEY_ID and RAZORPAY_KEY_SECRET in your .env file '
            .'(or "key" and "secret" in config/razorpay.php).'
        );
    }

    public static function missingSecret(): self
    {
        return new self(
            'Razorpay key secret is missing. Set RAZORPAY_KEY_SECRET in your .env file to verify payment signatures.'
        );
    }

    public static function missingWebhookSecret(): self
    {
        return new self(
            'Razorpay webhook secret is missing. Set RAZORPAY_WEBHOOK_SECRET in your .env file to the secret '
            .'configured for this webhook in the Razorpay Dashboard.'
        );
    }

    public static function invalidAmount(float $amount): self
    {
        return new self(sprintf('Razorpay amount must be greater than zero, %s given.', $amount));
    }
}
