# REST API CargoTrace

Base URL: `http://127.0.0.1:8000/api`

Autentikasi memakai **Laravel Sanctum**. Ambil token lewat `POST /api/login`, lalu sertakan header pada setiap permintaan berproteksi:

```
Authorization: Bearer <token>
Accept: application/json
```

Semua respons berformat JSON. Galat validasi mengembalikan **422** dengan struktur `{"message": "...", "errors": {...}}`.

## Ringkasan endpoint

| Method | Endpoint | Akses | Fungsi |
|---|---|---|---|
| `POST` | `/login` | Publik | Menerbitkan token |
| `POST` | `/logout` | Token | Mencabut token aktif |
| `GET` | `/me` | Token | Profil pemilik token |
| `GET` | `/track/{trackingNumber}` | Publik | Pelacakan resi |
| `GET` | `/shipments` | Token | Daftar pengiriman |
| `POST` | `/shipments` | Admin/Operator | Membuat pengiriman |
| `GET` | `/shipments/{id}` | Token | Detail + riwayat |
| `PUT` | `/shipments/{id}` | Admin/Operator | Mengubah pengiriman |
| `DELETE` | `/shipments/{id}` | Admin | Menghapus pengiriman |
| `POST` | `/shipments/{id}/trackings` | Admin/Operator | Menambah event tracking |
| `GET` | `/exceptions` | Token | Daftar exception |
| `POST` | `/exceptions` | Admin/Operator | Mencatat exception |
| `PATCH` | `/exceptions/{id}` | Admin/Operator | Menindaklanjuti exception |
| `GET` | `/locations` | Token | Daftar lokasi/hub |
| `GET` | `/dashboard` | Token | Statistik ringkas |

Data customer otomatis difilter: token milik customer hanya dapat membaca pengiriman dengan `customer_id` miliknya, dan mendapat **403** saat mencoba membuka milik customer lain.

---

## Autentikasi

### POST /login

```json
{
  "email": "operator@cargotrace.test",
  "password": "password",
  "device_name": "postman"
}
```

Respons `200`:

```json
{
  "message": "Login berhasil.",
  "token": "12|Xk9pQ2fJ...",
  "token_type": "Bearer",
  "user": { "id": 2, "name": "Sari Wulandari", "email": "operator@cargotrace.test", "role": "operator" }
}
```

Respons `422` bila kredensial salah, `403` bila akun dinonaktifkan.

### POST /logout

Mencabut token yang sedang dipakai. Respons `200`: `{"message": "Token dicabut."}`

### GET /me

```json
{ "data": { "id": 2, "name": "Sari Wulandari", "email": "operator@cargotrace.test", "role": "operator", "company": "CargoTrace HQ" } }
```

---

## Pengiriman

### GET /shipments

Parameter kueri:

| Parameter | Nilai | Keterangan |
|---|---|---|
| `status` | `pending`, `in_transit`, ... atau `all` | filter status |
| `filter` | `late` | hanya pengiriman terlambat |
| `q` | teks | cari resi / nama penerima |
| `per_page` | 1–100 (default 15) | ukuran halaman |

Contoh:

```bash
curl "http://127.0.0.1:8000/api/shipments?filter=late&per_page=5" \
  -H "Authorization: Bearer $TOKEN" -H "Accept: application/json"
```

Respons `200` berisi array `data` dengan struktur pengiriman (lihat **Bentuk data**), plus `links` dan `meta` dari paginasi.

### POST /shipments

Hanya admin/operator. Wajib:

```json
{
  "sender_name": "PT Sinar Jaya",
  "receiver_name": "Rina Oktaviani",
  "item_description": "Elektronik konsumen",
  "weight_kg": 12.5,
  "origin_location_id": 1,
  "destination_location_id": 2,
  "estimated_delivery_at": "2026-12-05 17:00:00"
}
```

Opsional: `sender_phone`, `receiver_phone`, `quantity` (default 1), `service_type` (`regular`/`express`/`cargo`), `status` (default `pending`), `customer_id`.

Respons `201`:

```json
{
  "data": {
    "id": 29,
    "tracking_number": "CTR-261129-K7Q2M",
    "status": "pending",
    "status_label": "Menunggu Penjemputan",
    "late": false,
    "late_state": "on_time",
    "eta_human": "Sisa 5 hari",
    "...": "..."
  }
}
```

Nomor resi dibangkitkan otomatis; event tracking pertama (`pending`) ikut tercatat.

### GET /shipments/{id}

Mengembalikan `data` lengkap termasuk `tracking_events` dan `exceptions`.

### PUT /shipments/{id}

Body sama dengan `POST`. Hanya admin/operator.

### DELETE /shipments/{id}

Hanya admin. Respons `200`: `{"message": "Pengiriman dihapus."}`

### POST /shipments/{id}/trackings

```json
{
  "status": "in_transit",
  "location_id": 2,
  "description": "Paket tiba di hub Surabaya",
  "occurred_at": "2026-11-29 10:30:00"
}
```

`occurred_at` opsional (default sekarang). Status pengiriman dan posisi terkini ikut diperbarui; status `delivered` mengisi `delivered_at`.

