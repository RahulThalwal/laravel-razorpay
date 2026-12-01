<?php

declare(strict_types=1);

namespace RahulThalwal\LaravelRazorpay\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use RahulThalwal\LaravelRazorpay\Facades\Razorpay;
use RahulThalwal\LaravelRazorpay\RazorpayServiceProvider;

abstract class TestCase extends Orchestra
{
    public const KEY = 'rzp_test_1234567890';

    public const SECRET = 'test_key_secret';

    public const WEBHOOK_SECRET = 'test_webhook_secret';

    protected function getPackageProviders($app): array
    {
        return [RazorpayServiceProvider::class];
    }

    protected function getPackageAliases($app): array
    {
        return ['Razorpay' => Razorpay::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('razorpay.key', self::KEY);
        $app['config']->set('razorpay.secret', self::SECRET);
        $app['config']->set('razorpay.webhook_secret', self::WEBHOOK_SECRET);
        $app['config']->set('cache.default', 'array');

        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
    }
}
