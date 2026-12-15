<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

class BackupDatabase extends Command
{
    protected $signature = 'db:backup {--keep=14 : Days of backups to keep}';

    protected $description = 'pg_dump the database to storage/app/backups and delete old dumps';

    public function handle(): int
    {
        $c = config('database.connections.pgsql');
        $dir = storage_path('app/backups');
        File::ensureDirectoryExists($dir);
        $file = $dir.'/ayar-'.now()->format('Y-m-d-His').'.dump';

        $process = new Process(
            ['pg_dump', '-Fc', '-h', $c['host'], '-p', (string) $c['port'], '-U', $c['username'], '-f', $file, $c['database']],
            null,
            ['PGPASSWORD' => (string) $c['password']],
            null,
            600,
        );
        $process->run();
        if (! $process->isSuccessful()) {
            $this->error($process->getErrorOutput());

            return self::FAILURE;
        }

        $cutoff = now()->subDays((int) $this->option('keep'))->getTimestamp();
        foreach (File::files($dir) as $f) {
            if ($f->getMTime() < $cutoff) {
                File::delete($f->getPathname());
            }
        }
        $this->info("Backup written: {$file}");

        return self::SUCCESS;
    }
}
