<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Test untuk authorization role-based access control.
 * Memastikan Admin, Operator, dan Customer hanya dapat akses sesuai izin mereka.
 */
class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private ?Location $originLocation = null;
    private ?Location $destLocation = null;
    private array $createdUsers = [];

    private function locations(): array
    {
        // Gunakan cache untuk menghindari duplicate
        if ($this->originLocation === null || $this->destLocation === null) {
            $this->originLocation = Location::create([
                'code' => 'JKT',
                'city' => 'Jakarta',
                'type' => 'warehouse',
                'latitude' => -6.2,
                'longitude' => 106.8,
            ]);

            $this->destLocation = Location::create([
                'code' => 'SBY',
                'city' => 'Surabaya',
                'type' => 'port',
                'latitude' => -7.3,
                'longitude' => 112.7,
            ]);
        }

        return [$this->originLocation, $this->destLocation];
    }

    private function user(string $role, string $suffix = ''): User
    {
        $key = $role.$suffix;

        // Gunakan cache untuk menghindari duplicate
        if (! isset($this->createdUsers[$key])) {
            $this->createdUsers[$key] = User::create([
                'name' => ucfirst($role).$suffix,
                'email' => $role.$suffix.'@auth.test',
                'password' => 'password',
                'role' => $role,
                'is_active' => true,
            ]);
        }

        return $this->createdUsers[$key];
    }

    private function shipment(?int $customerId = null): Shipment
    {
        [$origin, $dest] = $this->locations();

        return Shipment::create([
            'sender_name' => 'Sender',
            'receiver_name' => 'Receiver',
            'item_description' => 'Test Item',
            'weight_kg' => 1,
            'quantity' => 1,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'current_location_id' => $origin->id,
            'status' => 'in_transit',
            'service_type' => 'regular',
            'estimated_delivery_at' => now()->addDays(2),
            'customer_id' => $customerId,
            'created_by' => $this->user('operator')->id,
        ]);
    }

    /* ==================== Shipment Access Tests ==================== */

    public function test_admin_dapat_melihat_semua_shipment(): void
    {
        $admin = $this->user('admin');
        $customer1 = $this->user('customer', '1');
        $customer2 = $this->user('customer', '2');

        $shipment1 = $this->shipment($customer1->id);
        $shipment2 = $this->shipment($customer2->id);

        $this->actingAs($admin)->get("/shipments/{$shipment1->id}")->assertOk();
        $this->actingAs($admin)->get("/shipments/{$shipment2->id}")->assertOk();
    }

    public function test_operator_dapat_melihat_semua_shipment(): void
    {
        $operator = $this->user('operator');
        $customer1 = $this->user('customer', '1');
        $customer2 = $this->user('customer', '2');

        $shipment1 = $this->shipment($customer1->id);
        $shipment2 = $this->shipment($customer2->id);

        $this->actingAs($operator)->get("/shipments/{$shipment1->id}")->assertOk();
        $this->actingAs($operator)->get("/shipments/{$shipment2->id}")->assertOk();
    }

    public function test_customer_hanya_dapat_melihat_shipment_miliknya(): void
    {
        $customer1 = $this->user('customer', '1');
        $customer2 = $this->user('customer', '2');

        $myShipment = $this->shipment($customer1->id);
        $otherShipment = $this->shipment($customer2->id);

        $this->actingAs($customer1)->get("/shipments/{$myShipment->id}")->assertOk();
        $this->actingAs($customer1)->get("/shipments/{$otherShipment->id}")->assertForbidden();
    }

    public function test_customer_tidak_dapat_membuat_shipment(): void
    {
        $customer = $this->user('customer');

        $this->actingAs($customer)->get('/shipments/create')->assertForbidden();

        [$origin, $dest] = $this->locations();

        $this->actingAs($customer)->post('/shipments', [
            'sender_name' => 'Test',
            'receiver_name' => 'Test',
            'item_description' => 'Test',
            'weight_kg' => 1,
            'quantity' => 1,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'status' => 'pending',
            'service_type' => 'regular',
            'estimated_delivery_at' => now()->addDay()->format('Y-m-d H:i:s'),
        ])->assertForbidden();
    }

    public function test_customer_tidak_dapat_mengedit_shipment(): void
    {
        $customer = $this->user('customer');
        $shipment = $this->shipment($customer->id);

        $this->actingAs($customer)->get("/shipments/{$shipment->id}/edit")->assertForbidden();

        $this->actingAs($customer)->put("/shipments/{$shipment->id}", [
            'sender_name' => 'Updated',
            'receiver_name' => $shipment->receiver_name,
            'item_description' => $shipment->item_description,
            'weight_kg' => $shipment->weight_kg,
            'quantity' => $shipment->quantity,
            'origin_location_id' => $shipment->origin_location_id,
            'destination_location_id' => $shipment->destination_location_id,
            'status' => $shipment->status,
            'service_type' => $shipment->service_type,
            'estimated_delivery_at' => $shipment->estimated_delivery_at->format('Y-m-d H:i:s'),
        ])->assertForbidden();

        $this->assertNotEquals('Updated', $shipment->fresh()->sender_name);
    }

    public function test_customer_tidak_dapat_menghapus_shipment(): void
    {
        $customer = $this->user('customer');
        $shipment = $this->shipment($customer->id);

        $this->actingAs($customer)->delete("/shipments/{$shipment->id}")->assertForbidden();

        $this->assertDatabaseHas('shipments', ['id' => $shipment->id]);
    }

    public function test_operator_tidak_dapat_menghapus_shipment(): void
    {
        $operator = $this->user('operator');
        $shipment = $this->shipment();

        $this->actingAs($operator)->delete("/shipments/{$shipment->id}")->assertForbidden();

        $this->assertDatabaseHas('shipments', ['id' => $shipment->id]);
    }

    public function test_admin_dapat_menghapus_shipment(): void
    {
        $admin = $this->user('admin');
        $shipment = $this->shipment();

        $this->actingAs($admin)->delete("/shipments/{$shipment->id}")->assertRedirect();

        $this->assertDatabaseMissing('shipments', ['id' => $shipment->id]);
    }

    /* ==================== Tracking Event Tests ==================== */

    public function test_customer_tidak_dapat_menambahkan_tracking_event(): void
    {
        $customer = $this->user('customer');
        $shipment = $this->shipment($customer->id);

        $this->actingAs($customer)->post("/shipments/{$shipment->id}/tracking", [
            'status' => 'delivered',
            'description' => 'Trying to add event',
            'occurred_at' => now()->format('Y-m-d H:i:s'),
        ])->assertForbidden();

        $this->assertEquals('in_transit', $shipment->fresh()->status);
    }

    public function test_operator_dapat_menambahkan_tracking_event(): void
    {
        $operator = $this->user('operator');
        $shipment = $this->shipment();

        // in_transit → out_for_delivery (valid transition)
        $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking", [
            'status' => 'out_for_delivery',
            'description' => 'Event oleh operator',
            'occurred_at' => now()->format('Y-m-d H:i:s'),
        ])->assertRedirect();

        $this->assertEquals('out_for_delivery', $shipment->fresh()->status);
    }

    public function test_admin_dapat_menambahkan_tracking_event(): void
    {
        $admin = $this->user('admin');
        $shipment = $this->shipment();

        // in_transit → out_for_delivery → delivered (valid transitions)
        $this->actingAs($admin)->post("/shipments/{$shipment->id}/tracking", [
            'status' => 'out_for_delivery',
            'description' => 'Menuju penerima',
            'occurred_at' => now()->format('Y-m-d H:i:s'),
        ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertEquals('out_for_delivery', $shipment->fresh()->status);

        // Travel 2 menit ke depan agar timestamp kedua valid
        $this->travel(2)->minutes();

        $this->actingAs($admin)->post("/shipments/{$shipment->id}/tracking", [
            'status' => 'delivered',
            'description' => 'Event oleh admin',
            'occurred_at' => now()->format('Y-m-d H:i:s'),  // Gunakan now() setelah travel
        ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertEquals('delivered', $shipment->fresh()->status);
        $this->assertNotNull($shipment->fresh()->delivered_at);
    }

    /* ==================== Exception Tests ==================== */

    public function test_customer_tidak_dapat_membuat_exception(): void
    {
        $customer = $this->user('customer');
        $shipment = $this->shipment($customer->id);

        $this->actingAs($customer)->post("/shipments/{$shipment->id}/exceptions", [
            'type' => 'damaged',
            'title' => 'Paket rusak',
            'severity' => 'high',
        ])->assertForbidden();

        $this->assertDatabaseMissing('exceptions', ['shipment_id' => $shipment->id]);
    }

    public function test_operator_dapat_membuat_exception(): void
    {
        $operator = $this->user('operator');
        $shipment = $this->shipment();

        $this->actingAs($operator)->post("/shipments/{$shipment->id}/exceptions", [
            'type' => 'weather',
            'title' => 'Cuaca buruk',
            'severity' => 'medium',
        ])->assertRedirect();

        $this->assertDatabaseHas('exceptions', [
            'shipment_id' => $shipment->id,
            'type' => 'weather',
        ]);
    }

    public function test_admin_dapat_membuat_exception(): void
    {
        $admin = $this->user('admin');
        $shipment = $this->shipment();

        $this->actingAs($admin)->post("/shipments/{$shipment->id}/exceptions", [
            'type' => 'customs',
            'title' => 'Bea cukai',
            'severity' => 'high',
        ])->assertRedirect();

        $this->assertDatabaseHas('exceptions', [
            'shipment_id' => $shipment->id,
            'type' => 'customs',
        ]);
    }

    public function test_customer_tidak_dapat_memperbarui_exception(): void
    {
        $customer = $this->user('customer');
        $shipment = $this->shipment($customer->id);

        $exception = ShipmentException::create([
            'shipment_id' => $shipment->id,
            'type' => 'damaged',
            'title' => 'Rusak',
            'severity' => 'medium',
            'status' => 'open',
            'reported_at' => now(),
            'reported_by' => $this->user('operator')->id,
        ]);

        $this->actingAs($customer)->patch("/exceptions/{$exception->id}", [
            'status' => 'resolved',
        ])->assertForbidden();

        $this->assertEquals('open', $exception->fresh()->status);
    }

    public function test_operator_dapat_memperbarui_exception(): void
    {
        $operator = $this->user('operator');
        $shipment = $this->shipment();

        $exception = ShipmentException::create([
            'shipment_id' => $shipment->id,
            'type' => 'weather',
            'title' => 'Cuaca buruk',
            'severity' => 'medium',
            'status' => 'open',
            'reported_at' => now(),
            'reported_by' => $operator->id,
        ]);

        $this->actingAs($operator)->patch("/exceptions/{$exception->id}", [
            'status' => 'resolved',
            'resolution_notes' => 'Sudah selesai',
        ])->assertRedirect();

        $this->assertEquals('resolved', $exception->fresh()->status);
    }
}
