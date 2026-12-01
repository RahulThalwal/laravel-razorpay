<?php

declare(strict_types=1);

namespace RahulThalwal\LaravelRazorpay\Events;

/**
 * Dispatched for the "order.paid" webhook.
 */
final class OrderPaid extends WebhookEvent
{
    /**
     * @return array<string, mixed>
     */
    public function order(): array
    {
        return $this->entity('order');
    }

    /**
     * @return array<string, mixed>
     */
    public function payment(): array
    {
        return $this->entity('payment');
    }
}
