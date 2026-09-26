<?php

namespace Database\Seeders;

use App\Models\LoyaltyPointsHistory;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        abort_if(
            app()->environment('production'),
            403,
            'Demo user accounts cannot be seeded in production. Use: php artisan finjan:create-admin'
        );

        // ── Admin account ──────────────────────────────────────────────────────
        $admin = User::firstOrNew(['email' => 'admin@fingan.com']);
        $admin->fill([
            'name'     => 'مدير فنجان',
            'password' => Hash::make('password'),
        ]);
        $admin->role      = 'admin';
        $admin->is_active = true;
        $admin->save();

        // ── Staff account ──────────────────────────────────────────────────────
        $staff = User::firstOrNew(['email' => 'staff@fingan.com']);
        $staff->fill([
            'name'     => 'موظف فنجان',
            'password' => Hash::make('password'),
        ]);
        $staff->role      = 'staff';
        $staff->is_active = true;
        $staff->save();

        // ── Member account (with sample loyalty history) ───────────────────────
        $member = User::firstOrNew(['email' => 'member@finjan.com']);
        $member->fill([
            'name'     => 'أحمد الشامي',
            'phone'    => '+963 912 345 678',
            'password' => Hash::make('password'),
        ]);
        $member->role               = 'member';
        $member->points_balance     = 320;
        $member->member_card_number = 'FNG-DEMO0001';
        $member->is_active          = true;
        $member->save();

        // Seed sample points history for the demo member
        if ($member->loyaltyHistory()->count() === 0) {
            $entries = [
                ['points' => 50,  'type' => 'earned',   'description' => 'ترحيب بالعضوية', 'balance_after' => 50],
                ['points' => 100, 'type' => 'earned',   'description' => 'طلب #1001',       'balance_after' => 150],
                ['points' => 75,  'type' => 'earned',   'description' => 'طلب #1042',       'balance_after' => 225],
                ['points' => -50, 'type' => 'redeemed', 'description' => 'استبدال مكافأة',  'balance_after' => 175],
                ['points' => 145, 'type' => 'earned',   'description' => 'طلب #1078',       'balance_after' => 320],
            ];

            foreach ($entries as $entry) {
                LoyaltyPointsHistory::create(array_merge($entry, [
                    'user_id'    => $member->id,
                    'created_by' => $admin->id,
                ]));
            }
        }
    }
}
