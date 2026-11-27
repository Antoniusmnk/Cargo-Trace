# Dokumentasi REST API CargoTrace & Panduan Postman

Dokumen ini merupakan panduan pengujian dan integrasi endpoint REST API pada platform **CargoTrace** (Global Shipment Visibility & Tracking Platform) sesuai standar spesifikasi `PROJECT_SPEC.md` (Milestones P8 - P13).

---

## 1. Berkas Postman yang Disediakan

Folder `docs/api/` memuat artefak pengujian API format standar Postman v2.1:
1. **Full Platform Collection:** [`CargoTrace_API.postman_collection.json`](./CargoTrace_API.postman_collection.json)  
   Memuat seluruh modul: Autentikasi Sanctum, Master Data Carriers & Locations, serta Shipment Management CRUD lengkap dengan manifes item.
2. **Auth Baseline Collection:** [`CargoTrace_Auth_API.postman_collection.json`](./CargoTrace_Auth_API.postman_collection.json)  
   Koleksi khusus endpoint autentikasi Milestone P8.
3. **Environment:** [`CargoTrace_Local.postman_environment.json`](./CargoTrace_Local.postman_environment.json)  
   Menyimpan variabel `base_url` (`http://127.0.0.1:8000`), `auth_token`, dan `shipment_id`.

---

## 2. Panduan Import ke Aplikasi Postman

1. Buka aplikasi **Postman** (Desktop atau Web).
2. Klik tombol **Import** pada pojok kiri atas *workspace*.
3. Pilih file atau *drag & drop* kedua berkas berikut:
   - `docs/api/CargoTrace_API.postman_collection.json`
   - `docs/api/CargoTrace_Local.postman_environment.json`
4. Pada bagian kanan atas Postman, ganti pilihan *Environment* aktif menjadi:  
   **"CargoTrace Local Environment"**.
5. Pastikan server lokal aplikasi berjalan:
   ```bash
   php artisan serve
   ```
6. Jalankan salah satu request Login (`Login Admin`, `Login Operator`, atau `Login Customer`). Token Sanctum akan otomatis tersimpan pada variabel environment `auth_token` untuk seluruh request berikutnya.

---

## 3. Daftar Akun Demo Pengujian API

Semua akun pengujian berikut terdaftar secara bawaan di database lokal melalui seeder (`php artisan db:seed`):

| Peran (*Role*) | Nama Pengguna | Alamat Email | Kata Sandi (*Password*) | Status Akun | Hak Akses Utama |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **Administrator** | System Administrator | `admin@cargotrace.com` | `password` | `active` | Master konfigurasi, user, carrier, lokasi, audit log |
| **Logistics Operator** | Logistics Operations Officer | `operator@cargotrace.com` | `password` | `active` | Kelola shipment, manifes item, tracking events |
| **Customer** | Global Importer Client | `customer@cargotrace.com` | `password` | `active` | Pelacakan mandiri kargo & kontainer miliknya |

*Catatan:* Akun baru yang mendaftar via `POST /api/register` akan otomatis memiliki role `customer` dan status `active`.

---

## 4. Matriks Hak Akses & Endpoint API

### 4.1 Modul Autentikasi (Milestone P8)

| Method | Endpoint | Proteksi (*Auth*) | Deskripsi |
| :--- | :--- | :--- | :--- |
| `POST` | `/api/register` | Publik | Pendaftaran akun customer mandiri dan penerbitan token Bearer |
| `POST` | `/api/login` | Publik | Autentikasi kredensial (admin, operator, customer) & penerbitan token |
| `GET` | `/api/user` | `Bearer Token` | Mengambil data profil dan role pengguna yang sedang login |
| `POST` | `/api/logout` | `Bearer Token` | Mencabut token akses aktif dari database (*revoke token*) |

### 4.2 Modul Master Data (Milestone P9.1)

