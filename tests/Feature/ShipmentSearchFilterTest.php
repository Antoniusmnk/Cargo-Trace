<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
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

class ShipmentSearchFilterTest extends TestCase
{
    use RefreshDatabase;

    protected User $operator;
    protected User $admin;
    protected User $customer;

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

        $this->operator = User::where('email', 'operator@cargotrace.com')->firstOrFail();
        $this->admin = User::where('email', 'admin@cargotrace.com')->firstOrFail();
        $this->customer = User::where('email', 'customer@cargotrace.com')->firstOrFail();
    }

    public function test_search_by_shipment_number_returns_matching_results(): void
    {
        $response = $this->actingAs($this->operator)->get(route('operator.shipments', [
            'search' => 'CT-202611-0001',
        ]));

        $response->assertStatus(200)
            ->assertSee('CT-202611-0001')
            ->assertDontSee('CT-202611-0002');
    }

    public function test_search_by_cargo_type_returns_matching_results(): void
    {
        $response = $this->actingAs($this->operator)->get(route('operator.shipments', [
            'search' => 'Coffee',
        ]));

        $response->assertStatus(200)
            ->assertSee('CT-202611-0002')
            ->assertSee('Specialty Arabica Coffee Beans')
            ->assertDontSee('CT-202611-0001');
    }

    public function test_filter_by_status_returns_correct_shipments(): void
    {
        Shipment::where('shipment_number', 'CT-202611-0001')->update(['current_status' => 'IN_TRANSIT']);
        Shipment::where('shipment_number', 'CT-202611-0002')->update(['current_status' => 'BOOKED']);

        $response = $this->actingAs($this->operator)->get(route('operator.shipments', [
            'status' => 'IN_TRANSIT',
        ]));

        $response->assertStatus(200)
            ->assertSee('CT-202611-0001')
            ->assertDontSee('CT-202611-0002');
    }

    public function test_filter_by_carrier_returns_correct_shipments(): void
    {
        $carrierMsk = Carrier::where('code', 'MSK')->firstOrFail();

        $response = $this->actingAs($this->operator)->get(route('operator.shipments', [
            'carrier_id' => $carrierMsk->id,
        ]));

        $response->assertStatus(200)
            ->assertSee('CT-202611-0001')
            ->assertDontSee('CT-202611-0002');
    }

    public function test_filter_by_delay_status_returns_delayed_shipments(): void
    {
        Shipment::where('shipment_number', 'CT-202611-0001')->update(['is_delayed' => true]);
        Shipment::where('shipment_number', 'CT-202611-0003')->update(['is_delayed' => false]);

        // 1. Filter Delayed Only
        $responseDelayed = $this->actingAs($this->operator)->get(route('operator.shipments', [
            'delayed' => '1',
        ]));

        $responseDelayed->assertStatus(200)
            ->assertSee('CT-202611-0001')
            ->assertDontSee('CT-202611-0003');

        // 2. Filter On-Time Only
        $responseOnTime = $this->actingAs($this->operator)->get(route('operator.shipments', [
            'delayed' => '0',
        ]));

        $responseOnTime->assertStatus(200)
            ->assertSee('CT-202611-0003');
    }

    public function test_filter_by_date_range_filters_departure_correctly(): void
    {
        Shipment::where('shipment_number', 'CT-202611-0001')->update(['expected_departure' => '2026-11-10 08:00:00']);
        Shipment::where('shipment_number', 'CT-202611-0002')->update(['expected_departure' => '2026-11-20 08:00:00']);
        Shipment::where('shipment_number', 'CT-202611-0003')->update(['expected_departure' => '2026-11-30 08:00:00']);

        $response = $this->actingAs($this->operator)->get(route('operator.shipments', [
            'date_from' => '2026-11-15',
            'date_to' => '2026-11-25',
        ]));

        $response->assertStatus(200)
            ->assertSee('CT-202611-0002')
            ->assertDontSee('CT-202611-0001')
            ->assertDontSee('CT-202611-0003');
    }

    public function test_sorting_by_sla_urgent_orders_expected_arrival_asc(): void
    {
        $shipment1 = Shipment::where('shipment_number', 'CT-202611-0001')->firstOrFail();
        $shipment2 = Shipment::where('shipment_number', 'CT-202611-0002')->firstOrFail();
        $shipment3 = Shipment::where('shipment_number', 'CT-202611-0003')->firstOrFail();

        $shipment1->update(['expected_arrival' => '2026-12-15 10:00:00']);
        $shipment2->update(['expected_arrival' => '2026-12-01 10:00:00']); // Earliest
        $shipment3->update(['expected_arrival' => '2026-12-30 10:00:00']); // Latest

        $response = $this->actingAs($this->operator)->get(route('operator.shipments', [
            'sort_by' => 'sla_urgent',
        ]));

        $response->assertStatus(200);

        /** @var \Illuminate\Pagination\LengthAwarePaginator $shipments */
        $shipments = $response->viewData('shipments');
        $this->assertSame($shipment2->id, $shipments->first()->id);
        $this->assertSame($shipment3->id, $shipments->last()->id);
    }

    public function test_pagination_preserves_filter_query_parameters(): void
    {
        $carrier = Carrier::firstOrFail();
        $origin = Location::firstOrFail();
        $destination = Location::skip(1)->firstOrFail();

        // Create 15 shipments with consistent pattern to exceed perPage=10
        for ($i = 1; $i <= 15; $i++) {
            Shipment::create([
                'shipment_number' => sprintf('CT-PAGE-%04d', $i),
                'customer_id' => $this->customer->id,
                'carrier_id' => $carrier->id,
                'origin_id' => $origin->id,
                'destination_id' => $destination->id,
                'cargo_type' => 'Pagination Test Cargo',
                'total_weight_kg' => 1000.0,
                'total_volume_cbm' => 10.0,
                'expected_departure' => now(),
                'expected_arrival' => now()->addDays(5),
                'current_status' => 'IN_TRANSIT',
                'is_delayed' => false,
            ]);
        }

        $response = $this->actingAs($this->operator)->get(route('operator.shipments', [
            'search' => 'CT-PAGE',
            'status' => 'IN_TRANSIT',
            'page' => 1,
        ]));

        $response->assertStatus(200);

        // Assert query parameters are preserved in pagination links
        $response->assertSee('search=CT-PAGE', false)
            ->assertSee('status=IN_TRANSIT', false);
    }
}
