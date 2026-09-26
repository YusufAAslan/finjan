<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Reward;
use App\Sales\MemberQrToken;
use Illuminate\Http\Response;
use Illuminate\View\View;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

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

    public function qr(MemberQrToken $tokens): Response
    {
        $svg = QrCode::size(240)->margin(1)->color(15, 30, 74)
            ->generate($tokens->issue(auth()->user()));

        return response((string) $svg, 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    public function points(): View
    {
        $user    = auth()->user();
        $history = $user->loyaltyHistory()->latest()->paginate(20);

        return view('member.points', compact('user', 'history'));
    }
}
