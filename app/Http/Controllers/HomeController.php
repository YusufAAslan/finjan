<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $featured = Product::catalog()['products']->where('is_featured', true)->take(8);

        return view('home', compact('featured'));
    }
}
