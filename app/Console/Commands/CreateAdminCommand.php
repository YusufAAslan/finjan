<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class CreateAdminCommand extends Command
{
    protected $signature = 'finjan:create-admin
                            {--name= : Admin display name}
                            {--email= : Admin email}
                            {--password= : Admin password (omit to be prompted)}';

    protected $description = 'Create a production admin account without running demo seeders';

    public function handle(): int
    {
        $name = $this->option('name') ?: $this->ask('Admin name', 'مدير فنجان');
        $email = $this->option('email') ?: $this->ask('Admin email');
        $password = $this->option('password') ?: $this->secret('Admin password');
        $passwordConfirmation = $this->option('password') ?: $this->secret('Confirm password');

        try {
            validator(
                [
                    'name' => $name,
                    'email' => $email,
                    'password' => $password,
                    'password_confirmation' => $passwordConfirmation,
                ],
                [
                    'name' => ['required', 'string', 'max:255'],
                    'email' => ['required', 'email', 'max:255', 'unique:users,email'],
                    'password' => ['required', 'confirmed', Password::defaults()],
                ]
            )->validate();
        } catch (ValidationException $e) {
            foreach ($e->errors() as $messages) {
                foreach ($messages as $message) {
                    $this->error($message);
                }
            }

            return self::FAILURE;
        }

        $admin = new User;
        $admin->fill([
            'name' => $name,
            'email' => $email,
            'password' => $password,
        ]);
        $admin->role = 'admin';
        $admin->is_active = true;
        $admin->save();

        $this->info("Admin created: {$admin->email}");

        return self::SUCCESS;
    }
}
