<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterDataWebTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $operator;
    protected User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->operator = User::factory()->operator()->create();
        $this->customer = User::factory()->create();
    }

    public function test_admin_can_view_carriers_and_create_carrier(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.carriers'));
        $response->assertStatus(200);

        $postResponse = $this->actingAs($this->admin)->post(route('admin.carriers.store'), [
            'code' => 'EVERGREEN',
            'name' => 'Evergreen Marine Corporation',
            'contact_email' => 'ops@evergreen.com',
            'phone' => '+62-21-5550199',
            'status' => 'active',
        ]);

        $postResponse->assertRedirect();
        $this->assertDatabaseHas('carriers', [
            'code' => 'EVERGREEN',
            'name' => 'Evergreen Marine Corporation',
            'status' => 'active',
        ]);
    }

    public function test_admin_can_update_and_toggle_carrier_status(): void
    {
        $carrier = Carrier::create([
            'code' => 'MAEU',
            'name' => 'Maersk Line',
            'contact_email' => 'contact@maersk.com',
            'phone' => '+62-21-12345',
            'status' => 'active',
        ]);

        // Update
        $updateResponse = $this->actingAs($this->admin)->put(route('admin.carriers.update', $carrier), [
            'name' => 'Maersk Global Logistics',
            'contact_email' => 'new@maersk.com',
            'phone' => '+62-21-99999',
            'status' => 'active',
        ]);
        $updateResponse->assertRedirect();
        $this->assertDatabaseHas('carriers', [
            'id' => $carrier->id,
            'name' => 'Maersk Global Logistics',
        ]);

        // Toggle Status
        $toggleResponse = $this->actingAs($this->admin)->patch(route('admin.carriers.toggle-status', $carrier));
        $toggleResponse->assertRedirect();
        $this->assertEquals('inactive', $carrier->fresh()->status);

        // Toggle back to active
        $this->actingAs($this->admin)->patch(route('admin.carriers.toggle-status', $carrier));
        $this->assertEquals('active', $carrier->fresh()->status);
    }

    public function test_carrier_with_shipments_cannot_be_deleted(): void
    {
        $carrier = Carrier::create([
            'code' => 'TESTC',
            'name' => 'Test Carrier',
            'status' => 'active',
        ]);

        $origin = Location::create([
            'code' => 'IDLOC1',
            'name' => 'Port A',
            'type' => 'port',
            'city' => 'Jakarta',
            'country' => 'Indonesia',
            'latitude' => -6.1,
            'longitude' => 106.8,
        ]);

        $dest = Location::create([
            'code' => 'IDLOC2',
            'name' => 'Port B',
            'type' => 'port',
            'city' => 'Surabaya',
            'country' => 'Indonesia',
            'latitude' => -7.2,
            'longitude' => 112.7,
        ]);

        Shipment::create([
            'shipment_number' => 'CRG-TEST-001',
            'carrier_id' => $carrier->id,
            'origin_id' => $origin->id,
            'destination_id' => $dest->id,
            'customer_id' => $this->customer->id,
            'cargo_type' => 'General',
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(3),
            'current_status' => 'CREATED',
        ]);

        $response = $this->actingAs($this->admin)->delete(route('admin.carriers.destroy', $carrier));
        $response->assertRedirect();
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('carriers', ['id' => $carrier->id]);
    }

    public function test_carrier_without_shipments_can_be_deleted(): void
    {
        $carrier = Carrier::create([
            'code' => 'DELC',
            'name' => 'Deletable Carrier',
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->admin)->delete(route('admin.carriers.destroy', $carrier));
        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('carriers', ['id' => $carrier->id]);
    }

    public function test_admin_can_view_locations_and_create_location(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.locations'));
        $response->assertStatus(200);

        $postResponse = $this->actingAs($this->admin)->post(route('admin.locations.store'), [
            'code' => 'IDSRG',
            'name' => 'Port of Tanjung Emas',
            'type' => 'port',
            'city' => 'Semarang',
            'country' => 'Indonesia',
            'address' => 'Jl. Coaster No. 10',
            'latitude' => -6.9534,
            'longitude' => 110.4223,
        ]);

        $postResponse->assertRedirect();
        $this->assertDatabaseHas('locations', [
            'code' => 'IDSRG',
            'name' => 'Port of Tanjung Emas',
            'city' => 'Semarang',
        ]);
    }

    public function test_operator_and_admin_can_create_shipment_via_web(): void
    {
        $carrier = Carrier::create([
            'code' => 'CR01',
            'name' => 'Fast Carrier',
            'status' => 'active',
        ]);

        $origin = Location::create([
            'code' => 'LOC01',
            'name' => 'Origin Port',
            'type' => 'port',
            'city' => 'Jakarta',
            'country' => 'Indonesia',
            'latitude' => -6.1,
            'longitude' => 106.8,
        ]);

        $dest = Location::create([
            'code' => 'LOC02',
            'name' => 'Dest Port',
            'type' => 'port',
            'city' => 'Singapore',
            'country' => 'Singapore',
            'latitude' => 1.3,
            'longitude' => 103.8,
        ]);

        $postData = [
            'customer_id' => $this->customer->id,
            'carrier_id' => $carrier->id,
            'origin_id' => $origin->id,
            'destination_id' => $dest->id,
            'cargo_type' => 'Electronics & Telecommunication',
            'expected_departure' => now()->format('Y-m-d H:i:s'),
            'expected_arrival' => now()->addDays(5)->format('Y-m-d H:i:s'),
            'notes' => 'Handle with care fragile cargo',
            // Manifest item
            'item_name' => 'Cisco Industrial Switches',
            'quantity' => 10,
            'weight_kg' => 250.0,
            'volume_cbm' => 1.5,
            'package_type' => 'Pallet',
            'hs_code' => '8517.62',
        ];

        $response = $this->actingAs($this->operator)->post(route('operator.shipments.store'), $postData);
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('shipments', [
            'customer_id' => $this->customer->id,
            'carrier_id' => $carrier->id,
            'cargo_type' => 'Electronics & Telecommunication',
            'total_weight_kg' => 250.0,
            'total_volume_cbm' => 1.5,
        ]);

        $this->assertDatabaseHas('shipment_items', [
            'item_name' => 'Cisco Industrial Switches',
            'quantity' => 10,
            'weight_kg' => 250.0,
        ]);
    }

    public function test_customer_cannot_create_carrier_or_location_or_shipment(): void
    {
        $carrierResponse = $this->actingAs($this->customer)->post('/admin/carriers', [
            'code' => 'HACK1',
            'name' => 'Hacker Carrier',
        ]);
        $carrierResponse->assertStatus(403);

        $locResponse = $this->actingAs($this->customer)->post('/admin/locations', [
            'code' => 'HACK2',
            'name' => 'Hacker Port',
        ]);
        $locResponse->assertStatus(403);

        $shipmentResponse = $this->actingAs($this->customer)->post('/operator/shipments', [
            'cargo_type' => 'Unauthorized Cargo',
        ]);
        $shipmentResponse->assertStatus(403);
    }
}
