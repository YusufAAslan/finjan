<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LoyaltyPointsHistory;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class MemberController extends Controller
{
    public function index(Request $request): View
    {
        // Admins see all users (admin + staff + member).
        // Staff see only club members.
        $query = auth()->user()->hasRole('admin')
            ? User::query()
            : User::role('member');

        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $members = $query->latest()->paginate(15)->withQueryString();

        return view('admin.members.index', compact('members'));
    }

    public function create(): View
    {
        return view('admin.members.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name'           => ['required', 'string', 'max:255', 'regex:/^[\pL\s\d]+$/u'],
            'email'          => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone'          => ['nullable', 'string', 'regex:/^([0-9\s\-\+\(\)]*)$/', 'min:10', 'max:20'],
            'password'       => ['required', 'confirmed', Password::min(8)],
            'initial_points' => ['nullable', 'integer', 'min:0'],
            'is_active'      => ['boolean'],
        ]);

        $member = User::create([
            'name'               => $data['name'],
            'email'              => $data['email'],
            'phone'              => $data['phone'] ?? null,
            'password'           => $data['password'],
            'role'               => 'member',
            'points_balance'     => $data['initial_points'] ?? 0,
            'member_card_number' => User::generateCardNumber(),
            'is_active'          => $request->boolean('is_active', true),
        ]);

        $member->assignRole('member');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        if (($data['initial_points'] ?? 0) > 0) {
            LoyaltyPointsHistory::create([
                'user_id'       => $member->id,
                'points'        => $data['initial_points'],
                'type'          => 'earned',
                'description'   => __('messages.adjust_add'),
                'balance_after' => $data['initial_points'],
                'created_by'    => auth()->id(),
            ]);
        }

        return redirect()->route('admin.members.index')
                         ->with('success', __('messages.member_created'));
    }

    public function edit(User $member): View
    {
        $history = $member->loyaltyHistory()->latest()->take(10)->get();

        // Pass all roles so the edit view can render the role dropdown for admins
        $roles = Role::orderBy('name')->get();

        return view('admin.members.edit', compact('member', 'history', 'roles'));
    }

    public function update(Request $request, User $member): RedirectResponse
    {
        // ── Validate profile fields ────────────────────────────────────────────
        $data = $request->validate([
            'name'      => ['required', 'string', 'max:255', 'regex:/^[\pL\s\d]+$/u'],
            'email'     => ['required', 'email', 'max:255', "unique:users,email,{$member->id}"],
            'phone'     => ['nullable', 'string', 'regex:/^([0-9\s\-\+\(\)]*)$/', 'min:10', 'max:20'],
            'is_active' => ['boolean'],
        ]);

        // ── Validate role only when the acting user has the required permission ──
        $roleChanged = false;
        if (auth()->user()->can('manage-users') && $request->filled('role')) {
            $request->validate([
                'role' => ['required', 'string', 'exists:roles,name'],
            ]);
            $roleChanged = true;
        }

        // ── Wrap everything in a transaction ──────────────────────────────────
        DB::transaction(function () use ($request, $member, $data, $roleChanged) {
            $member->update([
                'name'      => $data['name'],
                'email'     => $data['email'],
                'phone'     => $data['phone'] ?? null,
                'is_active' => $request->boolean('is_active'),
            ]);

            if ($roleChanged) {
                $newRole = $request->input('role');

                // Sync Spatie role (replaces all existing roles atomically)
                $member->syncRoles([$newRole]);

                // Keep the legacy `role` column in sync so existing queries work
                $member->update(['role' => $newRole]);
            }
        });

        $message = $roleChanged
            ? __('messages.role_updated') . ' ' . __('messages.updated')
            : __('messages.updated');

        return back()->with('success', $message);
    }

    /** Adjust loyalty points balance for a member (atomic). */
    public function adjustPoints(Request $request, User $member): RedirectResponse
    {
        // Defence-in-depth: route middleware already requires role:admin|staff,
        // but we also enforce the granular permission so the logic stays correct
        // even if route middleware is later changed.
        if (! $request->user()->can('adjust-points')) {
            abort(403);
        }

        $data = $request->validate([
            'points'      => ['required', 'integer', 'min:1'],
            'operation'   => ['required', 'in:add,deduct'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            DB::beginTransaction();

            $delta = $data['operation'] === 'add' ? $data['points'] : -$data['points'];

            $freshBalance = $member->fresh()->points_balance;
            $newBalance   = max(0, $freshBalance + $delta);

            $member->update(['points_balance' => $newBalance]);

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
