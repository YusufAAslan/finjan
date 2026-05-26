<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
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

        $product = Product::create($data);

        if ($request->hasFile('image')) {
            // storeAs with hashName() gives an explicit, collision-safe hashed filename
            $file = $request->file('image');
            $path = $file->storeAs('products', $file->hashName(), 'public');
            $product->update(['image' => $path]);
        }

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
        $product->update($data);

        if ($request->hasFile('image')) {
            // Remove the previous image from disk before writing the replacement
            if ($product->image) {
                Storage::disk('public')->delete($product->image);
            }

            $file = $request->file('image');
            $path = $file->storeAs('products', $file->hashName(), 'public');
            $product->update(['image' => $path]);
        }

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
            'sort_order'     => ['nullable', 'integer', 'min:0'],
            'is_featured'    => ['boolean'],
            'is_active'      => ['boolean'],
            'image'          => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ]);

        $validated['is_featured'] = $request->boolean('is_featured');
        $validated['is_active']   = $request->boolean('is_active');

        return $validated;
    }
}
