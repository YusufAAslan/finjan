<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LoyaltyPointsHistory;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MemberController extends Controller
{
    public function index(Request $request): View
    {
        $query = User::where('role', 'member');

        // Search by name or email
        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $members = $query->latest()->paginate(15)->withQueryString();

        return view('admin.members.index', compact('members'));
    }

    public function edit(User $member): View
    {
        // Load the last 10 transactions for the points history preview
        $history = $member->loyaltyHistory()->latest()->take(10)->get();
        return view('admin.members.edit', compact('member', 'history'));
    }

    public function update(Request $request, User $member): RedirectResponse
    {
        $data = $request->validate([
            // Unicode-safe: allows letters (Arabic/Latin), spaces, digits — blocks HTML tags
            'name'      => ['required', 'string', 'max:255', 'regex:/^[\pL\s\d]+$/u'],
            'email'     => ['required', 'email', 'max:255', "unique:users,email,{$member->id}"],
            // Only digits, spaces, hyphens, plus, parentheses — prevents float/text abuse
            'phone'     => ['nullable', 'string', 'regex:/^([0-9\s\-\+\(\)]*)$/', 'min:10', 'max:20'],
            'is_active' => ['boolean'],
        ]);

        $member->update([
            'name'      => $data['name'],
            'email'     => $data['email'],
            'phone'     => $data['phone'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', __('messages.updated'));
    }

    /** Adjust loyalty points balance for a member (atomic). */
    public function adjustPoints(Request $request, User $member): RedirectResponse
    {
        $data = $request->validate([
            'points'      => ['required', 'integer', 'min:1'],
            'operation'   => ['required', 'in:add,deduct'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            DB::beginTransaction();

            $delta = $data['operation'] === 'add' ? $data['points'] : -$data['points'];

            // Re-read the balance inside the transaction to avoid race conditions
            $freshBalance = $member->fresh()->points_balance;
            $newBalance   = max(0, $freshBalance + $delta);

            // Update balance on the user record
            $member->update(['points_balance' => $newBalance]);

            // Record the transaction history entry atomically with the balance update
            LoyaltyPointsHistory::create([
                'user_id'       => $member->id,
                'points'        => $delta,
                'type'          => $data['operation'] === 'add' ? 'earned' : 'redeemed',
                'description'   => $data['description']
                                    ?? ($data['operation'] === 'add'
                                        ? __('messages.adjust_add')
                                        : __('messages.adjust_deduct')),
                'balance_after' => $newBalance,
                'created_by'    => auth()->id(),
            ]);

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()->with('error', __('messages.error_occurred'));
        }

        return back()->with('success', $data['operation'] === 'add'
            ? __('messages.points_added')
            : __('messages.points_deducted'));
    }

    public function destroy(User $member): RedirectResponse
    {
        $member->delete();
        return redirect()->route('admin.members.index')
                         ->with('success', __('messages.deleted'));
    }
}
