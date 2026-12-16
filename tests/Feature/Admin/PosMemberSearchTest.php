<?php

namespace Tests\Feature\Admin;

use Tests\AuditTestCase;

class PosMemberSearchTest extends AuditTestCase
{
    public function test_staff_can_find_members_by_card_phone_or_name_prefix(): void
    {
        $staff = $this->makeUser(['role' => 'staff']);
        $member = $this->makeUser(['name' => 'Layla Haddad', 'phone' => '0991234567', 'member_card_number' => 'FNG-ABCD1234']);

        foreach (['FNG-ABCD', '099123', 'layla'] as $term) {
            $this->actingAs($staff)->getJson(route('admin.members.search', ['q' => $term]))
                ->assertOk()
                ->assertExactJson([['id' => $member->id, 'label' => 'Layla Haddad — FNG-ABCD1234']]);
        }
    }

    public function test_search_hides_inactive_members_and_non_members_and_is_capped(): void
    {
        $staff = $this->makeUser(['role' => 'staff']);
        $this->makeUser(['name' => 'Zed Inactive', 'is_active' => false]);
        $this->makeUser(['name' => 'Zed Staff', 'role' => 'staff']);
        foreach (range(1, 12) as $i) {
            $this->makeUser(['name' => "Zed Member {$i}"]);
        }

        $rows = $this->actingAs($staff)->getJson(route('admin.members.search', ['q' => 'Zed']))->assertOk()->json();

        $this->assertCount(10, $rows);
        $this->assertStringNotContainsString('Inactive', json_encode($rows));
        $this->assertStringNotContainsString('Staff', json_encode($rows));
    }

    public function test_short_terms_and_wildcards_return_nothing(): void
    {
        $staff = $this->makeUser(['role' => 'staff']);
        $this->makeUser(['name' => 'Anyone']);

        $this->actingAs($staff)->getJson(route('admin.members.search', ['q' => 'A']))->assertOk()->assertExactJson([]);
        $this->actingAs($staff)->getJson(route('admin.members.search', ['q' => '%%']))->assertOk()->assertExactJson([]);
    }

    public function test_members_and_guests_cannot_search(): void
    {
        $this->getJson(route('admin.members.search', ['q' => 'ab']))->assertUnauthorized();
        $this->actingAs($this->makeUser())->getJson(route('admin.members.search', ['q' => 'ab']))->assertForbidden();
    }

    public function test_checkout_page_no_longer_lists_every_member(): void
    {
        $staff = $this->makeUser(['role' => 'staff']);
        $this->makeUser(['name' => 'Should Not Be Listed']);

        $this->actingAs($staff)->get(route('admin.checkout.index'))->assertOk()->assertDontSee('Should Not Be Listed');
    }

    public function test_product_sort_order_above_the_column_limit_is_a_validation_error(): void
    {
        $admin = $this->makeUser(['role' => 'admin']);

        $this->actingAs($admin)->post(route('admin.products.store'), [
            'category_id' => $this->makeCategory()->id,
            'name_ar' => 'س',
            'name_en' => 'S',
            'price' => 5,
            'sort_order' => 300,
        ])->assertSessionHasErrors('sort_order');
    }
}
