<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Tests\AuditTestCase;

class StaffManagementTest extends AuditTestCase
{
    public function test_only_admin_can_manage_staff(): void
    {
        $admin = $this->makeUser(['role' => 'admin']);
        $staff = $this->makeUser(['role' => 'staff']);
        $member = $this->makeUser(['role' => 'member']);

        $this->get(route('admin.staff.index'))->assertRedirect(route('login'));

        foreach ([$staff, $member] as $user) {
            $this->actingAs($user)->get(route('admin.staff.index'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.staff.create'))->assertForbidden();
        }

        $this->actingAs($admin)->get(route('admin.staff.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.staff.create'))->assertOk();
    }

    public function test_admin_can_create_staff_account(): void
    {
        $admin = $this->makeUser(['role' => 'admin']);

        $this->actingAs($admin)->post(route('admin.staff.store'), [
            'name' => 'New Employee',
            'email' => 'employee@fingan.test',
            'phone' => '+963912345678',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'is_active' => '1',
        ])->assertRedirect(route('admin.staff.index'))
            ->assertSessionHas('success');

        $staff = User::query()->where('email', 'employee@fingan.test')->first();
        $this->assertNotNull($staff);
        $this->assertSame('staff', $staff->role);
        $this->assertTrue($staff->is_active);
        $this->assertNull($staff->member_card_number);
    }

    public function test_admin_can_update_and_deactivate_staff(): void
    {
        $admin = $this->makeUser(['role' => 'admin']);
        $staff = $this->makeUser(['role' => 'staff', 'email' => 'old@fingan.test']);

        $this->actingAs($admin)->put(route('admin.staff.update', $staff), [
            'name' => 'Updated Employee',
            'email' => 'updated@fingan.test',
            'phone' => '+963900000001',
            'is_active' => '0',
        ])->assertRedirect(route('admin.staff.index'))
            ->assertSessionHas('success');

        $staff->refresh();
        $this->assertSame('Updated Employee', $staff->name);
        $this->assertSame('updated@fingan.test', $staff->email);
        $this->assertFalse($staff->is_active);
    }

    public function test_staff_routes_do_not_resolve_members_or_admins(): void
    {
        $admin = $this->makeUser(['role' => 'admin']);
        $member = $this->makeUser(['role' => 'member']);

        $this->actingAs($admin)->get(route('admin.staff.edit', $member))->assertNotFound();
        $this->actingAs($admin)->get(route('admin.staff.edit', $admin))->assertNotFound();
    }

    public function test_staff_page_supports_arabic_rtl(): void
    {
        $admin = $this->makeUser(['role' => 'admin']);

        $this->withSession(['locale' => 'ar'])
            ->actingAs($admin)
            ->get(route('admin.staff.index'))
            ->assertOk()
            ->assertSee('dir="rtl"', false)
            ->assertSee('الموظفون');
    }
}
