<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

use function Laravel\Prompts\password;

class CreateAdmin extends Command
{
    protected $signature = 'ayar:admin {email} {name=مدیر} {--mobile=} {--password= : Only for scripts; otherwise you are asked}';

    protected $description = 'Create or update an admin who can sign in to /admin';

    public function handle(): int
    {
        $password = $this->option('password') ?: password('رمز عبور', required: true, validate: fn ($v) => strlen($v) < 10 ? 'حداقل ۱۰ کاراکتر' : null);

        $user = User::updateOrCreate(
            ['email' => $this->argument('email')],
            ['name' => $this->argument('name'), 'mobile' => $this->option('mobile'), 'password' => $password],
        );
        $user->forceFill(['is_admin' => true])->save();
        $this->info("Admin ready: {$user->email}");

        return self::SUCCESS;
    }
}
