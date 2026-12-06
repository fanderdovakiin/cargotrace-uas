<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\Shipment;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MapController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $shipments = Shipment::query()
            ->with(['origin', 'destination', 'currentLocation'])
            ->active()
            ->when($user->isCustomer(), fn ($q) => $q->where('customer_id', $user->id))
            ->get();

        $markers = $shipments->map(function (Shipment $s) {
            $current = $s->currentLocation;

            return [
                'id' => $s->id,
                'tracking_number' => $s->tracking_number,
                'status' => $s->statusLabel(),
                'status_raw' => $s->status,
                'late' => $s->isLate(),
                'origin' => $s->origin?->city,
                'destination' => $s->destination?->city,
                'lat' => $current?->latitude ?? $s->origin?->latitude,
                'lng' => $current?->longitude ?? $s->origin?->longitude,
                'url' => route('shipments.show', $s),
                'eta' => $s->estimated_delivery_at?->translatedFormat('d M H:i'),
            ];
        });

        $locations = Location::orderBy('city')->get(['id', 'code', 'city', 'type', 'latitude', 'longitude']);

        return view('map.index', compact('markers', 'locations'));
    }
}
