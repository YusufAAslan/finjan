<?php

namespace App\Http\Controllers;

use App\Models\Reward;
use Illuminate\View\View;

class MembershipController extends Controller
{
    public function index(): View
    {
        $rewards = Reward::where('is_active', true)
                         ->orderBy('points_required')
                         ->get();

        return view('membership', compact('rewards'));
    }
}
