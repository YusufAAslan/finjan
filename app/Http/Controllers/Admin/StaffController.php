<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreStaffRequest;
use App\Http\Requests\Admin\UpdateStaffRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class StaffController extends Controller
{
    public function index(): View
    {
        $staffMembers = User::query()
            ->where('role', 'staff')
            ->when(request('search'), function ($query, string $search): void {
                $query->where(function ($inner) use ($search): void {
                    $inner->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.staff.index', [
            'staffMembers' => $staffMembers,
            'search' => trim((string) request('search', '')),
        ]);
    }

    public function create(): View
    {
        return view('admin.staff.create');
    }

    public function store(StoreStaffRequest $request): RedirectResponse
    {
        $staff = new User;
        $staff->fill([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'phone' => $request->validated('phone'),
            'password' => $request->validated('password'),
        ]);
        $staff->role = 'staff';
        $staff->is_active = $request->boolean('is_active', true);
        $staff->points_balance = 0;
        $staff->save();

        return redirect()
            ->route('admin.staff.index')
            ->with('success', __('staff.messages.created'));
    }

    public function edit(User $staff): View
    {
        return view('admin.staff.edit', compact('staff'));
    }

    public function update(UpdateStaffRequest $request, User $staff): RedirectResponse
    {
        $staff->fill([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'phone' => $request->validated('phone'),
        ]);

        if ($password = $request->validated('password')) {
            $staff->password = $password;
        }

        $staff->is_active = $request->boolean('is_active');
        $staff->save();

        return redirect()
            ->route('admin.staff.index')
            ->with('success', __('staff.messages.updated'));
    }

    public function destroy(User $staff): RedirectResponse
    {
        if ($staff->id === auth()->id()) {
            return back()->with('error', __('staff.messages.cannot_delete_self'));
        }

        if ($staff->sales()->exists()) {
            return back()->with('error', __('staff.messages.cannot_delete_with_sales'));
        }

        $staff->delete();

        return redirect()
            ->route('admin.staff.index')
            ->with('success', __('staff.messages.deleted'));
    }
}