Respons `201`:

```json
{
  "message": "Event tracking tercatat.",
  "data": { "id": 129, "shipment_id": 29, "status": "in_transit", "description": "Paket tiba di hub Surabaya", "occurred_at": "2026-11-29T10:30:00+07:00" }
}
```

---

## Pelacakan publik

### GET /track/{trackingNumber}

Tanpa token. Respons `200`:

```json
{
  "data": {
    "tracking_number": "CTR-261129-NHD24",
    "status": "delivered",
    "status_label": "Terkirim",
    "late": false,
    "eta": "2026-11-28T00:52:00+07:00",
    "eta_human": "Tiba 3 jam sebelum ETA",
    "origin": "Bandung",
    "destination": "Yogyakarta",
    "current_location": "Yogyakarta",
    "progress": 100,
    "events": [
      { "status": "delivered", "description": "Paket diterima oleh penerima yang berhak.", "location": "Yogyakarta", "occurred_at": "2026-11-27T21:52:00+07:00" }
    ]
  }
}
```

Resi tidak ditemukan → **404** `{"message": "Nomor resi tidak ditemukan."}`.

---

## Exception

### GET /exceptions

Parameter: `status` (`open`/`in_progress`/`resolved`), `per_page`. Respons berisi `data` dan `meta`.

```json
{
  "data": [
    {
      "id": 3, "shipment": "CTR-261129-OHLIS", "type": "vehicle_breakdown",
      "type_label": "Kendaraan Rusak", "title": "Truk pengangkut rusak",
      "severity": "high", "status": "in_progress",
      "reported_at": "2026-11-29T09:00:00+07:00", "resolved_at": null
    }
  ],
  "meta": { "current_page": 1, "last_page": 1, "total": 7 }
}
```

### POST /exceptions

```json
{
  "shipment_id": 3,
  "type": "weather",
  "title": "Cuaca buruk di jalur pelayaran",
  "description": "Gelombang tinggi menunda keberangkatan kapal.",
  "severity": "high"
}
```

Jenis: `weather`, `customs`, `damaged`, `address`, `vehicle_breakdown`, `other`. Tingkat: `low`, `medium`, `high`. Respons `201`.

### PATCH /exceptions/{id}

```json
{ "status": "resolved", "resolution_notes": "Cuaca membaik, kapal diberangkatkan ulang." }
```

Status `resolved` mengisi `resolved_at` dan `resolved_by`.

---

## Utilitas

### GET /locations

Daftar 12 hub dengan koordinat:

```json
{ "data": [ { "id": 1, "code": "CGK", "city": "Jakarta", "province": "DKI Jakarta", "type": "warehouse", "latitude": -6.2088, "longitude": 106.8456 } ] }
```

### GET /dashboard

```json
{ "data": { "total_shipments": 28, "in_transit": 12, "late": 5, "delivered": 8, "open_exceptions": 3 } }
```

Nilai disesuaikan per peran pemilik token.

---

## Bentuk data pengiriman

`ShipmentResource` mengembalikan:

```json
{
  "id": 1,
  "tracking_number": "CTR-261129-NHD24",
  "status": "in_transit",
  "status_label": "Dalam Perjalanan",
  "service_type": "regular",
  "late": false,
  "late_state": "on_time",
  "eta_human": "Sisa 2 hari",
  "sender": { "name": "CV Mitra Karya", "phone": "021-5550100" },
  "receiver": { "name": "Dimas Saputra", "phone": "0812-3456-7100" },
  "item": { "description": "Makanan ringan", "weight_kg": 17, "quantity": 3 },
  "origin": { "id": 3, "code": "BDG", "city": "Bandung", "latitude": -6.9175, "longitude": 107.6191 },
  "destination": { "id": 10, "code": "JOG", "city": "Yogyakarta", "latitude": -7.7956, "longitude": 110.3695 },
  "current_location": { "id": 3, "city": "Bandung", "latitude": -6.9175, "longitude": 107.6191 },
  "picked_up_at": "2026-11-24T08:54:00+07:00",
  "estimated_delivery_at": "2026-12-01T17:00:00+07:00",
  "delivered_at": null,
  "tracking_events": [ { "id": 1, "status": "pending", "description": "Resi dibuat.", "location": "Bandung", "occurred_at": "2026-11-24T04:54:00+07:00" } ],
  "exceptions": [],
  "created_at": "2026-11-23T04:54:00+07:00"
}
```

`origin`, `destination`, `current_location`, `tracking_events`, dan `exceptions` hanya muncul bila relasi di-eager-load (detail selalu memuatnya; daftar memuat sebagian).

## Kode status yang dipakai

| Kode | Arti |
|---|---|
| 200 | berhasil |
| 201 | berhasil dibuat |
| 401 | token tidak ada / tidak valid |
| 403 | peran tidak berwenang atau bukan pemilik data |
| 404 | data tidak ditemukan |
| 422 | validasi gagal |

## Postman

Impor `docs/CargoTrace.postman_collection.json`. Variabel koleksi: `base_url`, `token`, `shipment_id`, `tracking_number`, `location_id`, `exception_id`. Request **Login** menyimpan token otomatis.
