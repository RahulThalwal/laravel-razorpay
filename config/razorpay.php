<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | API Credentials
    |--------------------------------------------------------------------------
    |
    | Your Razorpay key id and key secret. Generate them in the Razorpay
    | Dashboard under Account & Settings → API Keys. Use the "rzp_test_"
    | keys while developing and switch to "rzp_live_" keys in production.
    |
    */

    'key' => env('RAZORPAY_KEY_ID'),

    'secret' => env('RAZORPAY_KEY_SECRET'),

    /*
    |--------------------------------------------------------------------------
    | Webhook Secret
    |--------------------------------------------------------------------------
    |
    | The secret you entered when creating the webhook in the Razorpay
    | Dashboard. It is used to verify the X-Razorpay-Signature header.
    |
    */

    'webhook_secret' => env('RAZORPAY_WEBHOOK_SECRET'),

    /*
    |--------------------------------------------------------------------------
    | Default Currency
    |--------------------------------------------------------------------------
    */

    'currency' => env('RAZORPAY_CURRENCY', 'INR'),

    /*
    |--------------------------------------------------------------------------
    | Webhook Route
    |--------------------------------------------------------------------------
    |
    | The package registers a POST route at this path that receives webhooks.
    | Set the path to null to disable the route entirely. The route is always
    | excluded from CSRF verification and protected by signature checks.
    |
    | "middleware" is prepended to the signature-verification middleware.
    | "idempotency_ttl" is how long (in seconds) processed event ids are
    | remembered so duplicate deliveries are ignored. "cache_store" lets you
    | pick a specific cache store (null uses the default store).
    |
    */

    'webhook' => [
        'path' => env('RAZORPAY_WEBHOOK_PATH', 'razorpay/webhook'),
        'middleware' => [],
        'idempotency_ttl' => 60 * 60 * 24 * 7,
        'cache_store' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Database Storage
    |--------------------------------------------------------------------------
    |
    | When enabled, payment-related webhooks create or update rows in the
    | "razorpay_payments" table. Publish and run the migration first:
    |
    |   php artisan vendor:publish --tag=razorpay-migrations
    |   php artisan migrate
    |
    */

    'store_payments' => (bool) env('RAZORPAY_STORE_PAYMENTS', false),

    /*
    |--------------------------------------------------------------------------
    | Checkout Component Defaults
    |--------------------------------------------------------------------------
    |
    | Defaults for the <x-razorpay-checkout /> Blade component. Each value can
    | be overridden per component through attributes.
    |
    */

    'checkout' => [
        'callback_url' => env('RAZORPAY_CALLBACK_URL'),
        'name' => env('RAZORPAY_CHECKOUT_NAME', env('APP_NAME', 'Laravel')),
        'description' => null,
        'image' => null,
        'theme_color' => '#3399cc',
        'button_text' => 'Pay Now',
    ],

];
