<?php

namespace App\Admin;

use App\Pricing\PriceService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Redis;
use Laravel\Horizon\Contracts\MasterSupervisorRepository;
use Throwable;

/** The admin's system page: clearing caches, backups and a health check of each moving part. */
class SiteMaintenance
{
    public const BACKUP_DIR = 'app/backups';

    /**
     * Empties the application cache and Laravel's compiled caches, then rebuilds them in production.
     * The live prices are kept, so the site never shows an empty board while the next refresh runs.
     */
    public function clearCache(): void
    {
        $keep = [];
        foreach ([PriceService::RAW_KEY, PriceService::SNAPSHOT_KEY] as $key) {
            $keep[$key] = Cache::get($key);
        }

        Artisan::call('optimize:clear');
        Cache::flush();

        foreach (array_filter($keep, fn ($v) => $v !== null) as $key => $value) {
            Cache::forever($key, $value);
        }
        if (app()->isProduction()) {
            Artisan::call('optimize');
        }
    }

    public function backupNow(): bool
    {
        return Artisan::call('db:backup') === 0;
    }

    /** @return list<array{name:string, size:int, at:int}> newest first */
    public function backups(): array
    {
        $dir = storage_path(self::BACKUP_DIR);
        if (! is_dir($dir)) {
            return [];
        }

        return collect(File::files($dir))
            ->filter(fn ($f) => str_ends_with($f->getFilename(), '.dump'))
            ->map(fn ($f) => ['name' => $f->getFilename(), 'size' => $f->getSize(), 'at' => $f->getMTime()])
            ->sortByDesc('at')->values()->all();
    }

    public function backupPath(string $name): ?string
    {
        if (! preg_match('/^ayar-[0-9-]+\.dump$/', $name)) {
            return null;
        }
        $path = storage_path(self::BACKUP_DIR.'/'.$name);

        return is_file($path) ? $path : null;
    }

    /** @return list<array{label:string, state:string, value:string, note:string}> state: ok, warn, bad */
    public function health(): array
    {
        $checks = [];

        $checks[] = $this->check('پایگاه داده', function () {
            $bytes = DB::selectOne('select pg_database_size(current_database()) as s')->s;

            return ['ok', 'در دسترس', 'حجم '.$this->bytes((int) $bytes)];
        });

        $checks[] = $this->check('کش (Redis)', function () {
            $token = bin2hex(random_bytes(4));
            Cache::put('health.ping', $token, 10);

            return Cache::get('health.ping') === $token ? ['ok', 'پاسخ می‌دهد', 'نشست‌ها و صف هم روی همین Redis هستند'] : ['bad', 'پاسخ نمی‌دهد', ''];
        });

        $checks[] = $this->check('صف کارها (Horizon)', function () {
            if (! interface_exists(MasterSupervisorRepository::class)) {
                return ['warn', 'نصب نیست', ''];
            }
            $masters = app(MasterSupervisorRepository::class)->all();
            $waiting = (int) Redis::connection()->llen('queues:default');

            return $masters ? ['ok', 'در حال کار', DashboardFa::n($waiting).' کار در صف'] : ['bad', 'متوقف', 'ایمیل و اعلان‌ها ارسال نمی‌شوند'];
        });

        $checks[] = $this->check('زمان‌بندی (قیمت‌ها)', function () {
            $last = DB::table('price_sources')->where('is_enabled', true)->max('last_fetched_at');
            if (! $last) {
                return ['bad', 'هنوز اجرا نشده', ''];
            }
            $age = \Carbon\Carbon::parse($last)->diffInSeconds(now(), absolute: true);

            return [$age < 120 ? 'ok' : ($age < 900 ? 'warn' : 'bad'), 'آخرین دریافت '.\Carbon\Carbon::parse($last)->locale('fa')->diffForHumans(), 'هر ۱۵ ثانیه بررسی می‌شود'];
        });

        $checks[] = $this->check('منابع قیمت', function () {
            $rows = DB::table('price_sources')->where('is_enabled', true)->get(['key', 'failures']);
            $failing = $rows->where('failures', '>', 0)->pluck('key');

            return [$failing->isEmpty() ? 'ok' : ($failing->count() < $rows->count() ? 'warn' : 'bad'),
                DashboardFa::n($rows->count() - $failing->count()).' از '.DashboardFa::n($rows->count()).' سالم',
                $failing->isEmpty() ? 'همه پاسخ می‌دهند' : 'با خطا: '.$failing->implode('، ')];
        });

        $checks[] = $this->check('آخرین پشتیبان', function () {
            $last = $this->backups()[0] ?? null;
            if (! $last) {
                return ['bad', 'پشتیبانی نیست', 'هر شب ساعت ۴ ساخته می‌شود'];
            }
            $hours = (time() - $last['at']) / 3600;

            return [$hours < 26 ? 'ok' : 'warn', \Carbon\Carbon::createFromTimestamp($last['at'])->locale('fa')->diffForHumans(), $this->bytes($last['size'])];
        });

        $checks[] = $this->check('فضای دیسک', function () {
            $free = disk_free_space(storage_path());
            $total = disk_total_space(storage_path()) ?: 1;
            $pct = $free / $total;

            return [$pct > .15 ? 'ok' : ($pct > .05 ? 'warn' : 'bad'), $this->bytes((int) $free).' آزاد', DashboardFa::n(round($pct * 100)).'٪ از کل'];
        });

        $checks[] = $this->check('نسخه‌ها', fn () => ['ok', 'Laravel '.app()->version(), 'PHP '.PHP_VERSION.' · '.(app()->isProduction() ? 'production' : app()->environment())]);

        return $checks;
    }

    private function check(string $label, callable $fn): array
    {
        try {
            [$state, $value, $note] = $fn();
        } catch (Throwable $e) {
            [$state, $value, $note] = ['bad', 'خطا', mb_substr($e->getMessage(), 0, 120)];
        }

        return ['label' => $label, 'state' => $state, 'value' => $value, 'note' => $note];
    }

    public function bytes(int $b): string
    {
        $units = ['بایت', 'کیلوبایت', 'مگابایت', 'گیگابایت', 'ترابایت'];
        $i = 0;
        while ($b >= 1024 && $i < 4) {
            $b /= 1024;
            $i++;
        }

        return DashboardFa::n(number_format($b, $i ? 1 : 0)).' '.$units[$i];
    }
}
