<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WeatherService
{
    private string $baseUrl;
    private int $timeout;
    private int $cacheTtl;

    // WMO Weather interpretation codes
    // https://open-meteo.com/en/docs
    private const WEATHER_CODES = [
        0 => 'Clear sky',
        1 => 'Mainly clear',
        2 => 'Partly cloudy',
        3 => 'Overcast',
        45 => 'Fog',
        48 => 'Depositing rime fog',
        51 => 'Drizzle: Light',
        53 => 'Drizzle: Moderate',
        55 => 'Drizzle: Dense',
        56 => 'Freezing Drizzle: Light',
        57 => 'Freezing Drizzle: Dense',
        61 => 'Rain: Slight',
        63 => 'Rain: Moderate',
        65 => 'Rain: Heavy',
        66 => 'Freezing Rain: Light',
        67 => 'Freezing Rain: Heavy',
        71 => 'Snow fall: Slight',
        73 => 'Snow fall: Moderate',
        75 => 'Snow fall: Heavy',
        77 => 'Snow grains',
        80 => 'Rain showers: Slight',
        81 => 'Rain showers: Moderate',
        82 => 'Rain showers: Violent',
        85 => 'Snow showers: Slight',
        86 => 'Snow showers: Heavy',
        95 => 'Thunderstorm',
        96 => 'Thunderstorm with slight hail',
        99 => 'Thunderstorm with heavy hail',
    ];

    public function __construct()
    {
        $this->baseUrl = config('services.open_meteo.weather_url');
        $this->timeout = config('services.open_meteo.timeout', 10);
        $this->cacheTtl = config('services.open_meteo.cache_ttl', 900);
    }

    /**
     * Get current weather for given coordinates.
     *
     * @param float $latitude
     * @param float $longitude
     * @return array
     */
    public function getCurrentWeather(float $latitude, float $longitude): array
    {
        // Validate coordinates
        if (!$this->isValidCoordinates($latitude, $longitude)) {
            return $this->errorResponse('Invalid coordinates');
        }

        // Create cache key
        $cacheKey = "weather.current." . md5("{$latitude},{$longitude}");

        // Cache for 15 minutes
        return Cache::remember($cacheKey, $this->cacheTtl, function () use ($latitude, $longitude) {
            return $this->fetchWeather($latitude, $longitude);
        });
    }

    /**
     * Fetch weather from API.
     */
    private function fetchWeather(float $latitude, float $longitude): array
    {
        try {
            $response = Http::timeout($this->timeout)
                ->retry(2, 100)
                ->get("{$this->baseUrl}/forecast", [
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'current' => implode(',', [
                        'temperature_2m',
                        'relative_humidity_2m',
                        'apparent_temperature',
                        'precipitation',
                        'rain',
                        'weather_code',
                        'wind_speed_10m',
                        'wind_direction_10m',
                    ]),
                    'timezone' => 'auto',
                ]);

            if ($response->failed()) {
                Log::warning('Weather API failed', [
                    'status' => $response->status(),
                    'lat' => $latitude,
                    'lng' => $longitude,
                ]);

                return $this->errorResponse('API request failed', $response->status());
            }

            $data = $response->json();

            // Check if current weather exists
            if (empty($data['current'])) {
                return $this->errorResponse('No weather data available');
            }

            $current = $data['current'];

            // Normalize weather data
            $weather = [
                'temperature' => $current['temperature_2m'] ?? null,
                'apparent_temperature' => $current['apparent_temperature'] ?? null,
                'humidity' => $current['relative_humidity_2m'] ?? null,
                'precipitation' => $current['precipitation'] ?? 0,
                'rain' => $current['rain'] ?? 0,
                'weather_code' => $current['weather_code'] ?? null,
                'weather_description' => $this->getWeatherDescription($current['weather_code'] ?? null),
                'wind_speed' => $current['wind_speed_10m'] ?? null,
                'wind_direction' => $current['wind_direction_10m'] ?? null,
                'time' => $current['time'] ?? now()->toIso8601String(),
                'timezone' => $data['timezone'] ?? 'UTC',
            ];

            return $this->successResponse($weather);

        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            Log::error('Weather API connection failed', [
                'lat' => $latitude,
                'lng' => $longitude,
                'error' => $e->getMessage(),
            ]);

            return $this->errorResponse('Connection timeout or network error');

        } catch (\Exception $e) {
            Log::error('Weather API unexpected error', [
                'lat' => $latitude,
                'lng' => $longitude,
                'error' => $e->getMessage(),
            ]);

            return $this->errorResponse('Unexpected error occurred');
        }
    }

    /**
     * Map weather code to human-readable description.
     */
    public function getWeatherDescription(?int $code): string
    {
        if ($code === null) {
            return 'Unknown';
        }

        return self::WEATHER_CODES[$code] ?? "Unknown weather condition (code: {$code})";
    }

    /**
     * Validate coordinates.
     */
    private function isValidCoordinates(float $lat, float $lng): bool
    {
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
            'data' => null,
            'error' => $message,
            'code' => $code,
        ];
    }

    /**
     * Clear cached weather for coordinates.
     */
    public function clearCache(float $latitude, float $longitude): void
    {
        $cacheKey = "weather.current." . md5("{$latitude},{$longitude}");
        Cache::forget($cacheKey);
    }

    /**
     * Get weather icon class based on weather code.
     */
    public function getWeatherIcon(int $code): string
    {
        return match (true) {
            $code === 0 => 'sun',
            $code >= 1 && $code <= 3 => 'cloud-sun',
            $code >= 45 && $code <= 48 => 'smog',
            $code >= 51 && $code <= 67 => 'cloud-rain',
            $code >= 71 && $code <= 77 => 'snowflake',
            $code >= 80 && $code <= 82 => 'cloud-showers-heavy',
            $code >= 85 && $code <= 86 => 'snow-heavy',
            $code >= 95 && $code <= 99 => 'bolt',
            default => 'question',
        };
    }
}
