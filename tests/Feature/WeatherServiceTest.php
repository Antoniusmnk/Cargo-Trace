<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Services\WeatherService;
use Database\Seeders\CarrierSeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\ShipmentSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class WeatherServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            UserSeeder::class,
            CarrierSeeder::class,
            LocationSeeder::class,
            ShipmentSeeder::class,
        ]);

        Cache::flush();
    }

    public function test_weather_service_returns_successful_weather_data(): void
    {
        Http::fake([
            'https://api.open-meteo.com/*' => Http::response([
                'current_weather' => [
                    'temperature' => 28.5,
                    'windspeed' => 14.2,
                    'weathercode' => 1,
                ],
            ], 200),
        ]);

        $service = app(WeatherService::class);
        $result = $service->getWeatherAtCoordinates(-6.10, 106.88);

        $this->assertTrue($result['available']);
        $this->assertSame(28.5, $result['temperature']);
        $this->assertSame(14.2, $result['wind_speed']);
        $this->assertSame(1, $result['weather_code']);
        $this->assertSame('Mainly Clear / Partly Cloudy', $result['condition']);
        $this->assertSame('Open-Meteo Maritime Forecast', $result['source']);
        $this->assertNotEmpty($result['retrieved_at']);
    }

    public function test_weather_service_gracefully_handles_api_timeout_or_error(): void
    {
        Http::fake([
            'https://api.open-meteo.com/*' => Http::response(null, 500),
        ]);

        $service = app(WeatherService::class);
        $result = $service->getWeatherAtCoordinates(-6.10, 106.88);

        $this->assertFalse($result['available']);
        $this->assertNull($result['temperature']);
        $this->assertNull($result['wind_speed']);
        $this->assertNull($result['weather_code']);
        $this->assertSame('Weather data temporarily unavailable', $result['condition']);
        $this->assertSame('Fallback System', $result['source']);
        $this->assertNotEmpty($result['retrieved_at']);
    }

    public function test_weather_service_maps_weather_codes_correctly(): void
    {
        $service = app(WeatherService::class);

        $this->assertSame('Clear Sky', $service->mapWeatherCodeToString(0));
        $this->assertSame('Mainly Clear / Partly Cloudy', $service->mapWeatherCodeToString(1));
        $this->assertSame('Mainly Clear / Partly Cloudy', $service->mapWeatherCodeToString(2));
        $this->assertSame('Mainly Clear / Partly Cloudy', $service->mapWeatherCodeToString(3));
        $this->assertSame('Foggy / Hazy', $service->mapWeatherCodeToString(45));
        $this->assertSame('Foggy / Hazy', $service->mapWeatherCodeToString(48));
        $this->assertSame('Drizzle', $service->mapWeatherCodeToString(51));
        $this->assertSame('Rain', $service->mapWeatherCodeToString(61));
        $this->assertSame('Rain Showers', $service->mapWeatherCodeToString(80));
        $this->assertSame('Thunderstorm / Stormy Seas', $service->mapWeatherCodeToString(95));
        $this->assertSame('Fair Weather', $service->mapWeatherCodeToString(999));
    }

    public function test_weather_service_caches_weather_lookups(): void
    {
        Http::fake([
            'https://api.open-meteo.com/*' => Http::response([
                'current_weather' => [
                    'temperature' => 30.0,
                    'windspeed' => 10.0,
                    'weathercode' => 0,
                ],
            ], 200),
        ]);

        $service = app(WeatherService::class);

        // First call - triggers API
        $res1 = $service->getWeatherAtCoordinates(-6.101, 106.882);
        // Second call - served from cache
        $res2 = $service->getWeatherAtCoordinates(-6.101, 106.882);

        $this->assertSame($res1, $res2);
        Http::assertSentCount(1);
    }

    public function test_weather_service_prioritizes_latest_tracking_event_coordinates(): void
    {
        Http::fake([
            'https://api.open-meteo.com/*' => Http::response([
                'current_weather' => [
                    'temperature' => 29.0,
                    'windspeed' => 15.0,
                    'weathercode' => 2,
                ],
            ], 200),
        ]);

        $operator = User::where('email', 'operator@cargotrace.com')->firstOrFail();
        $shipment = Shipment::where('shipment_number', 'CT-202611-0001')->firstOrFail();

        // Create tracking event with custom coordinates
        TrackingEvent::create([
            'shipment_id' => $shipment->id,
            'created_by' => $operator->id,
            'status' => 'IN_TRANSIT',
            'event_time' => now(),
            'location_name' => 'Sunda Strait Checkpoint',
            'latitude' => -5.9200000,
            'longitude' => 105.8000000,
            'description' => 'Passing Sunda Strait',
        ]);

        $service = app(WeatherService::class);
        $result = $service->getWeatherForShipment($shipment);

        $this->assertTrue($result['available']);
        Http::assertSent(function ($request) {
            return abs((float) $request['latitude'] - (-5.92)) < 0.001
                && abs((float) $request['longitude'] - 105.80) < 0.001;
        });
    }

    public function test_weather_api_endpoint_returns_json(): void
    {
        Http::fake([
            'https://api.open-meteo.com/*' => Http::response([
                'current_weather' => [
                    'temperature' => 31.2,
                    'windspeed' => 18.0,
                    'weathercode' => 0,
                ],
            ], 200),
        ]);

        $customer = User::where('email', 'customer@cargotrace.com')->firstOrFail();
        $shipment = Shipment::where('shipment_number', 'CT-202611-0001')->firstOrFail();

        Sanctum::actingAs($customer);

        $response = $this->getJson("/api/shipments/{$shipment->id}/weather");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Data kondisi cuaca maritim kargo berhasil diambil.',
                'data' => [
                    'shipment_id' => $shipment->id,
                    'shipment_number' => 'CT-202611-0001',
                    'weather' => [
                        'available' => true,
                        'temperature' => 31.2,
                        'wind_speed' => 18.0,
                        'condition' => 'Clear Sky',
                    ],
                ],
            ]);
    }

    public function test_weather_api_endpoint_denies_unauthorized_customer_returns_403(): void
    {
        $shipment = Shipment::where('shipment_number', 'CT-202611-0001')->firstOrFail();

        $otherCustomer = User::factory()->create([
            'role' => 'customer',
            'email' => 'intruder.client@example.com',
        ]);

        Sanctum::actingAs($otherCustomer);

        $response = $this->getJson("/api/shipments/{$shipment->id}/weather");

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
            ]);
    }

    public function test_weather_api_endpoint_requires_authentication(): void
    {
        $shipment = Shipment::where('shipment_number', 'CT-202611-0001')->firstOrFail();

        $response = $this->getJson("/api/shipments/{$shipment->id}/weather");

        $response->assertStatus(401);
    }

    public function test_weather_api_endpoint_returns_404_for_non_existent_shipment(): void
    {
        $operator = User::where('email', 'operator@cargotrace.com')->firstOrFail();
        Sanctum::actingAs($operator);

        $response = $this->getJson('/api/shipments/9999/weather');

        $response->assertStatus(404);
    }
}
