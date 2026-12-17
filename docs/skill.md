# FarmBridge — Team & AI Agent Skills (`docs/skill.md`)

> Panduan batas wilayah kerja (**Strict Role Boundaries**) untuk developer maupun AI Coding Agent agar **Frontend (FE)** tidak mengubah kode **Backend (BE)** dan **Backend (BE)** tidak mengubah kode **Frontend (FE)**.

---

## 1. Peta Batas File (Wajib Dipatuhi)

| Zona | Kepemilikan | Daftar File / Folder | Aturan |
|---|---|---|---|
| **Frontend Zone** | **FE Only** | `resources/views/farmbridge.blade.php`<br>`resources/views/auth/login.blade.php`<br>`resources/views/auth/register.blade.php`<br>`resources/views/profile/edit.blade.php`<br>`resources/css/*`, `resources/js/*`, `public/css/*`, `public/js/*`, `public/images/*` | **FE** bebas mengedit UI, layout, Tailwind class, animasi, dan interaksi Alpine.js.<br>**BE DILARANG** mengedit desain/markup di folder ini tanpa kesepakatan FE. |
| **Backend Zone** | **BE Only** | `routes/web.php`, `routes/api.php`<br>`app/Http/Controllers/*`<br>`app/Http/Middleware/*`<br>`app/Models/*`<br>`database/migrations/*`, `database/seeders/*`<br>`tests/*` | **BE** bebas mengedit logika bisnis, query, validasi, migrasi DB, dan test.<br>**FE DILARANG** mengedit file di folder ini. |
| **Storage Upload** | **Runtime** | `public/uploads/products/*` | Dikelola otomatis oleh backend saat upload foto produk. Jangan dihapus manual dari kode FE. |
| **Dokumen Kontrak** | **Bersama** | `docs/docs.md`, `docs/agent.md`, `docs/skill.md` | Diubah bersama hanya jika ada endpoint baru, nama input baru, atau variabel Blade baru. |

---

## 2. Skill Frontend (`FRONTEND_SKILL`)

> Gunakan bagian ini apabila kamu (atau AI Agent-mu) bertugas di **Frontend**.

### 2.1 Tugas Utama Frontend
- Mengembangkan tampilan, layout responsif, komponen modal/drawer, warna, tipografi, animasi transisi, dan interaksi client-side (Tailwind CSS & Alpine.js) pada `resources/views/`.
- Memastikan seluruh tombol, form, tabel, dan notifikasi nyaman dipakai oleh **Guest**, **Petani**, **Pembeli**, dan **Admin**.

### 2.2 Aturan Ketat Frontend (Larangan & Kewajiban)
1. **JANGAN menyentuh file Backend:** Dilarang memodifikasi `routes/web.php`, `app/`, `database/`, `.env`, atau `tests/`.
2. **JANGAN ubah kontrak Form & Route:**
   - Pertahankan `@csrf`, `method="POST"` / `method="GET"`, dan `action="{{ route('...') }}"`.
   - Pertahankan `enctype="multipart/form-data"` pada form Tambah/Edit Listing (`create-listing` & `update-listing`) karena ada upload foto (`name="image"`).
   - Jangan ganti atribut `name="..."` pada `<input>`, `<select>`, dan `<textarea>` yang dikirim ke server.
3. **JANGAN merusak aturan Role & Alert di Blade:**
   - **Guest (`!$currentUser`)** tidak boleh melihat tab/section Collective Order maupun peringatan SLA.
   - **Peringatan SLA H+10 (`$slaWarningItems`)** hanya boleh ditampilkan jika `in_array($currentRole, ['farmer', 'admin'])` dan `$slaWarningItems->count() > 0`.
   - **Auto-dismiss Notifikasi:** Setiap toast/alert flash (`session('success')`, `session('error')`, `$errors->any()`, `$newlyAutoCancelled`, `$newlyClosedDemands`) wajib tertutup otomatis setelah beberapa detik (`x-init="setTimeout(() => show = false, 4000)"` atau `data-auto-dismiss="4000"`).
   - **Collective Order Modal (`create-demand`):** Pembeli **tidak** menginput harga manual (`buyer_price`); harga dihitung otomatis oleh sistem dari referensi pasar + ongkos kirim.
