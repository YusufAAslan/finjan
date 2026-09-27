<?php

namespace Tests;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithSales;

abstract class AuditTestCase extends TestCase
{
    use InteractsWithSales, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    protected function makeUser(array $attrs = []): User
    {
        $user = new User;
        $user->fill([
            'name' => $attrs['name'] ?? 'Test User',
            'email' => $attrs['email'] ?? fake()->unique()->safeEmail(),
            'phone' => $attrs['phone'] ?? '+963912345678',
            'password' => $attrs['password'] ?? 'password123',
        ]);
        $user->role = $attrs['role'] ?? 'member';
        $user->is_active = $attrs['is_active'] ?? true;
        $user->points_balance = $attrs['points_balance'] ?? 0;
        $user->email_verified_at = array_key_exists('email_verified_at', $attrs) ? $attrs['email_verified_at'] : now();
        $user->member_card_number = array_key_exists('member_card_number', $attrs)
            ? $attrs['member_card_number']
            : (($attrs['role'] ?? 'member') === 'member' ? User::generateCardNumber() : null);
        $user->save();

        return $user->fresh();
    }

    protected function makeCategory(array $attrs = []): Category
    {
        return Category::create([
            'name_ar' => $attrs['name_ar'] ?? 'مشروبات',
            'name_en' => $attrs['name_en'] ?? 'Drinks',
            'slug' => $attrs['slug'] ?? 'drinks-'.uniqid(),
            'sort_order' => $attrs['sort_order'] ?? 0,
            'is_active' => $attrs['is_active'] ?? true,
        ]);
    }
}
