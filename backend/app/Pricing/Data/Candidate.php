<?php

namespace App\Pricing\Data;

/** A raw quote plus what the resolver needs to know about its source. */
final readonly class Candidate
{
    public function __construct(
        public RawQuote $quote,
        public int $priority,
        public int $staleAfterSeconds,
    ) {}
}
