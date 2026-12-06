<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Services\TrackingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TrackingController extends Controller
{
    public function __construct(
        private TrackingService $trackingService
    ) {}

    public function store(Request $request, Shipment $shipment): RedirectResponse
    {
        $this->authorize('addTracking', $shipment);

        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Shipment::STATUSES))],
            'location_id' => ['nullable', 'exists:locations,id'],
            'description' => ['required', 'string', 'max:255'],
            'occurred_at' => ['required', 'date', 'before_or_equal:now'],
        ], [
            'occurred_at.before_or_equal' => 'Waktu kejadian tidak boleh melewati waktu sekarang.',
        ]);

        $this->trackingService->addTrackingEvent($shipment, $data, $request->user()->id);

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('success', 'Event tracking ditambahkan. Status shipment kini "'.$shipment->fresh()->statusLabel().'".');
    }
}
