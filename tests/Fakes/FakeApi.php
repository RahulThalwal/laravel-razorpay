<?php

declare(strict_types=1);

namespace RahulThalwal\LaravelRazorpay\Tests\Fakes;

use Razorpay\Api\Api;
use RuntimeException;

/**
 * A Razorpay Api whose entity accessors ($api->order, $api->payment, ...)
 * return the given test doubles instead of real HTTP-backed entities.
 * Touching any other entity fails loudly, so tests never hit the network.
 */
final class FakeApi extends Api
{
    /**
     * @param  array<string, object>  $entities
     */
    public function __construct(private readonly array $entities = [])
    {
        parent::__construct('rzp_test_fake', 'fake_secret');
    }

    public function __get($name)
    {
        return $this->entities[$name]
            ?? throw new RuntimeException("Unexpected Razorpay API access: [{$name}] was not faked.");
    }
}
