<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Production-safe bilingual menu catalog for Finjan Cafe.
 *
 * Idempotent: safe to re-run. Matches products by category slug + English name.
 * Placeholder SYP prices — review and adjust in the admin panel before service.
 *
 * Usage:
 *   php artisan db:seed --class=MenuCatalogSeeder
 */
class MenuCatalogSeeder extends Seeder
{
    /** @var list<int> */
    private array $syncedProductIds = [];

    /** @var list<string> */
    private array $syncedCategorySlugs = [];

    public function run(): void
    {
        DB::transaction(function (): void {
            $this->seedTea();
            $this->seedHotCoffee();
            $this->seedIcedCoffee();
            $this->seedCocktails();
            $this->seedFridgeDrinks();
            $this->seedWaffles();
            $this->seedToast();
            $this->seedMilkshakes();
            $this->seedIceCream();
            $this->seedFruitSalads();
            $this->seedSportsDrinks();

            Category::query()
                ->whereNotIn('slug', $this->syncedCategorySlugs)
                ->update(['is_active' => false]);

            Product::query()
                ->whereIn('category_id', Category::query()->whereIn('slug', $this->syncedCategorySlugs)->pluck('id'))
                ->whereNotIn('id', $this->syncedProductIds)
                ->update(['is_active' => false]);
        });

        $this->command?->info(sprintf(
            'Menu catalog synced: %d categories, %d products (inactive leftovers deactivated).',
            count($this->syncedCategorySlugs),
            count($this->syncedProductIds)
        ));
        $this->command?->warn('Review product prices in admin — seeded values are SYP placeholders.');
    }

    private function category(string $slug, string $nameAr, string $nameEn, string $icon, int $sort): Category
    {
        $this->syncedCategorySlugs[] = $slug;

        return Category::updateOrCreate(
            ['slug' => $slug],
            [
                'name_ar' => $nameAr,
                'name_en' => $nameEn,
                'icon' => $icon,
                'sort_order' => $sort,
                'is_active' => true,
            ]
        );
    }

    /**
     * @param  list<array{
     *     name_ar: string,
     *     name_en: string,
     *     description_ar: string,
     *     description_en: string,
     *     price: float|int,
     *     is_featured?: bool,
     *     sort_order: int
     * }>  $items
     */
    private function products(Category $category, array $items): void
    {
        foreach ($items as $item) {
            $product = Product::updateOrCreate(
                [
                    'category_id' => $category->id,
                    'name_en' => $item['name_en'],
                ],
                [
                    'name_ar' => $item['name_ar'],
                    'description_ar' => $item['description_ar'],
                    'description_en' => $item['description_en'],
                    'price' => $item['price'],
                    'is_featured' => $item['is_featured'] ?? false,
                    'is_active' => true,
                    'sort_order' => $item['sort_order'],
                ]
            );

            $this->syncedProductIds[] = $product->id;
        }
    }

    private function seedTea(): void
    {
        $category = $this->category('tea', 'الشاي', 'Tea', '🍵', 1);

        $this->products($category, [
            [
                'name_ar' => 'شاي أحمر',
                'name_en' => 'Black Tea',
                'description_ar' => 'شاي أحمر كلاسيكي منقوع بعناية، يُقدَّم ساخناً.',
                'description_en' => 'Classic black tea steeped carefully and served hot.',
                'price' => 12000,
                'sort_order' => 1,
            ],
            [
                'name_ar' => 'شاي أخضر',
                'name_en' => 'Green Tea',
                'description_ar' => 'شاي أخضر خفيف ومنعش، مثالي في أي وقت.',
                'description_en' => 'Light and refreshing green tea, perfect any time of day.',
                'price' => 12000,
                'sort_order' => 2,
            ],
            [
                'name_ar' => 'كركديه',
                'name_en' => 'Hibiscus Tea',
                'description_ar' => 'مشروب كركديه غني بلونه ونكهته الحامضة المنعشة.',
                'description_en' => 'Vibrant hibiscus infusion with a bright, tart finish.',
                'price' => 14000,
                'is_featured' => true,
                'sort_order' => 3,
            ],
            [
                'name_ar' => 'شاي أخضر بالقرفة',
                'name_en' => 'Green Tea with Cinnamon',
                'description_ar' => 'شاي أخضر مع عيدان القرفة لدِفء وتوازن لطيف.',
                'description_en' => 'Green tea infused with cinnamon sticks for gentle warmth.',
                'price' => 15000,
                'sort_order' => 4,
            ],
            [
                'name_ar' => 'شاي أخضر بالزنجبيل',
                'name_en' => 'Green Tea with Ginger',
                'description_ar' => 'شاي أخضر مع زنجبيل طازج لنكهة دافئة ومنعشة.',
                'description_en' => 'Green tea with fresh ginger for a warm, zesty cup.',
                'price' => 15000,
                'sort_order' => 5,
            ],
            [
                'name_ar' => 'شاي أخضر بالنعناع',
                'name_en' => 'Green Tea with Mint',
                'description_ar' => 'شاي أخضر مع أوراق النعناع الطازج.',
                'description_en' => 'Green tea with fresh mint leaves.',
                'price' => 15000,
                'is_featured' => true,
                'sort_order' => 6,
            ],
            [
                'name_ar' => 'شاي أخضر بالليمون',
                'name_en' => 'Green Tea with Lemon',
                'description_ar' => 'شاي أخضر مع شرائح الليمون الطازج.',
                'description_en' => 'Green tea brightened with fresh lemon slices.',
                'price' => 15000,
                'sort_order' => 7,
            ],
            [
                'name_ar' => 'زهورات شامية',
                'name_en' => 'Shami Herbal Blend',
                'description_ar' => 'خليط أعشاب شامية تقليدي بنكهة عطرية مميزة.',
                'description_en' => 'Traditional Levantine herbal blend with an aromatic profile.',
                'price' => 16000,
                'is_featured' => true,
                'sort_order' => 8,
            ],
            [
                'name_ar' => 'آيس تي فنجان',
                'name_en' => 'Finjan Iced Tea',
                'description_ar' => 'شاي مثلج خاص بفنجان، منعش ومثلّج بعناية.',
                'description_en' => 'Finjan signature iced tea — chilled and refreshing.',
                'price' => 18000,
                'is_featured' => true,
                'sort_order' => 9,
            ],
            [
                'name_ar' => 'شاي كرك',
                'name_en' => 'Karak Tea',
                'description_ar' => 'شاي كرك بالحليب والبهارات على الطريقة الخليجية.',
                'description_en' => 'Spiced karak tea with milk, prepared the Gulf way.',
                'price' => 18000,
                'is_featured' => true,
                'sort_order' => 10,
            ],
            [
                'name_ar' => 'سحلب',
                'name_en' => 'Sahlab',
                'description_ar' => 'سحلب دسم بنكهة الحليب والقرفة والمكسرات حسب التقديم.',
                'description_en' => 'Creamy sahlab with milk, cinnamon, and classic toppings.',
                'price' => 20000,
                'sort_order' => 11,
            ],
            [
                'name_ar' => 'كمون وليمون',
                'name_en' => 'Cumin & Lemon',
                'description_ar' => 'مشروب كمون وليمون دافئ، خفيف ومفيد.',
                'description_en' => 'Warm cumin and lemon infusion — light and soothing.',
                'price' => 14000,
                'sort_order' => 12,
            ],
        ]);
    }

