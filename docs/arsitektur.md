# Arsitektur CargoTrace

Dokumen ini menjelaskan cara aplikasi disusun: lapisan, relasi data, alur request, dan keputusan desain penting.

## 1. Gambaran lapisan

```
  Browser / Postman
        │  HTTP (HTML / JSON)
        ▼
  routes/web.php          routes/api.php
        │                       │
  Middleware auth/role    Middleware auth:sanctum
        ▼                       ▼
  Controller (web)        Controller (api)
        └──────────┬────────────┘
                   ▼
        Model Eloquent + casts + scope
                   ▼
         MySQL  (demo: SQLite)
                   │
                   ▼
  Blade + Tailwind  ·  Leaflet.js + OpenStreetMap
```

Tiga prinsip yang dijaga:

1. **Logika bisnis di model, bukan di view.** Status keterlambatan, pembangkitan resi, dan format rute diletakkan di `App\Models\Shipment` sehingga web dan API memakai aturan yang sama.
2. **Otorisasi di server.** Middleware `role` dan pemeriksaan kepemilikan data di controller menolak akses terlarang, bukan sekadar menyembunyikan menu.
3. **Data selalu punya jejak.** Setiap perubahan status pengiriman menulis `tracking_events` baru; tidak ada perubahan tanpa riwayat.

## 2. Peta direktori

```
app/
├── Http/
│   ├── Controllers/
│   │   ├── Auth/LoginController.php          # login, logout, sesi
│   │   ├── DashboardController.php           # statistik per peran
│   │   ├── ShipmentController.php            # CRUD pengiriman
│   │   ├── TrackingController.php            # tambah event tracking
│   │   ├── ExceptionController.php           # kendala pengiriman
│   │   ├── MapController.php                 # data peta
│   │   ├── ReportController.php              # laporan periodik
│   │   ├── UserController.php                # manajemen akun (admin)
│   │   ├── PublicTrackingController.php      # pelacakan tanpa login
│   │   └── Api/
│   │       ├── AuthController.php            # login/logout/me (token)
│   │       ├── ShipmentApiController.php     # CRUD + tracking via API
│   │       └── TrackingApiController.php     # track publik, locations, dashboard, exceptions
│   ├── Middleware/EnsureUserHasRole.php
│   └── Resources/ShipmentResource.php        # serialisasi JSON pengiriman
└── Models/
    ├── User.php                              # 3 peran + helper isAdmin()/canManage()
    ├── Location.php                          # hub kota + koordinat
    ├── Shipment.php                          # inti: ETA, scope late(), routePoints()
    ├── TrackingEvent.php                     # riwayat perjalanan
    └── ShipmentException.php                 # kendala (tabel: exceptions)

database/
├── migrations/
│   ├── 2026_11_29_120000_add_role_to_users_table.php
│   └── 2026_11_29_120001_create_cargo_tables.php
└── seeders/DatabaseSeeder.php

resources/
├── css/app.css                               # tema Tailwind v4 + komponen
├── js/app.js                                 # sidebar mobile, konfirmasi hapus
└── views/
    ├── layouts/app.blade.php                 # kerangka dasbor
    ├── layouts/partials/sidebar.blade.php
    ├── partials/status-chip.blade.php        # badge status konsisten
    ├── auth/login.blade.php
    ├── dashboard.blade.php
    ├── shipments/{index,create,edit,show,_form}.blade.php
    ├── map/index.blade.php
    ├── exceptions/index.blade.php
    ├── reports/index.blade.php
    ├── users/index.blade.php
    └── public/{home,track}.blade.php

routes/web.php                                # 39 route
routes/api.php                                # REST API v1
tests/Feature/{CargoTraceTest,ApiTest}.php
```

## 3. Model data

### Tabel

| Tabel | Kolom kunci | Catatan |
|---|---|---|
| `users` | `name, email, password, role, phone, company, is_active` | `role`: `admin` / `operator` / `customer` |
| `locations` | `code, city, province, type, latitude, longitude` | 12 hub kota Indonesia |
| `shipments` | `tracking_number, status, origin_location_id, destination_location_id, current_location_id, estimated_delivery_at, delivered_at, customer_id` | satu baris = satu resi |
| `tracking_events` | `shipment_id, location_id, status, description, occurred_at, created_by` | urut kronologis |
| `exceptions` | `shipment_id, type, severity, status, reported_at, resolved_at, resolution_notes` | kendala |

### Relasi

