# Pengujian CargoTrace

Pengujian memakai **PHPUnit 12** dalam bentuk *feature test*: setiap test menjalankan permintaan HTTP nyata terhadap aplikasi, dengan database **SQLite in-memory** (`RefreshDatabase`) sehingga data selalu bersih dan tidak menyentuh database pengembangan.

## Menjalankan

```bash
php artisan test                          # seluruh test
php artisan test --filter=CargoTraceTest  # alur web
php artisan test --filter=ApiTest         # alur API
php artisan test --testsuite=Feature
```

## Hasil terakhir

```
PASS  Tests\Feature\ApiTest
PASS  Tests\Feature\CargoTraceTest

Tests:    33 passed (119 assertions)
Duration: 20.79s
```

## Lingkungan

| Komponen | Versi |
|---|---|
| PHP | 8.3.14 |
| Laravel | 13.44 |
| PHPUnit | 12 |
| Basis data uji | SQLite `:memory:` |
| Session | `array` |
| Cache | `array` |

Konfigurasi ini tertulis di `phpunit.xml` sehingga test tidak bergantung pada `.env` lokal.

---

## Cakupan — `tests/Feature/CargoTraceTest.php`

### Autentikasi

| Test | Yang diverifikasi |
|---|---|
| `test_guest_diarahkan_ke_login` | akses `/dashboard` tanpa login → redirect `/login` |
| `test_login_berhasil_untuk_tiga_role` | admin, operator, customer dapat login dan terautentikasi |
| `test_login_gagal_dengan_sandi_salah` | sandi salah → galat validasi, tetap tamu |

### Otorisasi berbasis peran

| Test | Yang diverifikasi |
|---|---|
| `test_customer_tidak_bisa_membuka_halaman_manajemen` | customer → `403` pada `/shipments/create` dan `/users` |
| `test_operator_tidak_bisa_mengakses_manajemen_pengguna` | operator → `403` pada `/users` |
| `test_semua_halaman_utama_dapat_diakses_admin` | 7 halaman utama merender `200` |

### Manajemen pengiriman

| Test | Yang diverifikasi |
|---|---|
| `test_operator_dapat_membuat_shipment` | resi dibuat, redirect ke detail, event pertama otomatis |
| `test_validasi_asal_dan_tujuan_tidak_boleh_sama` | galat validasi, tidak ada baris tersimpan |
| `test_admin_dapat_menghapus_shipment` | baris hilang dari basis data |
| `test_operator_tidak_bisa_menghapus_shipment` | `403`, data tetap ada |

### Isolasi data customer

| Test | Yang diverifikasi |
|---|---|
| `test_customer_hanya_melihat_shipment_miliknya` | daftar hanya memuat resi miliknya |
| `test_customer_tidak_bisa_melihat_detail_shipment_orang_lain` | `403` saat membuka milik customer lain |

### Tracking

| Test | Yang diverifikasi |
|---|---|
| `test_menambah_event_tracking_mengubah_status_dan_lokasi` | status, lokasi terkini, `delivered_at` ikut diperbarui |
| `test_event_tracking_tidak_boleh_melewati_waktu_sekarang` | `occurred_at` masa depan → galat validasi |

### ETA dan keterlambatan

| Test | Yang diverifikasi |
|---|---|
| `test_eta_menandai_pengiriman_terlambat` | `overdue`, `isLate()` benar, scope `late()` menangkap |
| `test_eta_tepat_waktu_dan_terkirim_tepat_waktu_tidak_terhitung_terlambat` | `on_time` untuk dua kasus |
| `test_pengiriman_terkirim_melewati_eta_dihitung_terlambat` | `delivered_late` bila tiba melewati ETA |

### Exception

| Test | Yang diverifikasi |
|---|---|
| `test_exception_dapat_dicatat_dan_memperpanjang_eta` | ETA bergeser, status jadi `delayed` |
| `test_exception_dapat_diselesaikan` | `resolved`, `resolved_at` dan `resolved_by` terisi |
| `test_halaman_exception_dan_peta_merender_dengan_data` | halaman menampilkan exception dan resi |
| `test_halaman_detail_shipment_menampilkan_riwayat` | timeline memuat event |

### Akses publik

| Test | Yang diverifikasi |
|---|---|
| `test_pelacakan_publik_tanpa_login` | `/lacak/{resi}` → `200` |
| `test_resi_tidak_ditemukan_menampilkan_error` | galat validasi untuk resi asing |

---

## Cakupan — `tests/Feature/ApiTest.php`

| Test | Yang diverifikasi |
|---|---|
| `test_login_api_mengembalikan_token` | `token`, `token_type`, `user` |
| `test_login_api_gagal_dengan_sandi_salah` | `422` + galat pada `email` |
| `test_endpoint_terlindungi_menolak_tanpa_token` | `401` tanpa token |
| `test_me_mengembalikan_profil_pemilik_token` | `role` sesuai token |
| `test_operator_dapat_membuat_shipment_lewat_api` | `201`, status `pending` |
| `test_customer_tidak_dapat_membuat_shipment_lewat_api` | `403` |
| `test_pelacakan_publik_api_tanpa_token` | `200` untuk resi ada, `404` untuk resi asing |
| `test_menambah_tracking_lewat_api` | `201`, status pengiriman berubah |
| `test_dashboard_dan_exception_api` | struktur JSON statistik & exception |
| `test_logout_mencabut_token` | tabel `personal_access_tokens` kosong |

---

## Pengujian manual dengan Postman

1. Impor `docs/CargoTrace.postman_collection.json`.
2. Buka folder **Auth** → jalankan **Login (Operator)**. Token tersimpan ke variabel `token`.
3. Jalankan **Shipments → Buat shipment**; `shipment_id` dan `tracking_number` tersimpan otomatis.
4. Lanjutkan **Tambah tracking event**, **Exceptions → Catat exception**, **Selesaikan exception**.
5. Uji skenario negatif: **Login gagal**, **Tanpa token (401)**, **Resi tidak ditemukan (404)**.

## Panduan QA visual

Screenshot diambil dari server yang berjalan dengan data demo pada resolusi 1440 × 950 (desktop) dan 390 × 844 (ponsel). Daftar halaman yang diperiksa:

| # | Halaman | Peran |
|---|---|---|
| 1 | Beranda & pelacakan resi | publik |
| 2 | Login | publik |
| 3 | Dashboard | admin, operator, customer |
| 4 | Daftar pengiriman + tab & filter | admin, operator, customer |
| 5 | Detail pengiriman (peta + timeline + form) | admin, operator, customer |
| 6 | Peta pelacakan | admin, operator |
| 7 | Manajemen exception | admin, operator |
| 8 | Laporan periodik | admin, operator |
| 9 | Manajemen pengguna | admin |
| 10 | Form buat pengiriman | admin |
| 11 | Halaman lacak publik | publik |
| 12 | Tampilan ponsel | publik |

Hal yang dicek pada setiap halaman: data tampil sesuai peran, status berwarna konsisten, grafik terisi, peta memuat marker, tidak ada elemen terpotong, dan tombol berfungsi.

## Catatan

- Test memakai `RefreshDatabase`, jadi setiap test mendapat database kosong walau dijalankan berulang.
- Helper `makeUser`/`seedLocations` memakai `firstOrCreate` agar uji tidak bentrok saat satu test membuat beberapa entitas sekaligus.
- Untuk lingkungan dengan banyak test, pertimbangkan `php artisan test --parallel` setelah konfigurasi database terpisah.
