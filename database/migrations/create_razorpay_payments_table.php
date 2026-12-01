<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('razorpay_payments', function (Blueprint $table): void {
            $table->id();
            $table->string('order_id')->nullable()->index();
            $table->string('payment_id')->unique();
            $table->unsignedBigInteger('amount')->comment('Amount in paise');
            $table->string('currency', 3)->default('INR');
            $table->string('status')->nullable()->index();
            $table->string('method')->nullable();
            $table->string('email')->nullable();
            $table->string('contact')->nullable();
            $table->json('notes')->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('razorpay_payments');
    }
};
