<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Services\GeocodingService;
use App\Services\ShipmentLifecycleService;
use App\Services\TrackingService;
use App\Services\WeatherService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ShipmentController extends Controller
{
    public function __construct(
        private TrackingService $trackingService,
        private ShipmentLifecycleService $lifecycleService,
        private WeatherService $weatherService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $query = Shipment::query()
            ->with(['origin', 'destination', 'currentLocation', 'customer'])
            ->when($user->isCustomer(), fn ($q) => $q->where('customer_id', $user->id))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.$request->string('q').'%';
                $q->where(function ($q2) use ($term) {
                    $q2->where('tracking_number', 'like', $term)
                        ->orWhere('receiver_name', 'like', $term)
                        ->orWhere('sender_name', 'like', $term)
                        ->orWhere('item_description', 'like', $term);
                });
            })
            ->when($request->filled('status') && $request->status !== 'all', fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('service'), fn ($q) => $q->where('service_type', $request->service))
            ->when($request->string('filter')->toString() === 'late', fn ($q) => $q->late());

        $shipments = $query->latest('updated_at')->paginate(12)->withQueryString();

        $counts = Shipment::query()
            ->when($user->isCustomer(), fn ($q) => $q->where('customer_id', $user->id))
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('shipments.index', compact('shipments', 'counts'));
    }

    public function create(): View
    {
        $locations = Location::orderBy('city')->get();
        $customers = User::where('role', User::ROLE_CUSTOMER)->where('is_active', true)->orderBy('name')->get();
        $carriers = \App\Models\Carrier::where('is_active', true)->orderBy('name')->get();

        return view('shipments.create', compact('locations', 'customers', 'carriers'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['created_by'] = $request->user()->id;
        $data['current_location_id'] = $data['origin_location_id'];

        $shipment = Shipment::create($data);

        $this->trackingService->createInitialEvent($shipment, $request->user()->id);

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('success', 'Pengiriman '.$shipment->tracking_number.' berhasil dibuat.');
    }

    public function show(Request $request, Shipment $shipment): View
    {
        $this->authorize('view', $shipment);

        $shipment->load([
            'origin', 'destination', 'currentLocation', 'customer', 'carrier',
            'trackingEvents.location', 'trackingEvents.creator',
            'exceptions.reporter', 'exceptions.resolver',
            'items',
        ]);

        $locations = Location::orderBy('city')->get();

        return view('shipments.show', compact('shipment', 'locations'));
    }

    public function edit(Request $request, Shipment $shipment): View
    {
        $this->authorize('update', $shipment);

        $locations = Location::orderBy('city')->get();
        $customers = User::where('role', User::ROLE_CUSTOMER)->orderBy('name')->get();
        $carriers = \App\Models\Carrier::where('is_active', true)->orderBy('name')->get();

        return view('shipments.edit', compact('shipment', 'locations', 'customers', 'carriers'));
    }

    public function update(Request $request, Shipment $shipment): RedirectResponse
    {
        $this->authorize('update', $shipment);
        $data = $this->validated($request);

        // Jika status berubah, validasi transisi dan buat tracking event
        if ($data['status'] !== $shipment->status) {
            $this->trackingService->addTrackingEvent(
                $shipment,
                [
                    'status' => $data['status'],
                    'location_id' => $shipment->current_location_id ?? $shipment->origin_location_id,
                    'description' => 'Status diperbarui menjadi '.Shipment::STATUSES[$data['status']].'.',
                    'occurred_at' => now(),
                ],
                $request->user()->id
            );

            // Shipment sudah di-update oleh TrackingService
            // Update field lain yang bukan status
            $shipment->update(collect($data)->except('status', 'current_location_id')->toArray());
        } else {
            // Jika status tidak berubah, update biasa
            $shipment->update($data);
        }

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('success', 'Data pengiriman diperbarui.');
    }

    public function destroy(Request $request, Shipment $shipment): RedirectResponse
    {
        $this->authorize('delete', $shipment);

        $number = $shipment->tracking_number;
        $shipment->delete();

        return redirect()
            ->route('shipments.index')
            ->with('success', 'Pengiriman '.$number.' dihapus.');
    }

    /**
     * Get current weather for shipment location (AJAX endpoint).
     * Uses session authentication, not Sanctum.
     */
    public function weather(Shipment $shipment)
    {
        // Authorization via policy
        $this->authorize('view', $shipment);

        // Priority: current_location > destination
        $location = $shipment->currentLocation ?? $shipment->destination;

        if (!$location) {
            return response()->json([
                'success' => false,
                'message' => 'No location available for this shipment',
            ], 404);
        }

        // Check coordinates
        if (!$location->latitude || !$location->longitude) {
            return response()->json([
                'success' => false,
                'message' => 'Location coordinates not available',
                'location' => [
                    'name' => $location->city,
                    'code' => $location->code,
                ],
            ], 400);
        }

        // Get weather
        $result = $this->weatherService->getCurrentWeather(
            $location->latitude,
            $location->longitude
        );

        if (!$result['success']) {
            return response()->json([
                'success' => false,
                'message' => $result['error'],
                'location' => [
                    'name' => $location->city,
                    'code' => $location->code,
                ],
            ], 500);
        }

        return response()->json([
            'success' => true,
            'data' => $result['data'],
            'location' => [
                'name' => $location->city,
                'code' => $location->code,
                'coordinates' => [
                    'latitude' => $location->latitude,
                    'longitude' => $location->longitude,
                ],
            ],
        ]);
    }

    /* ------------------------------------------------------------------ */

    private function validated(Request $request): array
    {
        return $request->validate([
            'sender_name' => ['required', 'string', 'max:120'],
            'sender_phone' => ['nullable', 'string', 'max:30'],
            'receiver_name' => ['required', 'string', 'max:120'],
            'receiver_phone' => ['nullable', 'string', 'max:30'],
            'item_description' => ['required', 'string', 'max:500'],
            'weight_kg' => ['required', 'numeric', 'min:0.1', 'max:5000'],
            'quantity' => ['required', 'integer', 'min:1', 'max:10000'],
            'origin_location_id' => ['required', 'exists:locations,id'],
            'destination_location_id' => ['required', 'exists:locations,id', 'different:origin_location_id'],
            'current_location_id' => ['nullable', 'exists:locations,id'],
            'status' => ['required', Rule::in(array_keys(Shipment::STATUSES))],
            'service_type' => ['required', Rule::in(array_keys(Shipment::SERVICE_TYPES))],
            'carrier_id' => ['nullable', 'exists:carriers,id'],
            'estimated_delivery_at' => ['required', 'date'],
            'customer_id' => ['nullable', 'exists:users,id'],
        ], [
            'destination_location_id.different' => 'Kota tujuan tidak boleh sama dengan kota asal.',
        ]);
    }
}
