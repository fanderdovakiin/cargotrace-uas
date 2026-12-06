<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Carrier;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CarrierApiController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', Carrier::class);

        $carriers = Carrier::query()
            ->withCount('shipments')
            ->when(request('is_active') !== null, function ($q) {
                $q->where('is_active', request()->boolean('is_active'));
            })
            ->orderBy('name')
            ->paginate(request('per_page', 15));

        return response()->json($carriers);
    }

    public function store(Request $request)
    {
        $this->authorize('create', Carrier::class);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', 'unique:carriers,code'],
            'name' => ['required', 'string', 'max:150'],
            'contact_person' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'is_active' => ['boolean'],
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);

        $carrier = Carrier::create($validated);

        return response()->json([
            'message' => 'Carrier created successfully',
            'data' => $carrier,
        ], 201);
    }

    public function show(Carrier $carrier)
    {
        $this->authorize('view', $carrier);

        $carrier->loadCount('shipments');

        return response()->json(['data' => $carrier]);
    }

    public function update(Request $request, Carrier $carrier)
    {
        $this->authorize('update', $carrier);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', Rule::unique('carriers')->ignore($carrier->id)],
            'name' => ['required', 'string', 'max:150'],
            'contact_person' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'is_active' => ['boolean'],
        ]);

        if ($request->has('is_active')) {
            $validated['is_active'] = $request->boolean('is_active');
        }

        $carrier->update($validated);

        return response()->json([
            'message' => 'Carrier updated successfully',
            'data' => $carrier,
        ]);
    }

    public function destroy(Carrier $carrier)
    {
        $this->authorize('delete', $carrier);

        if (! $carrier->canBeDeleted()) {
            return response()->json([
                'message' => 'Cannot delete carrier that is still used by shipments',
            ], 422);
        }

        $carrier->delete();

        return response()->json([
            'message' => 'Carrier deleted successfully',
        ]);
    }
}
