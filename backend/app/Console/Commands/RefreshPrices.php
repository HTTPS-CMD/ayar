<?php

namespace App\Console\Commands;

use App\Pricing\PriceService;
use Illuminate\Console\Command;

class RefreshPrices extends Command
{
    protected $signature = 'prices:refresh {--force : Fetch every enabled source now, ignoring intervals}';

    protected $description = 'Fetch due price sources, compute all prices and broadcast the changes';

    public function handle(PriceService $prices): int
    {
        foreach ($prices->collect((bool) $this->option('force')) as $key => $error) {
            $error ? $this->warn("✗ {$key}: {$error}") : $this->line("✓ {$key}");
        }

        $changed = $prices->publish();
        $this->info(count($changed).' prices changed');

        return self::SUCCESS;
    }
}
