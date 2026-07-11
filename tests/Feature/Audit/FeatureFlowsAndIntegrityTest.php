<?php

namespace Tests\Feature\Audit;

use App\Models\LoyaltyPointsHistory;
use App\Models\Product;
use App\Models\Reward;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\AuditTestCase;

class FeatureFlowsAndIntegrityTest extends AuditTestCase
{
    public function test_public_pages_return_200(): void
    {
        $this->get('/')->assertOk();
        $this->get('/menu')->assertOk();
        $this->get('/membership')->assertOk();
        $this->get('/up')->assertOk();
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();
    }

    public function test_locale_switch_whitelist_only(): void
    {
        $this->get('/?lang=en')->assertOk();
        $this->assertSame('en', app()->getLocale());

        $this->get('/?lang=ar')->assertOk();
        $this->assertSame('ar', app()->getLocale());

        // Unsupported locale ignored; session keeps prior or default
        $this->withSession(['locale' => 'en'])->get('/?lang=fr');
        $this->assertContains(app()->getLocale(), ['en', 'ar']);
    }

    public function test_member_dashboard_and_points_happy_path(): void
    {
        $member = $this->makeUser(['role' => 'member', 'points_balance' => 100]);

        $this->actingAs($member)->get('/member')->assertOk();
        $this->actingAs($member)->get('/member/points')->assertOk();
        $this->actingAs($member)->get('/member/profile')->assertOk();
    }

    public function test_member_profile_and_password_update(): void
    {
        $member = $this->makeUser(['role' => 'member', 'password' => 'password123']);

        $this->actingAs($member)->put('/member/profile', [
            'name'  => 'Updated Name',
            'email' => $member->email,
            'phone' => '+963933333333',
        ])->assertRedirect();

        $this->assertSame('Updated Name', $member->fresh()->name);

        $this->actingAs($member)->put('/member/profile/password', [
            'current_password'      => 'password123',
            'password'              => 'newpassword99',
            'password_confirmation' => 'newpassword99',
        ])->assertRedirect();

        $this->assertTrue(\Hash::check('newpassword99', $member->fresh()->password));

        $this->actingAs($member)->put('/member/profile/password', [
            'current_password'      => 'wrong',
            'password'              => 'anotherpass1',
            'password_confirmation' => 'anotherpass1',
        ])->assertSessionHasErrors('current_password');
    }

    public function test_member_profile_rejects_xss_name_and_invalid_phone(): void
    {
        $member = $this->makeUser(['role' => 'member']);

        $this->actingAs($member)->put('/member/profile', [
            'name'  => '<img src=x onerror=alert(1)>',
            'email' => $member->email,
        ])->assertSessionHasErrors('name');

        $this->actingAs($member)->put('/member/profile', [
            'name'  => 'Valid Name',
            'email' => $member->email,
            'phone' => 'not-a-phone!!!',
        ])->assertSessionHasErrors('phone');
    }

    public function test_admin_adjust_points_add_and_deduct_with_history(): void
    {
        $admin = $this->makeUser(['role' => 'admin']);
        $member = $this->makeUser(['role' => 'member', 'points_balance' => 100]);

        $this->actingAs($admin)->post(route('admin.members.points', $member), [
            'points'      => 50,
            'operation'   => 'add',
            'description' => 'Bonus',
        ])->assertRedirect();

        $this->assertSame(150, (int) $member->fresh()->points_balance);
        $this->assertDatabaseHas('loyalty_points_history', [
            'user_id'       => $member->id,
            'points'        => 50,
            'type'          => 'earned',
            'balance_after' => 150,
        ]);

        $this->actingAs($admin)->post(route('admin.members.points', $member), [
            'points'    => 200,
            'operation' => 'deduct',
        ])->assertRedirect();

        // Floor at 0 — no negative balance
        $this->assertSame(0, (int) $member->fresh()->points_balance);
    }

    public function test_admin_adjust_points_rejects_invalid_input(): void
    {
        $admin = $this->makeUser(['role' => 'admin']);
        $member = $this->makeUser(['role' => 'member', 'points_balance' => 10]);

        $this->actingAs($admin)->post(route('admin.members.points', $member), [
            'points'    => 0,
            'operation' => 'add',
        ])->assertSessionHasErrors('points');

        $this->actingAs($admin)->post(route('admin.members.points', $member), [
            'points'    => -5,
            'operation' => 'add',
        ])->assertSessionHasErrors('points');

        $this->actingAs($admin)->post(route('admin.members.points', $member), [
            'points'    => 5,
            'operation' => 'steal',
        ])->assertSessionHasErrors('operation');
    }

