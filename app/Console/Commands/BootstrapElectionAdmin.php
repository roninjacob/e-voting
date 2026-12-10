<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

#[Signature('app:bootstrap-election-admin')]
#[Description('Create the first election administrator with credentials entered locally')]
class BootstrapElectionAdmin extends Command
{
    public function handle(): int
    {
        if (User::query()->where('role', 'admin')->exists()) {
            $this->error('An administrator account already exists.');

            return self::FAILURE;
        }

        $name = trim((string) $this->ask('Administrator name'));
        $email = mb_strtolower(trim((string) $this->ask('Administrator school email')));
        $validator = Validator::make(
            ['name' => $name, 'email' => $email],
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            ]
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $password = $this->secret('Password (minimum 16 characters)');
        $confirmation = $this->secret('Confirm password');

        if (! is_string($password) || strlen($password) < 16) {
            $this->error('The password must be at least 16 characters long.');

            return self::FAILURE;
        }

        if (! is_string($confirmation) || ! hash_equals($password, $confirmation)) {
            $this->error('The passwords did not match.');

            return self::FAILURE;
        }

        if (! $this->confirm("Create the administrator account for {$email}?", false)) {
            $this->comment('Administrator creation cancelled.');

            return self::SUCCESS;
        }

        User::create([
            'name' => $name,
            'email' => $email,
            'email_verified_at' => now(),
            'password' => $password,
            'role' => 'admin',
            'is_verified' => true,
            'is_active' => true,
        ]);

        $this->info('Administrator created. Sign in through /admin/login.');

        return self::SUCCESS;
    }
}