    private function seedHotCoffee(): void
    {
        $category = $this->category('hot-coffee', 'القهوة الساخنة', 'Hot Coffee', '☕', 2);

        $this->products($category, [
            [
                'name_ar' => 'إسبريسو',
                'name_en' => 'Espresso',
                'description_ar' => 'شوت إسبريسو واحد (25–30 مل) بنكهات مركّزة ومتوازنة.',
                'description_en' => 'Single espresso shot (25–30 ml) with a concentrated, balanced profile.',
                'price' => 15000,
                'sort_order' => 1,
            ],
            [
                'name_ar' => 'دبل إسبريسو',
                'name_en' => 'Double Espresso',
                'description_ar' => 'شوتان إسبريسو (حوالي 50–60 مل) لقوة مضاعفة.',
                'description_en' => 'Two espresso shots (approx. 50–60 ml) for a fuller cup.',
                'price' => 18000,
                'sort_order' => 2,
            ],
            [
                'name_ar' => 'أمريكانو',
                'name_en' => 'Americano',
                'description_ar' => '1–2 شوت إسبريسو مع 90–150 مل ماء ساخن.',
                'description_en' => '1–2 espresso shots lengthened with 90–150 ml hot water.',
                'price' => 18000,
                'sort_order' => 3,
            ],
            [
                'name_ar' => 'لونغ بلاك',
                'name_en' => 'Long Black',
                'description_ar' => 'ماء ساخن 100–150 مل مع 1–2 شوت إسبريسو فوقه للحفاظ على الكريمة.',
                'description_en' => '100–150 ml hot water topped with 1–2 espresso shots to preserve crema.',
                'price' => 18000,
                'sort_order' => 4,
            ],
            [
                'name_ar' => 'كابتشينو',
                'name_en' => 'Cappuccino',
                'description_ar' => 'شوت إسبريسو مع 100–120 مل حليب ورغوة؛ كاكاو أو قرفة اختياري.',
                'description_en' => 'Espresso with 100–120 ml steamed milk and foam; cocoa or cinnamon optional.',
                'price' => 25000,
                'is_featured' => true,
                'sort_order' => 5,
            ],
            [
                'name_ar' => 'لاتيه',
                'name_en' => 'Latte',
                'description_ar' => '1–2 شوت إسبريسو مع 180–220 مل حليب وطبقة رغوة خفيفة.',
                'description_en' => '1–2 espresso shots with 180–220 ml milk and a light foam layer.',
                'price' => 28000,
                'is_featured' => true,
                'sort_order' => 6,
            ],
            [
                'name_ar' => 'فلات وايت',
                'name_en' => 'Flat White',
                'description_ar' => 'شوتان إسبريسو مع 120–150 مل حليب وميكروفوم ناعمة.',
                'description_en' => 'Double espresso with 120–150 ml milk and silky microfoam.',
                'price' => 28000,
                'sort_order' => 7,
            ],
            [
                'name_ar' => 'كورتادو',
                'name_en' => 'Cortado',
                'description_ar' => 'إسبريسو مع 40–50 مل حليب ساخن ورغوة خفيفة جداً.',
                'description_en' => 'Espresso cut with 40–50 ml warm milk and a touch of foam.',
                'price' => 22000,
                'sort_order' => 8,
            ],
            [
                'name_ar' => 'إسبريسو ماكياتو',
                'name_en' => 'Espresso Macchiato',
                'description_ar' => 'إسبريسو معلّم بملعقة أو ملعقتين من رغوة الحليب.',
                'description_en' => 'Espresso “stained” with one or two spoons of milk foam.',
                'price' => 18000,
                'sort_order' => 9,
            ],
            [
                'name_ar' => 'لاتيه ماكياتو',
                'name_en' => 'Latte Macchiato',
                'description_ar' => '180–220 مل حليب مع رغوة، يُصب فوقه شوت إسبريسو.',
                'description_en' => '180–220 ml milk and foam layered with a poured espresso shot.',
                'price' => 28000,
                'sort_order' => 10,
            ],
            [
                'name_ar' => 'موكا',
                'name_en' => 'Mocha',
                'description_ar' => '1–2 إسبريسو مع 15–20 غ صوص شوكولا و150–180 مل حليب؛ كريمة وكاكاو اختياري.',
                'description_en' => '1–2 espresso shots, 15–20 g chocolate sauce, 150–180 ml milk; whipped cream optional.',
                'price' => 32000,
                'is_featured' => true,
                'sort_order' => 11,
            ],
            [
                'name_ar' => 'وايت موكا',
                'name_en' => 'White Mocha',
                'description_ar' => '1–2 إسبريسو مع 20 غ شوكولا بيضاء و150–180 مل حليب.',
                'description_en' => '1–2 espresso shots with 20 g white chocolate and 150–180 ml milk.',
                'price' => 32000,
                'sort_order' => 12,
            ],
            [
                'name_ar' => 'فانيلا لاتيه',
                'name_en' => 'Vanilla Latte',
                'description_ar' => '1–2 إسبريسو مع 15–20 مل سيروب فانيلا و180 مل حليب.',
                'description_en' => '1–2 espresso shots, 15–20 ml vanilla syrup, and 180 ml milk.',
                'price' => 30000,
                'sort_order' => 13,
            ],
            [
                'name_ar' => 'كراميل لاتيه',
                'name_en' => 'Caramel Latte',
                'description_ar' => '1–2 إسبريسو مع 15–20 مل سيروب فانيلا و15–20 مل سيروب كراميل و180 مل حليب.',
                'description_en' => '1–2 espresso shots with vanilla syrup, caramel syrup (15–20 ml each), and 180 ml milk.',
                'price' => 32000,
                'is_featured' => true,
                'sort_order' => 14,
            ],
            [
                'name_ar' => 'بندق لاتيه',
                'name_en' => 'Hazelnut Latte',
                'description_ar' => '1–2 إسبريسو مع 15–20 مل سيروب بندق و180 مل حليب.',
                'description_en' => '1–2 espresso shots with 15–20 ml hazelnut syrup and 180 ml milk.',
                'price' => 32000,
                'sort_order' => 15,
            ],
            [
                'name_ar' => 'فستق لاتيه',
                'name_en' => 'Pistachio Latte',
                'description_ar' => '1–2 إسبريسو مع 20 غ صوص/كريمة فستق و180 مل حليب.',
                'description_en' => '1–2 espresso shots with 20 g pistachio cream/sauce and 180 ml milk.',
                'price' => 35000,
                'is_featured' => true,
                'sort_order' => 16,
            ],
            [
                'name_ar' => 'قرفة لاتيه',
                'name_en' => 'Cinnamon Latte',
                'description_ar' => 'إسبريسو مع 15 مل سيروب فانيلا وحليب ورشة قرفة.',
                'description_en' => 'Espresso with 15 ml vanilla syrup, milk, and a dusting of cinnamon.',
                'price' => 30000,
                'sort_order' => 17,
            ],
            [
                'name_ar' => 'سولتد كراميل لاتيه',
                'name_en' => 'Salted Caramel Latte',
                'description_ar' => 'إسبريسو مع سيروب كراميل وحليب ورشة ملح خفيفة وكراميل للتزيين.',
                'description_en' => 'Espresso, caramel syrup, milk, a hint of salt, and caramel drizzle.',
                'price' => 34000,
                'sort_order' => 18,
            ],
            [
                'name_ar' => 'أفوجاتو إيطالي',
                'name_en' => 'Affogato Italy',
                'description_ar' => 'كرة آيس كريم فانيلا تُغمر بشوت إسبريسو ساخن.',
                'description_en' => 'A scoop of vanilla ice cream drowned in a hot espresso shot.',
                'price' => 35000,
                'is_featured' => true,
                'sort_order' => 19,
            ],
            [
                'name_ar' => 'قهوة V60',
                'name_en' => 'V60 Coffee',
                'description_ar' => 'تقطير يدوي: قهوة 20 غ مع فلتر وماء ساخن لنتيجة نظيفة وعطرية.',
                'description_en' => 'Hand-brewed pour-over: 20 g coffee, filter, and hot water for a clean cup.',
                'price' => 30000,
                'is_featured' => true,
                'sort_order' => 20,
            ],
        ]);
    }

