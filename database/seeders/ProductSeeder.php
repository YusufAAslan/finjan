<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * @deprecated Prefer MenuCatalogSeeder directly.
 * Kept so existing `db:seed` / docs that reference ProductSeeder still work.
 */
class ProductSeeder extends Seeder
{
    public function run(): void
    {
        // MenuCatalogSeeder already syncs categories + products.
        // No-op when called after CategorySeeder in DatabaseSeeder.
        if ($this->command?->getOutput()?->isVerbose()) {
            $this->command->line('ProductSeeder deferred to MenuCatalogSeeder.');
        }
    }
}
