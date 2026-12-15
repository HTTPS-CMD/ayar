<?php

namespace App\Pricing\Adapters;

use App\Pricing\Data\RawQuote;
use App\Pricing\SourceHttp;

interface PriceAdapter
{
    /**
     * Fetch the latest prices. Throws on a failed or malformed response.
     *
     * @return list<RawQuote>
     */
    public function fetch(SourceHttp $http): array;
}