| Method | Endpoint | Proteksi (*Auth*) | Izin Akses (*Policy*) | Deskripsi |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/api/carriers` | `Bearer Token` | Seluruh Role Terotentikasi | Daftar operator pelayaran aktif (Maersk, MSC, CMA CGM) |
| `POST` | `/api/carriers` | `Bearer Token` | `admin`, `operator` | Registrasi carrier pelayaran baru |
| `GET` | `/api/locations` | `Bearer Token` | Seluruh Role Terotentikasi | Daftar pelabuhan, bandara, & hub logistik |
| `POST` | `/api/locations` | `Bearer Token` | `admin`, `operator` | Registrasi titik lokasi & koordinat GPS baru |

### 4.3 Modul Shipments & Cargo Tracking (Milestone P9.4)

| Method | Endpoint | Proteksi (*Auth*) | Izin Akses (*Policy*) | Deskripsi |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/api/shipments` | `Bearer Token` | Seluruh Role (Tersaring) | Paginated list shipments. Customer hanya melihat kargo miliknya |
| `POST` | `/api/shipments` | `Bearer Token` | `admin`, `operator` | Membuat kargo baru beserta item manifes secara atomik |
| `GET` | `/api/shipments/{id}` | `Bearer Token` | Owner, `operator`, `admin` | Detail pengiriman, manifes item, carrier, dan lokasi |
| `PUT/PATCH` | `/api/shipments/{id}` | `Bearer Token` | `admin`, `operator` | Memperbarui kargo aktif (dilarang jika `DELIVERED`) |
| `DELETE` | `/api/shipments/{id}` | `Bearer Token` | `admin` (semua), `operator` (`CREATED`/`BOOKED` saja) | Menghapus pengiriman dan item manifes |

#### Parameter Filter Query pada `GET /api/shipments`:
- `status`: Filter berdasarkan status (`CREATED`, `BOOKED`, `IN_TRANSIT`, `CUSTOMS_HOLD`, `DELIVERED`, `CANCELLED`).
- `carrier_id`: Filter ID operator pelayaran.
- `search`: Pencarian resi kargo (*shipment_number*).
- `per_page`: Jumlah data per halaman (default: `10`).
- `page`: Nomor halaman aktif (default: `1`).

### 4.4 Modul Tracking Events & State Machine (Milestone P10)

| Method | Endpoint | Proteksi (*Auth*) | Izin Akses (*Policy*) | Deskripsi |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/api/shipments/{shipment}/tracking` | `Bearer Token` | Owner, `operator`, `admin` | Mengambil seluruh linimasa riwayat status dan checkpoint kargo |
| `POST` | `/api/shipments/{shipment}/tracking` | `Bearer Token` | `operator`, `admin` (Customer ditolak) | Mencatat checkpoint baru & memperbarui status shipment sesuai State Machine |

### 4.5 Aturan State Machine Siklus Hidup Kargo (Linear Lifecycle)

Platform CargoTrace menerapkan mesin status (*State Machine*) linier yang ketat untuk menjamin integritas data audit jejak pengiriman:

```
[ CREATED ] ──> [ BOOKED ] ──> [ PICKED_UP ] ──> [ IN_TRANSIT ] ──> [ DELIVERED ] (Terminal)
                                                         │   ▲
                                                         └───┘
                                                (Checkpoint Pembaruan Waypoint)