4. **Jika butuh field baru atau data baru dari Backend:** Jangan buat controller sendiri. Minta ke pihak Backend atau tulis kebutuhan variabelnya di PR agar BE yang menyediakan.
5. **Cara Cek Cepat FE:**
   - Pastikan halaman terbuka normal di browser (`http://127.0.0.1:8000`) untuk mode Guest, Petani, Pembeli, dan Admin.
   - Jika tidak mengubah teks tombol/label kontrak, automated test BE (`php artisan test`) akan tetap lulus. *(Perhatikan beberapa teks label yang dicek test: `Beli Langsung`, `+ Keranjang`, `Pesanan Pembelian`, `Rencana Panen & Smart Match`, `Rekomendasi Smart Matching`, `Riwayat Pembayaran &amp; Refund Otomatis`, `Panel Kelola & Monitoring Admin`).*

### 2.3 Kontrak Data Blade yang Tersedia untuk FE (dari `FarmBridgeController::index`)

| Variabel | Tipe | Keterangan Penggunaan di Blade |
|---|---|---|
| `$currentRole` | `string` | `'guest'`, `'farmer'`, `'buyer'`, atau `'admin'` |
| `$currentUser` | `User\|null` | Data user login (`farmerProfile`, `buyerProfile`, `hasCompleteProfile()`) |
| `$initialTab` | `string` | Tab awal aktif (`marketplace`, `incoming_orders`, `collective`, `smart_matching`, `prices`, `chat`, `my_activity`) |
| `$filters` | `array` | `q`, `commodity`, `sort`, `cq`, `c_commodity`, `c_status` *(field `grade` dihapus sesuai keputusan produk)* |
| `$products` | `Collection` | Listing marketplace (Petani: miliknya sendiri; Admin: semua status; Buyer/Guest: hanya `active`) |
| `$demands` | `Collection` | Daftar `BuyerDemand` (kosong saat `guest`; sudah termasuk `payment.refunds`, `collectiveBatch.items.agreement`) |
| `$priceReferences` | `Collection` | Daftar harga acuan pasar PIHPS |
| `$latestCommodityPrices` | `array` | Harga acuan terbaru per `commodity_id` (`name`, `unit`, `price`) untuk pratinjau kalkulator harga sistem |
| `$commodities` / `$allCommodities` | `Collection` | Komoditas aktif untuk `<datalist id="commodity_suggestions">` & semua komoditas untuk Admin |
| `$cartItems` / `$cartTotal` | `Collection` / `float` | Isi keranjang belanja session & total harga (khusus Buyer & Admin) |
| `$myOrders` | `Collection` | Riwayat direct order milik Pembeli/Admin login |
| `$myDemands` | `Collection` | Riwayat permintaan kolektif milik Pembeli/Admin login |
| `$myPayments` / `$myRefunds` | `Collection` | Riwayat pembayaran & refund milik Pembeli/Admin login |
| `$incomingOrders` | `Collection` | Daftar pesanan marketplace yang masuk ke Petani/Admin |
| `$myContributions` | `Collection` | Daftar pasokan kolektif milik Petani/Admin |
| `$myHarvestPlans` | `Collection` | Daftar rencana panen mandiri milik Petani/Admin |
| `$myAgreements` | `Collection` | Daftar kesepakatan pasokan kolektif (`agreements`) |
| `$smartMatches` | `Collection` | Rekomendasi Smart Matching (`match_recommendations` + `items`) |
| `$myPayouts` | `Collection` | Rincian pencairan dana masuk (`farmer_payouts`) |
| `$adminStats` | `array` | Statistik + `all_orders`, `all_listings`, `all_demands`, `all_payments`, `all_refunds`, `all_users`, `all_contributions`, `recent_payouts`, `recent_refunds` |
| `$slaWarningItems`, `$newlyAutoCancelled`, `$newlyClosedDemands` | `Collection\|array` | Alert SLA H+10, notifikasi auto-cancel H+14, dan penutupan deadline + refund |
| `$newlyHarvestedProducts` | `Collection` | Daftar `ProductListing` yang baru otomatis aktif dari Rencana Panen yang jatuh tempo (`estimated_harvest_date <= today`) |
| `$paymentMethods` | `array<string,string>` | Peta pilihan metode pembayaran (`Payment::METHODS`: `qris`, `bank_transfer`, `virtual_account`, `ewallet`, `cod`) beserta label tampilan |
| `$cancelledOrderAlerts` | `Collection` | Daftar pesanan marketplace (`order_items`) yang dibatalkan pembeli sebelum dikirim dan belum ditandai dibaca oleh Petani pemilik |
| `$openBuyerDemands`, `$marketplaceMatchSuggestions` | `Collection` | Daftar permintaan kolektif terbuka milik Pembeli (untuk pemicu Smart Match di tab Match) dan rekomendasi produk Marketplace siap beli |
| `$chatContacts`, `$chatThreads`, `$unreadChatCount`, `$activeChatPartnerId` | `Collection\|array\|int` | Data kontak, percakapan `chat_messages`, jumlah pesan belum dibaca, dan partner chat aktif |

