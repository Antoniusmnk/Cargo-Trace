<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use App\Services\ExceptionService;
use App\Services\TrackingService;
use Database\Seeders\CarrierSeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\ShipmentExceptionSeeder;
use Database\Seeders\ShipmentSeeder;
use Database\Seeders\TrackingEventSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogAndNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $operator;
    protected User $customer;
    protected Shipment $shipment;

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

        $this->admin = User::where('email', 'admin@cargotrace.com')->firstOrFail();
        $this->operator = User::where('email', 'operator@cargotrace.com')->firstOrFail();
        $this->customer = User::where('email', 'customer@cargotrace.com')->firstOrFail();

        // Fresh test shipment in CREATED status
        $carrier = Carrier::firstOrFail();
        $origin = Location::firstOrFail();
        $destination = Location::skip(1)->firstOrFail();

        $this->shipment = Shipment::create([
            'shipment_number' => 'CT-AUDIT-0001',
            'customer_id' => $this->customer->id,
            'carrier_id' => $carrier->id,
            'origin_id' => $origin->id,
            'destination_id' => $destination->id,
            'cargo_type' => 'Medical Equipment',
            'total_weight_kg' => 5000.0,
            'total_volume_cbm' => 25.0,
            'expected_departure' => now()->addDay(),
            'expected_arrival' => now()->addDays(5),
            'current_status' => 'CREATED',
            'is_delayed' => false,
        ]);
    }

    public function test_status_transition_triggers_audit_log_and_customer_notification(): void
    {
        $trackingService = app(TrackingService::class);

        $event = $trackingService->addTrackingEvent(
            $this->shipment,
            [
                'status' => 'BOOKED',
                'description' => 'Container booked on ocean vessel.',
                'location_id' => $this->shipment->origin_id,
            ],
            $this->operator
        );

        $this->assertNotNull($event);

        // 1. Verify AuditLog entry
        $auditLog = AuditLog::where('action', 'STATUS_TRANSITION')
            ->where('entity_id', $this->shipment->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($auditLog);
        $this->assertSame($this->operator->id, $auditLog->user_id);
        $this->assertSame('Shipment', $auditLog->entity_type);
        $this->assertSame('CREATED', $auditLog->old_values['status'] ?? null);
        $this->assertSame('BOOKED', $auditLog->new_values['status'] ?? null);

        // 2. Verify in-app Notification to customer
        $notification = Notification::where('user_id', $this->customer->id)
            ->where('shipment_id', $this->shipment->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($notification);
        $this->assertSame('STATUS_UPDATE', $notification->type);
        $this->assertStringContainsString('CT-AUDIT-0001', $notification->title);
        $this->assertStringContainsString('BOOKED', $notification->message);
        $this->assertFalse($notification->is_read);
    }

    public function test_reporting_exception_triggers_audit_log_and_notification(): void
    {
        $exceptionService = app(ExceptionService::class);

        // 1. Report Exception
        $exception = $exceptionService->createException(
            $this->shipment,
            [
                'exception_type' => 'CUSTOMS_HOLD',
                'severity' => 'HIGH',
                'impact_hours' => 24,
                'description' => 'Documentation inspection hold by destination customs.',
            ],
            $this->operator
        );

        $this->assertNotNull($exception);

        // Verify AuditLog for report
        $reportAudit = AuditLog::where('action', 'EXCEPTION_REPORTED')
            ->where('entity_id', $exception->id)
            ->first();

        $this->assertNotNull($reportAudit);
        $this->assertSame($this->operator->id, $reportAudit->user_id);
        $this->assertSame('ShipmentException', $reportAudit->entity_type);

        // Verify Notification for customer
        $customerNotif = Notification::where('user_id', $this->customer->id)
            ->where('type', 'EXCEPTION_ALERT')
            ->latest('id')
            ->first();

        $this->assertNotNull($customerNotif);
        $this->assertStringContainsString('CUSTOMS_HOLD', $customerNotif->title);
        $this->assertStringContainsString('CT-AUDIT-0001', $customerNotif->message);

        // 2. Resolve Exception
        $this->actingAs($this->operator);
        $resolvedException = $exceptionService->updateStatus(
            $exception,
            'RESOLVED',
            'Customs clearance approved and cargo released.'
        );

        $this->assertSame('RESOLVED', $resolvedException->status);

        // Verify AuditLog for resolution
        $resolveAudit = AuditLog::where('action', 'EXCEPTION_RESOLVED')
            ->where('entity_id', $exception->id)
            ->first();

        $this->assertNotNull($resolveAudit);
        $this->assertSame('RESOLVED', $resolveAudit->new_values['status'] ?? null);

        // Verify Customer Notification for resolution
        $resolvedNotif = Notification::where('user_id', $this->customer->id)
            ->where('type', 'EXCEPTION_ALERT')
            ->where('title', 'like', '%Selesai%')
            ->first();

        $this->assertNotNull($resolvedNotif);
    }

    public function test_admin_can_view_audit_logs_page(): void
    {
        // Generate an audit log entry
        AuditLog::create([
            'user_id' => $this->operator->id,
            'action' => 'STATUS_TRANSITION',
            'entity_type' => 'Shipment',
            'entity_id' => $this->shipment->id,
            'old_values' => ['status' => 'CREATED'],
            'new_values' => ['status' => 'BOOKED'],
            'ip_address' => '127.0.0.1',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.audit-logs'));

        $response->assertStatus(200)
            ->assertSee('Audit Logs & Security Trail', false)
            ->assertSee('STATUS_TRANSITION')
            ->assertSee($this->operator->name);
    }

    public function test_operator_and_customer_cannot_view_audit_logs_page_returns_403(): void
    {
        $responseOperator = $this->actingAs($this->operator)->get(route('admin.audit-logs'));
        $responseOperator->assertStatus(403);

        $responseCustomer = $this->actingAs($this->customer)->get(route('admin.audit-logs'));
        $responseCustomer->assertStatus(403);
    }

    public function test_user_can_mark_notification_as_read(): void
    {
        $notification = Notification::create([
            'user_id' => $this->customer->id,
            'shipment_id' => $this->shipment->id,
            'type' => 'STATUS_UPDATE',
            'title' => 'Test Notification',
            'message' => 'Your shipment has been updated.',
            'is_read' => false,
        ]);

        $response = $this->actingAs($this->customer)->post(route('notifications.read', $notification));

        $response->assertRedirect();
        $notification->refresh();
        $this->assertTrue($notification->is_read);
        $this->assertNotNull($notification->read_at);
    }

    public function test_user_can_mark_all_notifications_as_read(): void
    {
        Notification::create([
            'user_id' => $this->customer->id,
            'type' => 'STATUS_UPDATE',
            'title' => 'Notification 1',
            'message' => 'Message 1',
            'is_read' => false,
        ]);

        Notification::create([
            'user_id' => $this->customer->id,
            'type' => 'STATUS_UPDATE',
            'title' => 'Notification 2',
            'message' => 'Message 2',
            'is_read' => false,
        ]);

        $this->assertSame(2, $this->customer->notifications()->unread()->count());

        $response = $this->actingAs($this->customer)->post(route('notifications.read-all'));

        $response->assertRedirect();
        $this->assertSame(0, $this->customer->notifications()->unread()->count());
    }

    public function test_user_cannot_mark_other_users_notification_as_read_returns_403(): void
    {
        $notification = Notification::create([
            'user_id' => $this->customer->id,
            'type' => 'STATUS_UPDATE',
            'title' => 'Private Alert',
            'message' => 'Confidential cargo details',
            'is_read' => false,
        ]);

        // Attempt as operator
        $response = $this->actingAs($this->operator)->post(route('notifications.read', $notification));
        $response->assertStatus(403);

        $notification->refresh();
        $this->assertFalse($notification->is_read);
    }
}
