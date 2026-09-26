<?php

namespace Tests\Feature\Admin;

use App\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\AuditTestCase;

class ProductImageTest extends AuditTestCase
{
    public function test_admin_can_replace_and_remove_product_image(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('products/old.jpg', 'x');
        $admin = $this->makeUser(['role' => 'admin']);
        $product = Product::create([
            'category_id' => $this->makeCategory()->id,
            'name_ar' => 'شاي', 'name_en' => 'Tea', 'price' => 10, 'image' => 'products/old.jpg',
        ]);
        $fields = ['category_id' => $product->category_id, 'name_ar' => 'شاي', 'name_en' => 'Tea', 'price' => 10];

        $this->actingAs($admin)->put(route('admin.products.update', $product), $fields + [
            'image' => UploadedFile::fake()->createWithContent('new.png', base64_decode(
                'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII='
            )),
        ])->assertRedirect();

        Storage::disk('public')->assertMissing('products/old.jpg');
        $newImage = $product->fresh()->image;
        Storage::disk('public')->assertExists($newImage);

        $this->actingAs($admin)->put(route('admin.products.update', $product), $fields + ['remove_image' => 1])
            ->assertRedirect();

        $this->assertNull($product->fresh()->image);
        Storage::disk('public')->assertMissing($newImage);
    }
}