```

1. **Urutan Wajib Linier:**
   - `CREATED`: Manifes pengiriman kargo baru terdaftar di sistem.
   - `BOOKED`: Slot kapal atau ruang muat telah dikonfirmasi oleh pihak pelayaran/carrier.
   - `PICKED_UP`: Kontainer/kargo fisik telah dijemput dan disegel dari depo pengirim.
   - `IN_TRANSIT`: Kapal pengangkut telah bertolak dari pelabuhan asal dan sedang berlayar.
   - `DELIVERED`: Kargo tiba di pelabuhan tujuan, dibongkar, dan diserahterimakan kepada consignee.
2. **Pengecualian Checkpoint Berulang (`IN_TRANSIT` &rarr; `IN_TRANSIT`):**
   - Saat kargo berada dalam tahap `IN_TRANSIT`, operator diizinkan mencatat checkpoint koordinat maritim berulang kali (misal: titik lapor Selat Malaka, Terusan Suez, dll) tanpa mengubah status kargo.
3. **Status Terminal Permanen (`DELIVERED`):**
   - Status `DELIVERED` bersifat final. State machine menolak (*throws `InvalidStatusTransitionException`* &rarr; `HTTP 422`) setiap upaya memutar balik status (`DELIVERED` &rarr; `CREATED`), memperbarui waypoint, atau transisi apa pun.
4. **Skenario Pengujian Sekuensial Postman:**
   - Folder **"04. Tracking & Lifecycle"** pada koleksi Postman menyediakan 5 request sekuensial yang dapat dijalankan secara bertahap untuk memverifikasi transisi penuh dari `BOOKED` hingga penolakan `DELIVERED`.

### 4.6 Modul Exceptions & Delay Engine (Milestone P11)

| Method | Endpoint | Proteksi (*Auth*) | Izin Akses (*Policy*) | Deskripsi |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/api/shipments/{shipment}/exceptions` | `Bearer Token` | Owner, `operator`, `admin` | Daftar kendala kargo spesifik berserta status SLA keterlambatan |
| `POST` | `/api/shipments/{shipment}/exceptions` | `Bearer Token` | `operator`, `admin` | Melaporkan kendala kargo baru & memperhitungkan dampak jam delay ke ETA |
| `GET` | `/api/exceptions` | `Bearer Token` | `operator`, `admin` | Ringkasan kendala operasional global (filter: status, severity, exception_type) |
| `PATCH` | `/api/exceptions/{exception}` | `Bearer Token` | `operator`, `admin` | Mengubah status kendala (`OPEN` &rarr; `INVESTIGATING` &rarr; `RESOLVED`) |
| `POST` | `/api/shipments/{shipment}/recalculate-eta` | `Bearer Token` | `operator`, `admin` | Menghitung ulang SLA delay atau memperbarui jadwal ETA operasional |

### 4.7 Modul Peta Geospasial & Integrasi Cuaca Eksternal (Milestone P12)

| Method | Endpoint | Proteksi (*Auth*) | Izin Akses (*Policy*) | Deskripsi |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/api/shipments/{shipment}/weather` | `Bearer Token` | Owner, `operator`, `admin` | Mengambil data kondisi cuaca maritim terkini kargo dari Open-Meteo API |

#### Fitur & Karakteristik Teknis Modul Peta & Cuaca:
1. **Integrasi Open-Meteo Weather API:**
   - Mengambil data suhu (`temperature`), kecepatan angin (`wind_speed`), dan kondisi maritim berdasarkan kode WMO internasional.
   - Penentuan koordinat cerdas: Mengutamakan posisi GPS checkpoint terkini (`latestTrackingEvent`), lalu pelabuhan tujuan (`destination`), atau pelabuhan asal (`origin`).
2. **Mekanisme Caching 30 Menit:**
   - Hasil kueri koordinat cuaca disimpan secara otomatis ke dalam `Cache` selama 30 menit dengan kunci `weather_{lat}_{lng}` untuk mencegah *rate limiting* dan menghemat bandwidth.
3. **Graceful Fallback:**
   - Jika layanan eksternal mengalami kendala timeout atau jaringan, sistem mengembalikan respon fallback aman (`available: false`, `'Weather data temporarily unavailable'`) tanpa menyebabkan crash atau HTTP 500.
4. **Peta Interaktif Leaflet.js + OpenStreetMap:**
   - **Shipment Timeline Route Map:** Pemetaan visual linier rute pelayaran dari asal, titik-titik waypoint checkpoint, hingga tujuan dengan garis putus-putus (*Sky Blue Maritime*).
   - **Global Fleet Map:** Dashboard visual armada global untuk Operator dan Admin (`GET /fleet-map`), menampilkan sebaran seluruh kargo aktif dunia dengan filter instan (*In Transit*, *Delayed*, *Exceptions*).

### 4.8 Modul Notifikasi In-App & Jejak Audit (Milestone P13)

| Method | Endpoint | Proteksi (*Auth*) | Izin Akses (*Policy*) | Deskripsi |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/api/notifications` | `Bearer Token` | Seluruh Role Terotentikasi | Mengambil daftar notifikasi pengguna beserta jumlah belum dibaca (*unread count*) |
| `POST` | `/api/notifications/{notification}/read` | `Bearer Token` | Pemilik Notifikasi | Menandai notifikasi spesifik sebagai telah dibaca |
| `GET` | `/api/audit-logs` | `Bearer Token` | `admin` (Role lain HTTP 403) | Mengambil seluruh jejak audit sistem terpaginasi (*compliance & governance*) |

