<?php

namespace Tests\Feature;

use App\Models\Shipment;
use App\Models\User;
use App\Services\GeocodingService;
use App\Services\WeatherService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ExternalApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    // ==================== GEOCODING SERVICE TESTS ====================

    public function test_geocoding_search_returns_locations(): void
    {
        Http::fake([
            'geocoding-api.open-meteo.com/*' => Http::response([
                'results' => [
                    [
                        'name' => 'Jakarta',
                        'latitude' => -6.21462,
                        'longitude' => 106.84513,
                        'country' => 'Indonesia',
                        'country_code' => 'ID',
                        'admin1' => 'Jakarta',
                        'timezone' => 'Asia/Jakarta',
                        'elevation' => 8.0,
                    ],
                ],
            ], 200),
        ]);

        $service = app(GeocodingService::class);
        $result = $service->searchLocation('Jakarta');

        $this->assertTrue($result['success']);
        $this->assertCount(1, $result['data']);
        $this->assertEquals('Jakarta', $result['data'][0]['name']);
        $this->assertEquals(-6.21462, $result['data'][0]['latitude']);
        $this->assertEquals(106.84513, $result['data'][0]['longitude']);
    }

    public function test_geocoding_handles_no_results(): void
    {
        Http::fake([
            'geocoding-api.open-meteo.com/*' => Http::response([
                'results' => [],
            ], 200),
        ]);

        $service = app(GeocodingService::class);
        $result = $service->searchLocation('NonexistentCity123');

        $this->assertTrue($result['success']);
        $this->assertEmpty($result['data']);
    }

    public function test_geocoding_handles_http_error(): void
    {
        Http::fake([
            'geocoding-api.open-meteo.com/*' => Http::response([], 500),
        ]);

        $service = app(GeocodingService::class);
        $result = $service->searchLocation('Jakarta');

        $this->assertFalse($result['success']);
        $this->assertNotNull($result['error']);
    }

    public function test_geocoding_handles_timeout(): void
    {
        Http::fake([
            'geocoding-api.open-meteo.com/*' => function () {
                throw new \Illuminate\Http\Client\ConnectionException('Connection timeout');
            },
        ]);

        $service = app(GeocodingService::class);
        $result = $service->searchLocation('Jakarta');

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('timeout', strtolower($result['error']));
    }

    public function test_geocoding_validates_coordinates(): void
    {
        $service = app(GeocodingService::class);

        // Valid coordinates
        $this->assertTrue($service->isValidCoordinates(-6.21462, 106.84513));
        $this->assertTrue($service->isValidCoordinates(0, 0));
        $this->assertTrue($service->isValidCoordinates(-90, -180));
        $this->assertTrue($service->isValidCoordinates(90, 180));

        // Invalid coordinates
        $this->assertFalse($service->isValidCoordinates(-91, 0));
        $this->assertFalse($service->isValidCoordinates(91, 0));
        $this->assertFalse($service->isValidCoordinates(0, -181));
        $this->assertFalse($service->isValidCoordinates(0, 181));
        $this->assertFalse($service->isValidCoordinates(null, 0));
        $this->assertFalse($service->isValidCoordinates(0, null));
    }

    public function test_geocoding_caching_works(): void
    {
        Http::fake([
            'geocoding-api.open-meteo.com/*' => Http::response([
                'results' => [
                    ['name' => 'Jakarta', 'latitude' => -6.21462, 'longitude' => 106.84513, 'country' => 'Indonesia'],
                ],
            ], 200),
        ]);

        $service = app(GeocodingService::class);

        // First call - hits API
        $result1 = $service->searchLocation('Jakarta');
        $this->assertTrue($result1['success']);

        // Second call - should use cache
        $result2 = $service->searchLocation('Jakarta');
        $this->assertTrue($result2['success']);

        // Only one request should have been made
        Http::assertSentCount(1);
    }

    // ==================== GEOCODING API AUTHORIZATION TESTS ====================

    public function test_geocoding_api_requires_admin_or_operator(): void
    {
        Http::fake();

        $admin = User::factory()->create(['role' => 'admin']);
        $operator = User::factory()->create(['role' => 'operator']);
        $customer = User::factory()->create(['role' => 'customer']);

        // Admin can search
        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/geocoding/search?name=Jakarta')
            ->assertOk();

        // Operator can search
        $this->actingAs($operator, 'sanctum')
            ->getJson('/api/geocoding/search?name=Jakarta')
            ->assertOk();

        // Customer cannot search
        $this->actingAs($customer, 'sanctum')
            ->getJson('/api/geocoding/search?name=Jakarta')
            ->assertForbidden();
    }

    public function test_geocoding_api_validates_input(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        // Missing name
        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/geocoding/search')
            ->assertStatus(422)
            ->assertJsonValidationErrors('name');

        // Name too short
        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/geocoding/search?name=a')
            ->assertStatus(422)
            ->assertJsonValidationErrors('name');

        // Invalid count
        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/geocoding/search?name=Jakarta&count=20')
            ->assertStatus(422)
            ->assertJsonValidationErrors('count');
    }

    // ==================== WEATHER SERVICE TESTS ====================

    public function test_weather_service_returns_current_weather(): void
    {
        Http::fake([
            'api.open-meteo.com/*' => Http::response([
                'current' => [
                    'time' => '2026-12-01T14:30',
                    'temperature_2m' => 32.5,
                    'relative_humidity_2m' => 75,
                    'apparent_temperature' => 36.2,
                    'precipitation' => 0.0,
                    'rain' => 0.0,
                    'weather_code' => 2,
                    'wind_speed_10m' => 12.5,
                    'wind_direction_10m' => 180,
                ],
                'timezone' => 'Asia/Jakarta',
            ], 200),
        ]);

        $service = app(WeatherService::class);
        $result = $service->getCurrentWeather(-6.21462, 106.84513);

        $this->assertTrue($result['success']);
        $this->assertEquals(32.5, $result['data']['temperature']);
        $this->assertEquals(75, $result['data']['humidity']);
        $this->assertEquals(2, $result['data']['weather_code']);
        $this->assertEquals('Partly cloudy', $result['data']['weather_description']);
        $this->assertEquals(12.5, $result['data']['wind_speed']);
    }

    public function test_weather_service_handles_invalid_coordinates(): void
    {
        $service = app(WeatherService::class);

        $result = $service->getCurrentWeather(999, 999);
        $this->assertFalse($result['success']);

        $result = $service->getCurrentWeather(-91, 0);
        $this->assertFalse($result['success']);
    }

    public function test_weather_service_maps_weather_codes_correctly(): void
    {
        $service = app(WeatherService::class);

        $this->assertEquals('Clear sky', $service->getWeatherDescription(0));
        $this->assertEquals('Mainly clear', $service->getWeatherDescription(1));
        $this->assertEquals('Partly cloudy', $service->getWeatherDescription(2));
        $this->assertEquals('Overcast', $service->getWeatherDescription(3));
        $this->assertEquals('Fog', $service->getWeatherDescription(45));
        $this->assertEquals('Rain: Moderate', $service->getWeatherDescription(63));
        $this->assertEquals('Snow fall: Heavy', $service->getWeatherDescription(75));
        $this->assertEquals('Thunderstorm', $service->getWeatherDescription(95));
        $this->assertStringContainsString('Unknown', $service->getWeatherDescription(999));
    }

    public function test_weather_api_handles_http_error(): void
    {
        Http::fake([
            'api.open-meteo.com/*' => Http::response([], 500),
        ]);

        $service = app(WeatherService::class);
        $result = $service->getCurrentWeather(-6.21462, 106.84513);

        $this->assertFalse($result['success']);
    }

    public function test_weather_api_handles_timeout(): void
    {
        Http::fake([
            'api.open-meteo.com/*' => function () {
                throw new \Illuminate\Http\Client\ConnectionException('Timeout');
            },
        ]);

        $service = app(WeatherService::class);
        $result = $service->getCurrentWeather(-6.21462, 106.84513);

        $this->assertFalse($result['success']);
    }

    public function test_weather_caching_works(): void
    {
        Http::fake([
            'api.open-meteo.com/*' => Http::response([
                'current' => [
                    'time' => '2026-12-01T14:30',
                    'temperature_2m' => 25.0,
                    'relative_humidity_2m' => 60,
                    'apparent_temperature' => 27.0,
                    'precipitation' => 0.0,
                    'rain' => 0.0,
                    'weather_code' => 1,
                    'wind_speed_10m' => 5.0,
                    'wind_direction_10m' => 90,
                ],
                'timezone' => 'Asia/Jakarta',
            ], 200),
        ]);

        $service = app(WeatherService::class);
        $lat = -6.21462;
        $lng = 106.84513;

        // First call - hits API
        $result1 = $service->getCurrentWeather($lat, $lng);
        $this->assertTrue($result1['success']);

        // Second call - uses cache
        $result2 = $service->getCurrentWeather($lat, $lng);
        $this->assertTrue($result2['success']);

        // Only one request made
        Http::assertSentCount(1);
    }

    // ==================== SHIPMENT WEATHER API TESTS ====================

    public function test_shipment_weather_endpoint_returns_data(): void
    {
        Http::fake([
            'api.open-meteo.com/*' => Http::response([
                'current' => [
                    'time' => '2026-12-01T14:30',
                    'temperature_2m' => 30.0,
                    'relative_humidity_2m' => 70,
                    'apparent_temperature' => 33.0,
                    'precipitation' => 0.0,
                    'rain' => 0.0,
                    'weather_code' => 1,
                    'wind_speed_10m' => 10.0,
                    'wind_direction_10m' => 90,
                ],
                'timezone' => 'Asia/Jakarta',
            ], 200),
        ]);

        $shipment = Shipment::first();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/shipments/{$shipment->id}/weather")
            ->assertOk()
            ->assertJsonStructure([
                'message',
                'data' => [
                    'temperature',
                    'humidity',
                    'weather_description',
                    'wind_speed',
                ],
                'location' => [
                    'name',
                    'code',
                    'coordinates',
                ],
                'attribution',
            ]);
    }

    public function test_shipment_weather_requires_authorization(): void
    {
        // Mock Weather API with valid response
        Http::fake([
            'api.open-meteo.com/*' => Http::response([
                'current' => [
                    'time' => '2026-12-01T14:30',
                    'temperature_2m' => 30.0,
                    'relative_humidity_2m' => 70,
                    'apparent_temperature' => 33.0,
                    'precipitation' => 0.0,
                    'rain' => 0.0,
                    'weather_code' => 1,
                    'wind_speed_10m' => 10.0,
                    'wind_direction_10m' => 90,
                ],
                'timezone' => 'Asia/Jakarta',
            ], 200),
        ]);

        // Create two distinct customers using Factory
        $customer1 = User::factory()->create([
            'role' => 'customer',
            'is_active' => true,
        ]);

        $customer2 = User::factory()->create([
            'role' => 'customer',
            'is_active' => true,
        ]);

        // Ensure they are different users
        $this->assertNotEquals($customer1->id, $customer2->id);

        // Create shipment owned by customer1
        $shipment1 = Shipment::factory()->create([
            'customer_id' => $customer1->id,
        ]);

        // Verify ownership
        $this->assertEquals($customer1->id, $shipment1->customer_id);

        // TEST 1: Customer1 can view own shipment weather
        // Should return 200 (weather API mocked with valid data)
        $response = $this->actingAs($customer1, 'sanctum')
            ->getJson("/api/shipments/{$shipment1->id}/weather");

        // Customer should get 200 OK (not 403, not 500)
        $this->assertEquals(200, $response->status(),
            'Customer1 should successfully access own shipment weather with 200 OK');

        // Verify response structure
        $response->assertJsonStructure([
            'message',
            'data' => [
                'temperature',
                'humidity',
                'weather_description',
            ],
            'location',
            'attribution',
        ]);

        // TEST 2: Customer2 CANNOT view customer1's shipment weather
        $this->actingAs($customer2, 'sanctum')
            ->getJson("/api/shipments/{$shipment1->id}/weather")
            ->assertForbidden(); // Must be 403, not 500!
    }

    public function test_shipment_weather_handles_missing_location(): void
    {
        // Create shipment with valid origin/destination but no current_location
        // This tests the fallback behavior when current location is unavailable
        $shipment = Shipment::factory()->create([
            'current_location_id' => null, // Only this can be null per schema
            // origin_location_id and destination_location_id are NOT NULL, created by factory
        ]);

        $admin = User::factory()->create(['role' => 'admin']);

        // Mock weather API for the destination location (fallback)
        Http::fake([
            'api.open-meteo.com/*' => Http::response([
                'current' => [
                    'time' => '2026-12-01T14:30',
                    'temperature_2m' => 28.0,
                    'relative_humidity_2m' => 65,
                    'apparent_temperature' => 30.0,
                    'precipitation' => 0.0,
                    'rain' => 0.0,
                    'weather_code' => 2,
                    'wind_speed_10m' => 8.0,
                    'wind_direction_10m' => 180,
                ],
                'timezone' => 'Asia/Jakarta',
            ], 200),
        ]);

        // Controller should use destination as fallback when current_location is null
        $response = $this->actingAs($admin, 'sanctum')
            ->getJson("/api/shipments/{$shipment->id}/weather");

        // Should return 200 OK with weather data from destination location
        $response->assertOk()
            ->assertJsonStructure([
                'message',
                'data' => [
                    'temperature',
                    'humidity',
                    'weather_description',
                ],
                'location',
                'attribution',
            ]);
    }

    public function test_web_weather_endpoint_uses_session_auth(): void
    {
        Http::fake([
            'api.open-meteo.com/*' => Http::response([
                'current' => [
                    'time' => '2026-12-01T14:30',
                    'temperature_2m' => 28.0,
                    'relative_humidity_2m' => 65,
                    'apparent_temperature' => 30.0,
                    'precipitation' => 0.0,
                    'rain' => 0.0,
                    'weather_code' => 0,
                    'wind_speed_10m' => 8.0,
                    'wind_direction_10m' => 45,
                ],
                'timezone' => 'Asia/Jakarta',
            ], 200),
        ]);

        $shipment = Shipment::first();
        $user = User::factory()->create(['role' => 'admin']);

        // Session auth works
        $this->actingAs($user)
            ->getJson(route('shipments.weather', $shipment))
            ->assertOk()
            ->assertJsonStructure(['success', 'data', 'location']);
    }

    public function test_admin_can_access_all_shipment_weather(): void
    {
        Http::fake();

        $admin = User::factory()->create(['role' => 'admin']);
        $shipment = Shipment::first();

        $response = $this->actingAs($admin, 'sanctum')
            ->getJson("/api/shipments/{$shipment->id}/weather");

        // Admin should not get 403
        $this->assertNotEquals(403, $response->status());
    }

    public function test_operator_can_access_all_shipment_weather(): void
    {
        Http::fake();

        $operator = User::factory()->create(['role' => 'operator']);
        $shipment = Shipment::first();

        $response = $this->actingAs($operator, 'sanctum')
            ->getJson("/api/shipments/{$shipment->id}/weather");

        // Operator should not get 403
        $this->assertNotEquals(403, $response->status());
    }
}
