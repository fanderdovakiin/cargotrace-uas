<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use App\Models\ShipmentItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ShipmentItemController extends Controller
{
    /**
     * Display items for a shipment (embedded in shipment show page).
     */
    public function index(Shipment $shipment)
    {
        $this->authorize('view', $shipment);

        $items = $shipment->items()->latest()->get();

        return response()->json(['items' => $items]);
    }

    /**
     * Store a new item for the shipment.
     */
    public function store(Request $request, Shipment $shipment): RedirectResponse
    {
        $this->authorize('create', [ShipmentItem::class, $shipment]);

        $validated = $request->validate([
            'item_name' => ['required', 'string', 'max:150'],
            'item_description' => ['nullable', 'string'],
            'quantity' => ['required', 'integer', 'min:1'],
            'weight_kg' => ['required', 'numeric', 'min:0'],
            'unit' => ['nullable', 'string', 'max:30'],
        ]);

        $shipment->items()->create($validated);

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('success', 'Item berhasil ditambahkan.');
    }

    /**
     * Update an existing item.
     */
    public function update(Request $request, Shipment $shipment, ShipmentItem $item): RedirectResponse
    {
        $this->authorize('update', $item);

        // Pastikan item benar-benar milik shipment ini
        if ($item->shipment_id !== $shipment->id) {
            abort(404);
        }

        $validated = $request->validate([
            'item_name' => ['required', 'string', 'max:150'],
            'item_description' => ['nullable', 'string'],
            'quantity' => ['required', 'integer', 'min:1'],
            'weight_kg' => ['required', 'numeric', 'min:0'],
            'unit' => ['nullable', 'string', 'max:30'],
        ]);

        $item->update($validated);

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('success', 'Item berhasil diperbarui.');
    }

    /**
     * Delete an item.
     */
    public function destroy(Shipment $shipment, ShipmentItem $item): RedirectResponse
    {
        $this->authorize('delete', $item);

        // Pastikan item benar-benar milik shipment ini
        if ($item->shipment_id !== $shipment->id) {
            abort(404);
        }

        $item->delete();

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('success', 'Item berhasil dihapus.');
    }
}