### 2.4 Daftar Route & Field Input Resmi untuk FE (`routes/web.php`)

- **Umum & Auth:**
  - `GET /` (`farmbridge.index`) — mendukung query filter `tab`, `q`, `commodity`, `sort`, `cq`, `c_commodity`, `c_status`, `chat_with`
  - `GET /login` (`login`), `POST /login` (`login.attempt`: `email`, `password`, `remember`)
  - `GET /register` (`register`), `POST /register` (`register.store`: `name`, `email`, `password`, `password_confirmation`, `role`=`farmer|buyer`)
  - `POST /logout` (`logout`)
  - `GET /profile` (`profile.edit`), `POST /profile/account` (`profile.account.update`), `POST /profile/farmer` (`profile.farmer.update`), `POST /profile/buyer` (`profile.buyer.update`)
- **Fungsi Pembeli (`buyer` & `admin`):**
  - `POST /buy-product` (`farmbridge.buy`): `product_id`, `quantity`, `delivery_address`, opsional `delivery_notes`, opsional `payment_method` (`qris|bank_transfer|virtual_account|ewallet|cod`, default `qris`). Metode online (`qris`, `ewallet`, `virtual_account`, `bank_transfer`) redirect ke halaman Kode Pembayaran `/payments/{payment}`.
  - `POST /cart/add` (`farmbridge.cart.add`): `product_id`, `quantity`
  - `POST /cart/update` (`farmbridge.cart.update`): `product_id`, `quantity`
  - `POST /cart/remove` (`farmbridge.cart.remove`): `product_id`
  - `POST /cart/checkout` (`farmbridge.cart.checkout`): `delivery_address`, opsional `delivery_notes`, opsional `payment_method` (`qris|bank_transfer|virtual_account|ewallet|cod`, default `qris`), opsional `items[]`. Metode online redirect ke `/payments/{payment}`.
  - `GET /payments/{payment}` (`farmbridge.payments.show`): halaman Kode Pembayaran (QRIS + tombol `Simpan kode QR` / VA / Transfer / E-Wallet + countdown + form unggah bukti pembayaran).
  - `POST /payments/{payment}/complete` (`farmbridge.payments.complete`, multipart): opsional `payment_proof` (jpg/png/webp max 4MB -> `proof_image_path` di DB), opsional `proof_note` -> menyelesaikan pembayaran (`paid`) dan mengubah status Order menjadi `packing`.
  - `POST /cancel-order-item` (`farmbridge.cancel-order-item`): `order_item_id`, opsional `reason` (diizinkan saat `pending` atau `packing`; ditolak jika sudah `shipped`)
  - `POST /confirm-order-receipt` (`farmbridge.confirm-order-receipt`): `order_item_id`
  - `POST /create-demand` (`farmbridge.create-demand`): `commodity_name` (atau `commodity_id`), `commodity_unit`, `required_quantity`, `needed_date`, `delivery_location`, opsional `payment_method` (`qris|bank_transfer|virtual_account|ewallet|cod`, default `qris`)
  - `POST /pay-demand` (`farmbridge.pay-demand`): `demand_id`, opsional `payment_method` (`qris|bank_transfer|virtual_account|ewallet|cod`, default `qris`)
  - `POST /confirm-receipt` (`farmbridge.confirm-receipt`): `item_id`
