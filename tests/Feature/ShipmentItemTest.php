<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShipmentItemTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function operator(): User
    {
        return User::factory()->create(['role' => 'operator']);
    }

    private function customer(): User
    {
        return User::factory()->create(['role' => 'customer']);
    }

    private function createShipment(User $customer): Shipment
    {
        $origin = Location::factory()->create();
        $destination = Location::factory()->create();
        $carrier = Carrier::factory()->create();

        return Shipment::factory()->create([
            'customer_id' => $customer->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $destination->id,
            'current_location_id' => $origin->id,
            'carrier_id' => $carrier->id,
        ]);
    }

    /* ==================== CRUD Tests ==================== */

    public function test_admin_dapat_menambahkan_item(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();
        $shipment = $this->createShipment($customer);

        $response = $this->actingAs($admin)->post(route('shipments.items.store', $shipment), [
            'item_name' => 'Laptop',
            'item_description' => 'Dell XPS 13',
            'quantity' => 2,
            'weight_kg' => 1.5,
            'unit' => 'box',
        ]);

        $response->assertRedirect(route('shipments.show', $shipment));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('shipment_items', [
            'shipment_id' => $shipment->id,
            'item_name' => 'Laptop',
            'quantity' => 2,
            'weight_kg' => 1.5,
        ]);
    }

    public function test_operator_dapat_menambahkan_item(): void
    {
        $operator = $this->operator();
        $customer = $this->customer();
        $shipment = $this->createShipment($customer);

        $response = $this->actingAs($operator)->post(route('shipments.items.store', $shipment), [
            'item_name' => 'Buku',
            'quantity' => 10,
            'weight_kg' => 5.0,
        ]);

        $response->assertRedirect(route('shipments.show', $shipment));
        $this->assertDatabaseHas('shipment_items', [
            'shipment_id' => $shipment->id,
            'item_name' => 'Buku',
        ]);
    }

    public function test_admin_dapat_mengedit_item(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();
        $shipment = $this->createShipment($customer);
        $item = ShipmentItem::factory()->create([
            'shipment_id' => $shipment->id,
            'item_name' => 'Old Name',
        ]);

        $response = $this->actingAs($admin)->put(route('shipments.items.update', [$shipment, $item]), [
            'item_name' => 'New Name',
            'quantity' => 5,
            'weight_kg' => 2.5,
        ]);

        $response->assertRedirect(route('shipments.show', $shipment));
        $this->assertDatabaseHas('shipment_items', [
            'id' => $item->id,
            'item_name' => 'New Name',
            'quantity' => 5,
        ]);
    }

    public function test_operator_dapat_mengedit_item(): void
    {
        $operator = $this->operator();
        $customer = $this->customer();
        $shipment = $this->createShipment($customer);
        $item = ShipmentItem::factory()->create(['shipment_id' => $shipment->id]);

        $response = $this->actingAs($operator)->put(route('shipments.items.update', [$shipment, $item]), [
            'item_name' => 'Updated Item',
            'quantity' => 3,
            'weight_kg' => 1.0,
        ]);

        $response->assertRedirect(route('shipments.show', $shipment));
        $this->assertDatabaseHas('shipment_items', [
            'id' => $item->id,
            'item_name' => 'Updated Item',
        ]);
    }

    public function test_admin_dapat_menghapus_item(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();
        $shipment = $this->createShipment($customer);
        $item = ShipmentItem::factory()->create(['shipment_id' => $shipment->id]);

        $response = $this->actingAs($admin)->delete(route('shipments.items.destroy', [$shipment, $item]));

        $response->assertRedirect(route('shipments.show', $shipment));
        $this->assertDatabaseMissing('shipment_items', ['id' => $item->id]);
    }

    public function test_operator_dapat_menghapus_item(): void
    {
        $operator = $this->operator();
        $customer = $this->customer();
        $shipment = $this->createShipment($customer);
        $item = ShipmentItem::factory()->create(['shipment_id' => $shipment->id]);

        $response = $this->actingAs($operator)->delete(route('shipments.items.destroy', [$shipment, $item]));

        $response->assertRedirect(route('shipments.show', $shipment));
        $this->assertDatabaseMissing('shipment_items', ['id' => $item->id]);
    }

    /* ==================== Validation Tests ==================== */

    public function test_item_name_wajib_diisi(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();
        $shipment = $this->createShipment($customer);

        $response = $this->actingAs($admin)->post(route('shipments.items.store', $shipment), [
            'item_name' => '',
            'quantity' => 1,
            'weight_kg' => 1.0,
        ]);

        $response->assertSessionHasErrors('item_name');
    }

    public function test_quantity_minimal_1(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();
        $shipment = $this->createShipment($customer);

        $response = $this->actingAs($admin)->post(route('shipments.items.store', $shipment), [
            'item_name' => 'Test Item',
            'quantity' => 0,
            'weight_kg' => 1.0,
        ]);

        $response->assertSessionHasErrors('quantity');
    }

    public function test_weight_tidak_boleh_negatif(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();
        $shipment = $this->createShipment($customer);

        $response = $this->actingAs($admin)->post(route('shipments.items.store', $shipment), [
            'item_name' => 'Test Item',
            'quantity' => 1,
            'weight_kg' => -5.0,
        ]);

        $response->assertSessionHasErrors('weight_kg');
    }

    /* ==================== Authorization Tests ==================== */

    public function test_customer_dapat_melihat_item_shipment_miliknya(): void
    {
        $customer = $this->customer();
        $shipment = $this->createShipment($customer);
        ShipmentItem::factory()->count(3)->create(['shipment_id' => $shipment->id]);

        $response = $this->actingAs($customer)->get(route('shipments.show', $shipment));

        $response->assertOk();
        $response->assertViewHas('shipment');
    }

    public function test_customer_tidak_dapat_menambahkan_item(): void
    {
        $customer = $this->customer();
        $shipment = $this->createShipment($customer);

        $response = $this->actingAs($customer)->post(route('shipments.items.store', $shipment), [
            'item_name' => 'Test',
            'quantity' => 1,
            'weight_kg' => 1.0,
        ]);

        $response->assertForbidden();
    }

    public function test_customer_tidak_dapat_mengedit_item(): void
    {
        $customer = $this->customer();
        $shipment = $this->createShipment($customer);
        $item = ShipmentItem::factory()->create(['shipment_id' => $shipment->id]);

        $response = $this->actingAs($customer)->put(route('shipments.items.update', [$shipment, $item]), [
            'item_name' => 'Changed',
            'quantity' => 1,
            'weight_kg' => 1.0,
        ]);

        $response->assertForbidden();
    }

    public function test_customer_tidak_dapat_menghapus_item(): void
    {
        $customer = $this->customer();
        $shipment = $this->createShipment($customer);
        $item = ShipmentItem::factory()->create(['shipment_id' => $shipment->id]);

        $response = $this->actingAs($customer)->delete(route('shipments.items.destroy', [$shipment, $item]));

        $response->assertForbidden();
    }

    public function test_customer_tidak_dapat_melihat_item_shipment_customer_lain(): void
    {
        $customer1 = $this->customer();
        $customer2 = $this->customer();
        $shipment = $this->createShipment($customer2);
        ShipmentItem::factory()->create(['shipment_id' => $shipment->id]);

        $response = $this->actingAs($customer1)->get(route('shipments.show', $shipment));

        $response->assertForbidden();
    }

    /* ==================== Relationship Tests ==================== */

    public function test_shipment_memiliki_banyak_items(): void
    {
        $customer = $this->customer();
        $shipment = $this->createShipment($customer);
        $items = ShipmentItem::factory()->count(3)->create(['shipment_id' => $shipment->id]);

        $this->assertCount(3, $shipment->items);
        $this->assertTrue($shipment->items->contains($items->first()));
    }

    public function test_shipment_item_belongs_to_shipment(): void
    {
        $customer = $this->customer();
        $shipment = $this->createShipment($customer);
        $item = ShipmentItem::factory()->create(['shipment_id' => $shipment->id]);

        $this->assertInstanceOf(Shipment::class, $item->shipment);
        $this->assertEquals($shipment->id, $item->shipment->id);
    }

    public function test_total_quantity_benar(): void
    {
        $customer = $this->customer();
        $shipment = $this->createShipment($customer);
        ShipmentItem::factory()->create(['shipment_id' => $shipment->id, 'quantity' => 5]);
        ShipmentItem::factory()->create(['shipment_id' => $shipment->id, 'quantity' => 3]);
        ShipmentItem::factory()->create(['shipment_id' => $shipment->id, 'quantity' => 2]);

        $shipment->load('items');

        $this->assertEquals(10, $shipment->totalQuantity());
    }

    public function test_total_weight_benar(): void
    {
        $customer = $this->customer();
        $shipment = $this->createShipment($customer);
        ShipmentItem::factory()->create(['shipment_id' => $shipment->id, 'quantity' => 2, 'weight_kg' => 1.5]);
        ShipmentItem::factory()->create(['shipment_id' => $shipment->id, 'quantity' => 3, 'weight_kg' => 2.0]);

        $shipment->load('items');

        // 2 * 1.5 + 3 * 2.0 = 3.0 + 6.0 = 9.0
        $this->assertEquals(9.0, $shipment->totalWeight());
    }

    public function test_carrier_dan_shipment_items_dapat_digunakan_bersamaan(): void
    {
        $customer = $this->customer();
        $carrier = Carrier::factory()->create(['name' => 'Test Carrier']);
        $origin = Location::factory()->create();
        $destination = Location::factory()->create();

        $shipment = Shipment::factory()->create([
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $destination->id,
            'current_location_id' => $origin->id,
        ]);

        ShipmentItem::factory()->count(2)->create(['shipment_id' => $shipment->id]);

        $shipment->load('items', 'carrier');

        $this->assertCount(2, $shipment->items);
        $this->assertEquals('Test Carrier', $shipment->carrier->name);
    }

    /* ==================== API Tests ==================== */

    public function test_api_admin_dapat_menambahkan_item(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();
        $shipment = $this->createShipment($customer);

        $response = $this->actingAs($admin, 'sanctum')->postJson("/api/shipments/{$shipment->id}/items", [
            'item_name' => 'API Item',
            'quantity' => 5,
            'weight_kg' => 3.0,
            'unit' => 'karton',
        ]);

        $response->assertCreated();
        $response->assertJsonStructure(['message', 'data']);
        $this->assertDatabaseHas('shipment_items', [
            'shipment_id' => $shipment->id,
            'item_name' => 'API Item',
        ]);
    }

    public function test_api_admin_dapat_melihat_items(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();
        $shipment = $this->createShipment($customer);
        ShipmentItem::factory()->count(3)->create(['shipment_id' => $shipment->id]);

        $response = $this->actingAs($admin, 'sanctum')->getJson("/api/shipments/{$shipment->id}/items");

        $response->assertOk();
        $response->assertJsonStructure(['data', 'meta']);
        $response->assertJsonCount(3, 'data');
    }

    public function test_api_customer_dapat_melihat_items_shipment_miliknya(): void
    {
        $customer = $this->customer();
        $shipment = $this->createShipment($customer);
        ShipmentItem::factory()->count(2)->create(['shipment_id' => $shipment->id]);

        $response = $this->actingAs($customer, 'sanctum')->getJson("/api/shipments/{$shipment->id}/items");

        $response->assertOk();
        $response->assertJsonCount(2, 'data');
    }

    public function test_api_customer_tidak_dapat_melihat_items_shipment_lain(): void
    {
        $customer1 = $this->customer();
        $customer2 = $this->customer();
        $shipment = $this->createShipment($customer2);
        ShipmentItem::factory()->create(['shipment_id' => $shipment->id]);

        $response = $this->actingAs($customer1, 'sanctum')->getJson("/api/shipments/{$shipment->id}/items");

        $response->assertForbidden();
    }

    public function test_api_admin_dapat_mengupdate_item(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();
        $shipment = $this->createShipment($customer);
        $item = ShipmentItem::factory()->create(['shipment_id' => $shipment->id]);

        $response = $this->actingAs($admin, 'sanctum')->putJson("/api/shipments/{$shipment->id}/items/{$item->id}", [
            'item_name' => 'Updated via API',
            'quantity' => 10,
            'weight_kg' => 5.5,
        ]);

        $response->assertOk();
        $this->assertDatabaseHas('shipment_items', [
            'id' => $item->id,
            'item_name' => 'Updated via API',
        ]);
    }

    public function test_api_admin_dapat_menghapus_item(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();
        $shipment = $this->createShipment($customer);
        $item = ShipmentItem::factory()->create(['shipment_id' => $shipment->id]);

        $response = $this->actingAs($admin, 'sanctum')->deleteJson("/api/shipments/{$shipment->id}/items/{$item->id}");

        $response->assertOk();
        $this->assertDatabaseMissing('shipment_items', ['id' => $item->id]);
    }

    public function test_api_customer_tidak_dapat_menambahkan_item(): void
    {
        $customer = $this->customer();
        $shipment = $this->createShipment($customer);

        $response = $this->actingAs($customer, 'sanctum')->postJson("/api/shipments/{$shipment->id}/items", [
            'item_name' => 'Test',
            'quantity' => 1,
            'weight_kg' => 1.0,
        ]);

        $response->assertForbidden();
    }

    /* ==================== Regression Tests ==================== */

    public function test_shipment_tanpa_items_tetap_berjalan(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();
        $shipment = $this->createShipment($customer);

        // Shipment tanpa items harus bisa diakses
        $response = $this->actingAs($admin)->get(route('shipments.show', $shipment));
        $response->assertOk();

        // Legacy fields harus tetap berfungsi
        $this->assertEquals($shipment->quantity, $shipment->totalQuantity());
        $this->assertEquals($shipment->weight_kg, $shipment->totalWeight());
    }

    public function test_item_dihapus_saat_shipment_dihapus(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();
        $shipment = $this->createShipment($customer);
        $item = ShipmentItem::factory()->create(['shipment_id' => $shipment->id]);

        $shipment->delete();

        $this->assertDatabaseMissing('shipment_items', ['id' => $item->id]);
    }

    public function test_item_tidak_dapat_diassign_ke_shipment_lain(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();
        $shipment1 = $this->createShipment($customer);
        $shipment2 = $this->createShipment($customer);
        $item = ShipmentItem::factory()->create(['shipment_id' => $shipment1->id]);

        // Mencoba update item di shipment2 dengan item dari shipment1 harus 404
        $response = $this->actingAs($admin)->put(route('shipments.items.update', [$shipment2, $item]), [
            'item_name' => 'Test',
            'quantity' => 1,
            'weight_kg' => 1.0,
        ]);

        $response->assertNotFound();
    }
}
