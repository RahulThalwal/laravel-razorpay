<?php

declare(strict_types=1);

namespace RahulThalwal\LaravelRazorpay\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Illuminate\View\Component;
use InvalidArgumentException;
use RahulThalwal\LaravelRazorpay\RazorpayClient;
use Razorpay\Api\Entity;

/**
 * <x-razorpay-checkout :order="$order" />
 *
 * Renders a button that opens Razorpay Checkout for the given order. On
 * success, the payment id, order id and signature are POSTed (with a CSRF
 * token) to the callback URL. Without a callback URL, a "razorpay:success"
 * DOM event is dispatched on the button instead.
 */
final class Checkout extends Component
{
    public readonly string $id;

    /** @var array<string, mixed> */
    public readonly array $options;

    public readonly ?string $callbackUrl;

    public readonly string $buttonText;

    /**
     * @param  Entity|array<string, mixed>  $order  An order returned by Razorpay::createOrder() (or its array form).
     * @param  array<string, string>  $prefill  Customer details: name, email, contact.
     * @param  array<string, scalar>  $notes
     */
    public function __construct(
        RazorpayClient $razorpay,
        Entity|array $order,
        ?string $callbackUrl = null,
        ?string $name = null,
        ?string $description = null,
        ?string $image = null,
        array $prefill = [],
        array $notes = [],
        ?string $themeColor = null,
        ?string $buttonText = null,
    ) {
        $order = $order instanceof Entity ? $order->toArray() : $order;

        if (empty($order['id']) || empty($order['amount'])) {
            throw new InvalidArgumentException('The Razorpay checkout component requires an order with an "id" and "amount".');
        }

        $this->id = 'razorpay-checkout-'.Str::lower(Str::random(8));
        $this->callbackUrl = $callbackUrl ?? config('razorpay.checkout.callback_url');
        $this->buttonText = $buttonText ?? (string) config('razorpay.checkout.button_text', 'Pay Now');

        $this->options = array_filter([
            'key' => $razorpay->key(),
            'amount' => (int) $order['amount'],
            'currency' => $order['currency'] ?? $razorpay->currency(),
            'order_id' => $order['id'],
            'name' => $name ?? config('razorpay.checkout.name'),
            'description' => $description ?? config('razorpay.checkout.description'),
            'image' => $image ?? config('razorpay.checkout.image'),
            'prefill' => $prefill,
            'notes' => $notes,
            'theme' => ['color' => $themeColor ?? config('razorpay.checkout.theme_color', '#3399cc')],
        ], fn (mixed $value): bool => $value !== null && $value !== []);
    }

    public function csrfToken(): ?string
    {
        return app()->bound('session') ? csrf_token() : null;
    }

    public function render(): View
    {
        return view('razorpay::components.checkout');
    }
}
