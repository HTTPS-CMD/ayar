<?php

namespace App\Pricing;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * HTTP for price sources. Foreign APIs may be blocked from a server in Iran, so a source marked
 * "via relay" is fetched through the small Cloudflare Worker (relay/) outside Iran.
 */
class SourceHttp
{
    public function __construct(private bool $viaRelay = false) {}

    public function getJson(string $url, array $query = [], array $headers = []): array
    {
        if ($query !== []) {
            $url .= (str_contains($url, '?') ? '&' : '?').http_build_query($query);
        }

        $relay = config('services.prices.relay_url');
        if ($this->viaRelay && $relay) {
            $fwd = [];
            foreach ($headers as $k => $v) {
                $fwd['X-Fwd-'.$k] = $v;
            }
            $response = $this->client()
                ->withHeaders($fwd + ['X-Relay-Secret' => (string) config('services.prices.relay_secret')])
                ->get(rtrim($relay, '/').'/fetch', ['url' => $url]);
        } else {
            $response = $this->client()->withHeaders($headers)->get($url);
        }

        if (! $response->successful()) {
            throw new RuntimeException("HTTP {$response->status()} from ".parse_url($url, PHP_URL_HOST));
        }

        $json = $response->json();
        if (! is_array($json)) {
            throw new RuntimeException('Not JSON from '.parse_url($url, PHP_URL_HOST));
        }

        return $json;
    }

    private function client(): PendingRequest
    {
        return Http::timeout(8)->connectTimeout(4)->acceptJson()->withUserAgent('AyarPriceBot/1.0 (+https://ayarshemsh.ir)');
    }
}
