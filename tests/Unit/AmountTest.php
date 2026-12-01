<?php

declare(strict_types=1);

use RahulThalwal\LaravelRazorpay\Exceptions\RazorpayException;
use RahulThalwal\LaravelRazorpay\Support\Amount;

it('converts rupees to paise', function (float $rupees, int $paise): void {
    expect(Amount::toPaise($rupees))->toBe($paise);
})->with([
    'whole rupees' => [500.0, 50000],
    'with paise' => [499.99, 49999],
    'float artefact' => [19.99, 1999],
    'another float artefact' => [0.29, 29],
    'single paisa' => [0.01, 1],
    'large amount' => [123456.78, 12345678],
]);

it('converts paise back to rupees', function (): void {
    expect(Amount::toRupees(49999))->toBe(499.99)
        ->and(Amount::toRupees(100))->toBe(1.0);
});

it('rejects zero and negative amounts', function (float $amount): void {
    Amount::toPaise($amount);
})->with([0.0, -10.0])->throws(RazorpayException::class, 'greater than zero');