    private function seedIcedCoffee(): void
    {
        $category = $this->category('iced-coffee', 'القهوة الباردة', 'Iced Coffee', '🧊', 3);

        $this->products($category, [
            [
                'name_ar' => 'آيسد أمريكانو',
                'name_en' => 'Iced Americano',
                'description_ar' => '1–2 إسبريسو مع ثلج و120–180 مل ماء بارد.',
                'description_en' => '1–2 espresso shots over ice with 120–180 ml cold water.',
                'price' => 22000,
                'sort_order' => 1,
            ],
            [
                'name_ar' => 'آيسد لاتيه',
                'name_en' => 'Iced Latte',
                'description_ar' => '1–2 إسبريسو مع ثلج و180 مل حليب بارد.',
                'description_en' => '1–2 espresso shots over ice with 180 ml cold milk.',
                'price' => 28000,
                'is_featured' => true,
                'sort_order' => 2,
            ],
            [
                'name_ar' => 'آيسد فانيلا لاتيه',
                'name_en' => 'Iced Vanilla Latte',
                'description_ar' => 'إسبريسو مع 15–20 مل فانيلا وحليب بارد وثلج.',
                'description_en' => 'Espresso with 15–20 ml vanilla, cold milk, and ice.',
                'price' => 30000,
                'sort_order' => 3,
            ],
            [
                'name_ar' => 'آيسد كراميل لاتيه',
                'name_en' => 'Iced Caramel Latte',
                'description_ar' => 'إسبريسو مع سيروب كراميل وحليب وثلج وصوص كراميل.',
                'description_en' => 'Espresso, caramel syrup, milk, ice, and caramel sauce.',
                'price' => 32000,
                'is_featured' => true,
                'sort_order' => 4,
            ],
            [
                'name_ar' => 'آيسد بندق لاتيه',
                'name_en' => 'Iced Hazelnut Latte',
                'description_ar' => 'إسبريسو مع سيروب بندق وحليب وثلج.',
                'description_en' => 'Espresso with hazelnut syrup, milk, and ice.',
                'price' => 32000,
                'sort_order' => 5,
            ],
            [
                'name_ar' => 'آيسد موكا',
                'name_en' => 'Iced Mocha',
                'description_ar' => 'إسبريسو مع شوكولا وحليب بارد وثلج؛ كريمة اختيارية.',
                'description_en' => 'Espresso, chocolate, cold milk, and ice; whipped cream optional.',
                'price' => 34000,
                'sort_order' => 6,
            ],
            [
                'name_ar' => 'آيسد وايت موكا',
                'name_en' => 'Iced White Mocha',
                'description_ar' => 'إسبريسو مع شوكولا بيضاء وحليب وثلج.',
                'description_en' => 'Espresso with white chocolate, milk, and ice.',
                'price' => 34000,
                'sort_order' => 7,
            ],
            [
                'name_ar' => 'آيسد كراميل ماكياتو',
                'name_en' => 'Iced Caramel Macchiato',
                'description_ar' => 'فانيلا وحليب وثلج مع إسبريسو وكراميل فوق الوجه.',
                'description_en' => 'Vanilla, milk, and ice layered with espresso and caramel drizzle.',
                'price' => 34000,
                'is_featured' => true,
                'sort_order' => 8,
            ],
            [
                'name_ar' => 'إسبريسو مخفوق',
                'name_en' => 'Shaken Espresso',
                'description_ar' => 'شوتان إسبريسو مع 10–15 مل سيروب وثلج؛ 50–100 مل حليب اختياري.',
                'description_en' => 'Double espresso shaken with 10–15 ml syrup and ice; 50–100 ml milk optional.',
                'price' => 30000,
                'sort_order' => 9,
            ],
            [
                'name_ar' => 'آيسد شوكولا كوفي',
                'name_en' => 'Iced Chocolate Coffee',
                'description_ar' => 'إسبريسو مع شوكولا وحليب وثلج.',
                'description_en' => 'Espresso blended with chocolate, milk, and ice.',
                'price' => 32000,
                'sort_order' => 10,
            ],
            [
                'name_ar' => 'كوفي فرابيه',
                'name_en' => 'Coffee Frappé',
                'description_ar' => 'شوتان إسبريسو مع 120 مل حليب و20 غ شوكولا/سيروب و150 غ ثلج ومغرفة أو مغرفتين آيس كريم فانيلا.',
                'description_en' => 'Double espresso, 120 ml milk, 20 g chocolate/syrup, 150 g ice, and 1–2 scoops vanilla ice cream.',
                'price' => 40000,
                'is_featured' => true,
                'sort_order' => 11,
            ],
        ]);
    }

