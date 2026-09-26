<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            MenuCatalogSeeder::class,
            RewardSeeder::class,
        ]);

        // Demo admin/staff/member accounts — never on production.
        if (! app()->environment('production')) {
            $this->call(UserSeeder::class);
        }
    }
}
