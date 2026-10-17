<?php

namespace Database\Seeders;

use App\Models\Address;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Local review data for the online-ordering feature: three known accounts, two coupons,
 * a limited-stock product and a saved address. Safe to run repeatedly.
 *
 *   php artisan db:seed --class=ShopDemoSeeder
 */
class ShopDemoSeeder extends Seeder
{
    public function run(): void
    {
        abort_if(app()->environment('production'), 403, 'Shop demo data cannot be seeded in production.');

        $accounts = [
            ['shopper@finjan.test', 'Shop Demo Member', 'member', '+963 911 000 111'],
            ['shop-staff@finjan.test', 'Shop Demo Staff', 'staff', null],
            ['shop-admin@finjan.test', 'Shop Demo Admin', 'admin', null],
        ];

        $users = [];
        foreach ($accounts as [$email, $name, $role, $phone]) {
            $user = User::firstOrNew(['email' => $email]);
            $user->fill(['name' => $name, 'phone' => $phone, 'password' => Hash::make('password')]);
            $user->role = $role;
            $user->is_active = true;
            $user->email_verified_at = now();
            if ($role === 'member' && ! $user->member_card_number) {
                $user->member_card_number = User::generateCardNumber();
            }
            $user->save();
            $users[$role] = $user;
        }

        // Local menu prices are small (12-28 SYP), so the demo coupons use small thresholds.
        Coupon::updateOrCreate(['code' => 'WELCOME10'], [
            'description' => '10% off, one use per customer',
            'type' => 'percent',
            'value' => 10,
            'min_subtotal' => 0,
            'max_discount' => 15000,
            'per_user_limit' => 1,
            'is_active' => true,
        ]);

        Coupon::updateOrCreate(['code' => 'FLAT5'], [
            'description' => '5 SYP off orders over 30',
            'type' => 'fixed',
            'value' => 5,
            'min_subtotal' => 30,
            'is_active' => true,
        ]);

        // One limited-stock product so the "only N left" and "sold out" states can be tried.
        $limited = Product::query()->where('is_active', true)->orderBy('id')->first();
        $limited?->update(['stock_quantity' => 3]);

        $member = $users['member'];
        if (! $member->addresses()->exists()) {
            $address = new Address([
                'label' => 'Home',
                'recipient_name' => $member->name,
                'phone' => $member->phone,
                'city' => 'Damascus',
                'area' => 'Malki',
                'street' => 'Abu Rummaneh St',
                'building' => 'Building 12, floor 3',
                'instructions' => 'Ring the bell twice',
            ]);
            $address->user_id = $member->id;
            $address->is_default = true;
            $address->save();
        }

        $this->command?->info('Shop demo ready. Password for all three accounts: password');
        $this->command?->table(['Role', 'Email'], [
            ['member', 'shopper@finjan.test'],
            ['staff', 'shop-staff@finjan.test'],
            ['admin', 'shop-admin@finjan.test'],
        ]);
        $this->command?->info('Coupons: WELCOME10, FLAT5. Limited stock (3): '.($limited?->name_en ?? 'none'));
    }
}
