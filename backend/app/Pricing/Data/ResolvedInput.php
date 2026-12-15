<?php

namespace App\Pricing\Data;

use Carbon\CarbonImmutable;

/** The value chosen for one raw symbol after fallback and outlier checks. */
final readonly class ResolvedInput
{
    /** @param list<string> $rejected sources dropped as outliers */
    public function __construct(
        public string $symbol,
        public float $price,
        public string $source,
        public CarbonImmutable $at,
        public bool $stale = false,
        public array $rejected = [],
    ) {}
}
