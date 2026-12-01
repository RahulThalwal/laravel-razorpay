<?php

declare(strict_types=1);

namespace RahulThalwal\LaravelRazorpay\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use RahulThalwal\LaravelRazorpay\Support\Amount;

/**
 * @property int $id
 * @property string|null $order_id
 * @property string $payment_id
 * @property int $amount Amount in paise.
 * @property string $currency
 * @property string|null $status
 * @property string|null $method
 * @property string|null $email
 * @property string|null $contact
 * @property array<string, mixed> $notes
 * @property array<string, mixed> $payload
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 */
class RazorpayPayment extends Model
{
    protected $table = 'razorpay_payments';

    protected $fillable = [
        'order_id',
        'payment_id',
        'amount',
        'currency',
        'status',
        'method',
        'email',
        'contact',
        'notes',
        'payload',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'notes' => 'array',
            'payload' => 'array',
        ];
    }

    /**
     * The amount in rupees (major units).
     */
    public function amountInRupees(): float
    {
        return Amount::toRupees($this->amount);
    }

    public function isCaptured(): bool
    {
        return $this->status === 'captured';
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeCaptured(Builder $query): void
    {
        $query->where('status', 'captured');
    }
}
