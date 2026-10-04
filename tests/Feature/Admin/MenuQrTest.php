<?php

namespace Tests\Feature\Admin;

use Tests\AuditTestCase;

class MenuQrTest extends AuditTestCase
{
    public function test_staff_can_view_and_download_the_menu_qr(): void
    {
        $staff = $this->makeUser(['role' => 'staff']);
        $member = $this->makeUser(['role' => 'member']);

        $this->get(route('admin.menu-qr'))->assertRedirect(route('login'));
        $this->actingAs($member)->get(route('admin.menu-qr'))->assertForbidden();

        $page = $this->actingAs($staff)->get(route('admin.menu-qr'))->assertOk();
        $page->assertSee('finjan.cafe/menu', false);
        $page->assertSee('image/png;base64', false);

        $file = $this->actingAs($staff)->get(route('admin.menu-qr.download'))->assertOk();
        $this->assertSame('image/svg+xml; charset=UTF-8', $file->headers->get('Content-Type'));
        $this->assertStringContainsString('finjan-menu-qr.svg', $file->headers->get('Content-Disposition'));
        $this->assertStringContainsString('<svg', $file->getContent());
    }
}