    private function seedCocktails(): void
    {
        $category = $this->category('mocktails', 'الكوكتيلات (بدون كحول)', 'Mocktails', '🍹', 4);

        $this->products($category, [
            [
                'name_ar' => 'موهيتو كلاسيك',
                'name_en' => 'Classic Mojito',
                'description_ar' => 'ليمون • نعناع • صودا • ثلج',
                'description_en' => 'Lemon • mint • soda • ice',
                'price' => 30000,
                'is_featured' => true,
                'sort_order' => 1,
            ],
            [
                'name_ar' => 'موهيتو فراولة',
                'name_en' => 'Strawberry Mojito',
                'description_ar' => 'فراولة • ليمون • نعناع • صودا',
                'description_en' => 'Strawberry • lemon • mint • soda',
                'price' => 32000,
                'sort_order' => 2,
            ],
            [
                'name_ar' => 'موهيتو بلو',
                'name_en' => 'Blue Mojito',
                'description_ar' => 'بلو سيروب • ليمون • نعناع • صودا',
                'description_en' => 'Blue syrup • lemon • mint • soda',
                'price' => 32000,
                'sort_order' => 3,
            ],
            [
                'name_ar' => 'باشن موهيتو',
                'name_en' => 'Passion Mojito',
                'description_ar' => 'باشن فروت • ليمون • نعناع • صودا',
                'description_en' => 'Passion fruit • lemon • mint • soda',
                'price' => 34000,
                'is_featured' => true,
                'sort_order' => 4,
            ],
            [
                'name_ar' => 'مانجو موهيتو',
                'name_en' => 'Mango Mojito',
                'description_ar' => 'مانجو • ليمون • نعناع • صودا',
                'description_en' => 'Mango • lemon • mint • soda',
                'price' => 34000,
                'sort_order' => 5,
            ],
            [
                'name_ar' => 'توت موهيتو',
                'name_en' => 'Berry Mojito',
                'description_ar' => 'توت • ليمون • نعناع • صودا',
                'description_en' => 'Berries • lemon • mint • soda',
                'price' => 34000,
                'sort_order' => 6,
            ],
            [
                'name_ar' => 'رمان موهيتو',
                'name_en' => 'Pomegranate Mojito',
                'description_ar' => 'رمان • ليمون • نعناع • صودا',
                'description_en' => 'Pomegranate • lemon • mint • soda',
                'price' => 34000,
                'sort_order' => 7,
            ],
            [
                'name_ar' => 'كيوي موهيتو',
                'name_en' => 'Kiwi Mojito',
                'description_ar' => 'كيوي • ليمون • نعناع • صودا',
                'description_en' => 'Kiwi • lemon • mint • soda',
                'price' => 34000,
                'sort_order' => 8,
            ],
            [
                'name_ar' => 'ليمون بالنعناع',
                'name_en' => 'Lemon Mint',
                'description_ar' => 'ليمون طازج • نعناع • ثلج',
                'description_en' => 'Fresh lemon • mint • ice',
                'price' => 25000,
                'sort_order' => 9,
            ],
            [
                'name_ar' => 'فراولة بانا',
                'name_en' => 'Strawberry Banana',
                'description_ar' => 'فراولة • موز • نكهة منعشة',
                'description_en' => 'Strawberry • banana • a refreshing blend',
                'price' => 32000,
                'sort_order' => 10,
            ],
            [
                'name_ar' => 'مكس فواكه',
                'name_en' => 'Fruit Mix',
                'description_ar' => 'تشكيلة من الفواكه الطازجة حسب الموسم.',
                'description_en' => 'A seasonal mix of fresh fruits.',
                'price' => 35000,
                'is_featured' => true,
                'sort_order' => 11,
            ],
        ]);
    }

