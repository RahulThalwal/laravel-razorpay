<?php

declare(strict_types=1);

namespace RahulThalwal\LaravelRazorpay;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use RahulThalwal\LaravelRazorpay\Http\Controllers\WebhookController;
use RahulThalwal\LaravelRazorpay\Http\Middleware\VerifyWebhookSignature;
use RahulThalwal\LaravelRazorpay\View\Components\Checkout;

final class RazorpayServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/razorpay.php', 'razorpay');

        $this->app->singleton(RazorpayClient::class, function (Application $app): RazorpayClient {
            /** @var array<string, mixed> $config */
            $config = $app['config']->get('razorpay', []);

            return new RazorpayClient(
                key: $config['key'] ?? null,
                secret: $config['secret'] ?? null,
                webhookSecret: $config['webhook_secret'] ?? null,
                currency: (string) ($config['currency'] ?? 'INR'),
            );
        });

        $this->app->alias(RazorpayClient::class, 'razorpay');
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'razorpay');

        Blade::component('razorpay-checkout', Checkout::class);

        $this->registerWebhookRoute();

        if ($this->app->runningInConsole()) {
            $this->registerPublishing();
        }
    }

    private function registerWebhookRoute(): void
    {
        $path = config('razorpay.webhook.path');

        if (blank($path)) {
            return;
        }

        $path = trim((string) $path, '/');

        // The route never uses the "web" group, but exclude it explicitly in
        // case the application adds that group through the config.
        ValidateCsrfToken::except([$path]);

        if ($this->app->routesAreCached()) {
            return;
        }

        Route::post($path, WebhookController::class)
            ->middleware([...(array) config('razorpay.webhook.middleware', []), VerifyWebhookSignature::class])
            ->name('razorpay.webhook');
    }

    private function registerPublishing(): void
    {
        $this->publishes([
            __DIR__.'/../config/razorpay.php' => config_path('razorpay.php'),
        ], 'razorpay-config');

        $this->publishesMigrations([
            __DIR__.'/../database/migrations' => database_path('migrations'),
        ], 'razorpay-migrations');

        $this->publishes([
            __DIR__.'/../resources/views' => resource_path('views/vendor/razorpay'),
        ], 'razorpay-views');
    }
}
