<?php

namespace App\Pricing\Adapters;

use App\Pricing\Data\RawQuote;
use App\Pricing\SourceHttp;
use App\Pricing\Sym;
use Carbon\CarbonImmutable;
use RuntimeException;

/** GoldAPI.io: free key via Google sign-in (GOLDAPI_KEY). Not tested with a real key yet. */
class GoldApiIoAdapter implements PriceAdapter
{
    public const KEY = 'goldapi_io';

    public function fetch(SourceHttp $http): array
    {
        $key = config('services.prices.goldapi_key') ?: throw new RuntimeException('goldapi.io: no key');
        $out = [];
        foreach (['XAU' => Sym::XAU_USD, 'XAG' => Sym::XAG_USD] as $metal => $symbol) {
            $json = $http->getJson("https://www.goldapi.io/api/{$metal}/USD", [], ['x-access-token' => $key]);
            $price = (float) ($json['price'] ?? 0);
            if ($price > 0) {
                $out[] = new RawQuote($symbol, $price, CarbonImmutable::createFromTimestamp($json['timestamp'] ?? time()), self::KEY);
            }
        }

        return $out ?: throw new RuntimeException('goldapi.io: bad response');
    }
}
