<?php

declare(strict_types=1);

namespace RahulThalwal\LaravelRazorpay\Events;

/**
 * Dispatched for the "payment.captured" webhook.
 */
final class PaymentCaptured extends WebhookEvent
{
    /**
     * @return array<string, mixed>
     */
    public function payment(): array
    {
        return $this->entity('payment');
    }
}
