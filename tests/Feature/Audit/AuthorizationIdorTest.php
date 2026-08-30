<?php

namespace Tests\Feature\Audit;

use Tests\AuditTestCase;

class AuthorizationIdorTest extends AuditTestCase
{
    public function test_guest_cannot_access_admin_or_member_areas(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));
        $this->get('/member')->assertRedirect(route('login'));
        $this->get('/admin/members')->assertRedirect(route('login'));
        $this->get('/admin/products')->assertRedirect(route('login'));
    }

    public function test_member_cannot_access_admin_routes(): void
    {
        $member = $this->makeUser(['role' => 'member']);

        $this->actingAs($member)->get('/admin')->assertForbidden();
        $this->actingAs($member)->get('/admin/members')->assertForbidden();
        $this->actingAs($member)->get('/admin/products')->assertForbidden();
    }

    public function test_admin_cannot_access_member_portal(): void
    {
        $admin = $this->makeUser(['role' => 'admin']);

        $this->actingAs($admin)->get('/member')->assertForbidden();
        $this->actingAs($admin)->get('/member/points')->assertForbidden();
        $this->actingAs($admin)->get('/member/profile')->assertForbidden();
    }

    public function test_staff_can_access_admin_dashboard_and_members(): void
    {
        $staff = $this->makeUser(['role' => 'staff']);

        $this->actingAs($staff)->get('/admin')->assertOk();
        $this->actingAs($staff)->get('/admin/members')->assertOk();
        $this->actingAs($staff)->get('/admin/products')->assertOk();
    }

    public function test_staff_cannot_access_member_portal(): void
    {
        $staff = $this->makeUser(['role' => 'staff']);
        $this->actingAs($staff)->get('/member')->assertForbidden();
    }

    public function test_staff_cannot_delete_member_but_admin_can(): void
    {
        $staff = $this->makeUser(['role' => 'staff']);
        $admin = $this->makeUser(['role' => 'admin', 'email' => 'admin2@test.com']);
        $target = $this->makeUser(['role' => 'member', 'email' => 'deleteme@test.com']);

        $this->actingAs($staff)
            ->delete(route('admin.members.destroy', $target))
            ->assertForbidden();
        $this->assertDatabaseHas('users', ['id' => $target->id]);

        $this->actingAs($admin)
            ->delete(route('admin.members.destroy', $target))
            ->assertRedirect(route('admin.members.index'));
        $this->assertDatabaseMissing('users', ['id' => $target->id]);
    }

    public function test_staff_cannot_delete_product_but_can_view_index(): void
    {
        $staff = $this->makeUser(['role' => 'staff']);
        $admin = $this->makeUser(['role' => 'admin', 'email' => 'adminprod@test.com']);
        $category = $this->makeCategory();
        $product = \App\Models\Product::create([
            'category_id' => $category->id,
            'name_ar'     => 'منتج',
            'name_en'     => 'Product',
            'price'       => 10,
            'is_active'   => true,
        ]);

        $this->actingAs($staff)->get(route('admin.products.index'))->assertOk();
        $this->actingAs($staff)
            ->delete(route('admin.products.destroy', $product))
            ->assertForbidden();
        $this->assertDatabaseHas('products', ['id' => $product->id]);

        $this->actingAs($admin)
            ->delete(route('admin.products.destroy', $product))
            ->assertRedirect(route('admin.products.index'));
        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    public function test_member_cannot_view_or_edit_another_member_via_admin_urls(): void
    {
        $attacker = $this->makeUser(['role' => 'member', 'email' => 'attacker@test.com']);
        $victim = $this->makeUser(['role' => 'member', 'email' => 'victim@test.com', 'points_balance' => 500]);

        $this->actingAs($attacker)
            ->get(route('admin.members.edit', $victim))
            ->assertForbidden();

        $this->actingAs($attacker)
            ->put(route('admin.members.update', $victim), [
                'name'  => 'Hacked',
                'email' => 'victim@test.com',
            ])
            ->assertForbidden();

        $this->actingAs($attacker)
            ->post(route('admin.members.points', $victim), [
                'points'    => 1,
                'operation' => 'add',
            ])
            ->assertForbidden();

        $this->assertSame(500, (int) $victim->fresh()->points_balance);
        $this->assertSame('victim@test.com', $victim->fresh()->email);
    }

    public function test_admin_member_route_rejects_admin_user_binding(): void
    {
        $admin = $this->makeUser(['role' => 'admin']);
        $otherAdmin = $this->makeUser(['role' => 'admin', 'email' => 'otheradmin@test.com']);

        // Scoped binding: admins must still 404
        $this->actingAs($admin)
            ->get(route('admin.members.edit', $otherAdmin))
            ->assertNotFound();

        $this->actingAs($admin)->put(route('admin.members.update', $otherAdmin), [
            'name'      => $otherAdmin->name,
            'email'     => $otherAdmin->email,
            'is_active' => 0,
        ])->assertNotFound();

        $this->assertTrue($otherAdmin->fresh()->is_active);
    }

    public function test_admin_sees_members_and_staff_on_separate_lists(): void
    {
        $admin = $this->makeUser(['role' => 'admin', 'email' => 'listadmin@test.com']);
        $staff = $this->makeUser(['role' => 'staff', 'email' => 'liststaff@test.com']);
        $member = $this->makeUser(['role' => 'member', 'email' => 'listmember@test.com']);

        $membersHtml = $this->actingAs($admin)->get(route('admin.members.index'))->assertOk()->getContent();

        $this->assertStringContainsString('listmember@test.com', $membersHtml);
        $this->assertStringNotContainsString('liststaff@test.com', $membersHtml);
        $this->assertStringNotContainsString('listadmin@test.com', $membersHtml);

        $staffHtml = $this->actingAs($admin)->get(route('admin.staff.index'))->assertOk()->getContent();

        $this->assertStringContainsString('liststaff@test.com', $staffHtml);
        $this->assertStringNotContainsString('listmember@test.com', $staffHtml);

        $this->actingAs($admin)->get(route('admin.staff.edit', $staff))->assertOk();
        $this->actingAs($admin)->get(route('admin.members.edit', $staff))->assertNotFound();
    }

    public function test_staff_list_shows_members_only(): void
    {
        $viewer = $this->makeUser(['role' => 'staff', 'email' => 'viewer@test.com']);
        $otherStaff = $this->makeUser(['role' => 'staff', 'email' => 'otherstaff@test.com']);
        $member = $this->makeUser(['role' => 'member', 'email' => 'onlymember@test.com']);

        $html = $this->actingAs($viewer)->get(route('admin.members.index'))->assertOk()->getContent();

        $this->assertStringContainsString('onlymember@test.com', $html);
        $this->assertStringNotContainsString('otherstaff@test.com', $html);
    }

    public function test_member_profile_update_only_affects_self(): void
    {
        $a = $this->makeUser(['role' => 'member', 'email' => 'a@test.com', 'name' => 'Alice']);
        $b = $this->makeUser(['role' => 'member', 'email' => 'b@test.com', 'name' => 'Bob']);

        $this->actingAs($a)->put(route('member.profile.update'), [
            'name'  => 'Alice Updated',
            'email' => 'a@test.com',
            'phone' => '+963911111111',
        ])->assertRedirect();

        $this->assertSame('Alice Updated', $a->fresh()->name);
        $this->assertSame('Bob', $b->fresh()->name);
    }
}
