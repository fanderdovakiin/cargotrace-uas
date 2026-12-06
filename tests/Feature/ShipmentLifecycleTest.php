<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Test untuk memastikan shipment lifecycle mengikuti aturan transisi status yang benar.
 */
class ShipmentLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private ?Location $originLocation = null;
    private ?Location $destLocation = null;
    private array $createdUsers = [];

    private function locations(): array
    {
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

    private function user(string $role): User
    {
        if (! isset($this->createdUsers[$role])) {
            $this->createdUsers[$role] = User::create([
                'name' => ucfirst($role),
                'email' => $role.'@lifecycle.test',
                'password' => 'password',
                'role' => $role,
                'is_active' => true,
            ]);
        }

        return $this->createdUsers[$role];
    }

    private function shipment(string $status = 'pending'): Shipment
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
            'status' => $status,
            'service_type' => 'regular',
            'estimated_delivery_at' => now()->addDays(2),
            'created_by' => $this->user('operator')->id,
        ]);
    }

    public function test_transisi_status_valid_pending_ke_picked_up(): void
    {
        $operator = $this->user('operator');
        $shipment = $this->shipment('pending');

        $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking", [
            'status' => 'picked_up',
            'description' => 'Paket dijemput kurir',
            'occurred_at' => now()->format('Y-m-d H:i:s'),
        ])->assertRedirect();

        $this->assertEquals('picked_up', $shipment->fresh()->status);
    }

    public function test_transisi_status_valid_picked_up_ke_in_transit(): void
    {
        $operator = $this->user('operator');
        $shipment = $this->shipment('picked_up');

        $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking", [
            'status' => 'in_transit',
            'description' => 'Dalam perjalanan',
            'occurred_at' => now()->format('Y-m-d H:i:s'),
        ])->assertRedirect();

        $this->assertEquals('in_transit', $shipment->fresh()->status);
    }

    public function test_transisi_status_valid_in_transit_ke_out_for_delivery(): void
    {
        $operator = $this->user('operator');
        $shipment = $this->shipment('in_transit');

        $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking", [
            'status' => 'out_for_delivery',
            'description' => 'Menuju penerima',
            'occurred_at' => now()->format('Y-m-d H:i:s'),
        ])->assertRedirect();

        $this->assertEquals('out_for_delivery', $shipment->fresh()->status);
    }

    public function test_transisi_status_valid_out_for_delivery_ke_delivered(): void
    {
        $operator = $this->user('operator');
        $shipment = $this->shipment('out_for_delivery');

        $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking", [
            'status' => 'delivered',
            'description' => 'Diterima penerima',
            'occurred_at' => now()->format('Y-m-d H:i:s'),
        ])->assertRedirect();

        $shipment->refresh();
        $this->assertEquals('delivered', $shipment->status);
        $this->assertNotNull($shipment->delivered_at);
    }

    public function test_transisi_invalid_pending_ke_delivered_ditolak(): void
    {
        $operator = $this->user('operator');
        $shipment = $this->shipment('pending');

        $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking", [
            'status' => 'delivered',
            'description' => 'Langsung delivered',
            'occurred_at' => now()->format('Y-m-d H:i:s'),
        ])->assertSessionHasErrors('status');

        $this->assertEquals('pending', $shipment->fresh()->status);
    }

    public function test_transisi_invalid_pending_ke_in_transit_ditolak(): void
    {
        $operator = $this->user('operator');
        $shipment = $this->shipment('pending');

        $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking", [
            'status' => 'in_transit',
            'description' => 'Skip picked_up',
            'occurred_at' => now()->format('Y-m-d H:i:s'),
        ])->assertSessionHasErrors('status');

        $this->assertEquals('pending', $shipment->fresh()->status);
    }

    public function test_status_delivered_tidak_bisa_diubah_lagi(): void
    {
        $operator = $this->user('operator');
        $shipment = $this->shipment('delivered');

        $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking", [
            'status' => 'in_transit',
            'description' => 'Coba ubah status delivered',
            'occurred_at' => now()->format('Y-m-d H:i:s'),
        ])->assertSessionHasErrors('status');

        $this->assertEquals('delivered', $shipment->fresh()->status);
    }

    public function test_status_cancelled_tidak_bisa_diubah_lagi(): void
    {
        $operator = $this->user('operator');
        $shipment = $this->shipment('cancelled');

        $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking", [
            'status' => 'pending',
            'description' => 'Coba aktifkan lagi',
            'occurred_at' => now()->format('Y-m-d H:i:s'),
        ])->assertSessionHasErrors('status');

        $this->assertEquals('cancelled', $shipment->fresh()->status);
    }

    public function test_transisi_in_transit_ke_delayed_valid(): void
    {
        $operator = $this->user('operator');
        $shipment = $this->shipment('in_transit');

        $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking", [
            'status' => 'delayed',
            'description' => 'Keterlambatan karena cuaca',
            'occurred_at' => now()->format('Y-m-d H:i:s'),
        ])->assertRedirect();

        $this->assertEquals('delayed', $shipment->fresh()->status);
    }

    public function test_transisi_delayed_ke_out_for_delivery_valid(): void
    {
        $operator = $this->user('operator');
        $shipment = $this->shipment('delayed');

        $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking", [
            'status' => 'out_for_delivery',
            'description' => 'Sudah dilanjutkan',
            'occurred_at' => now()->format('Y-m-d H:i:s'),
        ])->assertRedirect();

        $this->assertEquals('out_for_delivery', $shipment->fresh()->status);
    }

    public function test_shipment_bisa_di_cancel_dari_status_aktif(): void
    {
        $operator = $this->user('operator');

        foreach (['pending', 'picked_up', 'in_transit', 'out_for_delivery'] as $status) {
            $shipment = $this->shipment($status);

            $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking", [
                'status' => 'cancelled',
                'description' => 'Dibatalkan oleh pengirim',
                'occurred_at' => now()->format('Y-m-d H:i:s'),
            ])->assertRedirect();

            $this->assertEquals('cancelled', $shipment->fresh()->status);
        }
    }
}
