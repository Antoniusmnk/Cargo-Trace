<?php

namespace Tests\Feature;

use App\Models\Shipment;
use App\Models\User;
use Database\Seeders\CarrierSeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\ShipmentExceptionSeeder;
use Database\Seeders\ShipmentSeeder;
use Database\Seeders\TrackingEventSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FleetMapWebTest extends TestCase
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
            ShipmentExceptionSeeder::class,
        ]);
    }

    public function test_unauthenticated_user_is_redirected_to_login(): void
    {
        $response = $this->get('/fleet-map');

        $response->assertRedirect('/login');
    }

    public function test_operator_and_admin_can_view_fleet_map(): void
    {
        $operator = User::where('email', 'operator@cargotrace.com')->firstOrFail();
        $shipment = Shipment::where('shipment_number', 'CT-202611-0001')->firstOrFail();

        $response = $this->actingAs($operator)->get(route('fleet-map.index'));

        $response->assertStatus(200)
            ->assertSee('id="global-fleet-map"', false)
            ->assertSee('Global Fleet Visibility')
            ->assertSee($shipment->shipment_number)
            ->assertSee('Semua Kargo (All)')
            ->assertSee('Sedang Berlayar (In Transit)')
            ->assertSee('Kargo Terlambat (Delayed)')
            ->assertSee('Kargo Mengalami Gangguan (Exceptions)');
    }

    public function test_admin_can_view_fleet_map(): void
    {
        $admin = User::where('email', 'admin@cargotrace.com')->firstOrFail();

        $response = $this->actingAs($admin)->get(route('fleet-map.index'));

        $response->assertStatus(200)
            ->assertSee('id="global-fleet-map"', false);
    }

    public function test_customer_cannot_view_fleet_map_returns_403(): void
    {
        $customer = User::where('email', 'customer@cargotrace.com')->firstOrFail();

        $response = $this->actingAs($customer)->get(route('fleet-map.index'));

        $response->assertStatus(403);
    }
}
