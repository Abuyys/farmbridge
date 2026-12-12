# FarmBridge — Agent & Developer Guide (`agent.md`)

> Panduan teknis ringkas untuk AI coding agent dan developer partner yang mengerjakan repository **FarmBridge**.  
> Dokumentasi PRD & ERD lengkap tersedia di [`docs/docs.md`](./docs.md).

---

## 1. Gambaran Umum & Tech Stack

- **Nama Aplikasi:** FarmBridge (Marketplace Hasil Panen & Collective Order — SDG 8)
- **Framework:** Laravel 10 (`php: ^8.1`, dijalankan dengan PHP bawaan XAMPP `C:\xampp\php\php.exe`)
- **Frontend:** Blade + Tailwind CSS (CDN) + Alpine.js 3 (CDN) — *belum memakai Livewire maupun Filament*
- **Database:** MySQL via XAMPP (`127.0.0.1:3306`, DB: `farmbridge`, User: `root`, Password kosong, **tanpa Docker**)
- **Bahasa UI & Copywriting:** Bahasa Indonesia

---

## 2. Perintah Pengembangan & Pengujian

Pastikan module **MySQL** di XAMPP aktif sebelum menjalankan aplikasi atau test.

```powershell
# Masuk ke direktori project
cd C:\Users\Ayyub\.gemini\antigravity\scratch\farmbridge

# Jalankan seluruh automated feature & unit tests
C:\xampp\php\php.exe artisan test

# Jalankan server pengembangan lokal
C:\xampp\php\php.exe artisan serve --host=127.0.0.1 --port=8000
```

> [!CAUTION]
> **Aturan Test Database:** Seluruh feature test (`tests/Feature/`) WAJIB menggunakan trait `Illuminate\Foundation\Testing\DatabaseTransactions` dan **DILARANG menggunakan `RefreshDatabase`**. Pengujian berjalan langsung terhadap database MySQL `farmbridge` agar data seeder/demo tetap aman dan ter-rollback otomatis.

---

## 3. Akun Demo Default (`DatabaseSeeder`)

Semua akun demo memakai password: `password`

| Role | Nama | Email | Fokus Utama |
|---|---|---|---|
| `admin` | Admin FarmBridge | `admin@farmbridge.com` | Kelola komoditas, referensi harga PIHPS, monitoring |
| `farmer` | Pak Budi Santoso | `petani@farmbridge.com` | Jual produk, pesanan masuk, rencana panen, kolektif |
| `farmer` | Bu Siti Rahayu | `siti@farmbridge.com` | Akun petani kedua (uji isolasi kepemilikan listing/order) |
| `buyer` | Restoran Nusantara Rasa | `buyer@farmbridge.com` | Belanja marketplace, buka permintaan kolektif, konfirmasi terima |

---

## 4. Struktur File Kunci

- **Routing:** [`routes/web.php`](../routes/web.php) — memakai middleware `auth`, `guest`, dan `role:farmer|buyer|admin` (`EnsureRole`).
- **Core Controller:** [`app/Http/Controllers/FarmBridgeController.php`](../app/Http/Controllers/FarmBridgeController.php) — menangani halaman utama (`index`), Marketplace, Pesanan Pembelian petani, Collective Order, SLA H+10/H+14, Penutupan Deadline & Refund, Harvest Plans CRUD, Smart Matching, dan panel Admin.
- **Auth & Profile:** [`AuthController.php`](../app/Http/Controllers/AuthController.php) & [`ProfileController.php`](../app/Http/Controllers/ProfileController.php).
- **UI Utama:** [`resources/views/farmbridge.blade.php`](../resources/views/farmbridge.blade.php) (tab Alpine.js: `marketplace`, `incoming_orders`, `collective`, `smart_matching`, `prices`, `my_activity`).
- **Views Auth & Profil:** `resources/views/auth/login.blade.php`, `resources/views/auth/register.blade.php`, `resources/views/profile/edit.blade.php`.
- **18 Models (`app/Models/`):** `User`, `FarmerProfile`, `BuyerProfile`, `Commodity`, `PriceReference`, `HarvestPlan`, `BuyerDemand`, `MatchRecommendation`, `MatchItem`, `CollectiveBatch`, `CollectiveBatchItem`, `Agreement`, `ProductListing`, `Order`, `OrderItem`, `Payment`, `Refund`, `FarmerPayout`.
- **Tests:** [`tests/Feature/AuthAndProfileTest.php`](../tests/Feature/AuthAndProfileTest.php) & [`tests/Feature/CollectiveOrderWorkflowTest.php`](../tests/Feature/CollectiveOrderWorkflowTest.php).

