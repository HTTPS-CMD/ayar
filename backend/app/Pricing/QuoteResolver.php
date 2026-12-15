<?php

namespace App\Pricing;

use App\Pricing\Data\Candidate;
use App\Pricing\Data\ResolvedInput;
use Carbon\CarbonImmutable;

/**
 * Picks one value per raw symbol from several sources.
 *
 * 1. Only fresh quotes count (younger than the source's stale_after).
 * 2. With three or more fresh quotes, any quote further than max_deviation from their median is dropped.
 * 3. The remaining quote from the source with the best (lowest) priority wins.
 * 4. With no fresh quote, the most recent one is used and marked stale, so the site can say how old it is.
 */
class QuoteResolver
{
    /**
     * @param  array<string, list<Candidate>>  $candidates  symbol => candidates
     * @return array<string, ResolvedInput>
     */
    public function resolve(array $candidates, float $maxDeviation, ?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();
        $out = [];

        foreach ($candidates as $symbol => $list) {
            if ($list === []) {
                continue;
            }

            $fresh = array_values(array_filter(
                $list,
                fn (Candidate $c) => $c->quote->at->diffInSeconds($now, true) <= $c->staleAfterSeconds && $c->quote->price > 0,
            ));

            $rejected = [];
            if (count($fresh) >= 3) {
                $median = $this->median(array_map(fn (Candidate $c) => $c->quote->price, $fresh));
                $kept = [];
                foreach ($fresh as $c) {
                    if (abs($c->quote->price / $median - 1) > $maxDeviation) {
                        $rejected[] = $c->quote->source;
                    } else {
                        $kept[] = $c;
                    }
                }
                $fresh = $kept;
            }

            if ($fresh !== []) {
                usort($fresh, fn (Candidate $a, Candidate $b) => [$a->priority, $b->quote->at] <=> [$b->priority, $a->quote->at]);
                $best = $fresh[0]->quote;
                $out[$symbol] = new ResolvedInput($symbol, $best->price, $best->source, $best->at, false, $rejected);

                continue;
            }

            usort($list, fn (Candidate $a, Candidate $b) => $b->quote->at <=> $a->quote->at);
            $latest = $list[0]->quote;
            $out[$symbol] = new ResolvedInput($symbol, $latest->price, $latest->source, $latest->at, true, $rejected);
        }

        return $out;
    }

    /** @param list<float> $values */
    private function median(array $values): float
    {
        sort($values);
        $n = count($values);
        $mid = intdiv($n, 2);

        return $n % 2 ? $values[$mid] : ($values[$mid - 1] + $values[$mid]) / 2;
    }
}
