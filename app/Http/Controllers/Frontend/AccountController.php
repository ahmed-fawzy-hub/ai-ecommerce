<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\ChangePasswordRequest;
use App\Http\Requests\UpdateAccountRequest;
use App\Http\Requests\AddressRequest;
use App\Models\Address;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('frontend.account.index', [
            'user' => $user,
            'addresses' => $user->addresses()->orderByDesc('is_default')->latest('id')->get(),
            'ordersCount' => $user->orders()->count(),
            'recentOrders' => $user->orders()->latest('id')->limit(3)->get(),
        ]);
    }

    public function update(UpdateAccountRequest $request): JsonResponse
    {
        $request->user()->update($request->validated());

        return response()->json([
            'status' => true,
            'message' => 'Your account details were updated.',
            'user' => $request->user()->only(['name', 'phone']),
        ]);
    }

    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        $request->user()->update(['password' => $request->validated('password')]);

        // Keep this browser signed in with a fresh session id.
        $request->session()->regenerate();

        return response()->json([
            'status' => true,
            'message' => 'Your password was changed.',
            'csrf_token' => csrf_token(),
        ]);
    }

    /** Most addresses one customer can save. */
    public const MAX_ADDRESSES = 10;

    public function storeAddress(AddressRequest $request): JsonResponse
    {
        $user = $request->user();

        if ($user->addresses()->count() >= self::MAX_ADDRESSES) {
            return response()->json(['status' => false, 'message' => 'You can save up to ' . self::MAX_ADDRESSES . ' addresses. Please delete one first.'], 422);
        }

        $address = DB::transaction(function () use ($request, $user) {
            $data = $request->safe()->except('is_default');
            // The first address, or one marked default, becomes the default.
            $makeDefault = $request->boolean('is_default') || ! $user->addresses()->exists();

            if ($makeDefault) {
                $user->addresses()->update(['is_default' => false]);
            }

            return $user->addresses()->create($data + ['is_default' => $makeDefault]);
        });

        return response()->json(['status' => true, 'message' => 'Address added.', 'address' => $this->addressData($address)], 201);
    }

    public function updateAddress(AddressRequest $request, Address $address): JsonResponse
    {
        abort_unless($address->user_id === $request->user()->id, 404);

        DB::transaction(function () use ($request, $address) {
            $address->fill($request->safe()->except('is_default'));

            if ($request->boolean('is_default') && ! $address->is_default) {
                $request->user()->addresses()->update(['is_default' => false]);
                $address->is_default = true;
            }

            $address->save();
        });

        return response()->json(['status' => true, 'message' => 'Address updated.', 'address' => $this->addressData($address->fresh())]);
    }

    protected function addressData(Address $address): array
    {
        return $address->only(['id', 'name', 'phone', 'address_line', 'city', 'state', 'country', 'postal_code', 'is_default']) + ['one_line' => $address->oneLine()];
    }

    public function destroyAddress(Request $request, Address $address): JsonResponse
    {
        abort_unless($address->user_id === $request->user()->id, 404);

        DB::transaction(function () use ($request, $address) {
            $wasDefault = $address->is_default;
            $address->delete();

            // Another saved address takes over as default.
            if ($wasDefault) {
                $request->user()->addresses()->latest('id')->first()?->update(['is_default' => true]);
            }
        });

        return response()->json(['status' => true, 'message' => 'Address deleted.']);
    }

    public function makeDefaultAddress(Request $request, Address $address): JsonResponse
    {
        abort_unless($address->user_id === $request->user()->id, 404);

        DB::transaction(function () use ($request, $address) {
            $request->user()->addresses()->update(['is_default' => false]);
            $address->update(['is_default' => true]);
        });

        return response()->json(['status' => true, 'message' => 'Default address updated.']);
    }
}
