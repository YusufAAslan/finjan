<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(): View
    {
        return view('member.profile', ['user' => auth()->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = auth()->user();

        $data = $request->validate([
            // Unicode-safe: allows letters (Arabic/Latin), spaces, digits — blocks HTML tags
            'name'  => ['required', 'string', 'max:255', 'regex:/^[\pL\s\d]+$/u'],
            'email' => ['required', 'email', 'max:255', "unique:users,email,{$user->id}"],
            // Only digits, spaces, hyphens, plus, parentheses — prevents float/text abuse
            'phone' => ['nullable', 'string', 'regex:/^([0-9\s\-\+\(\)]*)$/', 'min:10', 'max:20'],
        ]);

        $user->fill($data);
        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }
        $user->save();

        if ($user->wasChanged('email')) {
            $user->sendEmailVerificationNotification();
        }

        return back()->with('success', __('messages.profile_updated'));
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required'],
            'password'         => ['required', 'confirmed', Password::defaults()],
        ]);

        if (! Hash::check($request->current_password, auth()->user()->password)) {
            return back()->withErrors(['current_password' => __('auth.password')]);
        }

        auth()->user()->update(['password' => $request->password]);

        return back()->with('success', __('messages.password_updated'));
    }
}