- **Fungsi Petani (`farmer` & `admin`):**
  - `POST /create-listing` (`farmbridge.create-listing`, multipart): `commodity_name`, `commodity_unit`, `title`, `price_per_unit`, `initial_quantity`, `description`, `image`, opsional `harvest_plan_id`
  - `POST /update-listing` (`farmbridge.update-listing`, multipart): `listing_id`, `commodity_name`, `commodity_unit`, `title`, `price_per_unit`, `available_quantity`, `description`, `status`, `image`
  - `POST /delete-listing` (`farmbridge.delete-listing`): `listing_id` (petani dapat menghapus produk kapan saja termasuk yang sudah pernah dipesan via SoftDelete agar riwayat order & payout tetap utuh)
  - `POST /ship-order-item` (`farmbridge.ship-order-item`): `order_item_id`
  - `POST /dismiss-cancelled-order-alert` (`farmbridge.farmer.dismiss-cancelled-alert`): opsional `order_item_id` (menandai pemberitahuan pembatalan pesanan sudah dibaca petani)
  - `POST /contribute-demand` (`farmbridge.contribute`): `demand_id`, `contributed_quantity`, opsional `harvest_plan_id`, `match_recommendation_id`
  - `POST /ship-contribution` (`farmbridge.ship-contribution`): `item_id`
  - `POST /cancel-contribution` (`farmbridge.cancel-contribution`): `item_id`
  - `POST /harvest-plans` (`farmbridge.harvest-plans.store`): `commodity_name` (atau `commodity_id`), `commodity_unit`, `estimated_quantity`, `estimated_harvest_date`, opsional `target_price`, `notes` (jika `estimated_harvest_date <= hari ini`, otomatis masuk ke `product_listings` aktif)
  - `POST /harvest-plans/update` (`farmbridge.harvest-plans.update`): `harvest_plan_id`, `commodity_name` (atau `commodity_id`), `commodity_unit`, `estimated_quantity`, `available_quantity`, `estimated_harvest_date`, opsional `target_price`, `notes`, `status`
  - `POST /harvest-plans/delete` (`farmbridge.harvest-plans.delete`): `harvest_plan_id`
- **Smart Matching, Chat & Simulasi (`auth`):**
  - `POST /generate-matches` (`farmbridge.generate-matches`): `demand_id`
  - `POST /chat/send` (`farmbridge.chat.send`): `receiver_id`, `message`, opsional `product_listing_id`, `buyer_demand_id` (mendukung redirect form & JSON AJAX)
  - `GET /chat/messages` (`farmbridge.chat.messages`): query `partner_id` (JSON daftar pesan + otomatis set `read_at`)
  - `POST /simulate-sla` (`farmbridge.simulate-sla`): `item_id`, `days`
  - `POST /simulate-deadline` (`farmbridge.simulate-deadline`): `demand_id`
  - `POST /simulate-harvest-due` (`farmbridge.simulate-harvest-due`): `harvest_plan_id` (mensimulasikan waktu panen tiba agar rencana panen langsung otomatis dipublikasikan ke produk Marketplace)
- **Khusus Admin (`admin`):**
  - `POST /admin/commodities` (`farmbridge.admin.commodities.store`): `name`, `unit`, `description`, `initial_price`
  - `POST /admin/commodities/update` (`farmbridge.admin.commodities.update`): `commodity_id`, `name`, `unit`, `description`
  - `POST /admin/commodities/toggle` (`farmbridge.admin.commodities.toggle`): `commodity_id`
  - `POST /admin/price-references` (`farmbridge.admin.prices.store`): `commodity_id`, `price`, `market_location`, `source`
  - `POST /admin/listings/toggle` (`farmbridge.admin.listings.toggle`): `listing_id`
  - `POST /admin/users/reset-password` (`farmbridge.admin.users.reset-password`): `user_id`, `new_password`

