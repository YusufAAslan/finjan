<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Reward;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View|RedirectResponse
    {
        // Admin and staff users should never land here; send them home.
        if (auth()->user()->hasAnyRole(['admin', 'staff'])) {
            return redirect()->route('admin.dashboard');
        }

        $user    = auth()->user();
        $history = $user->loyaltyHistory()->latest()->take(5)->get();
        $rewards = Reward::where('is_active', true)
                         ->where('points_required', '<=', $user->points_balance)
                         ->get();

        return view('member.dashboard', compact('user', 'history', 'rewards'));
    }

    public function points(): View|RedirectResponse
    {
        if (auth()->user()->hasAnyRole(['admin', 'staff'])) {
            return redirect()->route('admin.dashboard');
        }

        $user    = auth()->user();
        $history = $user->loyaltyHistory()->latest()->paginate(20);

        return view('member.points', compact('user', 'history'));
    }
}