---

## 5. Standar Format Respon JSON

Sesuai spesifikasi kontrak `PROJECT_SPEC.md` Bagian 3.7, seluruh pertukaran data menggunakan format JSON standar:

### 5.1 Sukses (HTTP 200 OK & HTTP 201 Created)

**Daftar Shipments Paginated (`GET /api/shipments` - HTTP 200):**
```json
{
  "success": true,
  "message": "Daftar pengiriman kargo berhasil diambil.",
  "data": [
    {
      "id": 1,
      "shipment_number": "CT-202611-0001",
      "customer_id": 3,
      "carrier_id": 1,
      "origin_id": 1,
      "destination_id": 3,
      "cargo_type": "Telecommunication & Electronics",
      "total_weight_kg": 12500.00,
      "total_volume_cbm": 45.50,
      "expected_departure": "2026-11-17 22:30:00",
      "expected_arrival": "2026-11-20 22:30:00",
      "estimated_arrival": "2026-11-20 22:30:00",
      "current_status": "CREATED",
      "is_delayed": false,
      "delay_hours": 0,
      "delay_severity": "NONE",
      "notes": "High-priority networking hardware shipment to regional distribution hub."
    }
  ],
  "meta": {
    "current_page": 1,
    "last_page": 1,
    "per_page": 10,
    "total": 3
  },
  "links": {
    "first": "http://127.0.0.1:8000/api/shipments?page=1",
    "last": "http://127.0.0.1:8000/api/shipments?page=1",
    "prev": null,
    "next": null
  }
}
```

**Pembuatan Shipment Baru dengan Manifes (`POST /api/shipments` - HTTP 201):**
```json
{
  "success": true,
  "message": "Pengiriman kargo berhasil dibuat.",
  "data": {
    "id": 4,
    "shipment_number": "CT-202611-4821",
    "customer_id": 3,
    "carrier_id": 1,
    "origin_id": 1,
    "destination_id": 3,
    "cargo_type": "Pharmaceutical Vaccines",
    "total_weight_kg": 1050.50,
    "total_volume_cbm": 12.50,
    "current_status": "CREATED",
    "items": [
      {
        "id": 5,
        "shipment_id": 4,
        "item_name": "Vaccine Vials Box A",
        "quantity": 100,
        "weight_kg": 450.50,
        "volume_cbm": 5.20,
        "package_type": "Cold Box",
        "hs_code": "3002.20"
      }
    ]
  }
}
```

---

### 5.2 Error Handling & Status Codes

- **HTTP 401 Unauthorized:** Permintaan tanpa header `Authorization: Bearer <token>` atau token kadaluarsa.
- **HTTP 403 Forbidden:** Customer mencoba membuat shipment, menghapus kargo, atau mengakses kargo customer lain; operator mencoba menghapus kargo `IN_TRANSIT` atau mengubah kargo `DELIVERED`.
- **HTTP 404 Not Found:** ID shipment tidak ditemukan di database.
- **HTTP 422 Unprocessable Content:** Validasi input gagal (misal: pelabuhan tujuan sama dengan pelabuhan asal, tanggal tiba sebelum tanggal berangkat, item manifes kosong).

