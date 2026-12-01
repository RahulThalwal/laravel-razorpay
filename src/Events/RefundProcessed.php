<?php

declare(strict_types=1);

namespace RahulThalwal\LaravelRazorpay\Events;

/**
 * Dispatched for the "refund.processed" webhook.
 */
final class RefundProcessed extends WebhookEvent
{
    /**
     * @return array<string, mixed>
     */
    public function refund(): array
    {
        return $this->entity('refund');
    }

    /**
     * @return array<string, mixed>
     */
    public function payment(): array
    {
        return $this->entity('payment');
    }
}
