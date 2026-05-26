<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name_ar' => 'القهوة العربية والسورية', 'name_en' => 'Arabic & Syrian Coffee', 'slug' => 'arabic-coffee',   'icon' => '☕', 'sort_order' => 1],
            ['name_ar' => 'الإسبريسو والمشروبات',   'name_en' => 'Espresso & Drinks',       'slug' => 'espresso',        'icon' => '🫗', 'sort_order' => 2],
            ['name_ar' => 'المشروبات الباردة',       'name_en' => 'Cold Drinks',              'slug' => 'cold-drinks',     'icon' => '🧊', 'sort_order' => 3],
            ['name_ar' => 'الحلويات والمعجنات',      'name_en' => 'Pastries & Sweets',        'slug' => 'pastries',        'icon' => '🥐', 'sort_order' => 4],
        ];

        foreach ($categories as $cat) {
            Category::updateOrCreate(['slug' => $cat['slug']], $cat);
        }
    }
}