---

## 6. Modul Analitik Dashboard, Search/Filter & Governance (Milestone P13)

### 6.1 Visualisasi Chart.js & Metrik Operasional Aktual
Dashboard operasional Administrator (`/admin/dashboard`) dan Logistics Operator (`/operator/dashboard`) dilengkapi analitik live tanpa angka statis dummy, didukung oleh `DashboardAnalyticsService`:
1. **6 Dynamic Operational Metric Cards:**
   - **Total Shipments:** Total muatan kargo terdaftar (`Shipment::count()`).
   - **In Transit:** Jumlah kargo aktif dalam pelayaran (`current_status = 'IN_TRANSIT'`).
   - **Delivered:** Jumlah kargo yang telah tiba di tujuan (`current_status = 'DELIVERED'`).
   - **Delayed Alerts:** Jumlah kargo yang terdeteksi terlambat (`is_delayed = true`).
   - **Open Exceptions:** Kendala gangguan operasional yang belum selesai (`status IN ('OPEN', 'INVESTIGATING')`).
   - **On-Time Delivery Rate (%):** Persentase kepatuhan jadwal berlayar terhadap target SLA.
2. **2 Grafik Analitik Chart.js:**
   - **Distribusi Status Siklus Hidup (Doughnut Chart):** Proporsi muatan kargo pada 5 tahap linear State Machine (`CREATED`, `BOOKED`, `PICKED_UP`, `IN_TRANSIT`, `DELIVERED`).
   - **Volume Kargo per Maskapai Pelayaran (Bar Chart):** Distribusi beban pengiriman kontainer antar maskapai pelayaran logistik (Maersk, MSC, CMA CGM, dsb).
3. **Urgent Attention Feed:**
   - Tabel responsif pengiriman kargo berisiko tinggi (mengalami delay atau memiliki exception terbuka), dengan indikator keparahan (*severity badge*), jam keterlambatan, dan tautan langsung ke visual tracking.

### 6.2 Mesin Pencarian Server-Side, Multi-Filter & Sorting
Halaman pemantauan kargo (`/admin/shipments`, `/operator/shipments`, `/customer/shipments`) kini didukung oleh mesin filtering dan sorting server-side terpadu pada `ShipmentService`:
- **Pencarian Cerdas Multi-Kolom (`search`):** Menelusuri nomor resi kargo, jenis komoditas kargo, dan nama pelanggan pemilik kargo.
- **Multi-Parameter Filtering:**
  - Status siklus (`status`): `CREATED`, `BOOKED`, `PICKED_UP`, `IN_TRANSIT`, `DELIVERED`.
  - Operator Pelayaran (`carrier_id`): Filter maskapai pengangkut.
  - Pelabuhan Asal (`origin_id`) & Pelabuhan Tujuan (`destination_id`).
  - Status Jadwal (`delayed`): `1` (Terlambat) atau `0` (Tepat Waktu).
  - Rentang Tanggal Keberangkatan (`date_from` & `date_to`).
- **Server-Side Sorting (`sort_by`):**
  - `sla_urgent`: Prioritas kargo dengan ETA paling mendesak (`expected_arrival asc`).
  - `weight_desc`: Muatan kargo berbobot terberat (`total_weight_kg desc`).
  - `oldest`: Urutan pembuatan terlama (`created_at asc`).
  - `newest`: Urutan pembuatan terbaru (`created_at desc`).
- **Preservasi Parameter Paginasi:** Tautan paginasi mempertahankan seluruh query string aktif menggunakan `$shipments->appends(request()->query())->links()`.

### 6.3 Audit Logging & In-App Notification System
1. **Sistem Jejak Audit (`audit_logs`):**
   - Mencatat setiap aksi domain penting secara transparan: aktor pengguna, aksi (`STATUS_TRANSITION`, `EXCEPTION_REPORTED`, `EXCEPTION_RESOLVED`, `SHIPMENT_CREATED`), entitas target, rincian nilai sebelum dan sesudah perubahan (JSON *old vs new values*), alamat IP, dan timestamp kejadian.
   - Halaman khusus Administrator: `GET /admin/audit-logs` dengan otorisasi RBAC ketat (HTTP 403 untuk non-admin).