    public function test_deleting_member_cascades_loyalty_history(): void
    {
        $admin = $this->makeUser(['role' => 'admin']);
        $member = $this->makeUser(['role' => 'member', 'points_balance' => 50]);

        LoyaltyPointsHistory::create([
            'user_id'       => $member->id,
            'points'        => 50,
            'type'          => 'earned',
            'description'   => 'seed',
            'balance_after' => 50,
            'created_by'    => $admin->id,
        ]);

        $this->actingAs($admin)->delete(route('admin.members.destroy', $member));

        $this->assertDatabaseMissing('users', ['id' => $member->id]);
        $this->assertDatabaseMissing('loyalty_points_history', ['user_id' => $member->id]);
        // created_by should nullify, not delete admin
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_product_crud_happy_path_and_validation(): void
    {
        Storage::fake('public');
        $admin = $this->makeUser(['role' => 'admin']);
        $category = $this->makeCategory();

        $this->actingAs($admin)->post(route('admin.products.store'), [
            'category_id' => $category->id,
            'name_ar'     => 'قهوة',
            'name_en'     => 'Coffee',
            'price'       => 15.50,
            'is_active'   => 1,
        ])->assertRedirect(route('admin.products.index'));

        $product = Product::first();
        $this->assertNotNull($product);
        $this->assertSame('Coffee', $product->name_en);

        $this->actingAs($admin)->put(route('admin.products.update', $product), [
            'category_id' => $category->id,
            'name_ar'     => 'قهوة محدثة',
            'name_en'     => 'Updated Coffee',
            'price'       => 20,
            'is_active'   => 1,
        ])->assertRedirect(route('admin.products.index'));

        $this->assertSame('Updated Coffee', $product->fresh()->name_en);

        $this->actingAs($admin)->post(route('admin.products.store'), [
            'category_id' => $category->id,
            'name_ar'     => 'X',
            'name_en'     => 'Y',
            'price'       => -10,
        ])->assertSessionHasErrors('price');

        $this->actingAs($admin)->post(route('admin.products.store'), [
            'category_id' => $category->id,
            'name_ar'     => 'Bad',
            'name_en'     => 'File',
            'price'       => 5,
            'image'       => UploadedFile::fake()->create('malware.php', 100, 'application/x-php'),
        ])->assertSessionHasErrors('image');

        $this->actingAs($admin)->post(route('admin.products.store'), [
            'category_id' => $category->id,
            'name_ar'     => 'Big',
            'name_en'     => 'Big',
            'price'       => 5,
            'image'       => UploadedFile::fake()->create('big.jpg', 3000, 'image/jpeg'),
        ])->assertSessionHasErrors('image');
    }

    public function test_product_delete_removes_record(): void
    {
        Storage::fake('public');
        $admin = $this->makeUser(['role' => 'admin']);
        $category = $this->makeCategory();
        $product = Product::create([
            'category_id' => $category->id,
            'name_ar'     => 'حذف',
            'name_en'     => 'Delete Me',
            'price'       => 1,
            'is_active'   => true,
        ]);

        $this->actingAs($admin)->delete(route('admin.products.destroy', $product))
            ->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    public function test_search_injection_payload_does_not_error(): void
    {
        $admin = $this->makeUser(['role' => 'admin']);
        $payload = "%'; DROP TABLE users; --";

        $this->actingAs($admin)
            ->get('/admin/members?search='.urlencode($payload))
            ->assertOk();

        $this->assertTrue(User::query()->exists());
    }

    public function test_stored_xss_name_is_escaped_in_admin_list(): void
    {
        // Bypass form validation to simulate already-stored malicious data
        $admin = $this->makeUser(['role' => 'admin']);
        $member = $this->makeUser(['role' => 'member', 'name' => 'Safe']);
        DB::table('users')->where('id', $member->id)->update([
            'name' => '<script>alert("xss")</script>',
        ]);

        $html = $this->actingAs($admin)->get('/admin/members')->getContent();
        $this->assertStringNotContainsString('<script>alert("xss")</script>', $html);
        $this->assertTrue(
            str_contains($html, 'e&gt;') || str_contains($html, '&lt;script&gt;'),
            'Expected Blade-escaped script tags in output'
        );
    }

    public function test_concurrent_points_adjust_does_not_go_negative_unbounded(): void
    {
        $admin = $this->makeUser(['role' => 'admin']);
        $member = $this->makeUser(['role' => 'member', 'points_balance' => 100]);

        // Sequential rapid deducts simulating near-concurrent requests
        $this->actingAs($admin)->post(route('admin.members.points', $member), [
            'points' => 80, 'operation' => 'deduct',
        ]);
        $this->actingAs($admin)->post(route('admin.members.points', $member), [
            'points' => 80, 'operation' => 'deduct',
        ]);

        $this->assertSame(0, (int) $member->fresh()->points_balance);
        $this->assertGreaterThanOrEqual(0, (int) $member->fresh()->points_balance);
    }

    public function test_rewards_are_display_only_no_redeem_endpoint(): void
    {
        Reward::create([
            'name_ar'          => 'مشروب مجاني',
            'name_en'          => 'Free Drink',
            'points_required'  => 50,
            'is_active'        => true,
        ]);

        $member = $this->makeUser(['role' => 'member', 'points_balance' => 100]);
        $this->actingAs($member)->get('/member')->assertOk();

        // No redeem route should exist
        $this->actingAs($member)->post('/member/rewards/1/redeem')->assertNotFound();
    }

    public function test_fillable_guard_blocks_mass_assignment_of_privileged_fields(): void
    {
        $user = User::create([
            'name'               => 'Mass',
            'email'              => 'mass@test.com',
            'password'           => 'password123',
            'role'               => 'admin',
            'points_balance'     => 9999,
            'is_active'          => false,
            'member_card_number' => 'FNG-MASS0001',
        ]);

        $user = $user->fresh();
        $this->assertSame('member', $user->role); // DB default
        $this->assertSame(0, (int) $user->points_balance);
        $this->assertTrue($user->is_active);
        $this->assertNull($user->member_card_number);
    }
}
