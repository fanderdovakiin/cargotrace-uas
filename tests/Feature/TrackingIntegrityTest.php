<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Test untuk tracking event integrity.
 * Memastikan event historis, chronological, dan konsisten.
 */
class TrackingIntegrityTest extends TestCase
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
                'email' => $role.'@tracking.test',
                'password' => 'password',
                'role' => $role,
                'is_active' => true,
            ]);
        }

        return $this->createdUsers[$role];
    }

    private function shipment(string $status = 'in_transit'): Shipment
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

    public function test_event_baru_ditambahkan_bukan_menimpa_yang_lama(): void
    {
        $operator = $this->user('operator');
        $shipment = $this->shipment();

        // Event pertama
        TrackingEvent::create([
            'shipment_id' => $shipment->id,
            'location_id' => $shipment->origin_location_id,
            'status' => 'pending',
            'description' => 'Event pertama',
            'occurred_at' => now()->subHours(2),
            'created_by' => $operator->id,
        ]);

        $countBefore = TrackingEvent::where('shipment_id', $shipment->id)->count();

        // Event kedua
        $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking", [
            'status' => 'out_for_delivery',
            'description' => 'Event kedua',
            'occurred_at' => now()->format('Y-m-d H:i:s'),
        ])->assertRedirect();

        $countAfter = TrackingEvent::where('shipment_id', $shipment->id)->count();

        // Event bertambah, tidak ditimpa
        $this->assertEquals($countBefore + 1, $countAfter);

        // Event pertama masih ada
        $this->assertDatabaseHas('tracking_events', [
            'shipment_id' => $shipment->id,
            'description' => 'Event pertama',
        ]);

        // Event kedua juga ada
        $this->assertDatabaseHas('tracking_events', [
            'shipment_id' => $shipment->id,
            'description' => 'Event kedua',
        ]);
    }

    public function test_timestamp_event_harus_chronological(): void
    {
        // Freeze time to 2026-12-02 11:00:00 to ensure all timestamps are valid
        $this->travelTo(now()->setTime(11, 0, 0));

        $operator = $this->user('operator');
        $shipment = $this->shipment();

        // Event pertama pada jam 10:00 (1 hour before frozen time)
        TrackingEvent::create([
            'shipment_id' => $shipment->id,
            'location_id' => $shipment->origin_location_id,
            'status' => 'picked_up',
            'description' => 'Dijemput pukul 10:00',
            'occurred_at' => now()->setTime(10, 0),
            'created_by' => $operator->id,
        ]);

        // Event kedua tidak boleh lebih awal dari jam 10:00
        $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking", [
            'status' => 'out_for_delivery',
            'description' => 'Coba mundurkan waktu',
            'occurred_at' => now()->setTime(9, 0)->format('Y-m-d H:i:s'), // Mundur ke jam 9:00
        ])->assertSessionHasErrors('occurred_at');

        $this->assertEquals('in_transit', $shipment->fresh()->status);
    }

    public function test_timestamp_event_tidak_boleh_di_masa_depan(): void
    {
        $operator = $this->user('operator');
        $shipment = $this->shipment();

        // Coba dengan transisi yang valid tapi timestamp masa depan
        $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking", [
            'status' => 'out_for_delivery',
            'description' => 'Event masa depan',
            'occurred_at' => now()->addDays(1)->format('Y-m-d H:i:s'),
        ])->assertSessionHasErrors('occurred_at');

        $this->assertEquals('in_transit', $shipment->fresh()->status);
    }

    public function test_created_by_selalu_terisi(): void
    {
        $operator = $this->user('operator');
        $shipment = $this->shipment();

        // in_transit → out_for_delivery → delivered
        $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking", [
            'status' => 'out_for_delivery',
            'description' => 'Menuju penerima',
            'occurred_at' => now()->format('Y-m-d H:i:s'),
        ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        // Travel 2 menit ke depan
        $this->travel(2)->minutes();

        $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking", [
            'status' => 'delivered',
            'description' => 'Diterima',
            'occurred_at' => now()->format('Y-m-d H:i:s'),
        ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $event = TrackingEvent::where('shipment_id', $shipment->id)
            ->where('description', 'Diterima')
            ->first();

        $this->assertNotNull($event);
        $this->assertEquals($operator->id, $event->created_by);
    }

    public function test_shipment_dan_tracking_event_konsisten_saat_error(): void
    {
        $operator = $this->user('operator');
        $shipment = $this->shipment('in_transit');

        $countBefore = TrackingEvent::where('shipment_id', $shipment->id)->count();

        // Coba dengan location_id invalid (harus gagal validasi)
        $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking", [
            'status' => 'out_for_delivery',
            'location_id' => 999999, // Location tidak ada
            'description' => 'Invalid location',
            'occurred_at' => now()->format('Y-m-d H:i:s'),
        ])->assertSessionHasErrors();

        $countAfter = TrackingEvent::where('shipment_id', $shipment->id)->count();

        // Event tidak bertambah karena validasi gagal
        $this->assertEquals($countBefore, $countAfter);

        // Status shipment tidak berubah
        $this->assertEquals('in_transit', $shipment->fresh()->status);
    }

    public function test_current_location_update_saat_tracking_ditambahkan(): void
    {
        $operator = $this->user('operator');
        $shipment = $this->shipment();
        [$origin, $dest] = $this->locations();

        $this->assertEquals($origin->id, $shipment->current_location_id);

        // in_transit → out_for_delivery → delivered
        $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking", [
            'status' => 'out_for_delivery',
            'location_id' => $dest->id,
            'description' => 'Menuju tujuan',
            'occurred_at' => now()->format('Y-m-d H:i:s'),
        ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        // Travel 2 menit ke depan
        $this->travel(2)->minutes();

        $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking", [
            'status' => 'delivered',
            'location_id' => $dest->id,
            'description' => 'Sampai tujuan',
            'occurred_at' => now()->format('Y-m-d H:i:s'),
        ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $shipment->refresh();

        $this->assertEquals($dest->id, $shipment->current_location_id);
        $this->assertEquals('delivered', $shipment->status);
    }

    public function test_delivered_at_terisi_saat_status_delivered(): void
    {
        // Freeze time to 2026-12-02 15:00:00 to ensure deliveryTime is in the past
        $this->travelTo(now()->setTime(15, 0, 0));

        $operator = $this->user('operator');
        $shipment = $this->shipment('out_for_delivery');

        $this->assertNull($shipment->delivered_at);

        // Set delivery time to 14:30 (30 minutes before frozen time)
        $deliveryTime = now()->setTime(14, 30);

        $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking", [
            'status' => 'delivered',
            'description' => 'Diterima penerima',
            'occurred_at' => $deliveryTime->format('Y-m-d H:i:s'),
        ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $shipment->refresh();

        $this->assertNotNull($shipment->delivered_at);
        $this->assertTrue($shipment->delivered_at->equalTo($deliveryTime));
    }

    public function test_picked_up_at_terisi_saat_pertama_kali_picked_up(): void
    {
        // Freeze time to 2026-12-02 09:00:00 to ensure pickupTime is in the past
        $this->travelTo(now()->setTime(9, 0, 0));

        $operator = $this->user('operator');
        $shipment = Shipment::create([
            'sender_name' => 'Sender',
            'receiver_name' => 'Receiver',
            'item_description' => 'Test',
            'weight_kg' => 1,
            'quantity' => 1,
            'origin_location_id' => $this->locations()[0]->id,
            'destination_location_id' => $this->locations()[1]->id,
            'current_location_id' => $this->locations()[0]->id,
            'status' => 'pending',
            'service_type' => 'regular',
            'estimated_delivery_at' => now()->addDays(2),
            'created_by' => $operator->id,
        ]);

        $this->assertNull($shipment->picked_up_at);

        // Set pickup time to 08:00 (1 hour before frozen time)
        $pickupTime = now()->setTime(8, 0);

        $this->actingAs($operator)->post("/shipments/{$shipment->id}/tracking", [
            'status' => 'picked_up',
            'description' => 'Dijemput kurir',
            'occurred_at' => $pickupTime->format('Y-m-d H:i:s'),
        ])->assertRedirect();

        $shipment->refresh();

        $this->assertNotNull($shipment->picked_up_at);
        $this->assertTrue($shipment->picked_up_at->equalTo($pickupTime));
    }
}
