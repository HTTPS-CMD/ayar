<?php

namespace App\Pricing\Data;

use Carbon\CarbonImmutable;

/** One price as a source reported it: symbol, price, time. */
final readonly class RawQuote
{
    public function __construct(
        public string $symbol,
        public float $price,
        public CarbonImmutable $at,
        public string $source,
    ) {}

    public function toArray(): array
    {
        return ['symbol' => $this->symbol, 'price' => $this->price, 'at' => $this->at->toIso8601String(), 'source' => $this->source];
    }

    public static function fromArray(array $a): self
    {
        return new self($a['symbol'], (float) $a['price'], CarbonImmutable::parse($a['at']), $a['source']);
    }
}
