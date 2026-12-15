<?php

use App\Pricing\Data\Candidate;
use App\Pricing\Data\RawQuote;
use App\Pricing\QuoteResolver;
use Carbon\CarbonImmutable;

function cand(string $source, float $price, int $priority, int $ageSeconds = 0, int $staleAfter = 180): Candidate
{
    $now = CarbonImmutable::parse('2026-12-15 12:00:00');

    return new Candidate(new RawQuote('XAG_USD', $price, $now->subSeconds($ageSeconds), $source), $priority, $staleAfter);
}

$now = CarbonImmutable::parse('2026-12-15 12:00:00');

it('takes the fresh source with the best priority', function () use ($now) {
    $r = (new QuoteResolver)->resolve(['XAG_USD' => [cand('b', 40.1, 2), cand('a', 40.0, 1)]], 0.03, $now)['XAG_USD'];

    expect($r->source)->toBe('a')->and($r->price)->toBe(40.0)->and($r->stale)->toBeFalse();
});

it('falls back to the next source when the first is stale', function () use ($now) {
    $r = (new QuoteResolver)->resolve(['XAG_USD' => [cand('a', 40.0, 1, ageSeconds: 600), cand('b', 40.2, 2)]], 0.03, $now)['XAG_USD'];

    expect($r->source)->toBe('b')->and($r->stale)->toBeFalse();
});

it('drops a source too far from the median of the others', function () use ($now) {
    $r = (new QuoteResolver)->resolve(['XAG_USD' => [cand('a', 55.0, 1), cand('b', 40.0, 2), cand('c', 40.3, 3)]], 0.03, $now)['XAG_USD'];

    expect($r->source)->toBe('b')->and($r->rejected)->toBe(['a']);
});

it('uses the latest stale value when nothing is fresh, and says so', function () use ($now) {
    $r = (new QuoteResolver)->resolve(['XAG_USD' => [cand('a', 40.0, 1, ageSeconds: 900), cand('b', 41.0, 2, ageSeconds: 400)]], 0.03, $now)['XAG_USD'];

    expect($r->source)->toBe('b')->and($r->stale)->toBeTrue();
});
