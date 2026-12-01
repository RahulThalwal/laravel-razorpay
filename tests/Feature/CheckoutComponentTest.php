<?php

declare(strict_types=1);

use RahulThalwal\LaravelRazorpay\Tests\TestCase;
use Razorpay\Api\Order;

it('renders the checkout button and script for an order entity', function (): void {
    $order = entity(Order::class, ['id' => 'order_ABC123', 'entity' => 'order', 'amount' => 49999, 'currency' => 'INR']);

    $view = $this->blade(
        '<x-razorpay-checkout :order="$order" callback-url="https://shop.test/payments/callback" name="Acme Store" />',
        ['order' => $order],
    );

    $view->assertSee('https://checkout.razorpay.com/v1/checkout.js', false)
        ->assertSee('Pay Now')
        ->assertSee(TestCase::KEY)
        ->assertSee('order_ABC123')
        ->assertSee('49999')
        ->assertSee('Acme Store')
        ->assertSee('https:\/\/shop.test\/payments\/callback', false)
        ->assertSee('class="razorpay-checkout-button"', false);
});

it('accepts an order array and uses config defaults', function (): void {
    config([
        'razorpay.checkout.callback_url' => 'https://shop.test/default-callback',
        'razorpay.checkout.button_text' => 'Buy now',
    ]);

    $this->blade('<x-razorpay-checkout :order="$order" />', ['order' => ['id' => 'order_XYZ', 'amount' => 100]])
        ->assertSee('order_XYZ')
        ->assertSee('Buy now')
        ->assertSee('https:\/\/shop.test\/default-callback', false);
});

it('uses slot content and extra attributes for the button', function (): void {
    $this->blade(
        '<x-razorpay-checkout :order="$order" class="btn btn-primary">Pay ₹1</x-razorpay-checkout>',
        ['order' => ['id' => 'order_XYZ', 'amount' => 100]],
    )
        ->assertSee('Pay ₹1')
        ->assertSee('razorpay-checkout-button btn btn-primary');
});

it('passes prefill details to checkout', function (): void {
    $this->blade(
        '<x-razorpay-checkout :order="$order" :prefill="[\'email\' => \'buyer@example.com\']" />',
        ['order' => ['id' => 'order_XYZ', 'amount' => 100]],
    )->assertSee('buyer@example.com');
});

it('requires an order with an id and amount', function (): void {
    $this->blade('<x-razorpay-checkout :order="$order" />', ['order' => ['amount' => 100]]);
})->throws(Exception::class, 'requires an order');
