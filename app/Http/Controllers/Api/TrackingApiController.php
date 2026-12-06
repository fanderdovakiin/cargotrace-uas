<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TrackingApiController extends Controller
{
    /**
     * GET /api/track/{trackingNumber} — publik, tanpa token.
     */
    public function publicTrack(string $trackingNumber): JsonResponse
    {
        $shipment = Shipment::query()
            ->where('tracking_number', strtoupper($trackingNumber))
            ->with(['origin', 'destination', 'currentLocation', 'trackingEvents.location'])
            ->first();

        if (! $shipment) {
            return response()->json(['message' => 'Nomor resi tidak ditemukan.'], 404);
        }

        return response()->json([
            'data' => [
                'tracking_number' => $shipment->tracking_number,
                'status' => $shipment->status,
                'status_label' => $shipment->statusLabel(),
                'late' => $shipment->isLate(),
                'eta' => $shipment->estimated_delivery_at?->toIso8601String(),
                'eta_human' => $shipment->etaHuman(),
                'origin' => $shipment->origin?->city,
                'destination' => $shipment->destination?->city,
                'current_location' => $shipment->currentLocation?->city,
                'progress' => $shipment->progressPercent(),
                'events' => $shipment->trackingEvents->map(fn ($event) => [
                    'status' => $event->status,
                    'description' => $event->description,
                    'location' => $event->location?->city,
                    'occurred_at' => $event->occurred_at?->toIso8601String(),
                ]),
            ],
        ]);
    }

    /**
     * GET /api/locations
     */
    public function locations(): JsonResponse
    {
        return response()->json([
            'data' => Location::orderBy('city')->get()->map(fn ($location) => [
                'id' => $location->id,
                'code' => $location->code,
                'city' => $location->city,
                'province' => $location->province,
                'type' => $location->type,
                'latitude' => $location->latitude,
                'longitude' => $location->longitude,
            ]),
        ]);
    }

    /**
     * GET /api/dashboard — statistik ringkas sesuai peran pemilik token.
     */
    public function dashboard(Request $request): JsonResponse
    {
        $user = $request->user();

        $base = Shipment::query()->when($user->isCustomer(), fn ($q) => $q->where('customer_id', $user->id));

        return response()->json([
            'data' => [
                'total_shipments' => (clone $base)->count(),
                'in_transit' => (clone $base)->whereIn('status', ['picked_up', 'in_transit', 'out_for_delivery'])->count(),
                'late' => (clone $base)->late()->count(),
                'delivered' => (clone $base)->where('status', 'delivered')->count(),
                'open_exceptions' => ShipmentException::whereIn('status', ['open', 'in_progress'])
                    ->when($user->isCustomer(), fn ($q) => $q->whereHas('shipment', fn ($s) => $s->where('customer_id', $user->id)))
                    ->count(),
            ],
        ]);
    }

    /**
     * GET /api/exceptions
     */
    public function exceptions(Request $request): JsonResponse
    {
        $user = $request->user();

        $items = ShipmentException::query()
            ->with('shipment:id,tracking_number')
            ->when($user->isCustomer(), fn ($q) => $q->whereHas('shipment', fn ($s) => $s->where('customer_id', $user->id)))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->orderByDesc('reported_at')
            ->paginate(min((int) $request->integer('per_page', 15), 100));

        return response()->json([
            'data' => $items->getCollection()->map(fn ($exception) => [
                'id' => $exception->id,
                'shipment' => $exception->shipment?->tracking_number,
                'type' => $exception->type,
                'type_label' => $exception->typeLabel(),
                'title' => $exception->title,
                'severity' => $exception->severity,
                'status' => $exception->status,
                'reported_at' => $exception->reported_at?->toIso8601String(),
                'resolved_at' => $exception->resolved_at?->toIso8601String(),
            ]),
            'meta' => [
                'current_page' => $items->currentPage(),
                'last_page' => $items->lastPage(),
                'total' => $items->total(),
            ],
        ]);
    }

    /**
     * POST /api/exceptions
     */
    public function storeException(Request $request): JsonResponse
    {
        $this->authorize('create', \App\Models\ShipmentException::class);

        $data = $request->validate([
            'shipment_id' => ['required', 'exists:shipments,id'],
            'type' => ['required', Rule::in(array_keys(ShipmentException::TYPES))],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'severity' => ['required', Rule::in(array_keys(ShipmentException::SEVERITIES))],
        ]);

        $exception = ShipmentException::create($data + [
            'status' => 'open',
            'reported_at' => now(),
            'reported_by' => $request->user()->id,
        ]);

        return response()->json([
            'message' => 'Exception tercatat.',
            'data' => ['id' => $exception->id, 'title' => $exception->title, 'status' => $exception->status],
        ], 201);
    }

    /**
     * PATCH /api/exceptions/{exception} — tandai ditangani / selesai.
     */
    public function updateException(Request $request, ShipmentException $exception): JsonResponse
    {
        $this->authorize('update', $exception);

        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(ShipmentException::STATUSES))],
            'resolution_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $exception->update([
            'status' => $data['status'],
            'resolution_notes' => $data['resolution_notes'] ?? $exception->resolution_notes,
            'resolved_at' => $data['status'] === 'resolved' ? now() : null,
            'resolved_by' => $data['status'] === 'resolved' ? $request->user()->id : null,
        ]);

        return response()->json(['message' => 'Exception diperbarui.', 'data' => ['status' => $exception->status]]);
    }
}
