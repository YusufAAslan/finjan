<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $featured = Product::with('category')
                            ->active()
                            ->featured()
                            ->orderBy('sort_order')
                            ->take(8)
                            ->get();

        return view('home', compact('featured'));
    }
}
