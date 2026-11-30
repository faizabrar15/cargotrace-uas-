<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use Carbon\Carbon;

class CargoTraceTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $operator;
    protected User $customer;
    protected Carrier $carrier;
    protected Location $origin;
    protected Location $destination;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@test.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        $this->operator = User::create([
            'name' => 'Operator User',
            'email' => 'operator@test.com',
            'password' => bcrypt('password'),
            'role' => 'operator',
        ]);

        $this->customer = User::create([
            'name' => 'Customer User',
            'email' => 'customer@test.com',
            'password' => bcrypt('password'),
            'role' => 'customer',
        ]);

        $this->carrier = Carrier::create([
            'name' => 'Maersk',
            'code' => 'MSK',
            'is_active' => true,
        ]);

        $this->origin = Location::create([
            'name' => 'Origin Hub',
            'code' => 'ORG01',
            'type' => 'PORT',
            'city' => 'Jakarta',
            'country' => 'Indonesia',
            'latitude' => -6.10,
            'longitude' => 106.88,
        ]);

        $this->destination = Location::create([
            'name' => 'Destination Hub',
            'code' => 'DST01',
            'type' => 'PORT',
            'city' => 'Rotterdam',
            'country' => 'Netherlands',
            'latitude' => 51.95,
            'longitude' => 4.05,
        ]);
    }

    /**
     * Test 1: Authentication - Valid and Invalid Login (Slide 16)
     */
    public function test_user_authentication(): void
    {
        $fail = $this->from('/login')->post('/login', [
            'email' => 'admin@test.com',
            'password' => 'wrong-pass',
        ]);
        $fail->assertRedirect('/login');
        $fail->assertSessionHasErrors('email');

        $response = $this->post('/login', [
            'email' => 'admin@test.com',
            'password' => 'password',
        ]);
        $response->assertRedirect('/');
        $this->assertAuthenticatedAs($this->admin);
    }

    /**
     * Test 2: Role Authorization - Customer cannot access shipment creation (Slide 05 & 16)
     */
    public function test_customer_cannot_access_shipment_creation(): void
    {
        $this->actingAs($this->customer);
        $response = $this->get('/shipments/create');
        $response->assertStatus(403);
    }

    /**
     * Test 3: Shipment Lifecycle Status Transition Business Rules (Slide 06)
     */
    public function test_valid_and_invalid_status_transition(): void
    {
        $shipment = Shipment::create([
            'shipment_number' => 'CT-TEST-001',
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'General',
            'weight_kg' => 100,
            'status' => 'CREATED',
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(5),
        ]);

        $this->actingAs($this->operator);

        // Valid transition: CREATED -> BOOKED
        $res = $this->post("/shipments/{$shipment->id}/status", ['status' => 'BOOKED']);
        $res->assertSessionHas('success');
        $this->assertEquals('BOOKED', $shipment->fresh()->status);

        // Invalid transition: BOOKED -> DELIVERED (Must go through PICKED_UP / IN_TRANSIT)
        $resInvalid = $this->post("/shipments/{$shipment->id}/status", ['status' => 'DELIVERED']);
        $resInvalid->assertSessionHasErrors('status');
        $this->assertEquals('BOOKED', $shipment->fresh()->status);
    }

    /**
     * Test 4: ETA & Delay Calculation Business Rules (Slide 08 & 23)
     */
    public function test_eta_delay_rule_calculation(): void
    {
        $this->actingAs($this->operator);

        $shipment = Shipment::create([
            'shipment_number' => 'CT-TEST-002',
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'General',
            'weight_kg' => 100,
            'status' => 'IN_TRANSIT',
            'expected_departure' => now()->subDay(),
            'expected_arrival' => Carbon::now()->addDays(2)->setTime(12, 0),
        ]);

        // Post tracking event with delayed ETA (+18 hours -> MEDIUM severity)
        $delayedEta = Carbon::now()->addDays(2)->setTime(12, 0)->addHours(18);

        $response = $this->post("/shipments/{$shipment->id}/tracking", [
            'event_type' => 'IN_TRANSIT',
            'event_time' => now()->format('Y-m-d H:i:s'),
            'description' => 'Port congestion delay',
            'new_estimated_arrival' => $delayedEta->format('Y-m-d H:i:s'),
            'delay_reason' => 'Port congestion',
        ]);

        $response->assertSessionHas('success');
        $updated = $shipment->fresh();

        $this->assertTrue($updated->is_delayed);
        $this->assertEquals(1080, $updated->delay_minutes); // 18h * 60m
        $this->assertEquals('MEDIUM', $updated->delay_severity);
    }

    /**
     * Test 5: REST API Authentication & Shipment Endpoint with Sanctum (Slide 12 & 13)
     */
    public function test_rest_api_sanctum_flow(): void
    {
        // 1. Login via API
        $loginRes = $this->postJson('/api/login', [
            'email' => 'operator@test.com',
            'password' => 'password',
        ]);

        $loginRes->assertStatus(200);
        $token = $loginRes->json('access_token');
        $this->assertNotEmpty($token);

        // 2. Fetch shipments with Bearer token
        $shipmentsRes = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/shipments');

        $shipmentsRes->assertStatus(200)
            ->assertJsonStructure(['status', 'data' => ['data']]);
    }
}
