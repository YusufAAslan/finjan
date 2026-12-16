<?php

namespace App\Http\Controllers;

use App\AI\MenuAssistant;
use App\Models\Product;
use Illuminate\View\View;

class MenuController extends Controller
{
    public function index(): View
    {
        return view('menu', Product::catalog() + [
            'assistantEnabled' => MenuAssistant::enabled(),
        ]);
    }
}
