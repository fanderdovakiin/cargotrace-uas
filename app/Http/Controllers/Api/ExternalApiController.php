<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Services\GeocodingService;
use App\Services\WeatherService;
use Illuminate\Http\Request;

class ExternalApiController extends Controller
{
    public function __construct(
        private GeocodingService $geocodingService,
        private WeatherService $weatherService
    ) {}

    /**
     * Search location using geocoding API.
     *
     * GET /api/geocoding/search?name=Jakarta&count=5
     */
    public function searchGeocoding(Request $request)
    {
        // Only admin and operator can search
        if (!$request->user()->canManage()) {
            return response()->json([
                'message' => 'Unauthorized'
            ], 403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'count' => ['nullable', 'integer', 'min:1', 'max:10'],
            'language' => ['nullable', 'string', 'in:id,en'],
        ]);

        $result = $this->geocodingService->searchLocation(
            $validated['name'],
            $validated['count'] ?? 5,
            $validated['language'] ?? 'id'
        );

        if (!$result['success']) {
            return response()->json([
                'message' => $result['error'],
                'data' => []
            ], $result['code'] ?? 500);
        }

        return response()->json([
            'message' => 'Location search successful',
            'data' => $result['data'],
            'count' => count($result['data']),
        ]);
    }

    /**
     * Get current weather for a shipment.
     *
     * GET /api/shipments/{shipment}/weather
     */
    public function getShipmentWeather(Shipment $shipment)
    {
        // Authorization: check if user can view this shipment
        $this->authorize('view', $shipment);

        // Determine which location to use for weather
        // Priority: current_location > destination_location
        $location = $shipment->currentLocation ?? $shipment->destination;

        if (!$location) {
            return response()->json([
                'message' => 'No location available for this shipment',
                'data' => null
            ], 404);
        }

        // Check if coordinates are available
        if (!$location->latitude || !$location->longitude) {
            return response()->json([
                'message' => 'Location coordinates not available',
                'data' => null,
                'location' => [
                    'name' => $location->city,
                    'code' => $location->code,
                ]
            ], 400);
        }

        // Get weather
        $result = $this->weatherService->getCurrentWeather(
            $location->latitude,
            $location->longitude
        );

        if (!$result['success']) {
            return response()->json([
                'message' => $result['error'],
                'data' => null,
                'location' => [
                    'name' => $location->city,
                    'code' => $location->code,
                ]
            ], $result['code'] ?? 500);
        }

        return response()->json([
            'message' => 'Weather data retrieved successfully',
            'data' => $result['data'],
            'location' => [
                'name' => $location->city,
                'code' => $location->code,
                'coordinates' => [
                    'latitude' => $location->latitude,
                    'longitude' => $location->longitude,
                ]
            ],
            'attribution' => 'Weather data by Open-Meteo.com (CC BY 4.0)',
            'attribution_url' => 'https://open-meteo.com',
        ]);
    }
}
