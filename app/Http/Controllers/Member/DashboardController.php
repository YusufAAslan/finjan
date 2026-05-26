<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Reward;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $user    = auth()->user();
        $history = $user->loyaltyHistory()->latest()->take(5)->get();
        $rewards = Reward::where('is_active', true)
                         ->where('points_required', '<=', $user->points_balance)
                         ->get();

        return view('member.dashboard', compact('user', 'history', 'rewards'));
    }

    public function points(): View
    {
        $user    = auth()->user();
        $history = $user->loyaltyHistory()->latest()->paginate(20);

        return view('member.points', compact('user', 'history'));
    }
}
