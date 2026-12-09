<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CreateAdminCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'admin:create
        {--name= : Administrator full name}
        {--email= : Administrator email address}
        {--password= : Administrator password}';

    /**
     * The console command description.
     */
    protected $description = 'Create a new administrator account or promote an existing user to admin';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $emailInput = $this->option('email') ?: $this->ask('Admin email address');
        $email = Str::lower(trim((string) $emailInput));

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Email address is invalid.');

            return self::FAILURE;
        }

        $existing = User::where('email', $email)->first();

        if ($existing !== null) {
            $existing->forceFill([
                'is_admin' => true,
                'email_verified_at' => $existing->email_verified_at ?? now(),
            ])->save();

            $this->info("Existing user {$email} has been promoted to admin.");

            return self::SUCCESS;
        }

        $name = trim((string) ($this->option('name') ?: $this->ask('Admin name', 'Administrator')));
        $password = (string) ($this->option('password') ?: $this->secret('Admin password (min 8 characters)'));

        if (strlen($password) < 8) {
            $this->error('Password must be at least 8 characters.');

            return self::FAILURE;
        }

        User::create([
            'name' => $name !== '' ? $name : 'Administrator',
            'email' => $email,
            'password' => Hash::make($password),
            'is_admin' => true,
            'email_verified_at' => now(),
        ]);

        $this->info("Admin account {$email} created successfully.");

        return self::SUCCESS;
    }
}