2. **Sistem Notifikasi In-App (`notifications`):**
   - Otomatis mengirimkan pemberitahuan ke pelanggan saat status kargo berubah atau terjadi gangguan/exception pada muatannya.
   - Komponen lonceng interaktif pada navbar dashboard dengan *badge counter* unread, dropdown notifikasi terbaru, dan fungsi *mark as read*.
   - Endpoint API:
     - `GET /api/notifications` (Bearer Token)
     - `POST /api/notifications/{notification}/read` (Bearer Token)
     - `GET /api/audit-logs` (Bearer Token, Admin Only)

### 6.4 Matriks Konfirmasi Status 9 Entitas Inti Minimum Database
Sesuai arsitektur data `PROJECT_SPEC.md`, seluruh 9 entitas inti platform CargoTrace kini telah 100% aktif di basis data:

| No | Entitas Database | Model Eloquent | Tabel MySQL | Status Implementasi | Deskripsi Peran Sistem |
| :---: | :--- | :--- | :--- | :---: | :--- |
| 1 | **Users** | `App\Models\User` | `users` | **100% Aktif** | Autentikasi multi-peran (Admin, Operator, Customer), Sanctum tokens, RBAC |
| 2 | **Carriers** | `App\Models\Carrier` | `carriers` | **100% Aktif** | Data master operator pelayaran maritim internasional (Maersk, MSC, dll) |
| 3 | **Locations** | `App\Models\Location` | `locations` | **100% Aktif** | Data master pelabuhan laut, bandara, hub logistik, dan koordinat GPS |
| 4 | **Shipments** | `App\Models\Shipment` | `shipments` | **100% Aktif** | Entitas kargo utama, nomor resi unik, bobot/volume, status, dan target SLA |
| 5 | **Shipment Items** | `App\Models\ShipmentItem` | `shipment_items` | **100% Aktif** | Rincian manifes kargo, kuantitas item, kode HS internasional, tipe kemasan |
| 6 | **Tracking Events**| `App\Models\TrackingEvent` | `tracking_events` | **100% Aktif** | Jejak linier State Machine, riwayat status, checkpoint waypoint, dan GPS |
| 7 | **Shipment Exceptions**| `App\Models\ShipmentException` | `shipment_exceptions` | **100% Aktif** | Pelaporan kendala maritim (cuaca, pabean, kongesti), severitas, dan resolusi |
| 8 | **Notifications** | `App\Models\Notification` | `notifications` | **100% Aktif** | Notifikasi in-app pelanggan, status update alert, delay/exception alert |
| 9 | **Audit Logs** | `App\Models\AuditLog` | `audit_logs` | **100% Aktif** | Jejak audit keamanan kepatuhan tata kelola, IP address, state transition trail |

---

## 7. Panduan Menjalankan Automated Test Suite (Milestone P14 Quality Gate)

### 7.1 Matriks 5 Pilar Pengujian Otomatis Wajib
Sesuai standar penjaminan mutu dan regresi menyeluruh (*Quality Gate*), platform CargoTrace membagi pengujian otomatis ke dalam 5 pilar fungsional yang mencakup 100% fitur dari Milestone P8 hingga P14:

| Pilar Pengujian | Cakupan Pengujian & Verifikasi | Berkas Test Terkait | Perintah Eksekusi Spesifik |
| :--- | :--- | :--- | :--- |
| **1. Authentication & RBAC Suite** | Autentikasi Web & REST API, Sanctum token issue & revoke, session login/logout, multi-peran (*Administrator*, *Logistics Operator*, *Customer*), dan pencegahan akses tak berizin (*HTTP 401 / 403*). | `AuthTest`, `RbacTest`, `ApiAuthTest`, `UserTest` | `php artisan test --filter=Auth` |
| **2. Master Data & Shipment Core Suite** | CRUD Master Carrier & Location, relasi database Eloquent, validasi bobot & volume, integritas transaksi atomik manifes item kargo, dan pembatasan otorisasi `ShipmentPolicy`. | `MasterDataTest`, `ShipmentModelTest`, `ShipmentServicePolicyTest`, `ShipmentApiCrudTest` | `php artisan test --filter=Shipment` |
| **3. Lifecycle & Tracking State Machine Suite** | Aturan transisi status linier State Machine, pencegahan mutasi status kargo terminal `DELIVERED`, penambahan checkpoint waypoint & koordinat GPS, visual linimasa web interaktif, dan E2E lifecycle audit trail. | `TrackingStateTransitionTest`, `TrackingApiTest`, `ShipmentTrackingWebTest`, `ShipmentLifecycleEndToEndTest` | `php artisan test --filter=Tracking` |
| **4. ETA, Delay Rules & Exception Suite** | Kalkulasi ETA otomatis, threshold deviasi dinamis (*Low*, *Medium*, *High*), delay badge & status text accessor, Exception Center terpusat, otorisasi pelaporan & resolusi kendala, serta trigger recalculate ETA. | `EtaDelayCalculationTest`, `ShipmentExceptionServiceTest`, `ExceptionApiTest`, `ShipmentExceptionWebTest` | `php artisan test --filter=Exception` |
| **5. Map, Analytics & Security Suite** | Integrasi API cuaca maritim Open-Meteo + cache 30 menit, interaktivitas Leaflet.js tracking map & Global Fleet Map, analitik aktual Chart.js, multi-filter & sorting engine server-side, audit log & notifikasi in-app, serta OWASP Defense-in-Depth (Rate Limiting login 5 attempts/min, proteksi mass-assignment registrasi, sanitasi XSS, CSRF token, resistansi SQL Injection). | `WeatherServiceTest`, `ShipmentMapWebTest`, `FleetMapWebTest`, `DashboardAnalyticsTest`, `ShipmentSearchFilterTest`, `AuditLogAndNotificationTest`, `SecurityHardeningTest` | `php artisan test --filter=SecurityHardeningTest` |

### 7.2 Panduan Perintah Terminal untuk Dosen / Penguji
Seluruh pengujian dirancang untuk dieksekusi secara otomatis menggunakan runner PHPUnit bawaan Laravel 12:

1. **Menjalankan Seluruh Test Suite (Full Regression Quality Gate - 100% PASS):**
   ```bash
   php artisan test
   ```
   *Atau dengan visualisasi TestDox terinci:*
   ```bash
   php artisan test --testdox
   ```

2. **Menjalankan Pengujian per Suite / Filter Spesifik:**
   - **Pengujian Keamanan, Rate Limiting & OWASP Hardening (Milestone P14):**
     ```bash
     php artisan test --filter=SecurityHardeningTest
     ```
   - **Pengujian State Machine Siklus Hidup Kargo (Milestone P10):**
     ```bash
     php artisan test --filter=TrackingStateTransitionTest
     ```
   - **Pengujian Hitung Keterlambatan SLA & Deviasi ETA (Milestone P11):**
     ```bash
     php artisan test --filter=EtaDelayCalculationTest
     ```
   - **Pengujian Layanan Cuaca Maritim Eksternal & Cache (Milestone P12):**
     ```bash
     php artisan test --filter=WeatherServiceTest
     ```
   - **Pengujian Analitik Live Dashboard & Chart.js (Milestone P13):**
     ```bash
     php artisan test --filter=DashboardAnalyticsTest
     ```
   - **Pengujian Mesin Pencarian Cerdas & Multi-Filter Server-Side (Milestone P13):**
     ```bash
     php artisan test --filter=ShipmentSearchFilterTest
     ```
   - **Pengujian Jejak Audit Log & Notifikasi In-App (Milestone P13):**
     ```bash
     php artisan test --filter=AuditLogAndNotificationTest
     ```


