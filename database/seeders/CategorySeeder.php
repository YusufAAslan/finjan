<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * @deprecated Prefer MenuCatalogSeeder directly.
 * Kept so existing `db:seed` / docs that reference CategorySeeder still work.
 */
class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $this->call(MenuCatalogSeeder::class);
    }
}
