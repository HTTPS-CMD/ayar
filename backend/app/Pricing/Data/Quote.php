<?php

namespace App\Pricing\Data;

use Carbon\CarbonImmutable;

/** A final price of one instrument, as published to the site. */
final readonly class Quote
{
    public function __construct(
        public string $slug,
        public float $price,
        public string $origin,          // override, formula, or the source key
        public CarbonImmutable $at,     // time of the oldest input it was built from
        public bool $stale = false,
        public ?float $bubble = null,   // vs. the global price, e.g. 0.012 = 1.2%
    ) {}
}
