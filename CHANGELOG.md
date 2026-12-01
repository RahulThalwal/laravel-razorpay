# Changelog

All notable changes to `laravel-razorpay` will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.0.0] - 2026-12-01

### Added

- `RazorpayClient` singleton and `Razorpay` facade wrapping the official `razorpay/razorpay` SDK.
- `createOrder()`, `fetchPayment()`, `capturePayment()` and `refund()` with automatic rupee → paise conversion.
- `verifyPayment()` and `verifyWebhookSignature()` using constant-time HMAC comparison.
- `api()` escape hatch to the underlying `Razorpay\Api\Api` instance.
- `RazorpayException` with actionable messages for missing credentials and invalid amounts.
- Auto-registered, CSRF-exempt webhook route with signature-verification middleware.
- `WebhookReceived`, `PaymentCaptured`, `PaymentFailed`, `OrderPaid` and `RefundProcessed` events.
- Idempotent webhook processing keyed on the `X-Razorpay-Event-Id` header.
- Optional `razorpay_payments` table, publishable migration and `RazorpayPayment` model.
- `<x-razorpay-checkout>` Blade component.
- Support for PHP 8.2–8.4 and Laravel 11, 12 and 13.

[Unreleased]: https://github.com/rahulthalwal/laravel-razorpay/compare/v1.0.0...HEAD
[1.0.0]: https://github.com/rahulthalwal/laravel-razorpay/releases/tag/v1.0.0
