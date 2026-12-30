<?php

namespace App\Pricing;

use App\Pricing\Adapters\PriceAdapter;
use InvalidArgumentException;

class SourceRegistry
{
    /** adapter key => class. Add a new source here and as a row in price_sources. */
    public const ADAPTERS = [
        Adapters\GoldApiAdapter::KEY => Adapters\GoldApiAdapter::class,
        Adapters\NobitexAdapter::KEY => Adapters\NobitexAdapter::class,
        Adapters\PriceDbAdapter::KEY => Adapters\PriceDbAdapter::class,
        Adapters\MetalpriceApiAdapter::KEY => Adapters\MetalpriceApiAdapter::class,
        Adapters\GoldApiIoAdapter::KEY => Adapters\GoldApiIoAdapter::class,
        Adapters\NerkhAdapter::KEY => Adapters\NerkhAdapter::class,
    ];

    public function make(string $key): PriceAdapter
    {
        $class = self::ADAPTERS[$key] ?? throw new InvalidArgumentException("Unknown price source [{$key}]");

        return app($class);
    }
}
