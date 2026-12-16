<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\SetupCode;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CreateAdmin extends Command
{
    protected $signature = 'safeintake:admin';

    protected $description = 'Create or update the single administrator from ADMIN_EMAIL / ADMIN_PASSWORD in .env';

    public function handle(): int
    {
        $email = config('safeintake.admin.email');
        $password = config('safeintake.admin.password');

        if (! $email || ! $password) {
            $this->error('Set ADMIN_EMAIL and ADMIN_PASSWORD in .env first.');

            return self::FAILURE;
        }
        if (strlen($password) < 12) {
            $this->error('ADMIN_PASSWORD must be at least 12 characters long.');

            return self::FAILURE;
        }

        // A single administrator: any other account is removed.
        User::where('email', '!=', $email)->delete();

        User::updateOrCreate(
            ['email' => $email],
            ['name' => config('safeintake.admin.name'), 'password' => Hash::make($password)],
        );
        SetupCode::forget();

        $this->info("Administrator {$email} is ready (password stored as an Argon2id hash).");
        $this->warn('Now remove ADMIN_PASSWORD from your .env file.');

        return self::SUCCESS;
    }
}