    private function seedFridgeDrinks(): void
    {
        $category = $this->category('fridge-drinks', 'مشروبات من البراد', 'Chilled Soft Drinks', '🧃', 5);

        $this->products($category, [
            [
                'name_ar' => 'كولا',
                'name_en' => 'Cola',
                'description_ar' => 'مشروب غازي كولا مثلّج من البراد.',
                'description_en' => 'Chilled cola soft drink from the fridge.',
                'price' => 10000,
                'sort_order' => 1,
            ],
            [
                'name_ar' => 'مندرين',
                'name_en' => 'Mandarin',
                'description_ar' => 'مشروب غازي بنكهة المندرين.',
                'description_en' => 'Sparkling mandarin soft drink.',
                'price' => 10000,
                'sort_order' => 2,
            ],
            [
                'name_ar' => 'سبرايت',
                'name_en' => 'Sprite',
                'description_ar' => 'مشروب غازي ليموني منعش.',
                'description_en' => 'Refreshing lemon-lime soft drink.',
                'price' => 10000,
                'sort_order' => 3,
            ],
            [
                'name_ar' => 'عيران',
                'name_en' => 'Ayran',
                'description_ar' => 'عيران بارد تقليدي.',
                'description_en' => 'Traditional chilled ayran yogurt drink.',
                'price' => 8000,
                'sort_order' => 4,
            ],
            [
                'name_ar' => 'آيس تي',
                'name_en' => 'Bottled Iced Tea',
                'description_ar' => 'آيس تي جاهز مثلّج من البراد.',
                'description_en' => 'Ready-to-drink iced tea from the fridge.',
                'price' => 12000,
                'sort_order' => 5,
            ],
            [
                'name_ar' => 'بايسون',
                'name_en' => 'Pyson',
                'description_ar' => 'مشروب بايسون مثلّج.',
                'description_en' => 'Chilled Pyson drink.',
                'price' => 12000,
                'sort_order' => 6,
            ],
            [
                'name_ar' => 'عصير فواكه',
                'name_en' => 'Fruit Juice',
                'description_ar' => 'عصير فواكه جاهز من البراد.',
                'description_en' => 'Chilled ready-to-drink fruit juice.',
                'price' => 12000,
                'sort_order' => 7,
            ],
            [
                'name_ar' => 'شلقم',
                'name_en' => 'Turnip Juice (Shalgam)',
                'description_ar' => 'عصير شلقم تقليدي مثلّج.',
                'description_en' => 'Traditional chilled shalgam (turnip) juice.',
                'price' => 10000,
                'sort_order' => 8,
            ],
            [
                'name_ar' => 'تروبيكانا',
                'name_en' => 'Tropicana',
                'description_ar' => 'عصير تروبيكانا مثلّج.',
                'description_en' => 'Chilled Tropicana juice.',
                'price' => 15000,
                'sort_order' => 9,
            ],
        ]);
    }

    private function seedWaffles(): void
    {
        $category = $this->category('waffles', 'الوافل', 'Waffles', '🧇', 6);

        $baseAr = 'عجينة الوافل الكلاسيكية: 250 غ طحين، 2 بيض، 300 مل حليب، 60 غ زبدة مذابة، 30 غ سكر، 10 غ Baking Powder، فانيلا، رشة ملح. ';
        $baseEn = 'Classic waffle batter: 250 g flour, 2 eggs, 300 ml milk, 60 g melted butter, 30 g sugar, 10 g baking powder, vanilla, pinch of salt. ';

        $this->products($category, [
            [
                'name_ar' => 'وافل كلاسيك',
                'name_en' => 'Classic Waffle',
                'description_ar' => $baseAr.'يُقدَّم مع سكر بودرة وعسل أو Maple Syrup.',
                'description_en' => $baseEn.'Served with powdered sugar and honey or maple syrup.',
                'price' => 45000,
                'is_featured' => true,
                'sort_order' => 1,
            ],
            [
                'name_ar' => 'وافل نوتيلا',
                'name_en' => 'Nutella Waffle',
                'description_ar' => 'وافل مع نوتيلا وموز وفراولة وسكر بودرة.',
                'description_en' => 'Waffle with Nutella, banana, strawberry, and powdered sugar.',
                'price' => 55000,
                'is_featured' => true,
                'sort_order' => 2,
            ],
            [
                'name_ar' => 'وافل شوكولا',
                'name_en' => 'Chocolate Waffle',
                'description_ar' => 'وافل مع شوكولا وآيس كريم فانيلا وصوص شوكولا سائل.',
                'description_en' => 'Waffle with chocolate, vanilla ice cream, and chocolate sauce.',
                'price' => 55000,
                'sort_order' => 3,
            ],
            [
                'name_ar' => 'وافل فراولة',
                'name_en' => 'Strawberry Waffle',
                'description_ar' => 'وافل مع فراولة وكريمة وشوكولا بيضاء.',
                'description_en' => 'Waffle with strawberries, cream, and white chocolate.',
                'price' => 55000,
                'sort_order' => 4,
            ],
            [
                'name_ar' => 'وافل موز',
                'name_en' => 'Banana Waffle',
                'description_ar' => 'وافل مع موز وكراميل وقرفة.',
                'description_en' => 'Waffle with banana, caramel, and cinnamon.',
                'price' => 52000,
                'sort_order' => 5,
            ],
            [
                'name_ar' => 'وافل لوتس',
                'name_en' => 'Lotus Waffle',
                'description_ar' => 'وافل مع كريمة لوتس وبسكويت لوتس مطحون وآيس كريم فانيلا.',
                'description_en' => 'Waffle with Lotus cream, crushed Lotus biscuit, and vanilla ice cream.',
                'price' => 60000,
                'is_featured' => true,
                'sort_order' => 6,
            ],
            [
                'name_ar' => 'وافل فستق',
                'name_en' => 'Pistachio Waffle',
                'description_ar' => 'وافل مع كريمة فستق وفستق مجروش وشوكولا بيضاء.',
                'description_en' => 'Waffle with pistachio cream, crushed pistachios, and white chocolate.',
                'price' => 62000,
                'is_featured' => true,
                'sort_order' => 7,
            ],
            [
                'name_ar' => 'وافل كيندر',
                'name_en' => 'Kinder Waffle',
                'description_ar' => 'وافل مع كريمة شوكولا وKinder وموز أو فراولة.',
                'description_en' => 'Waffle with chocolate cream, Kinder, and banana or strawberry.',
                'price' => 60000,
                'sort_order' => 8,
            ],
            [
                'name_ar' => 'وافل أوريو',
                'name_en' => 'Oreo Waffle',
                'description_ar' => 'وافل شوكولا مع أوريو مطحون وآيس كريم وصوص شوكولا.',
                'description_en' => 'Chocolate waffle with crushed Oreo, ice cream, and chocolate sauce.',
                'price' => 60000,
                'sort_order' => 9,
            ],
            [
                'name_ar' => 'وافل بوينيو',
                'name_en' => 'Bueno Waffle',
                'description_ar' => 'وافل مع كريمة بندق وKinder Bueno وشوكولا.',
                'description_en' => 'Waffle with hazelnut cream, Kinder Bueno, and chocolate.',
                'price' => 62000,
                'sort_order' => 10,
            ],
            [
                'name_ar' => 'وافل بيسكوف وموز',
                'name_en' => 'Biscoff & Banana Waffle',
                'description_ar' => 'وافل مع لوتس وموز وبسكويت لوتس.',
                'description_en' => 'Waffle with Lotus/Biscoff, banana, and Lotus biscuit.',
                'price' => 60000,
                'sort_order' => 11,
            ],
            [
                'name_ar' => 'وافل توت',
                'name_en' => 'Berry Waffle',
                'description_ar' => 'وافل مع توت/فراولة وكريمة وصوص توت.',
                'description_en' => 'Waffle with berries/strawberry, cream, and berry sauce.',
                'price' => 58000,
                'sort_order' => 12,
            ],
            [
                'name_ar' => 'وافل تفاح وقرفة',
                'name_en' => 'Apple Cinnamon Waffle',
                'description_ar' => 'وافل مع تفاح مطبوخ بالقرفة وكراميل.',
                'description_en' => 'Waffle with cinnamon-stewed apples and caramel.',
                'price' => 55000,
                'sort_order' => 13,
            ],
        ]);
    }

