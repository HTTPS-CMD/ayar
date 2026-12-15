<?php

namespace App\Pricing\Adapters;

use App\Pricing\Data\RawQuote;
use App\Pricing\SourceHttp;
use App\Pricing\Sym;
use Carbon\CarbonImmutable;
use RuntimeException;

/** Nobitex public market stats: USDT price in rial (converted to toman). */
class NobitexAdapter implements PriceAdapter
{
    public const KEY = 'nobitex';

    public function fetch(SourceHttp $http): array
    {
        $json = $http->getJson('https://apiv2.nobitex.ir/market/stats', ['srcCurrency' => 'usdt', 'dstCurrency' => 'rls']);
        $stats = $json['stats']['usdt-rls'] ?? null;
        $rial = (float) ($stats['latest'] ?? 0);
        if (($json['status'] ?? null) !== 'ok' || $rial <= 0) {
            throw new RuntimeException('nobitex: bad response');
        }

        return [new RawQuote(Sym::USDT_IRT, $rial / 10, CarbonImmutable::now(), self::KEY)];
    }
}
