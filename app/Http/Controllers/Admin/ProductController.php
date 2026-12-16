<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $query = Product::with('category');

        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name_ar', 'like', "%{$search}%")
                  ->orWhere('name_en', 'like', "%{$search}%");
            });
        }

        if ($cat = $request->get('category')) {
            $query->where('category_id', $cat);
        }

        $products   = $query->orderBy('category_id')->orderBy('sort_order')->paginate(15)->withQueryString();
        $categories = Category::where('is_active', true)->orderBy('sort_order')->get();

        return view('admin.products.index', compact('products', 'categories'));
    }

    public function create(): View
    {
        $categories = Category::where('is_active', true)->orderBy('sort_order')->get();
        return view('admin.products.create', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateProduct($request);
        $data['image'] = $this->storeImage($request->file('image'));

        Product::create($data);

        return redirect()->route('admin.products.index')
                         ->with('success', __('messages.created'));
    }

    public function edit(Product $product): View
    {
        $categories = Category::where('is_active', true)->orderBy('sort_order')->get();
        return view('admin.products.edit', compact('product', 'categories'));
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $data = $this->validateProduct($request, $product->id);

        if ($request->hasFile('image') || $request->boolean('remove_image')) {
            if ($product->image) {
                Storage::disk('public')->delete($product->image);
            }

            $data['image'] = $this->storeImage($request->file('image'));
        }

        $product->update($data);

        return redirect()->route('admin.products.index')
                         ->with('success', __('messages.updated'));
    }

    public function destroy(Product $product): RedirectResponse
    {
        // Purge the stored image file before removing the DB record
        if ($product->image) {
            Storage::disk('public')->delete($product->image);
        }

        $product->delete();

        return redirect()->route('admin.products.index')
                         ->with('success', __('messages.deleted'));
    }

    /** Stores the upload as a WebP ≤ 800px wide; falls back to the original when GD can't convert it. */
    private function storeImage(?UploadedFile $file): ?string
    {
        if (! $file) {
            return null;
        }

        $img = function_exists('imagewebp') ? @imagecreatefromstring($file->get()) : false;
        if (! $img) {
            return $file->store('products', 'public');
        }

        $orientation = function_exists('exif_read_data') ? (@exif_read_data($file->path())['Orientation'] ?? 1) : 1;
        if ($angle = [3 => 180, 6 => 270, 8 => 90][$orientation] ?? 0) {
            $img = imagerotate($img, $angle, 0);
        }

        imagepalettetotruecolor($img);
        if (imagesx($img) > 800) {
            $img = imagescale($img, 800);
        }
        imagesavealpha($img, true);

        ob_start();
        imagewebp($img, null, 80);
        $path = 'products/'.Str::random(40).'.webp';
        Storage::disk('public')->put($path, ob_get_clean());

        return $path;
    }

    /** Centralised validation rules for create/update. */
    private function validateProduct(Request $request, ?int $ignore = null): array
    {
        $validated = $request->validate([
            'category_id'    => ['required', 'exists:categories,id'],
            'name_ar'        => ['required', 'string', 'max:150'],
            'name_en'        => ['required', 'string', 'max:150'],
            'description_ar' => ['nullable', 'string'],
            'description_en' => ['nullable', 'string'],
            'price'          => ['required', 'numeric', 'min:0'],
            // Empty = unlimited. A number is the units available to order online.
            'stock_quantity' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'sort_order'     => ['nullable', 'integer', 'min:0', 'max:255'], // tinyint column
            'is_featured'    => ['boolean'],
            'is_active'      => ['boolean'],
            'image'          => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ]);

        $validated['is_featured'] = $request->boolean('is_featured');
        $validated['is_active']   = $request->boolean('is_active');
        unset($validated['image']);

        return $validated;
    }
}
