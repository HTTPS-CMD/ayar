<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PruneTicks extends Command
{
    protected $signature = 'prices:prune {--days=90 : Keep ticks this many days; candles are kept forever}';

    protected $description = 'Delete old price ticks (candles stay)';

    public function handle(): int
    {
        $n = DB::table('price_ticks')->where('at', '<', now()->subDays((int) $this->option('days')))->delete();
        $this->info("{$n} ticks deleted.");

        return self::SUCCESS;
    }
}
