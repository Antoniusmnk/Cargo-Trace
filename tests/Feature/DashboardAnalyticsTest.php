<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use App\Services\DashboardAnalyticsService;
use Database\Seeders\CarrierSeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\ShipmentExceptionSeeder;
use Database\Seeders\ShipmentSeeder;
use Database\Seeders\TrackingEventSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardAnalyticsTest extends TestCase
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

    public function test_dashboard_analytics_service_calculates_correct_metrics_from_database(): void
    {
        $service = app(DashboardAnalyticsService::class);

        // 1. Overview Metrics
        $metrics = $service->getOverviewMetrics();

        $this->assertArrayHasKey('total_shipments', $metrics);
        $this->assertArrayHasKey('in_transit', $metrics);
        $this->assertArrayHasKey('delivered', $metrics);
        $this->assertArrayHasKey('delayed', $metrics);
        $this->assertArrayHasKey('open_exceptions', $metrics);
        $this->assertArrayHasKey('on_time_rate', $metrics);
        $this->assertArrayHasKey('active_carriers_count', $metrics);
        $this->assertArrayHasKey('total_locations_count', $metrics);

        $expectedTotal = Shipment::count();
        $this->assertSame($expectedTotal, $metrics['total_shipments']);
        $this->assertGreaterThan(0, $metrics['total_shipments']);
        $this->assertSame(Shipment::where('current_status', 'IN_TRANSIT')->count(), $metrics['in_transit']);
        $this->assertSame(Shipment::where('current_status', 'DELIVERED')->count(), $metrics['delivered']);
        $this->assertSame(Shipment::where('is_delayed', true)->count(), $metrics['delayed']);
        $this->assertSame(
            ShipmentException::whereIn('status', ['OPEN', 'INVESTIGATING'])->count(),
            $metrics['open_exceptions']
        );
        $this->assertGreaterThanOrEqual(0, $metrics['on_time_rate']);
        $this->assertLessThanOrEqual(100, $metrics['on_time_rate']);
        $this->assertSame(Carrier::where('status', 'active')->count(), $metrics['active_carriers_count']);
        $this->assertSame(Location::count(), $metrics['total_locations_count']);

        // 2. Status Distribution Data for Chart.js
        $statusDist = $service->getStatusDistributionData();
        $this->assertArrayHasKey('labels', $statusDist);
        $this->assertArrayHasKey('data', $statusDist);
        $this->assertArrayHasKey('colors', $statusDist);
        $this->assertCount(5, $statusDist['labels']);
        $this->assertCount(5, $statusDist['data']);
        $this->assertSame($expectedTotal, array_sum($statusDist['data']));

        // 3. Carrier Volume Data for Chart.js
        $carrierData = $service->getShipmentsByCarrierData();
        $this->assertArrayHasKey('labels', $carrierData);
        $this->assertArrayHasKey('data', $carrierData);
        $this->assertNotEmpty($carrierData['labels']);
        $this->assertNotEmpty($carrierData['data']);
        $this->assertSame(count($carrierData['labels']), count($carrierData['data']));

        // 4. Urgent Shipments Feed
        $urgentShipments = $service->getRecentUrgentShipments();
        $this->assertLessThanOrEqual(5, $urgentShipments->count());
        foreach ($urgentShipments as $urgent) {
            $hasDelay = $urgent->is_delayed;
            $hasOpenExc = $urgent->openExceptions->isNotEmpty();
            $this->assertTrue($hasDelay || $hasOpenExc, 'Urgent shipment must either be delayed or have open exceptions');
        }
    }

    public function test_on_time_rate_defaults_to_100_percent_when_zero_shipments(): void
    {
        // Delete all shipments to test 0 shipments edge case
        ShipmentException::query()->delete();
        \App\Models\TrackingEvent::query()->delete();
        \App\Models\ShipmentItem::query()->delete();
        Shipment::query()->delete();

        $service = app(DashboardAnalyticsService::class);
        $metrics = $service->getOverviewMetrics();

        $this->assertSame(0, $metrics['total_shipments']);
        $this->assertSame(100.0, $metrics['on_time_rate']);
    }

    public function test_admin_can_view_dashboard_with_analytics_and_charts(): void
    {
        $admin = User::where('email', 'admin@cargotrace.com')->firstOrFail();

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertStatus(200)
            ->assertSee('cdn.jsdelivr.net/npm/chart.js', false)
            ->assertSee('id="statusDistributionChart"', false)
            ->assertSee('id="carrierVolumeChart"', false)
            ->assertSee('Total Shipments')
            ->assertSee('In Transit')
            ->assertSee('Delivered')
            ->assertSee('Delayed Alerts')
            ->assertSee('Open Exceptions')
            ->assertSee('On-Time Rate')
            ->assertSee('Distribusi Status Siklus Hidup')
            ->assertSee('Volume Kargo per Maskapai Pelayaran')
            ->assertSee('Feed Perhatian Mendesak');
    }

    public function test_operator_can_view_dashboard_with_analytics_and_charts(): void
    {
        $operator = User::where('email', 'operator@cargotrace.com')->firstOrFail();

        $response = $this->actingAs($operator)->get(route('operator.dashboard'));

        $response->assertStatus(200)
            ->assertSee('cdn.jsdelivr.net/npm/chart.js', false)
            ->assertSee('id="statusDistributionChart"', false)
            ->assertSee('id="carrierVolumeChart"', false)
            ->assertSee('Total Shipments')
            ->assertSee('In Transit')
            ->assertSee('Delivered')
            ->assertSee('Delayed Alerts')
            ->assertSee('Open Exceptions')
            ->assertSee('On-Time Rate')
            ->assertSee('Distribusi Status Siklus Hidup')
            ->assertSee('Volume Kargo per Maskapai Pelayaran')
            ->assertSee('Feed Perhatian Mendesak');
    }

    public function test_customer_cannot_access_admin_or_operator_dashboard(): void
    {
        $customer = User::where('email', 'customer@cargotrace.com')->firstOrFail();

        $responseAdmin = $this->actingAs($customer)->get(route('admin.dashboard'));
        $responseAdmin->assertStatus(403);

        $responseOperator = $this->actingAs($customer)->get(route('operator.dashboard'));
        $responseOperator->assertStatus(403);
    }

    public function test_unauthenticated_user_is_redirected_to_login(): void
    {
        $responseAdmin = $this->get(route('admin.dashboard'));
        $responseAdmin->assertRedirect('/login');

        $responseOperator = $this->get(route('operator.dashboard'));
        $responseOperator->assertRedirect('/login');
    }
}
