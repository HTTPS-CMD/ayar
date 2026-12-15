<?php

namespace App\Pricing\Adapters;

use App\Pricing\Data\RawQuote;
use App\Pricing\SourceHttp;
use App\Pricing\Sym;
use Carbon\CarbonImmutable;
use Throwable;

/**
 * PriceDB (api.priceto.day): tgju prices every 30 minutes in market hours. Free, no key, MIT.
 * Iranian prices come in rial and are converted to toman.
 */
class PriceDbAdapter implements PriceAdapter
{
    public const KEY = 'pricedb';

    /** path => [symbol, divisor] */
    public const MAP = [
        'irr/usd' => [Sym::USD_IRT, 10],
        'irr/euro' => [Sym::EUR_IRT, 10],
        'irr/gbp' => [Sym::GBP_IRT, 10],
        'irr/aed' => [Sym::AED_IRT, 10],
        'irr/tether' => [Sym::USDT_IRT, 10],
        'irr/gold-18k' => [Sym::GOLD18_IRT, 10],
        'irr/gold-24k' => [Sym::GOLD24_IRT, 10],
        'irr/gold-miskal' => [Sym::MESGHAL_IRT, 10],
        'irr/coin-emami' => [Sym::COIN_EMAMI_IRT, 10],
        'usd/gold-ounce' => [Sym::XAU_USD, 1],
        'usd/silver-ounce' => [Sym::XAG_USD, 1],
    ];

    public function fetch(SourceHttp $http): array
    {
        $out = [];
        $errors = 0;
        foreach (self::MAP as $path => [$symbol, $div]) {
            try {
                $json = $http->getJson("https://api.priceto.day/v1/latest/{$path}");
                if (($json['success'] ?? false) && ($json['price'] ?? 0) > 0) {
                    $out[] = new RawQuote($symbol, $json['price'] / $div, CarbonImmutable::parse($json['time']), self::KEY);
                } else {
                    $errors++;
                }
            } catch (Throwable) {
                $errors++;
            }
        }

        if ($out === []) {
            throw new \RuntimeException("pricedb: all {$errors} requests failed");
        }

        return $out;
    }
}
