<?php

declare(strict_types=1);

namespace RahulThalwal\LaravelRazorpay\Events;

/**
 * Dispatched for the "payment.failed" webhook.
 */
final class PaymentFailed extends WebhookEvent
{
    /**
     * @return array<string, mixed>
     */
    public function payment(): array
    {
        return $this->entity('payment');
    }
}