```
users (role=customer) 1 ──────< N shipments
                                  │  1        N
                                  ├────────────< tracking_events >──── locations
                                  │  1        N
                                  ├────────────< exceptions
                                  │
                                  ├── origin_location_id ───────> locations
                                  ├── destination_location_id ──> locations
                                  └── current_location_id ──────> locations (nullable)
```

Kunci asing memakai `constrained()`, jadi integritas referensial dijaga di level basis data. Indeks dipasang pada `status`, `estimated_delivery_at`, dan `occurred_at` karena ketiganya sering dipakai untuk filter dan pengurutan.

### Status pengiriman

| Nilai | Label |
|---|---|
| `pending` | Menunggu Penjemputan |
| `picked_up` | Dijemput |
| `in_transit` | Dalam Perjalanan |
| `out_for_delivery` | Menuju Penerima |
| `delayed` | Terlambat |
| `delivered` | Terkirim |
| `cancelled` | Dibatalkan |

## 4. Logika ETA dan keterlambatan

`Shipment::lateState()` mengembalikan salah satu keadaan berikut:

| Keadaan | Kondisi | Label UI |
|---|---|---|
| `on_time` | masih berjalan & ETA belum lewat, atau tiba sebelum ETA | Tepat Waktu |
| `overdue` | masih berjalan & ETA sudah lewat | Terlambat |
| `delayed` | status `delayed` ditetapkan operator | Ditandai Terlambat |
| `delivered_late` | sudah tiba, tetapi `delivered_at > estimated_delivery_at` | Tiba Terlambat |
| terminal | `cancelled` | tidak dihitung |

Query `Shipment::late()` mencakup `overdue`, `delayed`, dan `delivered_late` dalam satu scope SQL, dipakai di dashboard, daftar, laporan, dan API.

`etaHuman()` mengubah selisih waktu menjadi kalimat: “Sisa 2 hari”, “Terlambat 1 hari 19 jam”, “Tiba 3 jam sebelum ETA”.

## 5. Alur request

### Web

1. `GET /shipments` → middleware `auth` → `ShipmentController@index`.
2. Controller memfilter data sesuai peran (customer hanya miliknya), eager-load relasi, lalu memaginasi.
3. Blade merender tabel memakai partial `status-chip` agar warna status konsisten.

### API

1. `POST /api/login` → token Bearer dikembalikan.
2. `GET /api/shipments` dengan header `Authorization: Bearer <token>` → middleware `auth:sanctum` → controller → `ShipmentResource`.
3. Resource hanya menyertakan relasi yang di-eager-load (`whenLoaded`), menghindari query tak perlu.

## 6. Keputusan desain

**Nomor resi dibangkitkan pada event `creating` model.** Format `CTR-YYMMDD-XXXXX` dan dicek unik dengan loop; resi tidak pernah kosong atau duplikat meskipun dibuat lewat API.

**Exception dapat menggeser ETA.** Saat operator mencatat kendala dengan `extend_eta_hours > 0`, ETA digeser dan pengiriman yang masih berjalan otomatis menjadi `delayed` — kendala langsung tercermin di indikator keterlambatan.

**Tema Tailwind v4 lewat `@theme`.** Warna merek, status, dan komponen dasar menjadi satu sumber di `resources/css/app.css`; kelas `@apply` ke komponen kustom dihindari karena tidak didukung Tailwind v4.

**Dua jalur akses, satu sumber data.** Halaman publik `/lacak/{resi}` hanya menampilkan data yang aman untuk publik (tanpa nomor telepon lengkap), sementara area login menampilkan data penuh sesuai peran.

## 7. Keamanan

- Kata sandi di-hash dengan bcrypt (casts `hashed`).
- Proteksi CSRF pada seluruh form Blade.
- `@method` + `@csrf` pada form ubah/hapus.
- Middleware peran memeriksa `is_active` dan `role` sebelum controller dijalankan.
- Token Sanctum dapat dicabut seketika (`logout` menghapus token aktif).
- Validasi input memakai rule Laravel; asal dan tujuan tidak boleh sama.
- Pesan error tidak membocorkan detail internal (validasi JSON otomatis pada `api/*`).

## 8. Skalabilitas

- Paginasi pada semua daftar (12–15 baris per halaman).
- Eager loading mencegah N+1.
- Peta hanya memuat pengiriman aktif, membatasi jumlah marker.
- Statistik dashboard dihitung dengan agregasi SQL (`group by`, `count`), bukan memuat seluruh baris ke PHP.
- Untuk data besar: tambahkan indeks komposit `(status, estimated_delivery_at)` yang sudah tersedia, dan pertimbangkan cache hasil statistik bila perlu.
