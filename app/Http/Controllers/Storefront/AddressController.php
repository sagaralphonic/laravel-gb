<?php

namespace App\Http\Controllers\Storefront;

use App\Domain\Customer\Models\Address;
use App\Http\Controllers\Controller;
use App\Http\Requests\AddressRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AddressController extends Controller
{
    /** GET /addresses (FR-13) */
    public function index(Request $request): JsonResponse
    {
        return response()->json(
            $request->user()->addresses()->latest()->get()
        );
    }

    /** POST /addresses */
    public function store(AddressRequest $request): JsonResponse
    {
        $address = DB::transaction(function () use ($request) {
            if ($request->boolean('is_default')) {
                $request->user()->addresses()->update(['is_default' => false]);
            }

            return $request->user()->addresses()->create($request->validated());
        });

        return response()->json($address, 201);
    }

    /** PATCH /addresses/{address} */
    public function update(AddressRequest $request, Address $address): JsonResponse
    {
        $this->authorizeOwnership($request, $address);

        DB::transaction(function () use ($request, $address) {
            if ($request->boolean('is_default')) {
                $request->user()->addresses()->update(['is_default' => false]);
            }

            $address->update($request->validated());
        });

        return response()->json($address->fresh());
    }

    /** DELETE /addresses/{address} */
    public function destroy(Request $request, Address $address): JsonResponse
    {
        $this->authorizeOwnership($request, $address);
        $address->delete();

        return response()->json(['message' => 'Address deleted.']);
    }

    private function authorizeOwnership(Request $request, Address $address): void
    {
        abort_if($address->customer_id !== $request->user()->id, 403, 'This address does not belong to you.');
    }
}
