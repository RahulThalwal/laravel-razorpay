<?php

declare(strict_types=1);

namespace RahulThalwal\LaravelRazorpay\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Support\Arr;

/**
 * Base class for every webhook event dispatched by the package.
 */
abstract class WebhookEvent
{
    use Dispatchable;

    /**
     * @param  array<string, mixed>  $payload  The full decoded webhook body.
     * @param  string|null  $eventId  Value of the X-Razorpay-Event-Id header.
     */
    public function __construct(
        public readonly array $payload,
        public readonly ?string $eventId = null,
    ) {}

    /**
     * The event name, e.g. "payment.captured".
     */
    public function event(): string
    {
        return (string) ($this->payload['event'] ?? '');
    }

    /**
     * An entity from the payload, e.g. entity('payment') or entity('order').
     *
     * @return array<string, mixed>
     */
    public function entity(string $name): array
    {
        return (array) Arr::get($this->payload, "payload.{$name}.entity", []);
    }
}
