<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ShipmentResource;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Services\ShipmentLifecycleService;
use App\Services\TrackingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ShipmentApiController extends Controller
{
    public function __construct(
        private TrackingService $trackingService,
        private ShipmentLifecycleService $lifecycleService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $shipments = Shipment::query()
            ->with(['origin', 'destination', 'currentLocation'])
            ->when($user->isCustomer(), fn ($q) => $q->where('customer_id', $user->id))
            ->when($request->filled('status') && $request->status !== 'all', fn ($q) => $q->where('status', $request->status))
            ->when($request->string('filter')->toString() === 'late', fn ($q) => $q->late())
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.$request->string('q').'%';
                $q->where(fn ($q2) => $q2->where('tracking_number', 'like', $term)->orWhere('receiver_name', 'like', $term));
            })
            ->latest('updated_at')
            ->paginate(min((int) $request->integer('per_page', 15), 100));

        return ShipmentResource::collection($shipments)->response();
    }

    public function show(Request $request, Shipment $shipment): JsonResponse
    {
        if (! $request->user()->can('view', $shipment)) {
            return response()->json(['message' => 'Anda hanya dapat mengakses pengiriman milik sendiri.'], 403);
        }

        $shipment->load(['origin', 'destination', 'currentLocation', 'trackingEvents.location', 'exceptions']);

        return (new ShipmentResource($shipment))->response();
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', Shipment::class);

        $data = $this->validatePayload($request);
        $data['created_by'] = $request->user()->id;
        $data['current_location_id'] = $data['origin_location_id'];
        $data['status'] = $data['status'] ?? 'pending';
        $data['service_type'] = $data['service_type'] ?? 'regular';
        $data['quantity'] = $data['quantity'] ?? 1;

        $shipment = Shipment::create($data);

        $this->trackingService->createInitialEvent($shipment, $request->user()->id, 'api');

        return (new ShipmentResource($shipment->load(['origin', 'destination'])))
            ->response()
            ->setStatusCode(201);
    }

    public function update(Request $request, Shipment $shipment): JsonResponse
    {
        $this->authorize('update', $shipment);

        $data = $this->validatePayload($request);

        // Jika ada perubahan status, validasi transisi
        if (isset($data['status']) && $data['status'] !== $shipment->status) {
            try {
                $this->lifecycleService->validateTransition($shipment->status, $data['status']);
            } catch (\Illuminate\Validation\ValidationException $e) {
                return response()->json([
                    'message' => 'Validasi gagal.',
                    'errors' => $e->errors(),
                ], 422);
            }
        }

        $shipment->update($data);

        return (new ShipmentResource($shipment->fresh(['origin', 'destination'])))->response();
    }

    public function destroy(Request $request, Shipment $shipment): JsonResponse
    {
        $this->authorize('delete', $shipment);

        $shipment->delete();

        return response()->json(['message' => 'Pengiriman dihapus.']);
    }

    /**
     * POST /api/shipments/{shipment}/trackings
     */
    public function addTracking(Request $request, Shipment $shipment): JsonResponse
    {
        $this->authorize('addTracking', $shipment);

        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Shipment::STATUSES))],
            'location_id' => ['nullable', 'exists:locations,id'],
            'description' => ['required', 'string', 'max:255'],
            'occurred_at' => ['nullable', 'date', 'before_or_equal:now'],
        ]);

        $data['occurred_at'] = $data['occurred_at'] ?? now();

        try {
            $event = $this->trackingService->addTrackingEvent($shipment, $data, $request->user()->id);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validasi gagal.',
                'errors' => $e->errors(),
            ], 422);
        }

        return response()->json([
            'message' => 'Event tracking tercatat.',
            'data' => [
                'id' => $event->id,
                'shipment_id' => $shipment->id,
                'status' => $event->status,
                'description' => $event->description,
                'occurred_at' => $event->occurred_at?->toIso8601String(),
            ],
        ], 201);
    }

    private function validatePayload(Request $request): array
    {
        return $request->validate([
            'sender_name' => ['required', 'string', 'max:120'],
            'sender_phone' => ['nullable', 'string', 'max:30'],
            'receiver_name' => ['required', 'string', 'max:120'],
            'receiver_phone' => ['nullable', 'string', 'max:30'],
            'item_description' => ['required', 'string', 'max:500'],
            'weight_kg' => ['required', 'numeric', 'min:0.1'],
            'quantity' => ['sometimes', 'integer', 'min:1'],
            'origin_location_id' => ['required', 'exists:locations,id'],
            'destination_location_id' => ['required', 'exists:locations,id', 'different:origin_location_id'],
            'status' => ['sometimes', Rule::in(array_keys(Shipment::STATUSES))],
            'service_type' => ['sometimes', Rule::in(array_keys(Shipment::SERVICE_TYPES))],
            'estimated_delivery_at' => ['required', 'date'],
            'customer_id' => ['nullable', 'exists:users,id'],
        ]);
    }
}
