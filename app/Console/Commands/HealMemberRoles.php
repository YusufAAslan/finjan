<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class HealMemberRoles extends Command
{
    protected $signature   = 'finjan:heal-roles';
    protected $description = 'Assign the Spatie "member" role to any user whose legacy role column says "member" but has no Spatie role yet.';

    public function handle(): int
    {
        $users = User::where('role', 'member')
                     ->whereDoesntHave('roles')
                     ->get();

        if ($users->isEmpty()) {
            $this->info('✅ All member users already have a Spatie role assigned. Nothing to fix.');
            return self::SUCCESS;
        }

        $bar = $this->output->createProgressBar($users->count());
        $bar->start();

        foreach ($users as $user) {
            $user->assignRole('member');
            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        $this->info("✅ Assigned Spatie 'member' role to {$users->count()} user(s).");

        return self::SUCCESS;
    }
}
