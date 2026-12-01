# FarmBridge — Master Documentation (PRD & ERD)

> Dokumen gabungan **Product Requirements Document (PRD)** dan **Entity Relationship Diagram (ERD)** untuk project **FarmBridge** (Laravel 10 + MySQL XAMPP).

## Daftar Isi
1. [Bagian 1: Product Requirements Document (PRD)](#bagian-1-product-requirements-document-prd)
2. [Bagian 2: Entity Relationship Diagram (ERD)](#bagian-2-entity-relationship-diagram-erd)

---

## Bagian 1: Product Requirements Document (PRD)
# Product Requirements Document (PRD)
# FarmBridge

**Product Name:** FarmBridge  
**Product Type:** Web Application  
**Theme:** Economy & Digital Empowerment  
**SDG:** SDG 8 — Decent Work and Economic Growth  
**Technology:** Laravel, Livewire, Blade, MySQL (via XAMPP)  
**Document Version:** 2.0

---

## 1. Introduction

### 1.1 Background

Petani sering menghadapi kesulitan dalam mendapatkan akses pasar dan mengetahui kebutuhan pembeli sebelum masa panen. Di sisi lain, pembeli seperti restoran, distributor, dan pelaku usaha membutuhkan pasokan hasil pertanian dengan jumlah, kualitas, dan waktu yang sesuai.

Permasalahan lainnya adalah tidak semua petani memiliki hasil panen yang cukup untuk memenuhi permintaan dalam jumlah besar. Akibatnya, peluang penjualan dapat terlewat meskipun beberapa petani sebenarnya memiliki hasil panen yang dapat digabungkan.

FarmBridge hadir sebagai platform digital yang menghubungkan petani dan pembeli melalui dua model penjualan, yaitu pemenuhan permintaan secara kolektif dan penjualan hasil panen secara langsung.

### 1.2 Product Overview

FarmBridge merupakan platform yang memungkinkan pembeli membuat permintaan komoditas pertanian, kemudian petani dapat berkontribusi sesuai jumlah hasil panen yang mereka sanggupi.

Apabila kontribusi satu petani belum mencukupi, petani lainnya dapat ikut memenuhi kekurangan tersebut. Pembeli menentukan harga per satuan yang berlaku bagi seluruh kontribusi dalam satu permintaan kolektif.

Selain itu, petani dapat menjual hasil panennya secara mandiri melalui marketplace dengan menentukan harga dan jumlah stok sendiri.

### 1.3 Product Goals

1. Memperluas akses pasar bagi petani.
2. Membantu pembeli mendapatkan pasokan dalam jumlah besar melalui kontribusi beberapa petani.
3. Mempermudah petani menawarkan hasil panen secara langsung.
4. Memberikan transparansi jumlah kontribusi, harga, dan pembagian pembayaran.
5. Mengurangi risiko pembeli membayar kuantitas yang tidak terpenuhi.

### 1.4 Product Vision

Menjadi platform digital yang menghubungkan kebutuhan pembeli dengan hasil panen petani melalui sistem penjualan kolektif dan marketplace secara transparan.

---

## 2. Target Users

FarmBridge memiliki tiga jenis pengguna utama:

| Role | Description |
|---|---|
| Farmer | Petani yang dapat berkontribusi pada permintaan kolektif dan menjual hasil panen secara langsung. |
| Buyer | Individu atau pelaku usaha yang membutuhkan hasil pertanian. |
| Admin | Pengelola platform yang mengelola data dan memantau aktivitas sistem. |

---

## 3. Business Model

FarmBridge memiliki dua model penjualan utama.

### 3.1 Collective Order

Collective Order merupakan model penjualan ketika pembeli membuat permintaan komoditas dengan jumlah dan harga yang ditentukan sendiri.

Petani dapat melihat permintaan tersebut dan memasukkan jumlah hasil panen yang sanggup mereka kontribusikan. Beberapa petani dapat bergabung dalam satu permintaan untuk memenuhi kebutuhan pembeli.

**Contoh:**

Pembeli membutuhkan 1.000 kg cabai dengan harga Rp10.000/kg.

| Petani | Kontribusi |
|---|---:|
| Petani A | 400 kg |
| Petani B | 300 kg |
| Petani C | 200 kg |
| **Total** | **900 kg** |

Total kebutuhan belum terpenuhi karena masih terdapat kekurangan 100 kg.

Apabila deadline berakhir dan jumlah yang berhasil dipenuhi tetap 900 kg, maka:
- Pembeli hanya dikenakan pembayaran untuk 900 kg.
- Nilai 100 kg yang tidak terpenuhi dikembalikan kepada pembeli.
- Pembayaran untuk setiap petani dihitung berdasarkan kontribusi yang diterima dan disepakati.

**Siklus Hidup & Status Pasokan Kolektif (End-to-End):**
1. **Tahap 1 — Pengajuan Petani (Langsung Sedang Dikemas):** Petani memasukkan jumlah hasil panen yang sanggup dipasok. Pasokan **langsung berstatus Sedang Dikemas (`packing`)** (tanpa perlu masuk draf persetujuan pembeli lagi), kuota terpenuhi pembeli langsung bertambah, dan timer SLA pengiriman 14 hari langsung dimulai.
2. **Tahap 2 — Pengiriman oleh Petani:** Saat hasil panen siap diberangkatkan ke lokasi pembeli, petani tinggal mengubah status menjadi Sedang Dikirim (`shipped`).
3. **Tahap 3 — Konfirmasi Penerimaan oleh Pembeli:** Setelah barang fisik tiba dan sesuai, **Pembeli** menekan tombol **Sudah Diterima** sehingga status berubah menjadi Selesai (`completed`).
4. **Tahap 4 — Pencairan Dana Otomatis ke Petani:** Begitu Pembeli mengonfirmasi barang sudah diterima (`completed`), sistem otomatis mencairkan dana hak pembayaran ke petani (`farmer_payouts`) sehingga uang langsung masuk ke petani.

**Aturan Batas Waktu Pengiriman & Pembatalan Otomatis (SLA):**
- **Peringatan Batas Waktu (Hari ke-10):** Jika dalam 10 hari sejak petani mengikuti kolektif (status `packing`) petani belum mengubah status ke Dikirim (`shipped`), sistem menampilkan **Peringatan Segera Kirim** agar segera dikirimkan.
- **Pembatalan Otomatis (Hari ke-14):** Jika selama 14 hari berturut-turut barang tidak kunjung dikirimkan, sistem secara otomatis **membatalkan kontribusi kolektif tersebut** (`auto_cancelled`). Kuota yang tadinya dijanjikan otomatis dikembalikan/dikurangi dari progres permintaan pembeli.

**Aturan bisnis Collective Order:**

1. Pembeli menentukan komoditas, jumlah, kualitas, lokasi, deadline, dan harga per satuan.
2. Harga yang ditentukan pembeli berlaku untuk seluruh petani dalam satu permintaan.
3. Saat petani bergabung memenuhi permintaan, kontribusi langsung masuk ke status Sedang Dikemas (`packing`) dan menambah progres kuota permintaan pembeli.
4. Petani tidak dapat berkontribusi melebihi sisa kebutuhan permintaan yang tersedia.
5. Petani wajib mengubah status menjadi Sedang Dikirim (`shipped`) saat barang diberangkatkan.
6. Sistem memberikan peringatan kirim pada hari ke-10 jika belum dikirim.
7. Sistem secara otomatis membatalkan pasokan jika tidak dikirim dalam 14 hari sejak ikut kolektif.
8. Pembeli mengonfirmasi penerimaan barang (**Sudah Diterima**) agar status transaksi menjadi Selesai (`completed`).
9. Pencairan dana otomatis masuk ke petani (`farmer_payouts`) ketika pembeli sudah mengonfirmasi barang diterima.
10. Dana untuk jumlah yang tidak terpenuhi hingga deadline dikembalikan kepada pembeli.

### 3.2 Direct Marketplace

Direct Marketplace merupakan model penjualan langsung ketika petani membuat penawaran hasil panen sendiri.

Petani dapat menentukan:
- Nama komoditas.
- Jumlah stok yang ingin dijual.
- Harga per satuan.
- Kualitas hasil panen.
- Deskripsi produk.
- Lokasi hasil panen.
- Informasi ketersediaan atau tanggal panen.

Pembeli dapat melihat penawaran yang tersedia dan membeli sesuai jumlah stok yang ditawarkan.

**Contoh:**

Petani A menawarkan 500 kg tomat dengan harga Rp8.000/kg.

Pembeli dapat membeli 100 kg atau hingga seluruh stok yang tersedia.

**Aturan bisnis Direct Marketplace:**

1. Petani menentukan harga jual sendiri.
2. Petani menentukan jumlah stok yang ingin ditawarkan.
3. Petani **tidak dapat membeli barang** di Marketplace; petani hanya melihat dan mengelola daftar produk miliknya sendiri yang ingin dijual.
4. Penjualan langsung hanya mengurangi stok pada listing marketplace.
5. Stok Direct Marketplace tidak boleh mengambil kuantitas dari alokasi Collective Order.
6. Listing dapat diperbarui atau ditutup selama belum memiliki transaksi yang tidak dapat dibatalkan.
7. Pembeli tidak dapat membeli melebihi stok yang tersedia.

---

## 4. Functional Requirements

### 4.1 Authentication & Authorization

- Pengguna dapat melakukan registrasi dan login.
- Pengguna memiliki role Farmer, Buyer, atau Admin.
- Sistem membatasi akses berdasarkan role.
- Pengguna dapat mengelola informasi akun.

### 4.2 Farmer Profile

- Petani dapat melengkapi profil.
- Petani dapat memasukkan nama usaha atau kelompok tani.
- Petani dapat memasukkan alamat dan lokasi.
- Petani dapat memperbarui informasi profil.

### 4.3 Buyer Profile

- Pembeli dapat melengkapi profil usaha.
- Pembeli dapat memasukkan nama usaha dan jenis usaha.
- Pembeli dapat memasukkan alamat dan nomor telepon.

### 4.4 Commodity Management

- Admin dapat menambahkan komoditas.
- Admin dapat mengubah informasi komoditas.
- Admin dapat mengaktifkan atau menonaktifkan komoditas.
- Komoditas digunakan dalam Collective Order dan Direct Marketplace.

### 4.5 Collective Order — Buyer

Pembeli dapat:
- Membuat permintaan komoditas.
- Menentukan jumlah yang dibutuhkan.
- Menentukan harga per satuan.
- Menentukan kualitas hasil panen.
- Menentukan lokasi kebutuhan.
- Menentukan deadline pemenuhan.
- Melihat total kontribusi petani.
- Melihat jumlah kebutuhan yang belum terpenuhi.
- Melihat status permintaan.
- Melihat rincian pembayaran dan refund.

### 4.6 Collective Order — Farmer

Petani dapat:
- Melihat daftar permintaan pembeli.
- Melihat komoditas, jumlah, harga, kualitas, lokasi, dan deadline.
- Memilih permintaan yang ingin dipenuhi.
- Memasukkan jumlah kontribusi.
- Melihat total kontribusi petani lain.
- Melihat sisa kebutuhan pembeli.
- Melihat status kontribusinya.
- Membatalkan kontribusi sesuai aturan sebelum dikunci atau dikonfirmasi.

### 4.7 Collective Supply Management

Sistem dapat:
- Menggabungkan kontribusi beberapa petani dalam satu permintaan.
- Menghitung total kuantitas yang dijanjikan dan yang telah dikonfirmasi.
- Menghitung sisa kebutuhan.
- Mencegah total kontribusi melebihi kebutuhan.
- Mengunci kontribusi ketika batas waktu atau kondisi penutupan terpenuhi.
- Memperbarui status permintaan berdasarkan hasil pemenuhan.

### 4.8 Payment Distribution & Refund

Sistem dapat:
- Mencatat nilai pembayaran pembeli.
- Menghitung nilai transaksi berdasarkan kuantitas yang terpenuhi dan harga yang disepakati.
- Menghitung hak pembayaran setiap petani berdasarkan kuantitas yang diterima.
- Menghitung nilai refund berdasarkan kuantitas yang tidak terpenuhi.
- Mencatat status pembayaran, payout, dan refund.
- Menampilkan riwayat transaksi.

**Formula nilai transaksi kolektif:**

Total nilai transaksi:

`Kuantitas terpenuhi × Harga pembeli per satuan`

Nilai refund:

`Kuantitas tidak terpenuhi × Harga pembeli per satuan`

Hak pembayaran petani:

`Kuantitas kontribusi yang diterima × Harga pembeli per satuan`

Contoh:
- Kebutuhan: 1.000 kg.
- Harga: Rp10.000/kg.
- Kuantitas terpenuhi: 900 kg.
- Nilai transaksi: Rp9.000.000.
- Refund: Rp1.000.000.

Perhitungan tersebut belum memasukkan biaya layanan atau potongan lain. Jika biaya layanan diterapkan, nominal dan aturan pemotongannya harus ditampilkan secara transparan.

### 4.9 Direct Marketplace — Farmer

Petani dapat (CRUD untuk barang miliknya sendiri):
- Membuat listing hasil panen baru.
- Melihat daftar barang yang dia jual saja (tidak menampilkan barang petani lain).
- Mengubah informasi listing (judul, komoditas, harga, stok, grade, deskripsi, dan status ketersediaan).
- Menghapus listing yang belum memiliki riwayat pesanan pembeli (atau menonaktifkannya jika sudah ada transaksi).
- Melihat pesanan yang masuk (tanpa fitur membeli barang).

### 4.10 Direct Marketplace — Buyer

Pembeli dapat:
- Melihat daftar hasil panen.
- Melihat harga dan stok.
- Memilih produk.
- Menentukan jumlah pembelian.
- Membuat pesanan.
- Melihat status pesanan.
- Melihat riwayat transaksi.

### 4.11 Agreement & Order Tracking

Sistem dapat:
- Mencatat kesepakatan antara pembeli dan petani.
- Menampilkan status kesepakatan.
- Menampilkan rincian kuantitas dan harga.
- Menyimpan riwayat perubahan status.
- Menampilkan status pesanan marketplace.

### 4.12 Dashboard

Dashboard Farmer:
- Total kontribusi kolektif.
- Permintaan yang diikuti.
- Listing marketplace aktif.
- Pesanan langsung.
- Ringkasan pendapatan.

Dashboard Buyer:
- Permintaan kolektif aktif.
- Progress pemenuhan.
- Pesanan marketplace.
- Ringkasan pembayaran dan refund.

Dashboard Admin:
- Total pengguna.
- Total petani dan pembeli.
- Data komoditas.
- Permintaan kolektif.
- Listing marketplace.
- Monitoring transaksi.

---

## 5. Main User Flow

### 5.1 Collective Order Flow

1. Pembeli membuat permintaan pasokan kolektif (komoditas, kuantitas, harga, kualitas, lokasi, deadline).
2. Permintaan terbuka ditampilkan kepada seluruh petani.
3. Petani memilih permintaan dan memasukkan jumlah pasokan yang sanggup dipenuhi; sistem **langsung mencatatnya dengan status Sedang Dikemas (`packing`)**, menambah progres kuota pembeli, dan mengaktifkan timer SLA 14 hari.
4. Saat siap diberangkatkan, petani mengubah status menjadi Sedang Dikirim (**Shipped**).
   - *Catatan SLA:* Jika pasokan belum berstatus Dikirim dalam 10 hari, muncul **Peringatan Segera Kirim**. Jika dalam 14 hari tidak dikirim, pasokan otomatis dibatalkan (**Auto-Cancelled**) dan kuota dikembalikan.
5. Pembeli memeriksa barang yang tiba dan mengklik **Sudah Diterima**, sehingga status berubah menjadi Selesai (**Completed**).
6. Sistem otomatis mencairkan dana hak pembayaran (**Payout**) langsung ke petani.
7. Jika terdapat kekurangan kuantitas saat deadline, sistem memproses refund sisa dana ke pembeli.

### 5.2 Direct Marketplace Flow

1. Petani membuat listing hasil panen.
2. Petani menentukan harga dan stok sendiri.
3. Listing ditampilkan kepada pembeli.
4. Pembeli memilih produk dan jumlah pembelian.
5. Sistem memvalidasi stok listing.
6. Pembeli melakukan pembayaran.
7. Petani memproses pesanan.
8. Pesanan diselesaikan dan pembayaran diteruskan sesuai ketentuan transaksi.

---

## 6. Non-Functional Requirements

### 6.1 Performance
- Halaman utama dapat dimuat dengan waktu yang wajar.
- Query database dioptimalkan.
- Proses alokasi stok menggunakan database transaction.

### 6.2 Security
- Password disimpan menggunakan hashing.
- Validasi input diterapkan pada setiap form.
- Akses fitur dibatasi berdasarkan role.
- Transaksi dan perubahan kuantitas harus divalidasi di server.
- Data pembayaran tidak boleh dapat diubah langsung oleh pengguna.

### 6.3 Usability
- Antarmuka mudah digunakan oleh petani dan pembeli.
- Informasi harga, stok, kontribusi, deadline, dan status ditampilkan dengan jelas.
- Tampilan responsif untuk desktop dan perangkat mobile.

### 6.4 Reliability
- Sistem mencegah pembelian atau alokasi melebihi stok.
- Perhitungan pembayaran dan refund harus konsisten.
- Perubahan status transaksi dicatat.
- Proses pembayaran dan refund harus aman terhadap pemrosesan berulang.

---

## 7. Technology Stack

| Technology | Usage |
|---|---|
| Laravel | Backend framework |
| Filament v3 | Internal admin panel |
| Livewire | Interactive frontend |
| Blade | Frontend templating |
| Tailwind CSS | UI styling |
| MySQL | Relational database (via XAMPP MySQL) |
| Local PHP & Composer | Development environment (Native XAMPP, tanpa Docker) |
| Git & GitHub | Version control |

### 7.1 Setup Environment Pemula (Menggunakan XAMPP)

Pengembangan lokal disesuaikan untuk XAMPP di Windows:

1. **Software Pendukung:**
   - **XAMPP** (Start module **MySQL** dan **Apache** di XAMPP Control Panel).
   - **PHP 8.1+ / 8.2+** (PHP bawaan XAMPP di `C:\xampp\php`).
   - **Composer** (Package manager PHP).
   - **Node.js & NPM** (Untuk kompilasi frontend assets).

2. **Konfigurasi Database `.env` (Default XAMPP):**
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=farmbridge
   DB_USERNAME=root
   DB_PASSWORD=
   ```
   *(Secara default XAMPP, user MySQL adalah `root` dan password dikosongkan).*

3. **Langkah Menjalankan Project:**
   - Buka phpMyAdmin di browser: `http://localhost/phpmyadmin`
   - Klik **New**, beri nama database `farmbridge`, lalu klik **Create**.
   - Buka terminal di direktori project, lalu jalankan:
     ```bash
     composer install
     cp .env.example .env
     php artisan key:generate
     php artisan migrate --seed
     npm install && npm run build
     php artisan serve
     ```
   - Aplikasi siap diakses langsung di `http://127.0.0.1:8000`.
   - Aplikasi siap diakses langsung di `http://127.0.0.1:8000`.

---

## 8. System Modules

1. Authentication & User Management
2. Farmer Profile Management
3. Buyer Profile Management
4. Commodity Management
5. Collective Order Management
6. Farmer Contribution Management
7. Collective Supply Management
8. Payment & Refund Management
9. Direct Marketplace
10. Order Management
11. Agreement Management
12. Dashboard & Reporting
13. Admin Panel

---

## 9. Development Priorities

### P0 — Must Have
- Authentication dan role.
- Profil petani dan pembeli.
- Pengelolaan komoditas.
- Pembuatan Collective Order.
- Kontribusi beberapa petani.
- Perhitungan progress pemenuhan.
- Deadline dan penutupan permintaan.
- Perhitungan pembayaran dan refund.
- Direct Marketplace.
- Pengelolaan stok terpisah.
- Pemesanan produk dan validasi stok.

### P1 — Should Have
- Dashboard statistik.
- Riwayat transaksi.
- Monitoring pembayaran dan refund.
- Notifikasi status.
- Referensi harga komoditas.

### P2 — Future Development
- Integrasi payment gateway dan transfer payout otomatis.
- Pengelolaan logistik.
- Chat antara petani dan pembeli.
- Analisis harga dan rekomendasi komoditas.
- Prediksi hasil panen menggunakan machine learning.

---

## 10. Business Rules

1. Satu permintaan kolektif memiliki satu harga per satuan yang ditentukan pembeli.
2. Harga tersebut berlaku untuk seluruh kontribusi yang diterima dalam permintaan tersebut.
3. Petani bebas menentukan jumlah kontribusi selama tidak melebihi kebutuhan yang masih tersedia.
4. Kontribusi yang belum dikonfirmasi tidak dihitung sebagai pasokan final.
5. Permintaan ditutup ketika kebutuhan terpenuhi atau deadline berakhir.
6. Setelah deadline, kuantitas yang tidak terpenuhi menjadi dasar perhitungan refund.
7. Pembeli hanya membayar kuantitas yang benar-benar terpenuhi dan diterima.
8. Pembayaran petani dihitung berdasarkan kontribusi yang diterima.
9. Stok Direct Marketplace dan kontribusi Collective Order dikelola secara terpisah.
10. Pembelian Direct Marketplace tidak boleh mengurangi stok Collective Order, dan sebaliknya.
11. Pembelian tidak boleh melebihi stok listing yang tersedia.
12. Perubahan pembayaran, refund, dan payout harus tercatat dan tidak boleh diproses dua kali.

---

## 11. Success Criteria

FarmBridge dianggap berhasil memenuhi kebutuhan MVP apabila:

- Pembeli dapat membuat permintaan kolektif.
- Beberapa petani dapat bergabung dalam satu permintaan.
- Sistem dapat menghitung progress pemenuhan.
- Sistem dapat menutup permintaan berdasarkan deadline.
- Sistem dapat menghitung nilai pembayaran dan refund.
- Petani dapat membuat listing penjualan langsung.
- Pembeli dapat membeli hasil panen melalui marketplace.
- Stok kedua model penjualan tidak saling tercampur.
- Admin dapat memantau aktivitas dan transaksi.

---

## 12. Risks & Mitigation

| Risk | Mitigation |
|---|---|
| Kontribusi petani tidak mencapai kebutuhan | Terapkan deadline dan refund untuk bagian yang tidak terpenuhi. |
| Petani membatalkan kontribusi | Terapkan status dan batas waktu pembatalan. |
| Stok terjual melebihi ketersediaan | Gunakan validasi server dan database transaction. |
| Perhitungan pembayaran tidak sesuai | Simpan rincian kontribusi, harga, dan transaksi. |
| Pembayaran atau refund diproses dua kali | Gunakan idempotency dan pencatatan status transaksi. |
| Data petani belum tersedia untuk pengujian | Gunakan data simulasi yang diberi label dengan jelas. |

---

## 13. Development Roadmap

| Phase | Activities |
|---|---|
| Phase 1 | Requirements, PRD, ERD, wireframe |
| Phase 2 | Database, authentication, profiles |
| Phase 3 | Collective Order dan kontribusi petani |
| Phase 4 | Deadline, perhitungan pembayaran, refund |
| Phase 5 | Direct Marketplace dan pengelolaan stok |
| Phase 6 | Dashboard, admin, testing |
| Phase 7 | Deployment, demo video, final submission |

---

## 14. Team Division

| Member | Responsibility |
|---|---|
| Member 1 | Backend, database, authentication, business logic, payment calculation |
| Member 2 | UI/UX, Blade, Livewire, responsive frontend |
| Member 3 | Marketplace module, admin panel, testing, integration, documentation |

Semua anggota bertanggung jawab memahami alur sistem dan dapat menjelaskan bagian yang dikembangkan.

---

## 15. Competition Deliverables

- Web application yang dapat diakses secara publik.
- Source code pada GitHub.
- Demo video aplikasi.
- Dokumentasi sistem.
- Data simulasi untuk kebutuhan demonstrasi jika akses pengguna nyata belum tersedia.

---

## 16. Conclusion

FarmBridge merupakan platform digital yang menyediakan dua model penjualan hasil pertanian, yaitu Collective Order dan Direct Marketplace.

Melalui Collective Order, pembeli dapat menentukan kebutuhan dan harga, sementara beberapa petani dapat bergabung untuk memenuhi permintaan tersebut. Jika kebutuhan tidak terpenuhi hingga deadline, sistem menghitung nilai kuantitas yang tidak terpenuhi untuk dikembalikan kepada pembeli.

Melalui Direct Marketplace, petani dapat menawarkan hasil panen secara mandiri dengan harga dan stok yang ditentukan sendiri.

Kedua model memiliki pengelolaan stok yang terpisah agar transaksi berjalan transparan dan tidak terjadi penggunaan stok ganda.

**End of Document — FarmBridge PRD v2.0**

---

## Bagian 2: Entity Relationship Diagram (ERD)
# Entity Relationship Diagram (ERD)
# FarmBridge

**Project:** FarmBridge  
**Document:** Entity Relationship Diagram  
**Database:** MySQL (XAMPP)  
**Framework:** Laravel  
**Version:** 2.0

---

## 1. Database Overview

FarmBridge menggunakan database relasional untuk mendukung dua model penjualan:

1. **Collective Order:** beberapa petani memenuhi satu permintaan pembeli.
2. **Direct Marketplace:** petani menjual hasil panen secara langsung dengan harga dan stok sendiri.

Database terdiri dari 18 tabel utama.

| No. | Table | Function |
|---|---|---|
| 1 | users | Data akun pengguna |
| 2 | farmer_profiles | Profil petani |
| 3 | buyer_profiles | Profil pembeli |
| 4 | commodities | Data komoditas |
| 5 | harvest_plans | Rencana hasil panen untuk kontribusi kolektif |
| 6 | buyer_demands | Permintaan kolektif dari pembeli |
| 7 | match_recommendations | Rekomendasi pencocokan |
| 8 | match_items | Detail rekomendasi pencocokan |
| 9 | collective_batches | Kelompok pemenuhan permintaan |
| 10 | collective_batch_items | Kontribusi setiap petani |
| 11 | agreements | Kesepakatan kontribusi |
| 12 | price_references | Referensi harga komoditas |
| 13 | product_listings | Penawaran hasil panen langsung |
| 14 | orders | Pesanan Direct Marketplace |
| 15 | order_items | Detail produk yang dipesan |
| 16 | payments | Pencatatan pembayaran |
| 17 | refunds | Pencatatan pengembalian dana |
| 18 | farmer_payouts | Pencatatan hak pembayaran petani |

---

## 2. Entity Relationship Diagram

```mermaid
erDiagram
    USERS ||--o| FARMER_PROFILES : has
    USERS ||--o| BUYER_PROFILES : has
    USERS ||--o{ HARVEST_PLANS : creates
    USERS ||--o{ BUYER_DEMANDS : creates
    USERS ||--o{ PRODUCT_LISTINGS : creates
    USERS ||--o{ ORDERS : places
    USERS ||--o{ AGREEMENTS : participates

    COMMODITIES ||--o{ HARVEST_PLANS : categorizes
    COMMODITIES ||--o{ BUYER_DEMANDS : categorizes
    COMMODITIES ||--o{ PRODUCT_LISTINGS : categorizes
    COMMODITIES ||--o{ PRICE_REFERENCES : has

    BUYER_DEMANDS ||--o{ MATCH_RECOMMENDATIONS : receives
    MATCH_RECOMMENDATIONS ||--o{ MATCH_ITEMS : contains
    HARVEST_PLANS ||--o{ MATCH_ITEMS : recommended

    BUYER_DEMANDS ||--o| COLLECTIVE_BATCHES : fulfilled_by
    COLLECTIVE_BATCHES ||--o{ COLLECTIVE_BATCH_ITEMS : contains
    HARVEST_PLANS ||--o{ COLLECTIVE_BATCH_ITEMS : contributes

    COLLECTIVE_BATCH_ITEMS ||--o| AGREEMENTS : has
    BUYER_DEMANDS ||--o| PAYMENTS : paid_through

    PRODUCT_LISTINGS ||--o{ ORDER_ITEMS : ordered
    ORDERS ||--|{ ORDER_ITEMS : contains
    ORDERS ||--o| PAYMENTS : paid_through

    PAYMENTS ||--o{ REFUNDS : generates
    PAYMENTS ||--o{ FARMER_PAYOUTS : distributes
    COLLECTIVE_BATCH_ITEMS ||--o| FARMER_PAYOUTS : receives
    ORDER_ITEMS ||--o| FARMER_PAYOUTS : receives

    USERS {
        bigint id PK
        varchar name
        varchar email UK
        varchar password
        enum role
        timestamp created_at
        timestamp updated_at
    }

    FARMER_PROFILES {
        bigint id PK
        bigint user_id FK
        varchar farm_name
        text address
        varchar village
        varchar district
        varchar city
        varchar province
        decimal latitude
        decimal longitude
        varchar phone
        timestamp created_at
        timestamp updated_at
    }

    BUYER_PROFILES {
        bigint id PK
        bigint user_id FK
        varchar business_name
        varchar business_type
        text address
        varchar phone
        timestamp created_at
        timestamp updated_at
    }

    COMMODITIES {
        bigint id PK
        varchar name
        varchar slug UK
        varchar unit
        text description
        boolean is_active
        timestamp created_at
        timestamp updated_at
    }

    HARVEST_PLANS {
        bigint id PK
        bigint farmer_id FK
        bigint commodity_id FK
        decimal estimated_quantity
        decimal available_quantity
        date estimated_harvest_date
        varchar grade
        text notes
        enum status
        timestamp created_at
        timestamp updated_at
    }

    BUYER_DEMANDS {
        bigint id PK
        bigint buyer_id FK
        bigint commodity_id FK
        decimal required_quantity
        decimal fulfilled_quantity
        decimal buyer_price
        varchar required_grade
        date needed_date
        datetime deadline_at
        text delivery_location
        enum status
        timestamp created_at
        timestamp updated_at
    }

    MATCH_RECOMMENDATIONS {
        bigint id PK
        bigint buyer_demand_id FK
        decimal match_score
        decimal total_quantity
        enum status
        timestamp generated_at
        timestamp created_at
        timestamp updated_at
    }

    MATCH_ITEMS {
        bigint id PK
        bigint match_recommendation_id FK
        bigint harvest_plan_id FK
        decimal matched_quantity
        decimal match_score
        timestamp created_at
        timestamp updated_at
    }

    COLLECTIVE_BATCHES {
        bigint id PK
        bigint buyer_demand_id FK
        varchar batch_code UK
        decimal total_quantity
        enum status
        timestamp created_at
        timestamp updated_at
    }

    COLLECTIVE_BATCH_ITEMS {
        bigint id PK
        bigint collective_batch_id FK
        bigint harvest_plan_id FK
        decimal contributed_quantity
        decimal accepted_quantity
        decimal unit_price
        enum status
        timestamp created_at
        timestamp updated_at
    }

    AGREEMENTS {
        bigint id PK
        bigint collective_batch_item_id FK
        enum status
        datetime confirmed_at
        text notes
        timestamp created_at
        timestamp updated_at
    }

    PRICE_REFERENCES {
        bigint id PK
        bigint commodity_id FK
        decimal price
        varchar market_location
        varchar source
        date recorded_at
        timestamp created_at
        timestamp updated_at
    }

    PRODUCT_LISTINGS {
        bigint id PK
        bigint farmer_id FK
        bigint commodity_id FK
        varchar title
        text description
        decimal price_per_unit
        decimal initial_quantity
        decimal available_quantity
        varchar grade
        date harvest_date
        enum status
        timestamp created_at
        timestamp updated_at
    }

    ORDERS {
        bigint id PK
        bigint buyer_id FK
        varchar order_code UK
        decimal subtotal
        decimal total_amount
        text delivery_address
        enum status
        timestamp created_at
        timestamp updated_at
    }

    ORDER_ITEMS {
        bigint id PK
        bigint order_id FK
        bigint product_listing_id FK
        decimal quantity
        decimal unit_price
        decimal subtotal
        enum status
        timestamp created_at
        timestamp updated_at
    }

    PAYMENTS {
        bigint id PK
        bigint buyer_demand_id FK
        bigint order_id FK
        varchar payment_reference
        decimal amount
        enum payment_type
        enum status
        datetime paid_at
        timestamp created_at
        timestamp updated_at
    }

    REFUNDS {
        bigint id PK
        bigint payment_id FK
        varchar refund_reference
        decimal amount
        text reason
        enum status
        datetime refunded_at
        timestamp created_at
        timestamp updated_at
    }

    FARMER_PAYOUTS {
        bigint id PK
        bigint payment_id FK
        bigint collective_batch_item_id FK
        bigint order_item_id FK
        bigint farmer_id FK
        decimal gross_amount
        decimal deduction_amount
        decimal net_amount
        enum status
        datetime paid_at
        timestamp created_at
        timestamp updated_at
    }
```

---

## 3. Table Details

### 3.1 users

Menyimpan akun seluruh pengguna.

| Field | Type | Constraint |
|---|---|---|
| id | BIGINT | PK |
| name | VARCHAR(255) | NOT NULL |
| email | VARCHAR(255) | UNIQUE |
| password | VARCHAR(255) | NOT NULL |
| role | ENUM | farmer, buyer, admin |
| created_at | TIMESTAMP | |
| updated_at | TIMESTAMP | |

### 3.2 farmer_profiles

Menyimpan informasi tambahan petani.

| Field | Type | Constraint |
|---|---|---|
| id | BIGINT | PK |
| user_id | BIGINT | FK, UNIQUE |
| farm_name | VARCHAR(255) | NULLABLE |
| address | TEXT | NOT NULL |
| village | VARCHAR(100) | NULLABLE |
| district | VARCHAR(100) | NULLABLE |
| city | VARCHAR(100) | NOT NULL |
| province | VARCHAR(100) | NOT NULL |
| latitude | DECIMAL(10,7) | NULLABLE |
| longitude | DECIMAL(10,7) | NULLABLE |
| phone | VARCHAR(20) | NULLABLE |

### 3.3 buyer_profiles

Menyimpan informasi pembeli atau usaha.

| Field | Type | Constraint |
|---|---|---|
| id | BIGINT | PK |
| user_id | BIGINT | FK, UNIQUE |
| business_name | VARCHAR(255) | NOT NULL |
| business_type | VARCHAR(100) | NULLABLE |
| address | TEXT | NOT NULL |
| phone | VARCHAR(20) | NULLABLE |

### 3.4 commodities

Menyimpan daftar komoditas pertanian.

| Field | Type | Constraint |
|---|---|---|
| id | BIGINT | PK |
| name | VARCHAR(100) | NOT NULL |
| slug | VARCHAR(120) | UNIQUE |
| unit | VARCHAR(30) | NOT NULL |
| description | TEXT | NULLABLE |
| is_active | BOOLEAN | DEFAULT TRUE |

### 3.5 harvest_plans

Menyimpan rencana hasil panen petani yang dapat ditawarkan untuk Collective Order.

| Field | Type | Constraint |
|---|---|---|
| id | BIGINT | PK |
| farmer_id | BIGINT | FK ke users |
| commodity_id | BIGINT | FK ke commodities |
| estimated_quantity | DECIMAL(12,2) | NOT NULL |
| available_quantity | DECIMAL(12,2) | NOT NULL |
| estimated_harvest_date | DATE | NOT NULL |
| grade | VARCHAR(50) | NULLABLE |
| notes | TEXT | NULLABLE |
| status | ENUM | draft, published, partially_allocated, fully_allocated, harvested, cancelled |

**Catatan:** `available_quantity` di tabel ini hanya digunakan untuk alokasi Collective Order. Tabel ini tidak menjadi sumber stok Direct Marketplace.

### 3.6 buyer_demands

Menyimpan permintaan kolektif yang dibuat pembeli.

| Field | Type | Constraint |
|---|---|---|
| id | BIGINT | PK |
| buyer_id | BIGINT | FK ke users |
| commodity_id | BIGINT | FK ke commodities |
| required_quantity | DECIMAL(12,2) | NOT NULL |
| fulfilled_quantity | DECIMAL(12,2) | DEFAULT 0 |
| buyer_price | DECIMAL(12,2) | NOT NULL |
| required_grade | VARCHAR(50) | NULLABLE |
| needed_date | DATE | NOT NULL |
| deadline_at | DATETIME | NOT NULL |
| delivery_location | TEXT | NOT NULL |
| status | ENUM | open, fulfilled, partially_fulfilled, expired, cancelled |

**Business Rules:**

- `buyer_price` merupakan harga yang ditentukan pembeli per satuan.
- Semua kontribusi yang diterima pada satu permintaan menggunakan harga tersebut.
- `fulfilled_quantity` mencatat jumlah yang benar-benar diterima, bukan hanya jumlah yang dijanjikan.
- `deadline_at` menjadi batas akhir penerimaan kontribusi.
- Setelah deadline, permintaan ditutup dan sistem menghitung kekurangan.

### 3.7 match_recommendations

Menyimpan rekomendasi pencocokan permintaan dengan rencana panen petani.

| Field | Type | Constraint |
|---|---|---|
| id | BIGINT | PK |
| buyer_demand_id | BIGINT | FK |
| match_score | DECIMAL(5,2) | NOT NULL |
| total_quantity | DECIMAL(12,2) | NOT NULL |
| status | ENUM | generated, reviewed, selected, rejected |
| generated_at | TIMESTAMP | NOT NULL |

### 3.8 match_items

Menyimpan detail rencana panen yang direkomendasikan sistem.

| Field | Type | Constraint |
|---|---|---|
| id | BIGINT | PK |
| match_recommendation_id | BIGINT | FK |
| harvest_plan_id | BIGINT | FK |
| matched_quantity | DECIMAL(12,2) | NOT NULL |
| match_score | DECIMAL(5,2) | NOT NULL |

**Catatan:** Rekomendasi matching bukan kontribusi final. Kuantitas hanya dianggap sebagai kontribusi setelah petani mengonfirmasi melalui proses Collective Order.

### 3.9 collective_batches

Menyimpan kelompok pemenuhan permintaan kolektif.

| Field | Type | Constraint |
|---|---|---|
| id | BIGINT | PK |
| buyer_demand_id | BIGINT | FK, UNIQUE |
| batch_code | VARCHAR(50) | UNIQUE |
| total_quantity | DECIMAL(12,2) | NOT NULL |
| status | ENUM | collecting, fulfilled, partially_fulfilled, expired, cancelled |

Untuk MVP, satu permintaan pembeli menggunakan satu batch kolektif.

### 3.10 collective_batch_items

Mencatat kontribusi masing-masing petani dalam satu batch.

| Field | Type | Constraint |
|---|---|---|
| id | BIGINT | PK |
| collective_batch_id | BIGINT | FK |
| harvest_plan_id | BIGINT | FK |
| contributed_quantity | DECIMAL(12,2) | NOT NULL |
| accepted_quantity | DECIMAL(12,2) | DEFAULT 0 |
| unit_price | DECIMAL(12,2) | NOT NULL |
| status | ENUM | draft, accepted, packing, shipped, completed, rejected, cancelled, auto_cancelled |
| accepted_at | DATETIME | NULLABLE |
| packed_at | DATETIME | NULLABLE |
| shipped_at | DATETIME | NULLABLE |

**Business Rules & Siklus Hidup Pasokan:**

- **Tahap 1 (Petani — Langsung Dikemas):** Ketika petani mengikuti kolektif dan mengisi kuantitas, data langsung berstatus `packing` (`accepted_at` dan `packed_at` dicatat, `accepted_quantity = contributed_quantity`, kuota permintaan langsung bertambah, dan timer SLA 14 hari mulai berjalan).
- **Tahap 2 (Petani — Dikirim):** Petani mengubah status menjadi `shipped` (`shipped_at` dicatat) ketika barang diberangkatkan.
- **Aturan SLA Batas Waktu & Auto-Cancel:**
  - Peringatan Segera Kirim aktif pada hari ke-10 sejak `accepted_at` jika status masih `packing` (belum `shipped`).
  - Pembatalan Otomatis (`auto_cancelled`) dieksekusi pada hari ke-14 jika komoditas belum berstatus `shipped`. Kuota pada `buyer_demands` otomatis dikembalikan.
- **Tahap 3 (Pembeli):** Setelah komoditas fisik tiba di lokasi pembeli, **Pembeli** mengonfirmasi **Sudah Diterima** dan status berubah menjadi `completed`.
- **Tahap 4 (Pencairan Otomatis):** Transaksi `completed` otomatis menerbitkan pencairan dana ke petani di `farmer_payouts` (`status = paid`).
- `contributed_quantity` adalah jumlah yang ditawarkan petani.
- `accepted_quantity` adalah jumlah yang disetujui pembeli.
- `unit_price` disalin dari `buyer_demands.buyer_price` ketika kontribusi dibuat.
- Petani tidak dapat mengubah harga kolektif secara sepihak.
- Kontribusi tidak boleh melebihi sisa kuantitas yang tersedia.
- Satu rencana panen dapat dialokasikan ke beberapa kontribusi selama stok kolektifnya masih tersedia.

### 3.11 agreements

Mencatat kesepakatan untuk kontribusi petani.

| Field | Type | Constraint |
|---|---|---|
| id | BIGINT | PK |
| collective_batch_item_id | BIGINT | FK, UNIQUE |
| status | ENUM | pending, accepted, rejected, cancelled, completed |
| confirmed_at | DATETIME | NULLABLE |
| notes | TEXT | NULLABLE |

Setiap kontribusi dapat memiliki satu catatan kesepakatan.

### 3.12 price_references

Menyimpan referensi harga pasar.

| Field | Type | Constraint |
|---|---|---|
| id | BIGINT | PK |
| commodity_id | BIGINT | FK |
| price | DECIMAL(12,2) | NOT NULL |
| market_location | VARCHAR(255) | NOT NULL |
| source | VARCHAR(255) | NOT NULL |
| recorded_at | DATE | NOT NULL |

### 3.13 product_listings

Menyimpan penawaran hasil panen langsung dari petani.

| Field | Type | Constraint |
|---|---|---|
| id | BIGINT | PK |
| farmer_id | BIGINT | FK ke users |
| commodity_id | BIGINT | FK ke commodities |
| title | VARCHAR(255) | NOT NULL |
| description | TEXT | NULLABLE |
| price_per_unit | DECIMAL(12,2) | NOT NULL |
| initial_quantity | DECIMAL(12,2) | NOT NULL |
| available_quantity | DECIMAL(12,2) | NOT NULL |
| grade | VARCHAR(50) | NULLABLE |
| harvest_date | DATE | NULLABLE |
| status | ENUM | draft, active, sold_out, inactive |

**Business Rules:**

- Petani menentukan harga dan stok listing sendiri.
- `initial_quantity` adalah jumlah stok saat listing dibuat.
- `available_quantity` adalah sisa stok yang dapat dibeli.
- Pengurangan stok hanya terjadi melalui transaksi Direct Marketplace.
- Tabel ini tidak mengambil atau mengurangi stok dari `harvest_plans`.

### 3.14 orders

Menyimpan pesanan pembeli dalam Direct Marketplace.

| Field | Type | Constraint |
|---|---|---|
| id | BIGINT | PK |
| buyer_id | BIGINT | FK ke users |
| order_code | VARCHAR(50) | UNIQUE |
| subtotal | DECIMAL(12,2) | NOT NULL |
| total_amount | DECIMAL(12,2) | NOT NULL |
| delivery_address | TEXT | NOT NULL |
| status | ENUM | pending, paid, processing, completed, cancelled |

### 3.15 order_items

Menyimpan detail produk yang dibeli.

| Field | Type | Constraint |
|---|---|---|
| id | BIGINT | PK |
| order_id | BIGINT | FK |
| product_listing_id | BIGINT | FK |
| quantity | DECIMAL(12,2) | NOT NULL |
| unit_price | DECIMAL(12,2) | NOT NULL |
| subtotal | DECIMAL(12,2) | NOT NULL |
| status | ENUM | pending, paid, processing, completed, cancelled |

Harga dan jumlah disimpan sebagai snapshot agar riwayat transaksi tidak berubah ketika listing diperbarui.

### 3.16 payments

Mencatat pembayaran pembeli untuk Collective Order maupun Direct Marketplace.

| Field | Type | Constraint |
|---|---|---|
| id | BIGINT | PK |
| buyer_demand_id | BIGINT | FK, NULLABLE |
| order_id | BIGINT | FK, NULLABLE |
| payment_reference | VARCHAR(100) | UNIQUE |
| amount | DECIMAL(12,2) | NOT NULL |
| payment_type | ENUM | collective, marketplace |
| status | ENUM | pending, paid, partially_refunded, refunded, failed |
| paid_at | DATETIME | NULLABLE |

**Business Rules:**

- Pembayaran kolektif dihubungkan ke `buyer_demand_id`.
- Pembayaran marketplace dihubungkan ke `order_id`.
- Tepat satu dari `buyer_demand_id` atau `order_id` harus terisi.
- Nilai pembayaran kolektif akhir dihitung dari jumlah yang terpenuhi dikalikan harga pembeli.
- Nilai pembayaran marketplace dihitung dari pesanan yang dibeli.

### 3.17 refunds

Mencatat pengembalian dana kepada pembeli.

| Field | Type | Constraint |
|---|---|---|
| id | BIGINT | PK |
| payment_id | BIGINT | FK |
| refund_reference | VARCHAR(100) | UNIQUE |
| amount | DECIMAL(12,2) | NOT NULL |
| reason | TEXT | NOT NULL |
| status | ENUM | pending, processing, completed, failed |
| refunded_at | DATETIME | NULLABLE |

**Business Rules:**

- Refund Collective Order dilakukan setelah deadline.
- Refund dihitung dari kuantitas yang tidak terpenuhi dikalikan harga pembeli.
- Refund tidak boleh melebihi jumlah pembayaran yang diterima.
- Refund yang berhasil dicatat agar tidak diproses dua kali.
- Jika permintaan terpenuhi seluruhnya, tidak ada refund karena kekurangan kuantitas.

### 3.18 farmer_payouts

Mencatat pembagian pembayaran yang menjadi hak petani.

| Field | Type | Constraint |
|---|---|---|
| id | BIGINT | PK |
| payment_id | BIGINT | FK |
| collective_batch_item_id | BIGINT | FK, NULLABLE |
| order_item_id | BIGINT | FK, NULLABLE |
| farmer_id | BIGINT | FK ke users |
| gross_amount | DECIMAL(12,2) | NOT NULL |
| deduction_amount | DECIMAL(12,2) | DEFAULT 0 |
| net_amount | DECIMAL(12,2) | NOT NULL |
| status | ENUM | pending, processing, paid, failed |
| paid_at | DATETIME | NULLABLE |

**Business Rules:**

- Payout kolektif dihubungkan ke `collective_batch_item_id`.
- Payout marketplace dihubungkan ke `order_item_id`.
- Tepat satu sumber transaksi harus terisi.
- `gross_amount` dihitung dari jumlah yang diterima dikalikan harga per satuan.
- `deduction_amount` menyimpan potongan jika ada.
- `net_amount` adalah nominal akhir yang menjadi hak petani.
- Total payout tidak boleh melebihi dana yang tersedia untuk distribusi.

---

## 4. Relationship Explanation

### 4.1 User Relationships

- Satu user dapat memiliki satu farmer profile atau satu buyer profile sesuai role.
- Satu petani dapat membuat banyak harvest plans.
- Satu petani dapat membuat banyak product listings.
- Satu pembeli dapat membuat banyak buyer demands.
- Satu pembeli dapat membuat banyak orders.

### 4.2 Collective Order Relationships

- Satu buyer demand memiliki satu collective batch.
- Satu collective batch dapat memiliki banyak collective batch items.
- Setiap collective batch item berasal dari satu harvest plan.
- Satu harvest plan dapat memiliki beberapa alokasi kontribusi.
- Setiap collective batch item dapat memiliki satu agreement.
- Satu buyer demand memiliki satu catatan pembayaran akhir.

### 4.3 Direct Marketplace Relationships

- Satu product listing dapat muncul pada banyak order items.
- Satu order dapat memiliki banyak order items.
- Setiap order item mengacu pada satu product listing.
- Setiap order memiliki satu catatan pembayaran.

### 4.4 Financial Relationships

- Satu payment dapat memiliki beberapa catatan refund.
- Satu payment dapat memiliki beberapa catatan payout.
- Payout kolektif mengacu pada kontribusi petani.
- Payout marketplace mengacu pada item pesanan.
- Setiap payout terhubung ke akun petani penerima.

---

## 5. Important Business Rules

### 5.1 Collective Order Pricing

Harga ditentukan oleh pembeli ketika membuat permintaan.

Contoh:

- Komoditas: Cabai merah.
- Kebutuhan: 1.000 kg.
- Harga pembeli: Rp10.000/kg.

Seluruh petani yang bergabung dalam permintaan tersebut menggunakan harga Rp10.000/kg.

Petani tidak dapat menentukan harga kolektif sendiri.

### 5.2 Collective Order Deadline

Sistem menutup penerimaan kontribusi ketika:
- Kebutuhan telah terpenuhi; atau
- Deadline telah berakhir.

Jika deadline berakhir sebelum kebutuhan terpenuhi, sistem menghitung jumlah yang berhasil dipenuhi dan jumlah yang tidak terpenuhi.

### 5.3 Refund Calculation

Rumus:

`Jumlah tidak terpenuhi = Jumlah kebutuhan - Jumlah terpenuhi`

`Refund = Jumlah tidak terpenuhi × Harga pembeli`

Contoh:

| Description | Quantity |
|---|---:|
| Kebutuhan pembeli | 1.000 kg |
| Berhasil dipenuhi | 900 kg |
| Tidak terpenuhi | 100 kg |
| Harga pembeli | Rp10.000/kg |
| Nilai refund | Rp1.000.000 |

### 5.4 Farmer Payout Calculation

Rumus:

`Gross payout = Accepted quantity × Buyer price`

`Net payout = Gross payout - Deduction`

Contoh:

| Farmer | Accepted Quantity | Gross Payout |
|---|---:|---:|
| Petani A | 400 kg | Rp4.000.000 |
| Petani B | 300 kg | Rp3.000.000 |
| Petani C | 200 kg | Rp2.000.000 |
| **Total** | **900 kg** | **Rp9.000.000** |

### 5.5 Separate Stock Management

FarmBridge memiliki dua sumber stok yang berbeda.

| Stock Source | Table | Used For |
|---|---|---|
| Collective Stock | harvest_plans | Kontribusi Collective Order |
| Marketplace Stock | product_listings | Penjualan langsung |

Aturan:
- Alokasi Collective Order mengurangi `harvest_plans.available_quantity`.
- Pembelian marketplace mengurangi `product_listings.available_quantity`.
- Kedua stok tidak boleh saling mengurangi.
- Setiap perubahan stok harus menggunakan database transaction.

### 5.6 Data Integrity

- Email pengguna harus unik.
- Setiap profil hanya terhubung ke satu akun.
- Kuantitas dan harga menggunakan tipe `DECIMAL`.
- Kuantitas tidak boleh bernilai negatif.
- Alokasi tidak boleh melebihi stok tersedia.
- Pembelian tidak boleh melebihi stok marketplace.
- Payment, refund, dan payout harus memiliki referensi unik.
- Perubahan status transaksi harus dicatat.
- Data transaksi tidak dihapus secara permanen tanpa aturan yang jelas.

---

## 6. Implementation Notes

Implementasi menggunakan Laravel dan MySQL (XAMPP local development).

1. Gunakan Laravel Migration untuk seluruh tabel.
2. Gunakan Eloquent Model untuk setiap entitas.
3. Gunakan foreign key untuk relasi (InnoDB engine di MySQL secara default mendukung foreign keys).
4. Gunakan `decimal` untuk harga dan kuantitas.
5. Gunakan database transaction untuk alokasi dan pembelian stok.
6. Gunakan row locking (`lockForUpdate`) ketika melakukan perubahan stok secara bersamaan.
7. Gunakan Laravel Policy atau Gate untuk pembatasan akses.
8. Gunakan Filament v3 untuk administrasi internal.
9. Gunakan Livewire dan Blade untuk antarmuka petani dan pembeli.
10. Gunakan Laravel Queue (database driver bawaan MySQL) untuk pekerjaan latar belakang jika diperlukan tanpa perlu tool tambahan.

---

## 7. Important Development Notes

ERD ini merupakan rancangan konseptual untuk MVP FarmBridge. Beberapa detail implementasi dapat disesuaikan ketika proses migration dimulai.

Hal yang harus diperhatikan:

- `match_recommendations` hanya menyimpan rekomendasi, bukan kontribusi final.
- `collective_batch_items` menyimpan kontribusi aktual.
- `accepted_quantity` menjadi dasar perhitungan pembayaran petani.
- `buyer_demands.buyer_price` menjadi sumber harga untuk seluruh kontribusi kolektif.
- `product_listings` memiliki stok mandiri yang terpisah dari `harvest_plans`.
- `payments`, `refunds`, dan `farmer_payouts` harus memiliki pencatatan yang konsisten.

Untuk MVP, pembayaran dan refund dapat dimulai dari pencatatan simulasi. Integrasi payment gateway dan transfer payout otomatis dapat dikembangkan setelah alur bisnis stabil.

---

**End of Document — FarmBridge ERD v2.0**

