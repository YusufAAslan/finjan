<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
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
        $user = new User;
        $user->fill([
            'name'     => $request->name,
            'email'    => $request->email,
            'phone'    => $request->phone,
            'password' => $request->password, // hashed via cast
        ]);
        // Privileged fields — explicit assignment (not mass-assignable)
        $user->role               = 'member';
        $user->member_card_number = User::generateCardNumber();
        $user->save();

        event(new Registered($user));
        auth()->login($user);

        return redirect()->route('verification.notice');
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
            // Members return to where they were going (e.g. checkout after "Sign in to order").
            default          => redirect()->intended(route('member.dashboard')),
        };
    }
}