    private function seedToast(): void
    {
        $category = $this->category('toast-sandwiches', 'التوست والساندويش', 'Toast & Sandwiches', '🥪', 7);

        $this->products($category, [
            [
                'name_ar' => 'توست جبن كلاسيك',
                'name_en' => 'Classic Cheese Toast',
                'description_ar' => 'خبز توست مع شيدر وموزاريلا وزبدة.',
                'description_en' => 'Toast with cheddar, mozzarella, and butter.',
                'price' => 30000,
                'sort_order' => 1,
            ],
            [
                'name_ar' => 'توست تركي وجبن',
                'name_en' => 'Turkey Cheese Toast',
                'description_ar' => 'توست مع شرائح تركي وشيدر وموزاريلا ومايونيز أو خردل.',
                'description_en' => 'Toast with turkey, cheddar, mozzarella, and mayo or mustard.',
                'price' => 38000,
                'is_featured' => true,
                'sort_order' => 2,
            ],
            [
                'name_ar' => 'توست دجاج وجبن',
                'name_en' => 'Chicken Cheese Toast',
                'description_ar' => 'توست مع دجاج مطبوخ وموزاريلا وشيدر ومايونيز.',
                'description_en' => 'Toast with cooked chicken, mozzarella, cheddar, and mayo.',
                'price' => 40000,
                'is_featured' => true,
                'sort_order' => 3,
            ],
            [
                'name_ar' => 'توست حلوم',
                'name_en' => 'Halloumi Toast',
                'description_ar' => 'توست مع حلوم وطماطم وخس وصوص ثوم.',
                'description_en' => 'Toast with halloumi, tomato, lettuce, and garlic sauce.',
                'price' => 42000,
                'sort_order' => 4,
            ],
            [
                'name_ar' => 'توست نوتيلا',
                'name_en' => 'Nutella Toast',
                'description_ar' => 'توست مع نوتيلا وموز.',
                'description_en' => 'Toast with Nutella and banana.',
                'price' => 28000,
                'sort_order' => 5,
            ],
            [
                'name_ar' => 'توست زبدة فول سوداني وموز',
                'name_en' => 'Peanut Butter Banana Toast',
                'description_ar' => 'توست مع زبدة فول سوداني وموز وعسل.',
                'description_en' => 'Toast with peanut butter, banana, and honey.',
                'price' => 28000,
                'sort_order' => 6,
            ],
            [
                'name_ar' => 'توست لوتس',
                'name_en' => 'Lotus Toast',
                'description_ar' => 'توست مع كريمة لوتس وموز وبسكويت لوتس.',
                'description_en' => 'Toast with Lotus cream, banana, and Lotus biscuit.',
                'price' => 32000,
                'sort_order' => 7,
            ],
            [
                'name_ar' => 'توست تفاح وقرفة',
                'name_en' => 'Apple Cinnamon Toast',
                'description_ar' => 'توست مع تفاح وقرفة وسكر بني وكراميل.',
                'description_en' => 'Toast with apple, cinnamon, brown sugar, and caramel.',
                'price' => 30000,
                'sort_order' => 8,
            ],
        ]);
    }

    private function seedMilkshakes(): void
    {
        $category = $this->category('milkshakes', 'الميلك شيك', 'Milkshakes', '🥤', 8);

        $baseAr = 'أساس الميلك شيك: 150 مل حليب + مغرفتان آيس كريم + ثلج اختياري. ';
        $baseEn = 'Milkshake base: 150 ml milk + 2 scoops ice cream + optional ice. ';

        $this->products($category, [
            [
                'name_ar' => 'ميلك شيك فانيلا',
                'name_en' => 'Vanilla Milkshake',
                'description_ar' => $baseAr.'فانيلا مع آيس كريم فانيلا وحليب.',
                'description_en' => $baseEn.'Vanilla ice cream and milk.',
                'price' => 35000,
                'sort_order' => 1,
            ],
            [
                'name_ar' => 'ميلك شيك شوكولا',
                'name_en' => 'Chocolate Milkshake',
                'description_ar' => $baseAr.'آيس كريم شوكولا وحليب وصوص شوكولا.',
                'description_en' => $baseEn.'Chocolate ice cream, milk, and chocolate sauce.',
                'price' => 38000,
                'is_featured' => true,
                'sort_order' => 2,
            ],
            [
                'name_ar' => 'ميلك شيك فراولة',
                'name_en' => 'Strawberry Milkshake',
                'description_ar' => $baseAr.'آيس كريم فانيلا مع فراولة وصوص فراولة.',
                'description_en' => $baseEn.'Vanilla ice cream with strawberry and strawberry sauce.',
                'price' => 38000,
                'sort_order' => 3,
            ],
            [
                'name_ar' => 'ميلك شيك موز',
                'name_en' => 'Banana Milkshake',
                'description_ar' => $baseAr.'موز مع آيس كريم فانيلا وحليب؛ عسل اختياري.',
                'description_en' => $baseEn.'Banana, vanilla ice cream, and milk; honey optional.',
                'price' => 36000,
                'sort_order' => 4,
            ],
            [
                'name_ar' => 'ميلك شيك أوريو',
                'name_en' => 'Oreo Milkshake',
                'description_ar' => $baseAr.'4–5 حبات أوريو مع آيس كريم فانيلا وصوص شوكولا.',
                'description_en' => $baseEn.'4–5 Oreos with vanilla ice cream and chocolate sauce.',
                'price' => 42000,
                'is_featured' => true,
                'sort_order' => 5,
            ],
            [
                'name_ar' => 'ميلك شيك لوتس',
                'name_en' => 'Lotus Milkshake',
                'description_ar' => $baseAr.'كريمة لوتس وبسكويت لوتس مع آيس كريم فانيلا.',
                'description_en' => $baseEn.'Lotus cream and biscuit with vanilla ice cream.',
                'price' => 42000,
                'is_featured' => true,
                'sort_order' => 6,
            ],
            [
                'name_ar' => 'ميلك شيك كيندر',
                'name_en' => 'Kinder Milkshake',
                'description_ar' => $baseAr.'Kinder مع آيس كريم فانيلا/شوكولا وصوص شوكولا.',
                'description_en' => $baseEn.'Kinder with vanilla/chocolate ice cream and chocolate sauce.',
                'price' => 45000,
                'sort_order' => 7,
            ],
            [
                'name_ar' => 'ميلك شيك فستق',
                'name_en' => 'Pistachio Milkshake',
                'description_ar' => $baseAr.'كريمة فستق وفستق مجروش مع آيس كريم فانيلا.',
                'description_en' => $baseEn.'Pistachio cream and crushed pistachios with vanilla ice cream.',
                'price' => 45000,
                'is_featured' => true,
                'sort_order' => 8,
            ],
            [
                'name_ar' => 'ميلك شيك بوينيو',
                'name_en' => 'Bueno Milkshake',
                'description_ar' => $baseAr.'كريمة بندق وBueno مع آيس كريم فانيلا.',
                'description_en' => $baseEn.'Hazelnut cream and Bueno with vanilla ice cream.',
                'price' => 45000,
                'sort_order' => 9,
            ],
            [
                'name_ar' => 'ميلك شيك زبدة فول سوداني',
                'name_en' => 'Peanut Butter Milkshake',
                'description_ar' => $baseAr.'زبدة فول سوداني مع آيس كريم فانيلا؛ موز اختياري.',
                'description_en' => $baseEn.'Peanut butter with vanilla ice cream; banana optional.',
                'price' => 40000,
                'sort_order' => 10,
            ],
        ]);
    }

