<?php

namespace Database\Seeders;

use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        /* ---------------------------------------------------------------
         | 1. USERS — 3 role
         |--------------------------------------------------------------- */
        $users = [
            ['name' => 'Rizky Pratama', 'email' => 'admin@cargotrace.test', 'role' => User::ROLE_ADMIN, 'phone' => '0811-2000-001', 'company' => 'CargoTrace HQ'],
            ['name' => 'Sari Wulandari', 'email' => 'operator@cargotrace.test', 'role' => User::ROLE_OPERATOR, 'phone' => '0811-2000-002', 'company' => 'CargoTrace HQ'],
            ['name' => 'Budi Santoso', 'email' => 'customer@cargotrace.test', 'role' => User::ROLE_CUSTOMER, 'phone' => '0811-2000-003', 'company' => 'PT Sinar Jaya'],
            ['name' => 'Dewi Lestari', 'email' => 'dewi@tokonusantara.test', 'role' => User::ROLE_CUSTOMER, 'phone' => '0811-2000-004', 'company' => 'Toko Nusantara'],
            ['name' => 'Agus Setiawan', 'email' => 'agus@mitrakarya.test', 'role' => User::ROLE_CUSTOMER, 'phone' => '0811-2000-005', 'company' => 'CV Mitra Karya'],
        ];

        foreach ($users as $u) {
            User::updateOrCreate(['email' => $u['email']], $u + ['password' => 'password', 'is_active' => true]);
        }

        $customers = User::where('role', User::ROLE_CUSTOMER)->get();
        $operator = User::where('role', User::ROLE_OPERATOR)->first();

        /* ---------------------------------------------------------------
         | 2. LOCATIONS — kota besar Indonesia + pelabuhan/bandara
         |--------------------------------------------------------------- */
        $locations = [
            ['code' => 'CGK', 'city' => 'Jakarta', 'province' => 'DKI Jakarta', 'type' => 'warehouse', 'latitude' => -6.2088, 'longitude' => 106.8456],
            ['code' => 'SUB', 'city' => 'Surabaya', 'province' => 'Jawa Timur', 'type' => 'port', 'latitude' => -7.2575, 'longitude' => 112.7521],
            ['code' => 'BDG', 'city' => 'Bandung', 'province' => 'Jawa Barat', 'type' => 'warehouse', 'latitude' => -6.9175, 'longitude' => 107.6191],
            ['code' => 'SMG', 'city' => 'Semarang', 'province' => 'Jawa Tengah', 'type' => 'port', 'latitude' => -6.9667, 'longitude' => 110.4167],
            ['code' => 'DPS', 'city' => 'Denpasar', 'province' => 'Bali', 'type' => 'airport', 'latitude' => -8.6500, 'longitude' => 115.2167],
            ['code' => 'MDN', 'city' => 'Medan', 'province' => 'Sumatera Utara', 'type' => 'airport', 'latitude' => 3.5952, 'longitude' => 98.6722],
            ['code' => 'UPG', 'city' => 'Makassar', 'province' => 'Sulawesi Selatan', 'type' => 'port', 'latitude' => -5.1477, 'longitude' => 119.4327],
            ['code' => 'BPN', 'city' => 'Balikpapan', 'province' => 'Kalimantan Timur', 'type' => 'port', 'latitude' => -1.2379, 'longitude' => 116.8529],
            ['code' => 'PLM', 'city' => 'Palembang', 'province' => 'Sumatera Selatan', 'type' => 'warehouse', 'latitude' => -2.9761, 'longitude' => 104.7754],
            ['code' => 'JOG', 'city' => 'Yogyakarta', 'province' => 'DI Yogyakarta', 'type' => 'airport', 'latitude' => -7.7956, 'longitude' => 110.3695],
            ['code' => 'PKU', 'city' => 'Pekanbaru', 'province' => 'Riau', 'type' => 'warehouse', 'latitude' => 0.5071, 'longitude' => 101.4478],
            ['code' => 'BJM', 'city' => 'Banjarmasin', 'province' => 'Kalimantan Selatan', 'type' => 'port', 'latitude' => -3.3186, 'longitude' => 114.5944],
        ];

        foreach ($locations as $loc) {
            Location::updateOrCreate(['code' => $loc['code']], $loc);
        }

        $loc = Location::all()->keyBy('code');

        /* ---------------------------------------------------------------
         | 3. SHIPMENTS — 28 pengiriman
         |--------------------------------------------------------------- */
        // [asal, tujuan, status, service, hari ETA (negatif = sudah lewat), barang]
        $plan = [
            ['CGK', 'SUB', 'delivered', 'regular', -3, 'Elektronik konsumen'],
            ['CGK', 'DPS', 'delivered', 'express', -2, 'Perhiasan & aksesoris'],
            ['BDG', 'MDN', 'delivered', 'regular', -6, 'Tekstil dan pakaian'],
            ['SUB', 'UPG', 'delivered', 'cargo', -4, 'Suku cadang mesin'],
            ['CGK', 'JOG', 'delivered', 'express', -1, 'Dokumen kontrak'],
            ['SMG', 'PLM', 'in_transit', 'regular', 2, 'Alat kesehatan'],
            ['CGK', 'BPN', 'in_transit', 'cargo', 3, 'Material bangunan'],
            ['MDN', 'PKU', 'in_transit', 'regular', 1, ' Kelapa sawit olahan'],
            ['SUB', 'BJM', 'in_transit', 'cargo', 4, 'Kendaraan roda dua'],
            ['CGK', 'SUB', 'out_for_delivery', 'express', 0, 'Laptop kantor'],
            ['DPS', 'JOG', 'out_for_delivery', 'regular', 0, 'Kerajinan tangan'],
            ['CGK', 'BDG', 'picked_up', 'regular', 2, 'Makanan kemasan'],
            ['PLM', 'CGK', 'picked_up', 'express', 1, 'Hasil perkebunan'],
            ['BPN', 'UPG', 'pending', 'cargo', 5, 'Batu bara sampel'],
            ['JOG', 'SMG', 'pending', 'regular', 3, 'Buku cetak'],
            ['CGK', 'MDN', 'delayed', 'cargo', -1, 'Mesin industri'],
            ['SUB', 'DPS', 'delayed', 'regular', -2, 'Peralatan diving'],
            ['MDN', 'BPN', 'delayed', 'cargo', -1, 'Produk karet'],
            ['CGK', 'UPG', 'delayed', 'express', -1, 'Obat-obatan'],
            ['PLM', 'JOG', 'delayed', 'regular', -3, 'Tekstil tenun'],
            ['BDG', 'SUB', 'in_transit', 'regular', 2, 'Sepatu olahraga'],
            ['CGK', 'SMG', 'in_transit', 'cargo', 1, 'Furnitur kantor'],
            ['DPS', 'MDN', 'in_transit', 'express', 2, 'Produk kecantikan'],
            ['SUB', 'CGK', 'delivered', 'regular', 0, 'Hasil laut beku'],
            ['PKU', 'PLM', 'delivered', 'cargo', 0, 'Karet lembaran'],
            ['CGK', 'BJM', 'cancelled', 'cargo', 0, 'Perabot rumah tangga'],
            ['BDG', 'JOG', 'delivered', 'regular', 0, 'Makanan ringan'],
            ['UPG', 'SUB', 'in_transit', 'cargo', 3, 'Cokelat olahan'],
        ];

        // 5 shipment yang benar-benar terlambat => indeks 15..19 (status delayed)
        $itemLabels = [
            'Elektronik konsumen', 'Perhiasan & aksesoris', 'Tekstil dan pakaian', 'Suku cadang mesin',
            'Dokumen kontrak', 'Alat kesehatan', 'Material bangunan', 'Kelapa sawit olahan',
            'Kendaraan roda dua', 'Laptop kantor', 'Kerajinan tangan', 'Makanan kemasan',
            'Hasil perkebunan', 'Sampel batu bara', 'Buku cetak', 'Mesin industri',
            'Peralatan diving', 'Produk karet', 'Obat-obatan', 'Tekstil tenun',
            'Sepatu olahraga', 'Furnitur kantor', 'Produk kecantikan', 'Hasil laut beku',
            'Karet lembaran', 'Perabot rumah tangga', 'Makanan ringan', 'Cokelat olahan',
        ];

        $receiverNames = [
            'Andi Wijaya', 'Rina Oktaviani', 'Joko Susilo', 'Maya Sari', 'Hendra Gunawan',
            'Lina Marlina', 'Fajar Nugroho', 'Putri Anggraini', 'Bayu Prasetyo', 'Nia Ramadhani',
            'Doni Saputra', 'Sri Hartati', 'Eko Purnomo', 'Wulan Sari', 'Yudi Hartono',
            'Tika Puspita', 'Rangga Aditya', 'Fitri Handayani', 'Arif Budiman', 'Sinta Dewi',
            'Galih Pratama', 'Ayu Lestari', 'Rudi Hartono', 'Mega Wati', 'Iwan Setiawan',
            'Nur Aini', 'Dimas Saputra', 'Indah Permata',
        ];

        Shipment::query()->delete(); // demo data, aman untuk reseed
        TrackingEvent::query()->delete();
        ShipmentException::query()->delete();

        $shipments = [];

        foreach ($plan as $i => [$originCode, $destCode, $status, $service, $etaDays, $item]) {
            $createdAt = now()->subDays(6)->addMinutes($i * 37);
            $pickedUp = in_array($status, ['pending'], true) ? null : $createdAt->copy()->addHours(4);

            // Shipment terkirim: ETA & waktu tiba di masa lalu dan tepat waktu,
            // agar jumlah "terlambat" tepat 5 (hanya shipment berstatus delayed).
            if ($status === 'delivered') {
                $eta = now()->subHours(10 + $i);
                $deliveredAt = $eta->copy()->subHours(3);
            } else {
                $eta = now()->addDays($etaDays)->setTime(17, 0);
                $deliveredAt = null;
            }

            $shipment = Shipment::create([
                'sender_name' => $customers[$i % $customers->count()]->company,
                'sender_phone' => '021-5550-'.str_pad((string) ($i + 10), 4, '0', STR_PAD_LEFT),
                'receiver_name' => $receiverNames[$i],
                'receiver_phone' => '0812-3456-'.str_pad((string) ($i + 100), 4, '0', STR_PAD_LEFT),
                'item_description' => $itemLabels[$i],
                'weight_kg' => round(1 + ($i * 3.7) % 40, 1),
                'quantity' => 1 + ($i % 12),
                'origin_location_id' => $loc[$originCode]->id,
                'destination_location_id' => $loc[$destCode]->id,
                'current_location_id' => $loc[$originCode]->id,
                'status' => $status,
                'service_type' => $service,
                'picked_up_at' => $pickedUp,
                'estimated_delivery_at' => $eta,
                'delivered_at' => $deliveredAt,
                'customer_id' => $customers[$i % $customers->count()]->id,
                'created_by' => $operator->id,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);

            $shipments[] = $shipment;
        }

        /* ---------------------------------------------------------------
         | 4. TRACKING EVENTS — total = 128 event
         |    Setiap shipment minimal 2 event; status menentukan jumlah.
         |--------------------------------------------------------------- */
        $statusEvents = [
            'pending' => ['pending'],
            'picked_up' => ['pending', 'picked_up'],
            'in_transit' => ['pending', 'picked_up', 'in_transit', 'in_transit'],
            'out_for_delivery' => ['pending', 'picked_up', 'in_transit', 'out_for_delivery'],
            'delayed' => ['pending', 'picked_up', 'in_transit', 'delayed'],
            'delivered' => ['pending', 'picked_up', 'in_transit', 'out_for_delivery', 'delivered'],
            'cancelled' => ['pending', 'picked_up', 'cancelled'],
        ];

        $descriptions = [
            'pending' => 'Resi dibuat. Menunggu penjemputan kurir.',
            'picked_up' => 'Paket telah dijemput kurir di gudang asal.',
            'in_transit' => 'Paket dalam perjalanan menuju kota tujuan.',
            'out_for_delivery' => 'Paket sedang dibawa kurir menuju alamat penerima.',
            'delayed' => 'Pengiriman tertunda akibat kendala operasional.',
            'delivered' => 'Paket diterima oleh penerima yang berhak.',
            'cancelled' => 'Pengiriman dibatalkan atas permintaan pengirim.',
        ];

        $totalEvents = 0;

        foreach ($shipments as $idx => $shipment) {
            $chain = $statusEvents[$shipment->status];
            $origin = $shipment->origin;
            $dest = $shipment->destination;
            $start = $shipment->created_at->copy();
            $span = ($shipment->delivered_at ?? now())->diffInMinutes($start, false);
            $step = max(intdiv(abs((int) $span), max(count($chain), 1) + 1), 30);

            foreach ($chain as $stepIdx => $eventStatus) {
                $occurred = $start->copy()->addMinutes($step * $stepIdx);

                if ($eventStatus === 'delivered' && $shipment->delivered_at) {
                    $occurred = $shipment->delivered_at->copy();
                }

                // rotasi lokasi: asal -> kota antara (jika ada) -> tujuan
                $locationId = match ($eventStatus) {
                    'pending' => $origin->id,
                    'delivered' => $dest->id,
                    'out_for_delivery' => $dest->id,
                    default => Location::inRandomOrder()->first()->id,
                };

                TrackingEvent::create([
                    'shipment_id' => $shipment->id,
                    'location_id' => $locationId,
                    'status' => $eventStatus,
                    'description' => $descriptions[$eventStatus],
                    'occurred_at' => $occurred,
                    'created_by' => $operator->id,
                    'created_at' => $occurred,
                    'updated_at' => $occurred,
                ]);

                $totalEvents++;
            }

            // Event transit tambahan hanya untuk pengiriman yang masih berjalan,
            // disisipkan di antara event terakhir-kedua dan terakhir (kronologis).
            // 4 shipment pertama dapat 2 event → total tepat 128.
            $extra = $shipment->isTerminal() ? 0 : ($idx < 4 ? 2 : 1);

            for ($e = 0; $e < $extra; $e++) {
                // Titik tengah antara event terakhir-kedua dan terakhir (sebelum tiba).
                $anchor = $shipment->delivered_at ?? now()->subMinutes($step);
                $occurred = $anchor->copy()->subMinutes($step * ($e + 1))->min(now());

                TrackingEvent::create([
                    'shipment_id' => $shipment->id,
                    'location_id' => Location::inRandomOrder()->first()->id,
                    'status' => 'in_transit',
                    'description' => 'Transit melalui hub '.$loc->random()->city.'.',
                    'occurred_at' => $occurred->max($start->copy()->addMinutes($step)),
                    'created_by' => $operator->id,
                    'created_at' => $occurred,
                    'updated_at' => $occurred,
                ]);

                $totalEvents++;
            }

            // sinkronkan lokasi terkini dari event terakhir
            $last = TrackingEvent::where('shipment_id', $shipment->id)->orderByDesc('occurred_at')->first();
            if ($last) {
                $shipment->forceFill(['current_location_id' => $last->location_id])->save();
            }
        }

        /* ---------------------------------------------------------------
         | 5. EXCEPTIONS — 7 kasus (cuaca, bea cukai, rusak, alamat, kendaraan)
         |--------------------------------------------------------------- */
        $exceptionPlan = [
            [15, 'customs', 'Tertahan pemeriksaan bea cukai', 'Dokumen PIB belum lengkap sehingga barang ditahan di kantor bea cukai.', 'high', 'in_progress'],
            [16, 'weather', 'Cuaca buruk di jalur pelayaran', 'Gelombang tinggi menunda keberangkatan kapal dari Surabaya.', 'medium', 'open'],
            [17, 'vehicle_breakdown', 'Truk pengangkut rusak', 'Kendaraan mengalami masalah pada sistem rem di jalur lintas Sumatera.', 'high', 'in_progress'],
            [18, 'damaged', 'Kemasan rusak saat transit', 'Sebagian kemasan penyok akibat penumpukan di hub.', 'medium', 'resolved'],
            [19, 'address', 'Alamat penerima tidak ditemukan', 'Kurir tidak menemukan alamat dan menghubungi penerima.', 'low', 'resolved'],
            [0, 'weather', 'Hujan lebat menghambat bongkar muat', 'Bongkar muat tertunda 3 jam namun pengiriman tetap tiba tepat waktu.', 'low', 'resolved'],
            [6, 'customs', 'Pemeriksaan dokumen material', 'Pemeriksaan tambahan untuk material bangunan.', 'medium', 'open'],
        ];

        foreach ($exceptionPlan as [$shipIdx, $type, $title, $desc, $sev, $status]) {
            $shipment = $shipments[$shipIdx];
            $reported = now()->subDays(2)->addHours($shipIdx * 3);

            ShipmentException::create([
                'shipment_id' => $shipment->id,
                'type' => $type,
                'title' => $title,
                'description' => $desc,
                'severity' => $sev,
                'status' => $status,
                'reported_at' => $reported,
                'resolved_at' => $status === 'resolved' ? $reported->copy()->addHours(9) : null,
                'resolution_notes' => $status === 'resolved' ? 'Sudah ditangani oleh tim operasional dan pengiriman dilanjutkan.' : null,
                'reported_by' => $operator->id,
                'resolved_by' => $status === 'resolved' ? $operator->id : null,
            ]);
        }

        $this->command?->info(sprintf(
            'Seeder selesai: %d user, %d lokasi, %d shipment, %d event tracking, %d exception.',
            User::count(), Location::count(), Shipment::count(), TrackingEvent::count(), ShipmentException::count(),
        ));
    }
}