---

## 5. Aturan Bisnis Penting (Jangan Sampai Dilanggar)

1. **Isolasi Role & Akses (`guest`, `farmer`, `buyer`, `admin`):**
   - **Guest (belum login):** hanya melihat Marketplace & Referensi Harga Pasar (`prices`). Collective Order dan peringatan SLA **disembunyikan** sepenuhnya dari guest.
   - **Petani (`farmer`):**
     - **Tidak bisa membeli barang** di Marketplace.
     - Hanya melihat dan mengelola (CRUD) barang jualan **miliknya sendiri**.
     - Dapat mengetik nama komoditas secara bebas (`commodity_name` + `commodity_unit`, diproses via `resolveOrCreateCommodity()`), bukan dipaksa dropdown.
     - Memiliki tab **Pesanan Pembelian** (`incoming_orders`) untuk memproses pesanan marketplace yang masuk.
   - **Pembeli (`buyer`):** melihat semua listing aktif, dapat menambahkan barang ke **keranjang belanja** (`cart/add`, `cart/update`, `cart/remove`, `cart/checkout`) atau beli langsung, membuka permintaan kolektif dengan **komoditas ketik bebas** (`commodity_name` + `commodity_unit`), menjalankan Smart Match, dan mengonfirmasi barang diterima. Harga kolektif **ditentukan otomatis oleh sistem** (`calculateSystemCollectivePrice()`: Referensi Harga Pasar + Ongkos Kirim), bukan diinput manual pembeli.
   - **Admin (`admin`):** memiliki akses monitoring & kelola platform (komoditas, harga acuan, aktivasi/nonaktifkan produk di Marketplace via `/admin/listings/toggle`, reset password user via `/admin/users/reset-password`, monitoring order/kolektif/pembayaran/refund/user), sekaligus **dapat menggunakan seluruh fungsi Petani dan Pembeli** (`role:farmer,admin` dan `role:buyer,admin`). Admin tidak dapat mengonfirmasi penerimaan transaksi milik pembeli lain.

2. **Pencairan Dana ke Petani (`farmer_payouts`):**
   - Dana (`status = 'paid'`) **hanya cair otomatis saat Pembeli mengonfirmasi "Sudah Diterima"** (`confirmOrderReceipt()` untuk Marketplace atau `confirmReceipt()` untuk Collective Order), dan menautkan `payment_id` terkait.

3. **Alur Direct Marketplace:**
   - Pembeli beli (`buyProduct()`) → `Order` & `OrderItem` langsung berstatus **`packing`** (`packed_at` terisi) + `Payment` (`payment_type = 'marketplace'`, `status = 'paid'`).
   - Petani kirim (`shipOrderItem()`) → status **`shipped`** (`shipped_at` terisi).
   - Pembeli klik Sudah Diterima (`confirmOrderReceipt()`) → **`completed`** + `FarmerPayout` dibuat.

4. **Alur Collective Order, SLA, Deadline & Refund:**
   - Pembeli buat permintaan (`createDemand()`) → otomatis membuat `BuyerDemand`, `CollectiveBatch`, `Payment` escrow (`payment_type = 'collective'`, `amount = required_quantity * buyer_price`), dan memicu `computeMatchesForDemand()`.
   - Petani ikut kolektif (`contributeDemand()`) → **langsung** masuk status **`packing`** (tanpa persetujuan draf pembeli), menambah `fulfilled_quantity`, memotong `HarvestPlan.available_quantity`, dan membuat `Agreement` (`accepted`).
   - **Pembatalan Manual:** sebelum status menjadi `shipped`, petani dapat membatalkan lewat `cancelContribution()` (mengembalikan kuota demand, batch, rencana panen, dan menandai `Agreement = 'cancelled'`).
   - **SLA Pengiriman 14 Hari** (dievaluasi di `index()`):
     - **Hari ke-10..13 (`isWarningPeriod()`):** banner peringatan SLA **hanya tampil** untuk akun petani pemilik item yang terlambat (tidak tampil untuk guest, buyer, admin, maupun petani lain).
     - **Hari ke-14+ (`accepted_at <= now()->subDays(14)`):** otomatis dibatalkan (`auto_cancelled`), kuota demand/batch dikembalikan, dan `Agreement = 'cancelled'`.
   - **Penutupan Deadline & Refund Otomatis (`closeExpiredDemandsAndProcessRefunds()`):**
     - Saat `deadline_at <= now()`, demand yang belum terpenuhi 100% ditutup sebagai `expired` dan sistem secara idempoten menghitung `Refund` (`kuantitas tidak terpenuhi × buyer_price`) ke tabel `refunds`, serta memperbarui status `Payment` (`partially_refunded` atau `refunded`).

