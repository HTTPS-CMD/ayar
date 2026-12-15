<?php

namespace App\Pricing\Adapters;

use App\Pricing\Data\RawQuote;
use App\Pricing\SourceHttp;
use App\Pricing\Sym;
use Carbon\CarbonImmutable;
use RuntimeException;

/** gold-api.com: spot ounce of gold and silver in USD. Free, no key. */
class GoldApiAdapter implements PriceAdapter
{
    public const KEY = 'gold_api';

    public function fetch(SourceHttp $http): array
    {
        $out = [];
        foreach (['XAU' => Sym::XAU_USD, 'XAG' => Sym::XAG_USD] as $metal => $symbol) {
            $json = $http->getJson("https://api.gold-api.com/price/{$metal}");
            $price = (float) ($json['price'] ?? 0);
            if ($price <= 0) {
                throw new RuntimeException("gold-api: bad price for {$metal}");
            }
            $out[] = new RawQuote($symbol, $price, CarbonImmutable::parse($json['updatedAt'] ?? 'now'), self::KEY);
        }

        return $out;
    }
}
