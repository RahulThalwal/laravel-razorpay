<?php

declare(strict_types=1);

namespace RahulThalwal\LaravelRazorpay\Support;

use RahulThalwal\LaravelRazorpay\Exceptions\RazorpayException;

/**
 * Converts between major currency units (rupees) and the subunits
 * (paise) that the Razorpay API expects.
 *
 * Assumes a currency with two decimal places, which covers INR and most
 * currencies Razorpay supports.
 */
final class Amount
{
    /**
     * Convert rupees to paise, e.g. 499.99 → 49999.
     *
     * @throws RazorpayException when the amount is not positive
     */
    public static function toPaise(float $rupees): int
    {
        if ($rupees <= 0) {
            throw RazorpayException::invalidAmount($rupees);
        }

        // Round first to avoid float artefacts such as 19.99 * 100 = 1998.9999...
        return (int) round($rupees * 100);
    }

    /**
     * Convert paise to rupees, e.g. 49999 → 499.99.
     */
    public static function toRupees(int $paise): float
    {
        return round($paise / 100, 2);
    }
}
