<?php

namespace Tests\Feature;

use App\Models\Shipment;
use App\Models\User;
use Database\Seeders\CarrierSeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\ShipmentSeeder;
use Database\Seeders\TrackingEventSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ShipmentMapWebTest extends TestCase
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
            TrackingEventSeeder::class,
        ]);
    }

    public function test_tracking_timeline_page_renders_map_container_and_route_data(): void
    {
        Http::fake([
            'https://api.open-meteo.com/*' => Http::response([
                'current_weather' => [
                    'temperature' => 29.5,
                    'windspeed' => 16.0,
                    'weathercode' => 0,
                ],
            ], 200),
        ]);

        $customer = User::where('email', 'customer@cargotrace.com')->firstOrFail();
        $shipment = Shipment::where('shipment_number', 'CT-202611-0001')->firstOrFail();

        $response = $this->actingAs($customer)->get(route('shipments.tracking.show', $shipment));

        $response->assertStatus(200)
            ->assertSee('id="shipment-route-map"', false)
            ->assertSee('OpenStreetMap', false)
            ->assertSee('Geographic Route & Live Tracking Map', false)
            ->assertSee('29.5°C', false)
            ->assertSee('16 km/h', false)
            ->assertSee('Clear Sky', false);
    }

    public function test_operator_can_view_tracking_timeline_map_page(): void
    {
        Http::fake([
            'https://api.open-meteo.com/*' => Http::response(null, 500),
        ]);

        $operator = User::where('email', 'operator@cargotrace.com')->firstOrFail();
        $shipment = Shipment::where('shipment_number', 'CT-202611-0001')->firstOrFail();

        $response = $this->actingAs($operator)->get(route('shipments.tracking.show', $shipment));

        $response->assertStatus(200)
            ->assertSee('id="shipment-route-map"', false)
            ->assertSee('OpenStreetMap', false)
            ->assertSee('Weather data temporarily unavailable', false);
    }

    public function test_unauthorized_customer_cannot_view_shipment_map_page_returns_403(): void
    {
        $shipment = Shipment::where('shipment_number', 'CT-202611-0001')->firstOrFail();

        $otherCustomer = User::factory()->create([
            'role' => 'customer',
            'email' => 'intruder@example.com',
        ]);

        $response = $this->actingAs($otherCustomer)->get(route('shipments.tracking.show', $shipment));

        $response->assertStatus(403);
    }
}
