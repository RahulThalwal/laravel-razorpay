<?php

declare(strict_types=1);

namespace RahulThalwal\LaravelRazorpay\Http\Controllers;

use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RahulThalwal\LaravelRazorpay\Events\OrderPaid;
use RahulThalwal\LaravelRazorpay\Events\PaymentCaptured;
use RahulThalwal\LaravelRazorpay\Events\PaymentFailed;
use RahulThalwal\LaravelRazorpay\Events\RefundProcessed;
use RahulThalwal\LaravelRazorpay\Events\WebhookEvent;
use RahulThalwal\LaravelRazorpay\Events\WebhookReceived;
use RahulThalwal\LaravelRazorpay\Support\PaymentRecorder;
use Throwable;

/**
 * Receives verified Razorpay webhooks and turns them into Laravel events.
 */
final class WebhookController
{
    public const EVENT_ID_HEADER = 'X-Razorpay-Event-Id';

    /**
     * Razorpay event names mapped to the specific events dispatched for them.
     *
     * @var array<string, class-string<WebhookEvent>>
     */
    public const EVENTS = [
        'payment.captured' => PaymentCaptured::class,
        'payment.failed' => PaymentFailed::class,
        'order.paid' => OrderPaid::class,
        'refund.processed' => RefundProcessed::class,
    ];

    public function __construct(
        private readonly Dispatcher $events,
        private readonly CacheFactory $cache,
        private readonly PaymentRecorder $recorder,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $payload = json_decode($request->getContent(), true);

        if (! is_array($payload) || ! is_string($payload['event'] ?? null)) {
            return response()->json(['message' => 'Invalid webhook payload.'], 400);
        }

        $eventId = $request->header(self::EVENT_ID_HEADER);
        $eventId = is_string($eventId) && $eventId !== '' ? $eventId : null;

        // Atomically claim the event id; a second delivery of the same event is ignored.
        if ($eventId !== null && ! $this->store()->add($this->cacheKey($eventId), true, $this->ttl())) {
            return response()->json(['status' => 'duplicate']);
        }

        try {
            $this->process($payload, $eventId);
        } catch (Throwable $e) {
            // Release the id so Razorpay's automatic retry can be processed.
            if ($eventId !== null) {
                $this->store()->forget($this->cacheKey($eventId));
            }

            throw $e;
        }

        return response()->json(['status' => 'processed']);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function process(array $payload, ?string $eventId): void
    {
        if (config('razorpay.store_payments')) {
            $this->recorder->record($payload);
        }

        $this->events->dispatch(new WebhookReceived($payload, $eventId));

        $eventClass = self::EVENTS[$payload['event']] ?? null;

        if ($eventClass !== null) {
            $this->events->dispatch(new $eventClass($payload, $eventId));
        }
    }

    private function store(): Repository
    {
        return $this->cache->store(config('razorpay.webhook.cache_store'));
    }

    private function cacheKey(string $eventId): string
    {
        return 'razorpay:webhook:'.$eventId;
    }

    private function ttl(): int
    {
        return (int) config('razorpay.webhook.idempotency_ttl', 604800);
    }
}
