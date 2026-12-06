<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Models\ShipmentItem;
use Illuminate\Http\Request;

class ShipmentItemApiController extends Controller
{
    /**
     * Get all items for a shipment.
     */
    public function index(Shipment $shipment)
    {
        $this->authorize('view', $shipment);

        $items = $shipment->items()->latest()->get();

        return response()->json([
            'data' => $items,
            'meta' => [
                'total_quantity' => $shipment->totalQuantity(),
                'total_weight' => $shipment->totalWeight(),
            ],
        ]);
    }

    /**
     * Store a new item.
     */
    public function store(Request $request, Shipment $shipment)
    {
        $this->authorize('create', [ShipmentItem::class, $shipment]);

        $validated = $request->validate([
            'item_name' => ['required', 'string', 'max:150'],
            'item_description' => ['nullable', 'string'],
            'quantity' => ['required', 'integer', 'min:1'],
            'weight_kg' => ['required', 'numeric', 'min:0'],
            'unit' => ['nullable', 'string', 'max:30'],
        ]);

        $item = $shipment->items()->create($validated);

        return response()->json([
            'message' => 'Item created successfully',
            'data' => $item,
        ], 201);
    }

    /**
     * Show a specific item.
     */
    public function show(Shipment $shipment, ShipmentItem $item)
    {
        $this->authorize('view', $item);

        // Ensure item belongs to this shipment
        if ($item->shipment_id !== $shipment->id) {
            return response()->json(['message' => 'Item not found'], 404);
        }

        return response()->json(['data' => $item]);
    }

    /**
     * Update an item.
     */
    public function update(Request $request, Shipment $shipment, ShipmentItem $item)
    {
        $this->authorize('update', $item);

        // Ensure item belongs to this shipment
        if ($item->shipment_id !== $shipment->id) {
            return response()->json(['message' => 'Item not found'], 404);
        }

        $validated = $request->validate([
            'item_name' => ['required', 'string', 'max:150'],
            'item_description' => ['nullable', 'string'],
            'quantity' => ['required', 'integer', 'min:1'],
            'weight_kg' => ['required', 'numeric', 'min:0'],
            'unit' => ['nullable', 'string', 'max:30'],
        ]);

        $item->update($validated);

        return response()->json([
            'message' => 'Item updated successfully',
            'data' => $item,
        ]);
    }

    /**
     * Delete an item.
     */
    public function destroy(Shipment $shipment, ShipmentItem $item)
    {
        $this->authorize('delete', $item);

        // Ensure item belongs to this shipment
        if ($item->shipment_id !== $shipment->id) {
            return response()->json(['message' => 'Item not found'], 404);
        }

        $item->delete();

        return response()->json(['message' => 'Item deleted successfully']);
    }
}
