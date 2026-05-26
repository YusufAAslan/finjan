<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuthController extends Controller
{
    // ─── Login ────────────────────────────────────────────────────────────────

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        return $this->redirectByRole();
    }

    // ─── Register ─────────────────────────────────────────────────────────────

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(RegisterRequest $request): RedirectResponse
    {
        $user = User::create([
            'name'               => $request->name,
            'email'              => $request->email,
            'phone'              => $request->phone,
            'password'           => $request->password, // hashed via cast
            'role'               => 'member',
            'member_card_number' => User::generateCardNumber(),
        ]);

        auth()->login($user);

        return redirect()->route('member.dashboard')
                         ->with('success', __('messages.welcome_member'));
    }

    // ─── Logout ───────────────────────────────────────────────────────────────

    public function logout(Request $request): RedirectResponse
    {
        auth()->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    // ─── Helper ───────────────────────────────────────────────────────────────

    /** Redirect user to their respective dashboard after login. */
    private function redirectByRole(): RedirectResponse
    {
        return match (auth()->user()->role) {
            'admin', 'staff' => redirect()->route('admin.dashboard'),
            default          => redirect()->route('member.dashboard'),
        };
    }
}
