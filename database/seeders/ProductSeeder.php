<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $arabicCoffee = Category::where('slug', 'arabic-coffee')->first()?->id;
        $espresso     = Category::where('slug', 'espresso')->first()?->id;
        $cold         = Category::where('slug', 'cold-drinks')->first()?->id;
        $pastries     = Category::where('slug', 'pastries')->first()?->id;

        $products = [
            // ── Arabic & Syrian Coffee ─────────────────────────────────────────
            [
                'category_id'    => $arabicCoffee,
                'name_ar'        => 'قهوة دمشقية',
                'name_en'        => 'Damascene Coffee',
                'description_ar' => 'قهوة عربية أصيلة بالهيل والزعفران، محضّرة بالطريقة الدمشقية التقليدية.',
                'description_en' => 'Authentic Arabic coffee with cardamom and saffron, prepared the traditional Damascene way.',
                'price'          => 18.00,
                'is_featured'    => true,
                'sort_order'     => 1,
            ],
            [
                'category_id'    => $arabicCoffee,
                'name_ar'        => 'قهوة البيضاء',
                'name_en'        => 'White Coffee',
                'description_ar' => 'قهوة شامية خفيفة بنكهة الزهورات وماء الورد.',
                'description_en' => 'Light Levantine coffee with orange blossom and rose water.',
                'price'          => 16.00,
                'is_featured'    => false,
                'sort_order'     => 2,
            ],
            [
                'category_id'    => $arabicCoffee,
                'name_ar'        => 'قهوة الميرمية',
                'name_en'        => 'Sage Coffee',
                'description_ar' => 'مزيج فريد من البن وعشبة الميرمية الجبلية السورية.',
                'description_en' => 'Unique blend of coffee and Syrian mountain sage.',
                'price'          => 17.00,
                'is_featured'    => true,
                'sort_order'     => 3,
            ],
            // ── Espresso & Drinks ──────────────────────────────────────────────
            [
                'category_id'    => $espresso,
                'name_ar'        => 'إسبريسو مضاعف',
                'name_en'        => 'Double Espresso',
                'description_ar' => 'جرعتان مركّزتان من أجود حبوب البن.',
                'description_en' => 'Two concentrated shots of the finest coffee beans.',
                'price'          => 14.00,
                'is_featured'    => false,
                'sort_order'     => 1,
            ],
            [
                'category_id'    => $espresso,
                'name_ar'        => 'كابيتشينو الهيل',
                'name_en'        => 'Cardamom Cappuccino',
                'description_ar' => 'كابيتشينو كلاسيكي بلمسة الهيل العربية.',
                'description_en' => 'Classic cappuccino with a touch of Arabic cardamom.',
                'price'          => 20.00,
                'is_featured'    => true,
                'sort_order'     => 2,
            ],
            [
                'category_id'    => $espresso,
                'name_ar'        => 'لاتيه الورد',
                'name_en'        => 'Rose Latte',
                'description_ar' => 'لاتيه ناعم بماء الورد وبتلات الورد الطبيعية.',
                'description_en' => 'Velvety latte with rose water and natural rose petals.',
                'price'          => 22.00,
                'is_featured'    => true,
                'sort_order'     => 3,
            ],
            // ── Cold Drinks ────────────────────────────────────────────────────
            [
                'category_id'    => $cold,
                'name_ar'        => 'قهوة مثلجة دمشقية',
                'name_en'        => 'Damascene Iced Coffee',
                'description_ar' => 'القهوة الدمشقية محضّرة على الثلج لإنعاش صيفي أصيل.',
                'description_en' => 'Damascene coffee poured over ice for an authentic summer refresh.',
                'price'          => 22.00,
                'is_featured'    => false,
                'sort_order'     => 1,
            ],
            [
                'category_id'    => $cold,
                'name_ar'        => 'فرابيه القرفة',
                'name_en'        => 'Cinnamon Frappé',
                'description_ar' => 'مشروب مثلج بنكهة القرفة الحلوة والبن.',
                'description_en' => 'Blended iced drink with sweet cinnamon and coffee.',
                'price'          => 25.00,
                'is_featured'    => true,
                'sort_order'     => 2,
            ],
            // ── Pastries & Sweets ──────────────────────────────────────────────
            [
                'category_id'    => $pastries,
                'name_ar'        => 'معمول الفستق',
                'name_en'        => 'Pistachio Ma\'amoul',
                'description_ar' => 'حلوى شامية تقليدية محشوة بالفستق الحلبي الطازج.',
                'description_en' => 'Traditional Levantine pastry stuffed with fresh Aleppo pistachios.',
                'price'          => 12.00,
                'is_featured'    => true,
                'sort_order'     => 1,
            ],
            [
                'category_id'    => $pastries,
                'name_ar'        => 'بقلاوة بالعسل',
                'name_en'        => 'Honey Baklava',
                'description_ar' => 'طبقات رقيقة من العجين والجوز مغمورة بشراب العسل.',
                'description_en' => 'Delicate layers of dough and walnuts drenched in honey syrup.',
                'price'          => 15.00,
                'is_featured'    => false,
                'sort_order'     => 2,
            ],
            [
                'category_id'    => $pastries,
                'name_ar'        => 'كنافة نابلسية',
                'name_en'        => 'Nabulsi Kunafa',
                'description_ar' => 'كنافة بالجبن العكاوي والقشطة، محضّرة على الطريقة الأصيلة.',
                'description_en' => 'Kunafa with Akkawi cheese and cream, prepared in the traditional way.',
                'price'          => 28.00,
                'is_featured'    => true,
                'sort_order'     => 3,
            ],
        ];

        foreach ($products as $product) {
            Product::create(array_merge($product, ['is_active' => true]));
        }
    }
}