---

## 3. Skill Backend (`BACKEND_SKILL`)

> Gunakan bagian ini apabila kamu (atau AI Agent-mu) bertugas di **Backend**.

### 3.1 Tugas Utama Backend
- Mengembangkan logika controller, validasi request, transaksi database (`DB::transaction`), model & relasi Eloquent, middleware otorisasi, kalkulasi harga/refund/payout, Smart Matching, migration, seeder, dan automated feature tests.

### 3.2 Aturan Ketat Backend (Larangan & Kewajiban)
1. **JANGAN menyentuh UI Frontend secara sembarangan:**
   - Dilarang mengubah layout, styling Tailwind, struktur HTML, atau interaksi Alpine.js di `resources/views/`.
   - Jika backend menambah field form baru atau variabel view baru, cukup dokumentasikan di `docs/skill.md` / deskripsi PR (kecuali memang diminta mengerjakan keduanya sekaligus).
2. **JANGAN merusak kontrak yang sudah dipakai FE:**
   - Jangan mengganti nama route (`farmbridge.*`), nama input request yang sudah ada, atau menghapus key pada `compact(...)` di `FarmBridgeController::index()`.
   - Pertahankan JSON/eager-loading relasi pada `$products` (termasuk `commodity`), `$demands` (termasuk `commodity`), dan `$myHarvestPlans` (termasuk `commodity`) karena dipakai langsung oleh Alpine.js di modal edit!
3. **Jaga Integritas Aturan Bisnis:**
   - **Payout:** Pencairan dana petani (`FarmerPayout`, `status = 'paid'`) hanya terjadi saat pembeli pemilik transaksi menekan Konfirmasi Diterima (`confirmReceipt` / `confirmOrderReceipt`).
   - **Harga Kolektif:** Wajib dihitung di server lewat `calculateSystemCollectivePrice()` (`Harga Referensi Pasar + Ongkos Kirim`); abaikan jika ada input `buyer_price` manual dari request.
   - **Otorisasi & Kepemilikan:** Gunakan middleware `role:...` sekaligus pengecekan kepemilikan (`farmer_id === $user->id`, `buyer_id === $user->id`) pada aksi spesifik item/order/demand. Admin mewarisi akses route `farmer` dan `buyer`, namun tetap tidak bisa mengonfirmasi terima transaksi milik pembeli lain.
4. **Aturan Database & Testing Wajib:**
   - **DILARANG** memakai trait `RefreshDatabase` pada test karena pengujian berjalan di MySQL XAMPP `farmbridge` yang sudah ter-seed. Selalu gunakan `DatabaseTransactions`.
   - Sebelum commit/push, wajib jalankan `C:\xampp\php\php.exe artisan test` dan pastikan seluruh test lulus 100%.

---

## 4. Contoh Prompt Saat Pakai AI Agent

- **Untuk Partner Frontend (supaya AI tidak mengubah backend):**
  > *"Baca `docs/skill.md` bagian Frontend Skill dan `docs/agent.md`. Tugasmu hanya di Frontend Zone (`resources/views/`). Tolong rapikan tampilan kartu produk dan keranjang belanja tanpa mengubah `routes/`, `app/Http/Controllers/`, `database/`, maupun atribut `name=` dan `route()` yang sudah ada."*

- **Untuk Developer Backend (supaya AI tidak merusak frontend):**
  > *"Baca `docs/skill.md` bagian Backend Skill dan `docs/agent.md`. Tugasmu hanya di Backend Zone (`app/`, `routes/`, `database/`, `tests/`). Jangan ubah tampilan di `resources/views/` kecuali kontrak variabelnya sudah disepakati. Jalankan `php artisan test` di akhir."*
