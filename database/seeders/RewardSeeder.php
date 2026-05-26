<?php

namespace Database\Seeders;

use App\Models\Reward;
use Illuminate\Database\Seeder;

class RewardSeeder extends Seeder
{
    public function run(): void
    {
        $rewards = [
            ['name_ar' => 'قهوة مجانية',        'name_en' => 'Free Coffee',         'description_ar' => 'استمتع بأي قهوة مجاناً',             'description_en' => 'Enjoy any coffee for free',              'points_required' => 100],
            ['name_ar' => 'خصم 20٪',            'name_en' => '20% Discount',        'description_ar' => 'خصم 20٪ على طلبك القادم',            'description_en' => '20% off your next order',                'points_required' => 150],
            ['name_ar' => 'حلوى مجانية',        'name_en' => 'Free Pastry',         'description_ar' => 'معجنات شرقية مجانية من قائمتنا',     'description_en' => 'A free oriental pastry from our menu',   'points_required' => 200],
            ['name_ar' => 'طقم فنجان الفاخر',   'name_en' => 'Fingan Premium Kit',  'description_ar' => 'طقم فنجان قهوة فاخر هدية خاصة',     'description_en' => 'A premium coffee cup set as a gift',     'points_required' => 500],
        ];

        foreach ($rewards as $reward) {
            Reward::updateOrCreate(['name_en' => $reward['name_en']], array_merge($reward, ['is_active' => true]));
        }
    }
}
