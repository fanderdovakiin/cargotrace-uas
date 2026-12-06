<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeocodingService
{
    private string $baseUrl;
    private int $timeout;
    private int $cacheTtl;

    public function __construct()
    {
        $this->baseUrl = config('services.open_meteo.geocoding_url');
        $this->timeout = config('services.open_meteo.timeout', 10);
        $this->cacheTtl = config('services.open_meteo.cache_ttl', 900);
    }

    /**
     * Search for locations using Open-Meteo Geocoding API.
     *
     * @param string $query Location name to search
     * @param int $count Maximum number of results
     * @param string $language Language for results
     * @return array
     */
    public function searchLocation(string $query, int $count = 5, string $language = 'id'): array
    {
        if (empty(trim($query))) {
            return $this->errorResponse('Query cannot be empty');
        }

        // Create cache key
        $cacheKey = "geocoding.search.{$language}." . md5($query);

        // Check cache first
        return Cache::remember($cacheKey, $this->cacheTtl, function () use ($query, $count, $language) {
            return $this->performSearch($query, $count, $language);
        });
    }

    /**
     * Perform actual API search.
     */
    private function performSearch(string $query, int $count, string $language): array
    {
        try {
            $response = Http::timeout($this->timeout)
                ->retry(2, 100)
                ->get("{$this->baseUrl}/search", [
                    'name' => $query,
                    'count' => $count,
                    'language' => $language,
                    'format' => 'json',
                ]);

            if ($response->failed()) {
                Log::warning('Geocoding API failed', [
                    'status' => $response->status(),
                    'query' => $query,
                ]);

                return $this->errorResponse('API request failed', $response->status());
            }

            $data = $response->json();

            // Check if results exist
            if (empty($data['results'])) {
                return $this->successResponse([]);
            }

            // Normalize results
            $locations = collect($data['results'])->map(function ($result) {
                return $this->normalizeLocation($result);
            })->filter(function ($location) {
                return $this->isValidCoordinates($location['latitude'], $location['longitude']);
            })->values()->all();

            return $this->successResponse($locations);

        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            Log::error('Geocoding API connection failed', [
                'query' => $query,
                'error' => $e->getMessage(),
            ]);

            return $this->errorResponse('Connection timeout or network error');

        } catch (\Exception $e) {
            Log::error('Geocoding API unexpected error', [
                'query' => $query,
                'error' => $e->getMessage(),
            ]);

            return $this->errorResponse('Unexpected error occurred');
        }
    }

    /**
     * Normalize location data from API response.
     */
    private function normalizeLocation(array $result): array
    {
        return [
            'name' => $result['name'] ?? '',
            'latitude' => $result['latitude'] ?? null,
            'longitude' => $result['longitude'] ?? null,
            'country' => $result['country'] ?? '',
            'country_code' => $result['country_code'] ?? '',
            'admin1' => $result['admin1'] ?? null, // Province/State
            'admin2' => $result['admin2'] ?? null, // District
            'timezone' => $result['timezone'] ?? null,
            'elevation' => $result['elevation'] ?? null,
            'feature_code' => $result['feature_code'] ?? null,
        ];
    }

    /**
     * Validate coordinates.
     */
    public function isValidCoordinates(?float $lat, ?float $lng): bool
    {
        if ($lat === null || $lng === null) {
            return false;
        }

        // Latitude: -90 to 90
        // Longitude: -180 to 180
        return $lat >= -90 && $lat <= 90 && $lng >= -180 && $lng <= 180;
    }

    /**
     * Success response format.
     */
    private function successResponse(array $data): array
    {
        return [
            'success' => true,
            'data' => $data,
            'error' => null,
        ];
    }

    /**
     * Error response format.
     */
    private function errorResponse(string $message, ?int $code = null): array
    {
        return [
            'success' => false,
            'data' => [],
            'error' => $message,
            'code' => $code,
        ];
    }

    /**
     * Clear cached search results for a query.
     */
    public function clearCache(string $query, string $language = 'id'): void
    {
        $cacheKey = "geocoding.search.{$language}." . md5($query);
        Cache::forget($cacheKey);
    }
}
