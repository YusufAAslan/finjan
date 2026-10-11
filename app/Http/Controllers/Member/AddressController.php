<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\AddressRequest;
use App\Models\Address;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AddressController extends Controller
{
    public function index(Request $request): View
    {
        $addresses = $request->user()->addresses()->orderByDesc('is_default')->orderBy('id')->get();

        return view('member.addresses.index', compact('addresses'));
    }

    public function create(): View
    {
        return view('member.addresses.create');
    }

    public function store(AddressRequest $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->addresses()->count() >= (int) config('business.shop.max_addresses')) {
            throw ValidationException::withMessages(['label' => __('shop.addresses.limit')]);
        }

        DB::transaction(function () use ($request, $user): void {
            $address = new Address($request->safe()->except('is_default'));
            $address->user_id = $user->id;
            // The first address is always the default.
            $address->is_default = $user->addresses()->doesntExist() || $request->boolean('is_default');
            $address->save();

            $this->keepSingleDefault($address);
        });

        return redirect()->route('member.addresses.index')->with('success', __('shop.addresses.saved'));
    }

    public function edit(Request $request, int $id): View
    {
        $address = $request->user()->addresses()->findOrFail($id);

        return view('member.addresses.edit', compact('address'));
    }

    public function update(AddressRequest $request, int $id): RedirectResponse
    {
        $address = $request->user()->addresses()->findOrFail($id);

        DB::transaction(function () use ($request, $address): void {
            $address->fill($request->safe()->except('is_default'));
            if ($request->boolean('is_default')) {
                $address->is_default = true;
            }
            $address->save();

            $this->keepSingleDefault($address);
        });

        return redirect()->route('member.addresses.index')->with('success', __('shop.addresses.saved'));
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $user = $request->user();
        $address = $user->addresses()->findOrFail($id);

        DB::transaction(function () use ($user, $address): void {
            $wasDefault = $address->is_default;
            $address->delete();

            if ($wasDefault) {
                $user->addresses()->orderBy('id')->first()?->forceFill(['is_default' => true])->save();
            }
        });

        return redirect()->route('member.addresses.index')->with('success', __('shop.addresses.deleted'));
    }

    /** Exactly one default address per member. */
    private function keepSingleDefault(Address $address): void
    {
        if ($address->is_default) {
            Address::query()
                ->where('user_id', $address->user_id)
                ->whereKeyNot($address->id)
                ->update(['is_default' => false]);
        }
    }
}
