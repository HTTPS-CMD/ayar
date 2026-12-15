<?php

namespace App\Pricing\Adapters;

use App\Pricing\Data\RawQuote;
use App\Pricing\SourceHttp;
use App\Pricing\Sym;
use Carbon\CarbonImmutable;
use RuntimeException;

/** MetalpriceAPI: free plan with a key (METALPRICEAPI_KEY). Not tested with a real key yet. */
class MetalpriceApiAdapter implements PriceAdapter
{
    public const KEY = 'metalpriceapi';

    public function fetch(SourceHttp $http): array
    {
        $key = config('services.prices.metalpriceapi_key') ?: throw new RuntimeException('metalpriceapi: no key');
        $json = $http->getJson('https://api.metalpriceapi.com/v1/latest', ['api_key' => $key, 'base' => 'USD', 'currencies' => 'XAU,XAG']);
        $at = CarbonImmutable::createFromTimestamp($json['timestamp'] ?? time());
        $out = [];
        foreach (['XAU' => Sym::XAU_USD, 'XAG' => Sym::XAG_USD] as $metal => $symbol) {
            $price = (float) ($json['rates']["USD{$metal}"] ?? 0);
            if ($price <= 0 && ($json['rates'][$metal] ?? 0) > 0) {
                $price = 1 / $json['rates'][$metal];
            }
            if ($price > 0) {
                $out[] = new RawQuote($symbol, $price, $at, self::KEY);
            }
        }

        return $out ?: throw new RuntimeException('metalpriceapi: bad response');
    }
}
