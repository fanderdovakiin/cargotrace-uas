<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CarrierTest extends TestCase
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

    /* ==================== Authorization Tests ==================== */

    public function test_admin_dapat_melihat_daftar_carrier(): void
    {
        $admin = $this->admin();
        Carrier::factory()->count(3)->create();

        $response = $this->actingAs($admin)->get(route('carriers.index'));

        $response->assertOk();
        $response->assertViewIs('carriers.index');
        $response->assertViewHas('carriers');
    }

    public function test_operator_dapat_melihat_daftar_carrier(): void
    {
        $operator = $this->operator();
        Carrier::factory()->count(3)->create();

        $response = $this->actingAs($operator)->get(route('carriers.index'));

        $response->assertOk();
    }

    public function test_customer_tidak_dapat_mengakses_carrier(): void
    {
        $customer = $this->customer();

        $response = $this->actingAs($customer)->get(route('carriers.index'));

        $response->assertForbidden();
    }

    public function test_admin_dapat_membuat_carrier(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->post(route('carriers.store'), [
            'code' => 'TEST',
            'name' => 'Test Carrier',
            'contact_person' => 'Test Contact',
            'email' => 'test@carrier.com',
            'phone' => '021-1234-5678',
            'is_active' => 1,
        ]);

        $response->assertRedirect(route('carriers.index'));
        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('carriers', [
            'code' => 'TEST',
            'name' => 'Test Carrier',
            'is_active' => true,
        ]);
    }

    public function test_operator_tidak_dapat_membuat_carrier(): void
    {
        $operator = $this->operator();

        $response = $this->actingAs($operator)->post(route('carriers.store'), [
            'code' => 'TEST',
            'name' => 'Test Carrier',
            'is_active' => 1,
        ]);

        $response->assertForbidden();
    }

    public function test_admin_dapat_mengubah_carrier(): void
    {
        $admin = $this->admin();
        $carrier = Carrier::factory()->create(['name' => 'Old Name']);

        $response = $this->actingAs($admin)->put(route('carriers.update', $carrier), [
            'code' => $carrier->code,
            'name' => 'New Name',
            'is_active' => 1,
        ]);

        $response->assertRedirect(route('carriers.index'));
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('carriers', [
            'id' => $carrier->id,
            'name' => 'New Name',
        ]);
    }

    public function test_operator_tidak_dapat_mengubah_carrier(): void
    {
        $operator = $this->operator();
        $carrier = Carrier::factory()->create();

        $response = $this->actingAs($operator)->put(route('carriers.update', $carrier), [
            'code' => $carrier->code,
            'name' => 'Changed Name',
            'is_active' => 1,
        ]);

        $response->assertForbidden();
    }

    public function test_admin_dapat_menghapus_carrier_yang_tidak_digunakan(): void
    {
        $admin = $this->admin();
        $carrier = Carrier::factory()->create();

        $response = $this->actingAs($admin)->delete(route('carriers.destroy', $carrier));

        $response->assertRedirect(route('carriers.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('carriers', ['id' => $carrier->id]);
    }

    /* ==================== Validation Tests ==================== */

    public function test_carrier_code_harus_unik(): void
    {
        $admin = $this->admin();
        Carrier::factory()->create(['code' => 'DUP']);

        $response = $this->actingAs($admin)->post(route('carriers.store'), [
            'code' => 'DUP',
            'name' => 'Duplicate Carrier',
            'is_active' => 1,
        ]);

        $response->assertSessionHasErrors('code');
    }

    public function test_carrier_name_wajib_diisi(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->post(route('carriers.store'), [
            'code' => 'TEST',
            'name' => '',
            'is_active' => 1,
        ]);

        $response->assertSessionHasErrors('name');
    }

    /* ==================== Business Logic Tests ==================== */

    public function test_carrier_yang_digunakan_shipment_tidak_dapat_dihapus(): void
    {
        $admin = $this->admin();
        $carrier = Carrier::factory()->create();

        // Buat shipment yang menggunakan carrier ini
        Shipment::factory()->create(['carrier_id' => $carrier->id]);

        $response = $this->actingAs($admin)->delete(route('carriers.destroy', $carrier));

        $response->assertRedirect(route('carriers.index'));
        $response->assertSessionHas('error');

        // Carrier masih ada di database
        $this->assertDatabaseHas('carriers', ['id' => $carrier->id]);
    }

    public function test_carrier_dapat_dinonaktifkan(): void
    {
        $admin = $this->admin();
        $carrier = Carrier::factory()->create(['is_active' => true]);

        $response = $this->actingAs($admin)->put(route('carriers.update', $carrier), [
            'code' => $carrier->code,
            'name' => $carrier->name,
            'is_active' => 0,
        ]);

        $response->assertRedirect(route('carriers.index'));
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('carriers', [
            'id' => $carrier->id,
            'is_active' => false,
        ]);
    }

    /* ==================== API Tests ==================== */

    public function test_api_admin_dapat_membuat_carrier(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin, 'sanctum')->postJson('/api/carriers', [
            'code' => 'API',
            'name' => 'API Carrier',
            'is_active' => 1,
        ]);

        $response->assertCreated();
        $response->assertJsonStructure(['message', 'data']);

        $this->assertDatabaseHas('carriers', [
            'code' => 'API',
            'name' => 'API Carrier',
        ]);
    }

    public function test_api_operator_dapat_melihat_carriers(): void
    {
        $operator = $this->operator();
        Carrier::factory()->count(3)->create();

        $response = $this->actingAs($operator, 'sanctum')->getJson('/api/carriers');

        $response->assertOk();
        $response->assertJsonStructure(['data']);
    }

    public function test_api_customer_tidak_dapat_mengakses_carriers(): void
    {
        $customer = $this->customer();

        $response = $this->actingAs($customer, 'sanctum')->getJson('/api/carriers');

        $response->assertForbidden();
    }

    public function test_api_admin_dapat_menghapus_carrier(): void
    {
        $admin = $this->admin();
        $carrier = Carrier::factory()->create();

        $response = $this->actingAs($admin, 'sanctum')->deleteJson("/api/carriers/{$carrier->id}");

        $response->assertOk();
        $this->assertDatabaseMissing('carriers', ['id' => $carrier->id]);
    }

    public function test_api_tidak_dapat_menghapus_carrier_yang_digunakan(): void
    {
        $admin = $this->admin();
        $carrier = Carrier::factory()->create();
        Shipment::factory()->create(['carrier_id' => $carrier->id]);

        $response = $this->actingAs($admin, 'sanctum')->deleteJson("/api/carriers/{$carrier->id}");

        $response->assertUnprocessable();
        $this->assertDatabaseHas('carriers', ['id' => $carrier->id]);
    }

    /* ==================== Relation Tests ==================== */

    public function test_carrier_memiliki_relasi_dengan_shipment(): void
    {
        $carrier = Carrier::factory()->create();
        $shipment = Shipment::factory()->create(['carrier_id' => $carrier->id]);

        $this->assertTrue($carrier->shipments->contains($shipment));
        $this->assertEquals($carrier->id, $shipment->carrier->id);
    }
}
