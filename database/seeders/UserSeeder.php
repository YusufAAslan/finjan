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
        // ── Admin account ──────────────────────────────────────────────────────
        $admin = User::updateOrCreate(
            ['email' => 'admin@fingan.com'],
            [
                'name'     => 'مدير فنجان',
                'password' => Hash::make('password'),
                'role'     => 'admin',
                'is_active' => true,
            ]
        );

        // ── Staff account ──────────────────────────────────────────────────────
        User::updateOrCreate(
            ['email' => 'staff@fingan.com'],
            [
                'name'     => 'موظف فنجان',
                'password' => Hash::make('password'),
                'role'     => 'staff',
                'is_active' => true,
            ]
        );

        // ── Member account (with sample loyalty history) ───────────────────────
        $member = User::updateOrCreate(
            ['email' => 'member@finjan.com'],
            [
                'name'               => 'أحمد الشامي',
                'phone'              => '+963 912 345 678',
                'password'           => Hash::make('password'),
                'role'               => 'member',
                'points_balance'     => 320,
                'member_card_number' => 'FNG-DEMO0001',
                'is_active'          => true,
            ]
        );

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
