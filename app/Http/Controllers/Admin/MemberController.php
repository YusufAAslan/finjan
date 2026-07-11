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
        // Admins manage members + staff; staff only manage loyalty members
        $query = auth()->user()->isAdmin()
            ? User::whereIn('role', ['member', 'staff'])
            : User::where('role', 'member');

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

        $member->fill([
            'name'  => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
        ]);
        // Privileged field — explicit assignment (not mass-assignable)
        $member->is_active = $request->boolean('is_active');
        $member->save();

        return back()->with('success', __('messages.updated'));
    }

    /** Adjust loyalty points balance for a member (atomic + row-locked). */
    public function adjustPoints(Request $request, User $member): RedirectResponse
    {
        // Loyalty points apply to club members only
        if (! $member->isMember()) {
            abort(404);
        }

        $data = $request->validate([
            'points'      => ['required', 'integer', 'min:1'],
            'operation'   => ['required', 'in:add,deduct'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            DB::transaction(function () use ($data, $member) {
                // Pessimistic lock prevents concurrent double-spend / lost updates
                $locked = User::whereKey($member->id)->lockForUpdate()->firstOrFail();

                $delta = $data['operation'] === 'add' ? $data['points'] : -$data['points'];
                $newBalance = max(0, $locked->points_balance + $delta);

                // Privileged field — explicit assignment (not mass-assignable)
                $locked->points_balance = $newBalance;
                $locked->save();

                LoyaltyPointsHistory::create([
                    'user_id'       => $locked->id,
                    'points'        => $delta,
                    'type'          => $data['operation'] === 'add' ? 'earned' : 'redeemed',
                    'description'   => $data['description']
                                        ?? ($data['operation'] === 'add'
                                            ? __('messages.adjust_add')
                                            : __('messages.adjust_deduct')),
                    'balance_after' => $newBalance,
                    'created_by'    => auth()->id(),
                ]);
            });
        } catch (\Throwable $e) {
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
