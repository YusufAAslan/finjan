<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Category;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Sales\CheckoutService;
use App\Sales\PaymentRefundService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SalesTestSeeder extends Seeder
{
    private const PROVIDER = 'development-seeder';

    public function run(): void
    {
        abort_if(app()->environment('production'), 403, 'Development sales data cannot be seeded in production.');

        DB::transaction(function (): void {
            $seededOrderIds = Payment::query()
                ->where('provider', self::PROVIDER)
                ->pluck('order_id');
            Order::query()->whereIn('id', $seededOrderIds)->delete();

            $this->user('admin@fingan.test', 'Development Admin', 'admin');
            $staffA = $this->user('staff.a@fingan.test', 'Employee A', 'staff');
            $staffB = $this->user('staff.b@fingan.test', 'Employee B', 'staff');
            $staffC = $this->user('staff.c@fingan.test', 'Employee C', 'staff');
            $member = $this->user('member@fingan.test', 'Development Member', 'member');
            $member->member_card_number = 'FNG-TEST0001';
            $member->save();

            $products = $this->products();
            $checkout = app(CheckoutService::class);

            $orders = [
                $this->sale($checkout, $staffA, $member, $products, [['latte', 1]], 0, 125000, 0, 'A-100'),
                $this->sale($checkout, $staffA, $member, $products, [['iced_latte', 1]], 20000, 200000, 1, 'A-200'),
                $this->sale($checkout, $staffA, $member, $products, [['cheesecake', 2]], 0, 300000, 7, 'A-300'),
                $this->sale($checkout, $staffB, $member, $products, [['americano', 10]], 0, 500000, 15, 'B-500'),
                $this->sale($checkout, $staffB, $member, $products, [['iced_coffee', 2]], 0, 200000, 30, 'B-200'),
                $this->sale($checkout, $staffC, $member, $products, [['latte', 10]], 0, 1000000, 3, 'C-1000'),
            ];

            app(PaymentRefundService::class)->refund($orders[4]->payments->first(), 200000);

            $this->unpaidOrder($staffA, $member, $products['cappuccino'], OrderStatus::Pending, PaymentStatus::Pending, 'PENDING');
            $this->unpaidOrder($staffB, $member, $products['brownie'], OrderStatus::Cancelled, PaymentStatus::Failed, 'CANCELLED');

            $this->command?->newLine();
            $this->command?->info('Sales test data seeded. Password for all test accounts: password');
            $this->command?->table(
                ['Employee', 'Gross', 'Discounts', 'Refunds', 'Net'],
                [
                    ['Employee A', '600,000', '20,000', '0', '580,000'],
                    ['Employee B', '700,000', '0', '200,000', '500,000'],
                    ['Employee C', '1,000,000', '0', '0', '1,000,000'],
                    ['Overall', '2,300,000', '20,000', '200,000', '2,080,000'],
                ],
            );
        });
    }

    private function user(string $email, string $name, string $role): User
    {
        $user = User::firstOrNew(['email' => $email]);
        $user->fill([
            'name' => $name,
            'password' => Hash::make('password'),
        ]);
        $user->role = $role;
        $user->is_active = true;
        $user->points_balance ??= 0;
        $user->save();

        return $user;
    }

    /**
     * @return array<string, Product>
     */
    private function products(): array
    {
        $categories = [
            'coffee' => ['Coffee', 'القهوة', 'test-coffee'],
            'cold' => ['Cold Drinks', 'المشروبات الباردة', 'test-cold-drinks'],
            'food' => ['Food', 'الطعام', 'test-food'],
            'desserts' => ['Desserts', 'الحلويات', 'test-desserts'],
        ];

        foreach ($categories as $key => [$nameEn, $nameAr, $slug]) {
            $categoryModels[$key] = Category::updateOrCreate(
                ['slug' => $slug],
                ['name_en' => $nameEn, 'name_ar' => $nameAr, 'is_active' => true],
            );
        }

        $definitions = [
            'espresso' => ['coffee', 'Espresso', 'إسبريسو', 25000],
            'americano' => ['coffee', 'Americano', 'أمريكانو', 50000],
            'cappuccino' => ['coffee', 'Cappuccino', 'كابتشينو', 75000],
            'latte' => ['coffee', 'Latte', 'لاتيه', 100000],
            'iced_coffee' => ['cold', 'Iced Coffee', 'قهوة مثلجة', 100000],
            'iced_latte' => ['cold', 'Iced Latte', 'لاتيه مثلج', 200000],
            'croissant' => ['food', 'Croissant', 'كرواسون', 50000],
            'sandwich' => ['food', 'Sandwich', 'ساندويتش', 100000],
            'cheesecake' => ['desserts', 'Cheesecake', 'تشيز كيك', 150000],
            'brownie' => ['desserts', 'Brownie', 'براوني', 50000],
        ];

        foreach ($definitions as $key => [$category, $nameEn, $nameAr, $price]) {
            $products[$key] = Product::updateOrCreate(
                ['name_en' => $nameEn],
                [
                    'category_id' => $categoryModels[$category]->id,
                    'name_ar' => $nameAr,
                    'price' => $price,
                    'is_active' => true,
                ],
            );
        }

        return $products;
    }

    /**
     * @param  array<string, Product>  $products
     * @param  array<int, array{string, int}>  $lines
     */
    private function sale(
        CheckoutService $checkout,
        User $staff,
        User $member,
        array $products,
        array $lines,
        float $discount,
        float $cashReceived,
        int $daysAgo,
        string $transactionId,
    ): Order {
        $completedAt = now()->subDays($daysAgo)->setTime(12, 0);
        $items = array_map(fn (array $line): array => [
            'product_id' => $products[$line[0]]->id,
            'quantity' => $line[1],
        ], $lines);

        $order = $checkout->checkout(
            $staff,
            $items,
            $discount,
            $cashReceived,
            $member->id,
            $completedAt,
        );
        $payment = $order->payments->first();
        $payment->provider = self::PROVIDER;
        $payment->transaction_id = $transactionId;
        $payment->save();
        $order->forceFill(['created_at' => $completedAt, 'updated_at' => $completedAt])->saveQuietly();
        $payment->forceFill(['created_at' => $completedAt, 'updated_at' => $completedAt])->saveQuietly();

        return $order->fresh(['payments']);
    }

    private function unpaidOrder(
        User $staff,
        User $member,
        Product $product,
        OrderStatus $orderStatus,
        PaymentStatus $paymentStatus,
        string $transactionId,
    ): void {
        $order = Order::create([
            'employee_id' => $staff->id,
            'customer_id' => $member->id,
            'status' => OrderStatus::Pending,
            'subtotal' => 0,
            'discount_amount' => 0,
            'refunded_amount' => 0,
        ]);
        $order->items()->create([
            'product_id' => $product->id,
            'category_id' => $product->category_id,
            'product_name_en' => $product->name_en,
            'product_name_ar' => $product->name_ar,
            'category_name_en' => $product->category->name_en,
            'category_name_ar' => $product->category->name_ar,
            'quantity' => 1,
            'unit_price' => $product->price,
        ]);
        $order->recalculateTotals();
        $order->status = $orderStatus;
        $order->save();
        $order->payments()->create([
            'method' => PaymentMethod::Cash,
            'status' => $paymentStatus,
            'amount' => $order->total_amount,
            'provider' => self::PROVIDER,
            'transaction_id' => $transactionId,
        ]);
    }
}