    private function seedIceCream(): void
    {
        $category = $this->category('ice-cream', 'الآيس كريم', 'Ice Cream', '🍨', 9);

        $this->products($category, [
            [
                'name_ar' => 'آيس كريم فانيلا',
                'name_en' => 'Vanilla Ice Cream',
                'description_ar' => 'كرات آيس كريم فانيلا كلاسيكية — يُحدَّث حسب المتوفر.',
                'description_en' => 'Classic vanilla scoops — updated to market availability.',
                'price' => 25000,
                'sort_order' => 1,
            ],
            [
                'name_ar' => 'آيس كريم شوكولا',
                'name_en' => 'Chocolate Ice Cream',
                'description_ar' => 'آيس كريم شوكولا غني — حسب المتوفر بالسوق.',
                'description_en' => 'Rich chocolate ice cream — subject to market supply.',
                'price' => 25000,
                'sort_order' => 2,
            ],
            [
                'name_ar' => 'آيس كريم فراولة',
                'name_en' => 'Strawberry Ice Cream',
                'description_ar' => 'آيس كريم بنكهة الفراولة.',
                'description_en' => 'Strawberry-flavored ice cream.',
                'price' => 25000,
                'sort_order' => 3,
            ],
            [
                'name_ar' => 'آيس كريم فستق',
                'name_en' => 'Pistachio Ice Cream',
                'description_ar' => 'آيس كريم فستق كريمي.',
                'description_en' => 'Creamy pistachio ice cream.',
                'price' => 30000,
                'is_featured' => true,
                'sort_order' => 4,
            ],
            [
                'name_ar' => 'آيس كريم كراميل',
                'name_en' => 'Caramel Ice Cream',
                'description_ar' => 'آيس كريم بنكهة الكراميل.',
                'description_en' => 'Caramel-flavored ice cream.',
                'price' => 28000,
                'sort_order' => 5,
            ],
            [
                'name_ar' => 'آيس كريم كوكيز',
                'name_en' => 'Cookies & Cream',
                'description_ar' => 'آيس كريم مع قطع بسكويت شوكولا.',
                'description_en' => 'Ice cream with chocolate cookie pieces.',
                'price' => 28000,
                'sort_order' => 6,
            ],
            [
                'name_ar' => 'آيس كريم مانجو',
                'name_en' => 'Mango Ice Cream',
                'description_ar' => 'آيس كريم بنكهة المانجو الاستوائية.',
                'description_en' => 'Tropical mango ice cream.',
                'price' => 28000,
                'sort_order' => 7,
            ],
            [
                'name_ar' => 'آيس كريم قهوة',
                'name_en' => 'Coffee Ice Cream',
                'description_ar' => 'آيس كريم بنكهة القهوة المحمّصة.',
                'description_en' => 'Roasted coffee flavored ice cream.',
                'price' => 28000,
                'sort_order' => 8,
            ],
            [
                'name_ar' => 'آيس كريم لوتس',
                'name_en' => 'Lotus Ice Cream',
                'description_ar' => 'آيس كريم بنكهة اللوتس/بيسكوف.',
                'description_en' => 'Lotus/Biscoff flavored ice cream.',
                'price' => 32000,
                'is_featured' => true,
                'sort_order' => 9,
            ],
            [
                'name_ar' => 'كاساد آيس كريم مشكل',
                'name_en' => 'Mixed Ice Cream Cup',
                'description_ar' => 'تشكيلة من 3 نكهات حسب اختيارك والمتوفر.',
                'description_en' => 'A cup of 3 scoops — flavors by choice and availability.',
                'price' => 40000,
                'is_featured' => true,
                'sort_order' => 10,
            ],
        ]);
    }

