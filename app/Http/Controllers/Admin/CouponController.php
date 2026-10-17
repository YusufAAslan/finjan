<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CouponType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CouponRequest;
use App\Models\Coupon;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CouponController extends Controller
{
    public function index(): View
    {
        $coupons = Coupon::query()->latest('id')->paginate(15);

        return view('admin.coupons.index', compact('coupons'));
    }

    public function create(): View
    {
        return view('admin.coupons.create', ['types' => CouponType::cases()]);
    }

    public function store(CouponRequest $request): RedirectResponse
    {
        Coupon::create($request->couponData());

        return redirect()->route('admin.coupons.index')->with('success', __('messages.created'));
    }

    public function edit(Coupon $coupon): View
    {
        return view('admin.coupons.edit', ['coupon' => $coupon, 'types' => CouponType::cases()]);
    }

    public function update(CouponRequest $request, Coupon $coupon): RedirectResponse
    {
        $coupon->update($request->couponData());

        return redirect()->route('admin.coupons.index')->with('success', __('messages.updated'));
    }

    public function destroy(Coupon $coupon): RedirectResponse
    {
        // A coupon that was used keeps its history; it can only be switched off.
        if ($coupon->redemptions()->exists()) {
            return back()->with('error', __('shop.coupons.has_redemptions'));
        }

        $coupon->delete();

        return redirect()->route('admin.coupons.index')->with('success', __('messages.deleted'));
    }
}
