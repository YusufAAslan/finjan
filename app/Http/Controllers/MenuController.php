<?php

namespace App\Http\Controllers;

use App\AI\MenuAssistant;
use App\Models\Category;
use App\Models\Product;
use Illuminate\View\View;

class MenuController extends Controller
{
    public function index(): View
    {
        $categories = Category::where('is_active', true)
                               ->orderBy('sort_order')
                               ->get();

        $products = Product::with('category')
                            ->active()
                            ->orderBy('sort_order')
                            ->get();

        return view('menu', [
            'categories' => $categories,
            'products' => $products,
            'assistantEnabled' => MenuAssistant::enabled(),
        ]);
    }
}
