<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\View\View;

class MenuController extends Controller
{
    public function index(): View
    {
        return view('menu', Product::catalog());
    }
}
