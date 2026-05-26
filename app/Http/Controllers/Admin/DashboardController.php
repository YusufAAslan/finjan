<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Reward;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'total_members'  => User::where('role', 'member')->count(),
            'active_rewards' => Reward::where('is_active', true)->count(),
            'total_products' => Product::where('is_active', true)->count(),
            'total_points'   => User::where('role', 'member')->sum('points_balance'),
        ];

        // Most recent 5 members for quick overview
        $recent_members = User::where('role', 'member')
                               ->latest()
                               ->take(5)
                               ->get();

        return view('admin.dashboard', compact('stats', 'recent_members'));
    }
}
