<?php

declare(strict_types=1);

namespace RahulThalwal\LaravelRazorpay\Events;

/**
 * Dispatched for every verified webhook, whatever its event type.
 */
final class WebhookReceived extends WebhookEvent {}
