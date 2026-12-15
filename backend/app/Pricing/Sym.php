<?php

namespace App\Pricing;

/** Raw input symbols the adapters deliver. Every Iranian price is in toman. */
final class Sym
{
    public const XAU_USD = 'XAU_USD';
    public const XAG_USD = 'XAG_USD';
    public const USDT_IRT = 'USDT_IRT';
    public const USD_IRT = 'USD_IRT';
    public const EUR_IRT = 'EUR_IRT';
    public const GBP_IRT = 'GBP_IRT';
    public const AED_IRT = 'AED_IRT';
    public const GOLD18_IRT = 'GOLD18_IRT';
    public const GOLD24_IRT = 'GOLD24_IRT';
    public const MESGHAL_IRT = 'MESGHAL_IRT';
    public const COIN_EMAMI_IRT = 'COIN_EMAMI_IRT';

    public const TROY_OUNCE_GRAMS = 31.1035;
    public const OUNCES_PER_KILO = 32.1507;
    public const MESGHAL_GRAMS = 4.6083;
}
