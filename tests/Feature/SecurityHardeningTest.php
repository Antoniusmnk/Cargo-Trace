<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Database\Seeders\CarrierSeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\ShipmentExceptionSeeder;
use Database\Seeders\ShipmentSeeder;
use Database\Seeders\TrackingEventSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $operator;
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

        $this->admin = User::where('email', 'admin@cargotrace.com')->firstOrFail();
        $this->operator = User::where('email', 'operator@cargotrace.com')->firstOrFail();
        $this->customer = User::where('email', 'customer@cargotrace.com')->firstOrFail();

        \Illuminate\Support\Facades\Cache::flush();
        RateLimiter::clear('login');
    }

    public function test_rate_limiting_blocks_brute_force_login_attempts(): void
    {
        $payload = [
            'email' => 'admin@cargotrace.com',
            'password' => 'wrong-brute-force-password',
        ];

        // First 5 attempts: rejected with 401 Unauthorized
        for ($i = 1; $i <= 5; $i++) {
            $response = $this->postJson('/api/login', $payload);
            $response->assertStatus(401)
                ->assertJson([
                    'success' => false,
                    'message' => 'Kredensial email atau password salah.',
                ]);
        }

        // 6th attempt: rate limited with 429 Too Many Requests
        $response6 = $this->postJson('/api/login', $payload);
        $response6->assertStatus(429)
            ->assertJson([
                'success' => false,
                'message' => 'Terlalu banyak percobaan masuk. Silakan coba lagi dalam beberapa saat.',
            ]);
    }

    public function test_registration_strictly_enforces_customer_role_preventing_privilege_escalation(): void
    {
        $payload = [
            'name' => 'Adversary User',
            'email' => 'adversary@malicious.test',
            'password' => 'supersecret123',
            'password_confirmation' => 'supersecret123',
            'role' => 'admin', // Attempted privilege escalation
        ];

        // 1. Test via API Registration
        $responseApi = $this->postJson('/api/register', $payload);
        $responseApi->assertStatus(201);

        $registeredUser = User::where('email', 'adversary@malicious.test')->firstOrFail();
        $this->assertSame('customer', $registeredUser->role);
        $this->assertFalse($registeredUser->isAdmin());
        $this->assertDatabaseMissing('users', [
            'email' => 'adversary@malicious.test',
            'role' => 'admin',
        ]);

        // 2. Test via Web Registration Form
        $payloadWeb = [
            'name' => 'Web Adversary',
            'email' => 'webadversary@malicious.test',
            'password' => 'supersecret123',
            'password_confirmation' => 'supersecret123',
            'role' => 'operator', // Attempted escalation
        ];

        $responseWeb = $this->post('/register', $payloadWeb);
        $responseWeb->assertRedirect(route('dashboard'));

        $webUser = User::where('email', 'webadversary@malicious.test')->firstOrFail();
        $this->assertSame('customer', $webUser->role);
        $this->assertFalse($webUser->isOperator());
        $this->assertDatabaseMissing('users', [
            'email' => 'webadversary@malicious.test',
            'role' => 'operator',
        ]);
    }

    public function test_sql_injection_payload_in_shipment_search_is_treated_as_literal_string(): void
    {
        $sqlInjectionPayloads = [
            "' OR 1=1 -- ",
            "admin'--",
            "' UNION SELECT * FROM users -- ",
            "1; DROP TABLE shipments; --",
        ];

        foreach ($sqlInjectionPayloads as $payload) {
            $response = $this->actingAs($this->operator)->get(route('operator.shipments', [
                'search' => $payload,
            ]));

            // Must respond cleanly with 200 without SQL syntax errors or data leak
            $response->assertStatus(200);
            $response->assertDontSee('SQLSTATE');
            $response->assertDontSee('syntax error');
        }
    }

    public function test_xss_script_tag_in_checkpoint_description_is_safely_escaped(): void
    {
        $carrier = Carrier::firstOrFail();
        $origin = Location::firstOrFail();
        $destination = Location::skip(1)->firstOrFail();

        $shipment = Shipment::create([
            'shipment_number' => 'CT-XSS-TEST-001',
            'customer_id' => $this->customer->id,
            'carrier_id' => $carrier->id,
            'origin_id' => $origin->id,
            'destination_id' => $destination->id,
            'cargo_type' => 'Secured Chemicals',
            'total_weight_kg' => 2000.0,
            'total_volume_cbm' => 15.0,
            'expected_departure' => now()->addDay(),
            'expected_arrival' => now()->addDays(5),
            'current_status' => 'CREATED',
            'is_delayed' => false,
        ]);

        $xssPayload = '<script>alert("xss")</script>';

        TrackingEvent::create([
            'shipment_id' => $shipment->id,
            'created_by' => $this->operator->id,
            'status' => 'CREATED',
            'event_time' => now(),
            'location_name' => 'Tanjung Priok',
            'latitude' => -6.1012,
            'longitude' => 106.8833,
            'description' => $xssPayload,
        ]);

        $response = $this->actingAs($this->customer)->get(route('shipments.tracking.show', $shipment));

        $response->assertStatus(200);

        // Assert the script tag is NOT rendered raw
        $response->assertDontSee('<script>alert("xss")</script>', false);

        // Assert it is escaped cleanly by Blade double curlies
        $response->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', false);
    }

    public function test_csrf_token_is_required_for_web_post_routes(): void
    {
        // Enforce ValidateCsrfToken by binding an instance that doesn't skip unit tests
        $this->app->bind(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class, function ($app) {
            return new class($app, $app['encrypter']) extends \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken {
                protected function runningUnitTests()
                {
                    return false;
                }
            };
        });

        // Sending POST request without CSRF token
        $response = $this->post('/login', [
            'email' => 'admin@cargotrace.com',
            'password' => 'password',
        ]);

        // Expect 419 Page Expired
        $response->assertStatus(419);
    }
}
