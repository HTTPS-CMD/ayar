<?php

namespace App\Sms;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Sends template SMS through Kavenegar or MeliPayamak (or the log, locally).
 * Templates must be approved in the provider's panel; their ids live in config/services.php.
 *
 * Templates used: otp (token = code), order_paid (token = order code), admin_new_order (token = order code, token2 = total).
 */
class SmsSender
{
    public function __construct(private string $driver, private array $config) {}

    public static function fromConfig(): self
    {
        return new self((string) config('services.sms.driver', 'log'), (array) config('services.sms'));
    }

    /** @param list<string> $tokens values for the template placeholders, in order */
    public function send(string $mobile, string $template, array $tokens): void
    {
        match ($this->driver) {
            'kavenegar' => $this->kavenegar($mobile, $template, $tokens),
            'melipayamak' => $this->melipayamak($mobile, $template, $tokens),
            'log' => Log::info("SMS to {$mobile} [{$template}]: ".implode(' | ', $tokens)),
            default => throw new RuntimeException("Unknown SMS driver [{$this->driver}]"),
        };
    }

    public function notifyAdmins(string $template, array $tokens): void
    {
        foreach (array_filter(explode(',', (string) ($this->config['admin_mobiles'] ?? ''))) as $mobile) {
            try {
                $this->send(trim($mobile), $template, $tokens);
            } catch (\Throwable $e) {
                Log::warning("Admin SMS failed: {$e->getMessage()}");
            }
        }
    }

    private function kavenegar(string $mobile, string $template, array $tokens): void
    {
        $name = $this->config['kavenegar']['templates'][$template] ?? throw new RuntimeException("No Kavenegar template for [{$template}]");
        $query = ['receptor' => $mobile, 'template' => $name];
        foreach (array_values($tokens) as $i => $t) {
            $query[$i === 0 ? 'token' : 'token'.($i + 1)] = str_replace(' ', '‌', (string) $t); // tokens cannot contain spaces
        }
        $res = Http::timeout(10)->asForm()->post("https://api.kavenegar.com/v1/{$this->config['kavenegar']['key']}/verify/lookup.json", $query);
        if (! $res->successful() || $res->json('return.status') !== 200) {
            throw new RuntimeException('Kavenegar: '.($res->json('return.message') ?? $res->status()));
        }
    }

    private function melipayamak(string $mobile, string $template, array $tokens): void
    {
        $bodyId = $this->config['melipayamak']['templates'][$template] ?? throw new RuntimeException("No MeliPayamak template for [{$template}]");
        $res = Http::timeout(10)->post("https://console.melipayamak.com/api/send/shared/{$this->config['melipayamak']['key']}", [
            'bodyId' => (int) $bodyId, 'to' => $mobile, 'args' => array_map('strval', array_values($tokens)),
        ]);
        if (! $res->successful() || ! $res->json('recId')) {
            throw new RuntimeException('MeliPayamak: '.($res->json('status') ?? $res->status()));
        }
    }
}
