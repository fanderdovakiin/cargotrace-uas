<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::create([
            'name' => ucfirst($role),
            'email' => $role.'@api.test',
            'password' => 'password',
            'role' => $role,
            'is_active' => true,
        ]);
    }

    private function locations(): array
    {
        return [
            Location::create(['code' => 'CGK', 'city' => 'Jakarta', 'type' => 'warehouse', 'latitude' => -6.2, 'longitude' => 106.8]),
            Location::create(['code' => 'DPS', 'city' => 'Denpasar', 'type' => 'airport', 'latitude' => -8.65, 'longitude' => 115.2]),
        ];
    }

    public function test_login_api_mengembalikan_token(): void
    {
        $user = $this->user('operator');

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password', 'device_name' => 'postman'])
            ->assertOk()
            ->assertJsonStructure(['token', 'token_type', 'user' => ['id', 'name', 'email', 'role']]);
    }

    public function test_login_api_gagal_dengan_sandi_salah(): void
    {
        $user = $this->user('operator');

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'salah'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('email');
    }

    public function test_endpoint_terlindungi_menolak_tanpa_token(): void
    {
        $this->getJson('/api/shipments')->assertUnauthorized();
    }

    public function test_me_mengembalikan_profil_pemilik_token(): void
    {
        $user = $this->user('admin');
        $token = $user->createToken('test')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('data.role', 'admin');
    }

    public function test_operator_dapat_membuat_shipment_lewat_api(): void
    {
        [$origin, $destination] = $this->locations();
        $token = $this->user('operator')->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/shipments', [
                'sender_name' => 'PT Kirim',
                'receiver_name' => 'Rina',
                'item_description' => 'Dokumen',
                'weight_kg' => 1.2,
                'origin_location_id' => $origin->id,
                'destination_location_id' => $destination->id,
                'estimated_delivery_at' => now()->addDays(2)->toDateTimeString(),
            ]);

        $response->assertCreated()->assertJsonPath('data.status', 'pending');
        $this->assertDatabaseHas('shipments', ['receiver_name' => 'Rina']);
    }

    public function test_customer_tidak_dapat_membuat_shipment_lewat_api(): void
    {
        [$origin, $destination] = $this->locations();
        $token = $this->user('customer')->createToken('test')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/shipments', [
                'sender_name' => 'X',
                'receiver_name' => 'Y',
                'item_description' => 'Z',
                'weight_kg' => 1,
                'origin_location_id' => $origin->id,
                'destination_location_id' => $destination->id,
                'estimated_delivery_at' => now()->addDay()->toDateTimeString(),
            ])
            ->assertForbidden();
    }

    public function test_pelacakan_publik_api_tanpa_token(): void
    {
        [$origin, $destination] = $this->locations();
        $shipment = Shipment::create([
            'sender_name' => 'A', 'receiver_name' => 'B', 'item_description' => 'C',
            'weight_kg' => 1, 'quantity' => 1,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $destination->id,
            'status' => 'in_transit', 'service_type' => 'regular',
            'estimated_delivery_at' => now()->addDay(),
        ]);

        $this->getJson('/api/track/'.$shipment->tracking_number)
            ->assertOk()
            ->assertJsonPath('data.tracking_number', $shipment->tracking_number);

        $this->getJson('/api/track/TIDAK-ADA')->assertNotFound();
    }

    public function test_menambah_tracking_lewat_api(): void
    {
        [$origin, $destination] = $this->locations();
        $operator = $this->user('operator');
        $shipment = Shipment::create([
            'sender_name' => 'A', 'receiver_name' => 'B', 'item_description' => 'C',
            'weight_kg' => 1, 'quantity' => 1,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $destination->id,
            'status' => 'in_transit', 'service_type' => 'regular',
            'estimated_delivery_at' => now()->addDay(),
        ]);
        $token = $operator->createToken('test')->plainTextToken;

        
// Tracking pertama: barang keluar untuk diantar
$this->withHeader('Authorization', 'Bearer '.$token)
    ->postJson('/api/shipments/'.$shipment->id.'/trackings', [
        'status' => 'out_for_delivery',
        'location_id' => $destination->id,
        'description' => 'Barang sedang diantar',
    ])
    ->assertCreated();

// Tracking kedua: barang berhasil diterima
$this->withHeader('Authorization', 'Bearer '.$token)
    ->postJson('/api/shipments/'.$shipment->id.'/trackings', [
        'status' => 'delivered',
        'location_id' => $destination->id,
        'description' => 'Diterima',
    ])
    ->assertCreated();


        $this->assertEquals('delivered', $shipment->fresh()->status);
    }

    public function test_dashboard_dan_exception_api(): void
    {
        $token = $this->user('admin')->createToken('test')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonStructure(['data' => ['total_shipments', 'in_transit', 'late', 'delivered', 'open_exceptions']]);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/exceptions')
            ->assertOk()
            ->assertJsonStructure(['data', 'meta']);
    }

    public function test_logout_mencabut_token(): void
    {
        $user = $this->user('admin');
        $token = $user->createToken('test')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)->postJson('/api/logout')->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}