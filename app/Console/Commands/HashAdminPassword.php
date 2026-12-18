<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class HashAdminPassword extends Command
{
    protected $signature = 'admin:hash-password {password? : Leave empty to be prompted (recommended)}';

    protected $description = 'Create a bcrypt hash for ADMIN_PASSWORD_HASH in .env';

    public function handle(): int
    {
        $password = $this->argument('password');

        if (! is_string($password) || $password === '') {
            $password = (string) $this->secret('New admin password (min. 10 characters)');
        }

        if (mb_strlen($password) < 10) {
            $this->error('The password must be at least 10 characters.');

            return self::FAILURE;
        }

        $this->newLine();
        $this->line('Add this line to your .env (keep the single quotes):');
        $this->newLine();
        $this->line("ADMIN_PASSWORD_HASH='".Hash::make($password)."'");
        $this->newLine();

        return self::SUCCESS;
    }
}
