<?php

declare(strict_types=1);

use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use RahulThalwal\LaravelRazorpay\Exceptions\RazorpayException;
use RahulThalwal\LaravelRazorpay\Facades\Razorpay;
use RahulThalwal\LaravelRazorpay\Http\Middleware\VerifyWebhookSignature;
use RahulThalwal\LaravelRazorpay\RazorpayClient;
use RahulThalwal\LaravelRazorpay\RazorpayServiceProvider;
use RahulThalwal\LaravelRazorpay\Tests\TestCase;
use Razorpay\Api\Api;

it('merges the package config with sensible defaults', function (): void {
    expect(config('razorpay.key'))->toBe(TestCase::KEY)
        ->and(config('razorpay.secret'))->toBe(TestCase::SECRET)
        ->and(config('razorpay.webhook_secret'))->toBe(TestCase::WEBHOOK_SECRET)
        ->and(config('razorpay.currency'))->toBe('INR')
        ->and(config('razorpay.webhook.path'))->toBe('razorpay/webhook')
        ->and(config('razorpay.webhook.middleware'))->toBe([])
        ->and(config('razorpay.store_payments'))->toBeFalse();
});

it('binds the client as a singleton and exposes it through the facade', function (): void {
    $client = app(RazorpayClient::class);

    expect($client)->toBe(app(RazorpayClient::class))
        ->and(app('razorpay'))->toBe($client)
        ->and(Razorpay::getFacadeRoot())->toBe($client)
        ->and(Razorpay::key())->toBe(TestCase::KEY)
        ->and(Razorpay::api())->toBeInstanceOf(Api::class);
});

it('throws a clear exception when API keys are missing', function (): void {
    config(['razorpay.key' => null, 'razorpay.secret' => null]);
    app()->forgetInstance(RazorpayClient::class);
    Razorpay::clearResolvedInstance(RazorpayClient::class);

    Razorpay::api();
})->throws(RazorpayException::class, 'RAZORPAY_KEY_ID and RAZORPAY_KEY_SECRET');

it('registers the webhook route with the signature middleware', function (): void {
    $route = Route::getRoutes()->getByName('razorpay.webhook');

    expect($route)->not->toBeNull()
        ->and($route->uri())->toBe('razorpay/webhook')
        ->and($route->methods())->toContain('POST')
        ->and($route->gatherMiddleware())->toContain(VerifyWebhookSignature::class)
        ->and($route->gatherMiddleware())->not->toContain('web');
});

it('excludes the webhook route from CSRF verification', function (): void {
    $neverVerify = (new ReflectionProperty(ValidateCsrfToken::class, 'neverVerify'))->getValue();

    expect($neverVerify)->toContain('razorpay/webhook');
});

it('registers publishable config, migrations and views', function (string $tag): void {
    expect(ServiceProvider::pathsToPublish(RazorpayServiceProvider::class, $tag))->not->toBeEmpty();
})->with(['razorpay-config', 'razorpay-migrations', 'razorpay-views']);
