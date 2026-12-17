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

5. **Rencana Panen, Penjualan Otomatis, & Smart Matching:**
   - Petani dapat membuat/mengedit/menghapus `HarvestPlan` secara mandiri (`/harvest-plans*`, mendukung opsional `target_price`, tanpa field `grade`).
   - Saat waktu panen tiba (`estimated_harvest_date <= hari ini` atau lewat simulasi `POST /simulate-harvest-due`), rencana panen otomatis dipublikasikan ke `product_listings` aktif (`harvest_plan_id`) dengan status rencana berubah ke `harvested`, dan stoknya tersinkron dua arah dengan penjualan Marketplace (`buyProduct`, `checkoutCart`, `updateListing`).
   - `computeMatchesForDemand()` mencocokkan permintaan terbuka dengan rencana panen (`published`, `partially_allocated`, `harvested` ber-stok `> 0`) menggunakan kecocokan ID komoditas / fallback kata kunci komoditas, memberi skor `0–100` (komoditas, kesesuaian tanggal panen vs `needed_date`, cakupan kuantitas; tanpa `grade`). Tab Match Pembeli menyediakan tombol `Find Farmers` langsung untuk setiap permintaan terbuka serta saran produk Marketplace siap beli dan tombol `Chat Farmer`.

6. **Pembatalan Pesanan, Catatan Pengiriman, Penghapusan Produk, Chat, & Metode Pembayaran:**
   - **Batal Pesanan Pembeli:** Pembeli dapat membatalkan `OrderItem` selama masih berstatus `packing` (`POST /cancel-order-item`); pembatalan **ditolak** bila barang sudah dikirim (`shipped`) atau `completed`. Pembatalan memulihkan stok produk/rencana panen, mencatat `Refund` otomatis, dan langsung memunculkan pemberitahuan di dashboard Petani (`$cancelledOrderAlerts`, dapat ditandai dibaca via `POST /dismiss-cancelled-order-alert`).
   - **Catatan Pengiriman Opsional:** Pembeli dapat mengisi catatan pengiriman (`delivery_notes`, opsional) untuk patokan rumah/pagar saat beli langsung (`buyProduct`) maupun checkout keranjang (`checkoutCart`), dan tampil di riwayat Pembeli maupun pesanan masuk Petani.
   - **Penghapusan Produk & Grade:** Petani dapat menghapus produk jualannya kapan saja (`POST /delete-listing` + `SoftDeletes` + `withTrashed()` di `OrderItem`). Field & filter `grade` sudah dihapus dari seluruh form/katalog/filter UI.
   - **Chat Petani ↔ Pembeli:** Menggunakan tabel & model `ChatMessage` (`POST /chat/send`, `GET /chat/messages`, tab `Chat` & tombol shortcut `Chat Seller` / `Chat Farmer` / `Chat Buyer`).
   - **Metode Pembayaran & Halaman Kode Pembayaran (Ala Shopee):**
     - Checkout (`payment-methods.blade.php` + modal Direct Buy / Cart Checkout / Collective Demand) mendukung `qris` (default), `ewallet`, `virtual_account`, `bank_transfer`, dan `cod` beserta **Rincian Pembayaran** & tombol **Buat Pesanan**.
     - Untuk metode non-COD (`Payment::ONLINE_METHODS`), checkout membuat `Payment` (`pending`, `expires_at = +24 jam`) & `Order`/`OrderItem` (`pending`), lalu mengarahkan pembeli ke halaman **`GET /payments/{payment}` (`payments/show.blade.php`)** yang menampilkan nominal, countdown kedaluwarsa, QRIS + tombol **Simpan kode QR** (atau nomor VA/rekening), serta formulir unggah bukti pembayaran (`POST /payments/{payment}/complete`).
     - Setelah bukti pembayaran dikirim (`proof_image_path`, `proof_uploaded_at`, `proof_note` tersimpan di tabel `payments` di database), status `Payment` menjadi `paid` dan `Order`/`OrderItem` otomatis menjadi `packing` (masuk ke Petani). Metode `cod` langsung masuk `packing`.

7. **Notifikasi UI:**
   - Semua toast/alert flash notifikasi (sukses, error, validasi, auto-cancel, penutupan deadline, pembatalan pesanan) tertutup otomatis setelah beberapa detik (`partials/toast.blade.php`).

---

## 6. Status Progres & Tugas Berikutnya

### Sudah Selesai & Teruji (36 tests, 462 assertions)
- Autentikasi real Laravel + `EnsureRole` middleware + halaman `/profile`.
- Direct Marketplace: isolasi produk per petani, CRUD tanpa `grade` dengan komoditas ketik bebas, hapus produk kapan saja (`SoftDeletes`), upload/ganti/hapus foto produk, pencarian & filter + urut harga, keranjang belanja Pembeli (localStorage + checkout multi-produk) dengan **catatan pengiriman opsional (`delivery_notes`)**, **batal pesanan sebelum dikirim + notifikasi langsung di Petani**, **checkout ala Shopee dengan halaman khusus Kode Pembayaran QRIS / Simpan QR / Upload Bukti ke Database**, tab Pesanan Pembelian (`packing → shipped → completed → cancelled`), dan payout otomatis.
- Collective Order: komoditas ketik bebas tanpa `grade` + harga otomatis sistem (Referensi Harga Pasar + Ongkos Kirim), langsung `packing`, SLA H+10 ter-scope per pemilik & auto-cancel H+14, pembatalan manual, pembayaran escrow multi-metode (`payments`), penutupan deadline & refund otomatis (`refunds`), pencarian/filter, dan `agreements`.
- Rencana Panen (`harvest_plans`) CRUD, koneksi langsung ke `product_listings` saat tanggal panen tiba + sinkronisasi stok + simulasi panen jatuh tempo, serta **Smart Matching** (termasuk stok `harvested`, fallback kata kunci komoditas, tombol langsung `Find Farmers` di tab Match Pembeli + saran produk siap beli).
- **Chat Real-time (Polling DB) antar Petani, Pembeli, dan Admin** (`chat_messages` + `partials/chat-panel.blade.php` + tombol shortcut dari detail produk, pesanan, dan Smart Match).
- Panel & Hak Akses Admin: statistik ringkas, CRUD komoditas, input referensi harga PIHPS, aktif/nonaktifkan barang Marketplace, reset password user, monitoring lengkap seluruh Order & Listing, Permintaan Kolektif, Pembayaran & Refund, Pengguna Platform, serta akses penuh fungsi Petani, Pembeli, dan Chat.

### Belum Dikerjakan (Backlog Berikutnya)
- Opsional: migrasi panel Admin ke Filament/Livewire bila dibutuhkan.
- Persiapan akhir lomba: deployment publik web aplikasi & video demo aplikasi.
