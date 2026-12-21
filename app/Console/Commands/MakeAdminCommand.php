<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class MakeAdminCommand extends Command
{
    protected $signature = 'printlab:admin
        {email : Email used to sign in to /admin}
        {--name= : Display name for a new account}
        {--revoke : Remove admin access instead of granting it}';

    protected $description = 'Create or update a PrintLab admin account for the /admin panel';

    public function handle(): int
    {
        $email = strtolower(trim((string) $this->argument('email')));

        if (Validator::make(['email' => $email], ['email' => ['required', 'email']])->fails()) {
            $this->error('Invalid email address.');

            return self::FAILURE;
        }

        $user = User::query()->where('email', $email)->first();

        if ($this->option('revoke')) {
            if ($user === null) {
                $this->error("No account with email {$email}.");

                return self::FAILURE;
            }

            $user->forceFill(['is_admin' => false])->save();
            $this->info("Admin access removed for {$email}.");

            return self::SUCCESS;
        }

        // The password is read from the terminal, never from arguments or shell history.
        $password = (string) $this->secret('Password (at least 12 characters)');

        if (mb_strlen($password) < 12) {
            $this->error('Password must be at least 12 characters.');

            return self::FAILURE;
        }

        if ($password !== (string) $this->secret('Repeat password')) {
            $this->error('Passwords do not match.');

            return self::FAILURE;
        }

        $user ??= new User(['email' => $email]);
        $user->name = (string) ($this->option('name') ?: ($user->name ?: 'Admin'));
        $user->password = Hash::make($password);
        $user->forceFill(['is_admin' => true])->save();

        $this->info("Admin access granted. Sign in at ".url('/admin')." with {$email}.");

        return self::SUCCESS;
    }
}