5. **Rencana Panen & Penjualan Otomatis & Smart Matching:**
   - Petani dapat membuat/mengedit/menghapus `HarvestPlan` secara mandiri (`/harvest-plans*`, mendukung opsional `target_price`).
   - Saat waktu panen tiba (`estimated_harvest_date <= hari ini` atau lewat simulasi `POST /simulate-harvest-due`), rencana panen otomatis dipublikasikan ke `product_listings` aktif (`harvest_plan_id`) dengan status rencana berubah ke `harvested`, dan stoknya tersinkron dua arah dengan penjualan Marketplace (`buyProduct`, `checkoutCart`, `updateListing`).
   - `computeMatchesForDemand()` memberi skor `0–100` (komoditas, kesesuaian tanggal panen vs `needed_date`, grade, cakupan kuantitas) dan menyimpan `MatchRecommendation` + `MatchItem`.

6. **Penghapusan Produk & Metode Pembayaran:**
   - Petani dapat menghapus produk jualannya kapan saja (`POST /delete-listing`): produk yang sudah pernah dipesan akan di-SoftDelete (`ProductListing` + `withTrashed()` di `OrderItem`) beserta hapus foto & bersihkan keranjang agar hilang dari katalog Marketplace tanpa merusak riwayat transaksi/payout, sedangkan yang belum pernah dipesan dihapus permanen (`forceDelete`).
   - Semua transaksi pembayaran Marketplace & Collective Order (`buyProduct`, `checkoutCart`, `createDemand`, `payDemand`) mendukung pemilihan `payment_method`: `qris`, `bank_transfer` (default), `virtual_account`, `ewallet`, dan `cod` (`Payment::METHODS`).

7. **Notifikasi UI:**
   - Semua toast/alert flash notifikasi (sukses, error, validasi, auto-cancel, penutupan deadline) harus **otomatis tertutup setelah beberapa detik** (4–5 detik menggunakan Alpine `x-init="setTimeout(...)"` atau `data-auto-dismiss` JS).

---

## 6. Status Progres & Tugas Berikutnya

### Sudah Selesai & Teruji (31 tests, 380 assertions)
- Autentikasi real Laravel + `EnsureRole` middleware + halaman `/profile`.
- Direct Marketplace: isolasi produk per petani, CRUD dengan komoditas ketik bebas, **hapus produk kapan saja (termasuk yang pernah dipesan via SoftDelete)**, upload/ganti/hapus foto produk (`image_path` di `public/uploads/products`), pencarian & filter + urut harga, **keranjang belanja Pembeli** (session cart + checkout multi-produk), tab Pesanan Pembelian (`packing → shipped → completed`), **metode pembayaran multi-kanal (`qris`, `bank_transfer`, `virtual_account`, `ewallet`, `cod`)**, dan payout otomatis.
- Collective Order: komoditas ketik bebas + **harga otomatis sistem (Referensi Harga Pasar + Ongkos Kirim)**, langsung `packing`, SLA H+10 ter-scope per pemilik & auto-cancel H+14, pembatalan manual, pembayaran escrow multi-metode (`payments`), penutupan deadline & refund otomatis (`refunds`), pencarian/filter, dan tampilan `agreements`.
- Rencana Panen (`harvest_plans`) CRUD, **koneksi langsung ke `product_listings` saat tanggal panen tiba + sinkronisasi stok penjualan + simulasi panen jatuh tempo**, serta Smart Matching (`match_recommendations`, `match_items`).
- Panel & Hak Akses Admin: statistik ringkas, CRUD komoditas, input referensi harga PIHPS, aktif/nonaktifkan barang di halaman Marketplace, **reset password user**, monitoring lengkap seluruh Order & Listing, Permintaan Kolektif, Pembayaran & Refund, dan Pengguna Platform, serta akses penuh ke seluruh fungsi Petani & Pembeli.

### Belum Dikerjakan (Backlog Berikutnya)
- Frontend (rekan tim FE): tambahkan pilihan dropdown `payment_method` (`$paymentMethods`) di form checkout/pembayaran, kolom opsional `target_price` & tombol simulasi panen jatuh tempo di UI Rencana Panen, serta badge produk hasil otomatis dari Rencana Panen (`harvest_plan_id`).
- Opsional: migrasi panel Admin ke Filament/Livewire bila dibutuhkan.
- Persiapan akhir lomba: deployment publik web aplikasi & video demo aplikasi.
