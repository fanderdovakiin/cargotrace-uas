<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class CargoTraceTest extends TestCase
{
    use RefreshDatabase;

    private function seedLocations(): array
    {
        $origin = Location::firstOrCreate(['code' => 'CGK'], ['city' => 'Jakarta', 'province' => 'DKI Jakarta', 'type' => 'warehouse', 'latitude' => -6.2088, 'longitude' => 106.8456]);
        $destination = Location::firstOrCreate(['code' => 'SUB'], ['city' => 'Surabaya', 'province' => 'Jawa Timur', 'type' => 'port', 'latitude' => -7.2575, 'longitude' => 112.7521]);

        return [$origin, $destination];
    }

    private function makeUser(string $role, string $suffix = ''): User
    {
        return User::firstOrCreate(['email' => $role.$suffix.'@test.local'], [
            'name' => ucfirst($role).' Test'.$suffix,
            'password' => 'password',
            'role' => $role,
            'is_active' => true,
        ]);
    }

    private function makeShipment(array $overrides = []): Shipment
    {
        [$origin, $destination] = $this->seedLocations();

        return Shipment::create(array_merge([
            'sender_name' => 'PT Pengirim',
            'receiver_name' => 'Penerima Test',
            'item_description' => 'Barang uji',
            'weight_kg' => 2.5,
            'quantity' => 1,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $destination->id,
            'current_location_id' => $origin->id,
            'status' => 'in_transit',
            'service_type' => 'regular',
            'estimated_delivery_at' => now()->addDays(2),
            'created_by' => $this->makeUser('operator')->id,
        ], $overrides));
    }

    /* ----------------------------- Auth ----------------------------- */

    public function test_guest_diarahkan_ke_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_login_berhasil_untuk_tiga_role(): void
    {
        foreach (['admin', 'operator', 'customer'] as $role) {
            $user = $this->makeUser($role);

            $this->post('/login', ['email' => $user->email, 'password' => 'password'])
                ->assertRedirect('/dashboard');

            $this->assertAuthenticatedAs($user);
            $this->post('/logout');
        }
    }

    public function test_login_gagal_dengan_sandi_salah(): void
    {
        $user = $this->makeUser('admin');

        $this->post('/login', ['email' => $user->email, 'password' => 'salah'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_customer_tidak_bisa_membuka_halaman_manajemen(): void
    {
        $customer = $this->makeUser('customer');

        $this->actingAs($customer)->get('/shipments/create')->assertForbidden();
        $this->actingAs($customer)->get('/users')->assertForbidden();
    }

    public function test_operator_tidak_bisa_mengakses_manajemen_pengguna(): void
    {
        $this->actingAs($this->makeUser('operator'))->get('/users')->assertForbidden();
    }

    /* --------------------------- Shipment --------------------------- */

    public function test_semua_halaman_utama_dapat_diakses_admin(): void
    {
        $this->makeShipment();
        $admin = $this->makeUser('admin');

        foreach (['/dashboard', '/shipments', '/shipments/create', '/peta', '/exceptions', '/reports', '/users'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_operator_dapat_membuat_shipment(): void
    {
        [$origin, $destination] = $this->seedLocations();
        $operator = $this->makeUser('operator');

        $response = $this->actingAs($operator)->post('/shipments', [
            'sender_name' => 'PT Sinar Jaya',
            'receiver_name' => 'Andi Wijaya',
            'item_description' => 'Elektronik konsumen',
            'weight_kg' => 10,
            'quantity' => 3,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $destination->id,
            'status' => 'pending',
            'service_type' => 'express',
            'estimated_delivery_at' => now()->addDays(3)->format('Y-m-d H:i:s'),
        ]);

        $shipment = Shipment::firstWhere('receiver_name', 'Andi Wijaya');

        $this->assertNotNull($shipment);
        $this->assertStringStartsWith('CTR-', $shipment->tracking_number);
        $response->assertRedirect(route('shipments.show', $shipment));

        // Event tracking pertama otomatis dibuat
        $this->assertEquals(1, TrackingEvent::where('shipment_id', $shipment->id)->count());
    }

    public function test_validasi_asal_dan_tujuan_tidak_boleh_sama(): void
    {
        [$origin] = $this->seedLocations();

        $this->actingAs($this->makeUser('operator'))->post('/shipments', [
            'sender_name' => 'A',
            'receiver_name' => 'B',
            'item_description' => 'C',
            'weight_kg' => 1,
            'quantity' => 1,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $origin->id,
            'status' => 'pending',
            'service_type' => 'regular',
            'estimated_delivery_at' => now()->addDay()->format('Y-m-d H:i:s'),
        ])->assertSessionHasErrors('destination_location_id');

        $this->assertEquals(0, Shipment::count());
    }

    public function test_customer_hanya_melihat_shipment_miliknya(): void
    {
        $owner = $this->makeUser('customer', '-a');
        $other = $this->makeUser('customer', '-b');

        $mine = $this->makeShipment(['customer_id' => $owner->id]);
        $this->makeShipment(['customer_id' => $other->id]);

        $this->actingAs($owner)->get('/shipments')
            ->assertOk()
            ->assertSee($mine->tracking_number);

        $this->assertCount(1, Shipment::where('customer_id', $owner->id)->get());
        $this->actingAs($owner)->get('/shipments/'.$mine->id)->assertOk();
    }

    public function test_customer_tidak_bisa_melihat_detail_shipment_orang_lain(): void
    {
        $owner = $this->makeUser('customer', '-a');
        $other = $this->makeUser('customer', '-b');
        $shipment = $this->makeShipment(['customer_id' => $other->id]);

        $this->actingAs($owner)->get('/shipments/'.$shipment->id)->assertForbidden();
    }

    public function test_admin_dapat_menghapus_shipment(): void
    {
        $shipment = $this->makeShipment();

        $this->actingAs($this->makeUser('admin'))
            ->delete('/shipments/'.$shipment->id)
            ->assertRedirect('/shipments');

        $this->assertDatabaseMissing('shipments', ['id' => $shipment->id]);
    }

    public function test_operator_tidak_bisa_menghapus_shipment(): void
    {
        $shipment = $this->makeShipment();

        $this->actingAs($this->makeUser('operator'))
            ->delete('/shipments/'.$shipment->id)
            ->assertForbidden();
    }

    /* --------------------------- Tracking --------------------------- */

    public function test_menambah_event_tracking_mengubah_status_dan_lokasi(): void
    {
        $shipment = $this->makeShipment(['status' => 'in_transit']);
        $surabaya = $shipment->destination;

        // in_transit → out_for_delivery
        $this->actingAs($this->makeUser('operator'))->post('/shipments/'.$shipment->id.'/tracking', [
            'status' => 'out_for_delivery',
            'location_id' => $surabaya->id,
            'description' => 'Paket menuju penerima',
            'occurred_at' => now()->format('Y-m-d H:i:s'),
        ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        // Travel 2 menit ke depan
        $this->travel(2)->minutes();

        // out_for_delivery → delivered
        $this->actingAs($this->makeUser('operator'))->post('/shipments/'.$shipment->id.'/tracking', [
            'status' => 'delivered',
            'location_id' => $surabaya->id,
            'description' => 'Paket diterima penerima',
            'occurred_at' => now()->format('Y-m-d H:i:s'),
        ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $shipment->refresh();

        $this->assertEquals('delivered', $shipment->status);
        $this->assertEquals($surabaya->id, $shipment->current_location_id);
        $this->assertNotNull($shipment->delivered_at);
        $this->assertDatabaseHas('tracking_events', ['shipment_id' => $shipment->id, 'status' => 'delivered']);
    }

    public function test_event_tracking_tidak_boleh_melewati_waktu_sekarang(): void
    {
        $shipment = $this->makeShipment();

        $this->actingAs($this->makeUser('operator'))->post('/shipments/'.$shipment->id.'/tracking', [
            'status' => 'in_transit',
            'description' => 'Besok',
            'occurred_at' => now()->addDays(2)->format('Y-m-d H:i:s'),
        ])->assertSessionHasErrors('occurred_at');
    }

    /* ----------------------------- ETA ----------------------------- */

    public function test_eta_menandai_pengiriman_terlambat(): void
    {
        $shipment = $this->makeShipment([
            'status' => 'in_transit',
            'estimated_delivery_at' => now()->subHours(5),
        ]);

        $this->assertTrue($shipment->isLate());
        $this->assertEquals('overdue', $shipment->lateState());
        $this->assertStringContainsString('Terlambat', $shipment->etaHuman());
        $this->assertDatabaseCount('shipments', 1);
        $this->assertTrue(Shipment::late()->whereKey($shipment->id)->exists());
    }

    public function test_eta_tepat_waktu_dan_terkirim_tepat_waktu_tidak_terhitung_terlambat(): void
    {
        $onTime = $this->makeShipment(['status' => 'in_transit', 'estimated_delivery_at' => now()->addHours(5)]);
        $deliveredOnTime = $this->makeShipment([
            'status' => 'delivered',
            'estimated_delivery_at' => now()->subDay(),
            'delivered_at' => now()->subHours(30),
        ]);

        $this->assertFalse($onTime->isLate());
        $this->assertEquals('on_time', $onTime->lateState());
        $this->assertFalse($deliveredOnTime->isLate());
        $this->assertEquals('on_time', $deliveredOnTime->lateState());
    }

    public function test_pengiriman_terkirim_melewati_eta_dihitung_terlambat(): void
    {
        $late = $this->makeShipment([
            'status' => 'delivered',
            'estimated_delivery_at' => now()->subDays(2),
            'delivered_at' => now()->subDay(),
        ]);

        $this->assertEquals('delivered_late', $late->lateState());
        $this->assertTrue($late->isLate());
    }

    /* --------------------------- Exception --------------------------- */

    public function test_exception_dapat_dicatat_dan_memperpanjang_eta(): void
    {
        $shipment = $this->makeShipment(['status' => 'in_transit', 'estimated_delivery_at' => now()->addDay()]);
        $etaAwal = $shipment->estimated_delivery_at->copy();

        $this->actingAs($this->makeUser('operator'))->post('/shipments/'.$shipment->id.'/exceptions', [
            'type' => 'weather',
            'title' => 'Cuaca buruk',
            'description' => 'Gelombang tinggi',
            'severity' => 'high',
            'extend_eta_hours' => 24,
        ])->assertRedirect();

        $shipment->refresh();

        $this->assertDatabaseHas('exceptions', ['shipment_id' => $shipment->id, 'type' => 'weather', 'status' => 'open']);
        $this->assertTrue($shipment->estimated_delivery_at->gt($etaAwal));
        $this->assertEquals('delayed', $shipment->status);
    }

    public function test_exception_dapat_diselesaikan(): void
    {
        $shipment = $this->makeShipment(['status' => 'delayed']);
        $exception = ShipmentException::create([
            'shipment_id' => $shipment->id,
            'type' => 'customs',
            'title' => 'Tertahan bea cukai',
            'severity' => 'high',
            'status' => 'open',
            'reported_at' => now(),
        ]);

        $this->actingAs($this->makeUser('operator'))->patch('/exceptions/'.$exception->id, [
            'status' => 'resolved',
            'resolution_notes' => 'Dokumen dilengkapi, paket dilepas.',
        ])->assertRedirect();

        $exception->refresh();

        $this->assertEquals('resolved', $exception->status);
        $this->assertNotNull($exception->resolved_at);
        $this->assertNotNull($exception->resolved_by);
    }

    public function test_halaman_exception_dan_peta_merender_dengan_data(): void
    {
        $shipment = $this->makeShipment(['status' => 'in_transit']);
        ShipmentException::create([
            'shipment_id' => $shipment->id,
            'type' => 'damaged',
            'title' => 'Kemasan penyok',
            'severity' => 'medium',
            'status' => 'open',
            'reported_at' => now(),
        ]);

        $this->actingAs($this->makeUser('admin'))->get('/exceptions')->assertOk()->assertSee('Kemasan penyok');
        $this->actingAs($this->makeUser('admin'))->get('/peta')->assertOk()->assertSee($shipment->tracking_number);
    }

    public function test_halaman_detail_shipment_menampilkan_riwayat(): void
    {
        $shipment = $this->makeShipment();

        TrackingEvent::create([
            'shipment_id' => $shipment->id,
            'location_id' => $shipment->origin_location_id,
            'status' => 'pending',
            'description' => 'Resi dibuat',
            'occurred_at' => now()->subDay(),
        ]);

        $this->actingAs($this->makeUser('admin'))
            ->get('/shipments/'.$shipment->id)
            ->assertOk()
            ->assertSee($shipment->tracking_number)
            ->assertSee('Resi dibuat');
    }

    /* ---------------------------- Publik ---------------------------- */

    public function test_pelacakan_publik_tanpa_login(): void
    {
        $shipment = $this->makeShipment();

        $this->get('/lacak/'.$shipment->tracking_number)
            ->assertOk()
            ->assertSee($shipment->tracking_number);
    }

    public function test_resi_tidak_ditemukan_menampilkan_error(): void
    {
        $this->post('/lacak', ['tracking_number' => 'CTR-TIDAK-ADA'])
            ->assertSessionHasErrors('tracking_number');
    }
}