    private function seedFruitSalads(): void
    {
        $category = $this->category('fruit-salads', 'سلطة الفواكه', 'Fruit Salads', '🥗', 10);

        $this->products($category, [
            [
                'name_ar' => 'سلطة فواكه موسمية',
                'name_en' => 'Seasonal Fruit Salad',
                'description_ar' => 'مزيج فواكه طازجة حسب الموسم والسوق.',
                'description_en' => 'Fresh seasonal fruit mix based on market availability.',
                'price' => 35000,
                'is_featured' => true,
                'sort_order' => 1,
            ],
            [
                'name_ar' => 'سلطة استوائية',
                'name_en' => 'Tropical Fruit Salad',
                'description_ar' => 'مانجو وأناناس وموز وكيوي حسب المتوفر.',
                'description_en' => 'Mango, pineapple, banana, and kiwi when available.',
                'price' => 40000,
                'sort_order' => 2,
            ],
            [
                'name_ar' => 'سلطة توت مشكل',
                'name_en' => 'Mixed Berry Salad',
                'description_ar' => 'فراولة وتوت ومرافقيهما حسب الموسم.',
                'description_en' => 'Strawberries and berries in season.',
                'price' => 42000,
                'sort_order' => 3,
            ],
            [
                'name_ar' => 'سلطة حمضيات',
                'name_en' => 'Citrus Salad',
                'description_ar' => 'برتقال ويوسف أفندي وجريب فروت مع نعناع.',
                'description_en' => 'Orange, mandarin, and grapefruit with mint.',
                'price' => 32000,
                'sort_order' => 4,
            ],
            [
                'name_ar' => 'سلطة تفاح وعنب',
                'name_en' => 'Apple & Grape Salad',
                'description_ar' => 'تفاح مقرمش وعنب طازج.',
                'description_en' => 'Crisp apple with fresh grapes.',
                'price' => 30000,
                'sort_order' => 5,
            ],
            [
                'name_ar' => 'سلطة موز وعسل',
                'name_en' => 'Banana & Honey Bowl',
                'description_ar' => 'شرائح موز مع عسل ومكسرات اختيارية.',
                'description_en' => 'Sliced banana with honey and optional nuts.',
                'price' => 28000,
                'sort_order' => 6,
            ],
            [
                'name_ar' => 'سلطة كيوي وفراولة',
                'name_en' => 'Kiwi & Strawberry Salad',
                'description_ar' => 'كيوي وفراولة طازجة.',
                'description_en' => 'Fresh kiwi and strawberry.',
                'price' => 38000,
                'sort_order' => 7,
            ],
            [
                'name_ar' => 'سلطة رمان وتفاح',
                'name_en' => 'Pomegranate & Apple Salad',
                'description_ar' => 'حبوب رمان مع تفاح مقرمش.',
                'description_en' => 'Pomegranate arils with crisp apple.',
                'price' => 35000,
                'sort_order' => 8,
            ],
            [
                'name_ar' => 'سلطة فواكه بالكريم',
                'name_en' => 'Fruit Salad with Cream',
                'description_ar' => 'فواكه موسمية مع كريمة خفيفة.',
                'description_en' => 'Seasonal fruits with a light cream topping.',
                'price' => 40000,
                'is_featured' => true,
                'sort_order' => 9,
            ],
            [
                'name_ar' => 'سلطة فواكه بالآيس كريم',
                'name_en' => 'Fruit Salad with Ice Cream',
                'description_ar' => 'سلطة فواكه مع كرة آيس كريم فانيلا.',
                'description_en' => 'Fruit salad topped with a scoop of vanilla ice cream.',
                'price' => 45000,
                'is_featured' => true,
                'sort_order' => 10,
            ],
        ]);
    }

    private function seedSportsDrinks(): void
    {
        $category = $this->category('sports-drinks', 'المشروبات الرياضية', 'Sports Drinks', '⚡', 11);

        $this->products($category, [
            [
                'name_ar' => 'مشروب رياضي كلاسيك',
                'name_en' => 'Classic Sports Drink',
                'description_ar' => 'مشروب إلكتروليت منعش — حسب العلامة المتوفرة.',
                'description_en' => 'Refreshing electrolyte drink — brand per market stock.',
                'price' => 15000,
                'sort_order' => 1,
            ],
            [
                'name_ar' => 'مشروب رياضي ليمون',
                'name_en' => 'Lemon Sports Drink',
                'description_ar' => 'نكهة الليمون للترطيب السريع.',
                'description_en' => 'Lemon flavor for quick hydration.',
                'price' => 15000,
                'sort_order' => 2,
            ],
            [
                'name_ar' => 'مشروب رياضي برتقال',
                'name_en' => 'Orange Sports Drink',
                'description_ar' => 'نكهة البرتقال المنعشة.',
                'description_en' => 'Refreshing orange sports drink.',
                'price' => 15000,
                'sort_order' => 3,
            ],
            [
                'name_ar' => 'مشروب طاقة',
                'name_en' => 'Energy Drink',
                'description_ar' => 'مشروب طاقة مثلّج حسب المتوفر.',
                'description_en' => 'Chilled energy drink — per availability.',
                'price' => 20000,
                'sort_order' => 4,
            ],
            [
                'name_ar' => 'ماء جوز الهند',
                'name_en' => 'Coconut Water',
                'description_ar' => 'ماء جوز الهند الطبيعي للترطيب.',
                'description_en' => 'Natural coconut water for hydration.',
                'price' => 18000,
                'sort_order' => 5,
            ],
            [
                'name_ar' => 'مشروب بروتين جاهز',
                'name_en' => 'Ready Protein Drink',
                'description_ar' => 'مشروب بروتين جاهز للشرب — حسب المخزون.',
                'description_en' => 'Ready-to-drink protein beverage — stock dependent.',
                'price' => 25000,
                'sort_order' => 6,
            ],
            [
                'name_ar' => 'إلكتروليت بالنعناع',
                'name_en' => 'Mint Electrolyte',
                'description_ar' => 'مشروب ترطيب بنكهة النعناع.',
                'description_en' => 'Hydration drink with a mint twist.',
                'price' => 16000,
                'sort_order' => 7,
            ],
            [
                'name_ar' => 'مشروب فيتامين سي',
                'name_en' => 'Vitamin C Drink',
                'description_ar' => 'مشروب مدعّم بفيتامين سي منعش.',
                'description_en' => 'Refreshing vitamin C fortified drink.',
                'price' => 18000,
                'sort_order' => 8,
            ],
            [
                'name_ar' => 'ماء معدني كبير',
                'name_en' => 'Large Mineral Water',
                'description_ar' => 'مياه معدنية كبيرة مثلّجة.',
                'description_en' => 'Large chilled mineral water.',
                'price' => 8000,
                'sort_order' => 9,
            ],
            [
                'name_ar' => 'ماء معدني صغير',
                'name_en' => 'Small Mineral Water',
                'description_ar' => 'مياه معدنية صغيرة مثلّجة.',
                'description_en' => 'Small chilled mineral water.',
                'price' => 5000,
                'sort_order' => 10,
            ],
        ]);
    }
}
