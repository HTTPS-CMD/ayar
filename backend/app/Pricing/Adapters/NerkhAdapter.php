<?php

namespace App\Pricing\Adapters;

use App\Pricing\Data\RawQuote;
use App\Pricing\SourceHttp;
use App\Pricing\Sym;
use Carbon\CarbonImmutable;
use IntlDateFormatter;
use RuntimeException;

/**
 * nerkh.io (docs.nerkh.io), V2: one call returns every gold, coin, currency and crypto price.
 * Iranian prices are in toman; the ounce is in dollars. Each item carries its own Jalali update time (Tehran).
 *
 * nerkh rounds the ounces to a whole dollar (silver: 42), so they only stand in when gold-api.com, the preferred ounce
 * source, cannot be reached (it is blocked from servers in Iran unless the relay is set up). gold-api has priority 1.
 */
class NerkhAdapter implements PriceAdapter
{
    public const KEY = 'nerkh';

    /** section => [nerkh symbol => our symbol] */
    public const MAP = [
        'gold' => [
            'GOLD18K' => Sym::GOLD18_IRT,
            'GOLD24K' => Sym::GOLD24_IRT,
            'MESGHAL' => Sym::MESGHAL_IRT,
            'OUNCE' => Sym::XAU_USD,
            'OUNCE_SILVER' => Sym::XAG_USD,
            'SEKE_EMAMI' => Sym::COIN_EMAMI_IRT,
            'SEKE_BAHAR' => Sym::COIN_BAHAR_IRT,
            'SEKE_NIM' => Sym::COIN_NIM_IRT,
            'SEKE_ROB' => Sym::COIN_ROB_IRT,
            'SEKE_1G' => Sym::COIN_GERAMI_IRT,
            'SEKE_PRS200' => Sym::PARSIAN_200_IRT,
            'SEKE_PRS500' => Sym::PARSIAN_500_IRT,
        ],
        'currency' => [
            'USD' => Sym::USD_IRT,
            'EUR' => Sym::EUR_IRT,
            'GBP' => Sym::GBP_IRT,
            'AED' => Sym::AED_IRT,
            'TRY' => Sym::TRY_IRT,
            'CNY' => Sym::CNY_IRT,
        ],
        'crypto' => [
            'USDT' => Sym::USDT_IRT,
            'BTC' => Sym::BTC_IRT,
            'ETH' => Sym::ETH_IRT,
        ],
    ];

    public function fetch(SourceHttp $http): array
    {
        $token = config('services.prices.nerkh_token') ?: throw new RuntimeException('nerkh: no NERKH_API_TOKEN');
        $base = rtrim((string) config('services.prices.nerkh_base_url', 'https://api.nerkh.io'), '/');

        $data = $http->getJson("{$base}/v2/prices/json/all", [], ['Authorization' => "Bearer {$token}"])['data'] ?? null;
        if (! is_array($data) || ($data['status'] ?? null) !== 200) {
            throw new RuntimeException('nerkh: bad response');
        }

        $fallbackAt = isset($data['timestamp']) ? CarbonImmutable::createFromTimestamp((int) $data['timestamp']) : CarbonImmutable::now();
        $out = [];
        foreach (self::MAP as $section => $symbols) {
            foreach ($symbols as $code => $symbol) {
                $item = $data[$section][$code] ?? null;
                $price = (float) ($item['current'] ?? 0);
                if ($price > 0) {
                    $out[] = new RawQuote($symbol, $price, self::jalali($item['update'] ?? null) ?? $fallbackAt, self::KEY);
                }
            }
        }

        return $out ?: throw new RuntimeException('nerkh: no known symbols in response');
    }

    /** "1405-09-25 17:56:40" (Jalali, Tehran) → a moment in time. Null when it does not parse. */
    public static function jalali(?string $value): ?CarbonImmutable
    {
        if (! $value) {
            return null;
        }
        $fmt = new IntlDateFormatter('en_US@calendar=persian', IntlDateFormatter::NONE, IntlDateFormatter::NONE, 'Asia/Tehran', IntlDateFormatter::TRADITIONAL, 'yyyy-MM-dd HH:mm:ss');
        $fmt->setLenient(false);
        $ts = $fmt->parse($value);

        return $ts === false ? null : CarbonImmutable::createFromTimestamp((int) $ts);
    }
}
