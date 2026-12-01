<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\FarmerProfile;
use App\Models\BuyerProfile;
use App\Models\Commodity;
use App\Models\PriceReference;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Admin
        User::create([
            'name' => 'Admin FarmBridge',
            'email' => 'admin@farmbridge.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);

        // 2. Farmer 1
        $farmerUser = User::create([
            'name' => 'Pak Budi Santoso',
            'email' => 'petani@farmbridge.com',
            'password' => Hash::make('password'),
            'role' => 'farmer',
        ]);

        FarmerProfile::create([
            'user_id' => $farmerUser->id,
            'farm_name' => 'Kelompok Tani Makmur Sejahtera',
            'address' => 'Jl. Agrowisata No. 12',
            'village' => 'Cikole',
            'district' => 'Lembang',
            'city' => 'Bandung Barat',
            'province' => 'Jawa Barat',
            'phone' => '081234567890',
        ]);

        // 2b. Farmer 2 (untuk membuktikan petani hanya melihat barang jualannya sendiri)
        $farmerUser2 = User::create([
            'name' => 'Bu Siti Rahayu',
            'email' => 'siti@farmbridge.com',
            'password' => Hash::make('password'),
            'role' => 'farmer',
        ]);

        FarmerProfile::create([
            'user_id' => $farmerUser2->id,
            'farm_name' => 'Kebun Segar Ciwidey',
            'address' => 'Jl. Raya Ciwidey KM 18',
            'village' => 'Alam Endah',
            'district' => 'Rancabali',
            'city' => 'Kabupaten Bandung',
            'province' => 'Jawa Barat',
            'phone' => '081398765432',
        ]);

        // 3. Buyer
        $buyerUser = User::create([
            'name' => 'Restoran Nusantara Rasa',
            'email' => 'buyer@farmbridge.com',
            'password' => Hash::make('password'),
            'role' => 'buyer',
        ]);

        BuyerProfile::create([
            'user_id' => $buyerUser->id,
            'business_name' => 'PT Nusantara Rasa Kuliner',
            'business_type' => 'Restoran & Catering',
            'address' => 'Jl. Sudirman No. 45',
            'phone' => '089876543210',
        ]);

        // 4. Commodities
        $commodities = [
            [
                'name' => 'Cabai Merah Keriting',
                'slug' => 'cabai-merah-keriting',
                'unit' => 'kg',
                'description' => 'Cabai merah keriting kualitas segar pilihan.',
                'price' => 35000,
            ],
            [
                'name' => 'Tomat Sayur',
                'slug' => 'tomat-sayur',
                'unit' => 'kg',
                'description' => 'Tomat merah segar cocok untuk pasokan restoran.',
                'price' => 12000,
            ],
            [
                'name' => 'Bawang Merah Brebes',
                'slug' => 'bawang-merah-brebes',
                'unit' => 'kg',
                'description' => 'Bawang merah Brebes kualitas super kering.',
                'price' => 38000,
            ],
            [
                'name' => 'Kentang Granola',
                'slug' => 'kentang-granola',
                'unit' => 'kg',
                'description' => 'Kentang granola mutu Grade A ukuran seragam.',
                'price' => 18000,
            ],
            [
                'name' => 'Jagung Manis',
                'slug' => 'jagung-manis',
                'unit' => 'kg',
                'description' => 'Jagung manis segar baru dipetik.',
                'price' => 9000,
            ],
        ];

        $createdCommodities = [];
        foreach ($commodities as $item) {
            $price = $item['price'];
            unset($item['price']);

            $commodity = Commodity::create($item);
            $createdCommodities[$item['slug']] = $commodity;

            PriceReference::create([
                'commodity_id' => $commodity->id,
                'price' => $price,
                'market_location' => 'Pasar Induk Kramat Jati',
                'source' => 'Pusat Informasi Harga Pangan Strategis (PIHPS)',
                'recorded_at' => now()->toDateString(),
            ]);
        }

        // 5. Harvest Plans (Rencana Panen Petani Pak Budi)
        $hpCabai = \App\Models\HarvestPlan::create([
            'farmer_id' => $farmerUser->id,
            'commodity_id' => $createdCommodities['cabai-merah-keriting']->id,
            'estimated_quantity' => 800,
            'available_quantity' => 400,
            'estimated_harvest_date' => now()->addDays(10)->toDateString(),
            'grade' => 'Grade A',
            'notes' => 'Panen cabai merah keriting dari kebun blok barat, siap petik segar.',
            'status' => 'partially_allocated',
        ]);

        $hpTomat = \App\Models\HarvestPlan::create([
            'farmer_id' => $farmerUser->id,
            'commodity_id' => $createdCommodities['tomat-sayur']->id,
            'estimated_quantity' => 1200,
            'available_quantity' => 1200,
            'estimated_harvest_date' => now()->addDays(14)->toDateString(),
            'grade' => 'Grade A',
            'notes' => 'Tomat ceri dan sayur kualitas ekspor.',
            'status' => 'published',
        ]);

        $hpSitiCabai = \App\Models\HarvestPlan::create([
            'farmer_id' => $farmerUser2->id,
            'commodity_id' => $createdCommodities['cabai-merah-keriting']->id,
            'estimated_quantity' => 500,
            'available_quantity' => 300,
            'estimated_harvest_date' => now()->addDays(5)->toDateString(),
            'grade' => 'Grade A',
            'notes' => 'Cabai keriting segar dari kebun Ciwidey.',
            'status' => 'partially_allocated',
        ]);

        // 6. Direct Marketplace Listings (Terpisah per Petani)
        \App\Models\ProductListing::create([
            'farmer_id' => $farmerUser->id,
            'commodity_id' => $createdCommodities['cabai-merah-keriting']->id,
            'title' => 'Cabai Merah Keriting Petik Segar Lembang',
            'description' => 'Dipetik langsung saat pesanan masuk. Tingkat kepedasan tinggi, warna merah menyala, tanpa pestisida berlebih.',
            'price_per_unit' => 34000,
            'initial_quantity' => 300,
            'available_quantity' => 250,
            'grade' => 'Grade A',
            'harvest_date' => now()->subDays(1)->toDateString(),
            'status' => 'active',
        ]);

        \App\Models\ProductListing::create([
            'farmer_id' => $farmerUser->id,
            'commodity_id' => $createdCommodities['tomat-sayur']->id,
            'title' => 'Tomat Merah Segar Pilihan Restoran',
            'description' => 'Ukuran seragam, tekstur padat, cocok untuk jus, bumbu saus restoran, atau lalapan segar.',
            'price_per_unit' => 11500,
            'initial_quantity' => 600,
            'available_quantity' => 520,
            'grade' => 'Grade A',
            'harvest_date' => now()->toDateString(),
            'status' => 'active',
        ]);

        \App\Models\ProductListing::create([
            'farmer_id' => $farmerUser2->id,
            'commodity_id' => $createdCommodities['kentang-granola']->id,
            'title' => 'Kentang Granola Dataran Tinggi Ciwidey',
            'description' => 'Kulit bersih mulus, kadar pati ideal untuk olahan kentang goreng, sayur sop, atau donat kentang.',
            'price_per_unit' => 17500,
            'initial_quantity' => 500,
            'available_quantity' => 450,
            'grade' => 'Grade A',
            'harvest_date' => now()->subDays(2)->toDateString(),
            'status' => 'active',
        ]);

        \App\Models\ProductListing::create([
            'farmer_id' => $farmerUser2->id,
            'commodity_id' => $createdCommodities['bawang-merah-brebes']->id,
            'title' => 'Bawang Merah Kering Super Grade A',
            'description' => 'Bawang merah kering pilihan langsung dari kebun Bu Siti, aroma harum dan tahan simpan.',
            'price_per_unit' => 37000,
            'initial_quantity' => 250,
            'available_quantity' => 250,
            'grade' => 'Grade A',
            'harvest_date' => now()->subDay()->toDateString(),
            'status' => 'active',
        ]);

        \App\Models\ProductListing::create([
            'farmer_id' => $farmerUser->id,
            'commodity_id' => $createdCommodities['jagung-manis']->id,
            'title' => 'Jagung Manis Madu Pipil Renyah',
            'description' => 'Biji jagung rapat dan manis alami, dipanen pagi hari langsung dari kebun Lembang.',
            'price_per_unit' => 8500,
            'initial_quantity' => 400,
            'available_quantity' => 400,
            'grade' => 'Grade A',
            'harvest_date' => now()->toDateString(),
            'status' => 'active',
        ]);

        // 7. Collective Orders (Permintaan Pembeli Partai Besar)
        $demand1 = \App\Models\BuyerDemand::create([
            'buyer_id' => $buyerUser->id,
            'commodity_id' => $createdCommodities['cabai-merah-keriting']->id,
            'required_quantity' => 1000,
            'fulfilled_quantity' => 650,
            'buyer_price' => 35000,
            'required_grade' => 'Grade A',
            'needed_date' => now()->addDays(7)->toDateString(),
            'deadline_at' => now()->addDays(4),
            'delivery_location' => 'Gudang Pusat PT Nusantara Rasa, Jl. Soekarno-Hatta No. 108, Bandung',
            'status' => 'partially_fulfilled',
        ]);

        $batch1 = \App\Models\CollectiveBatch::create([
            'buyer_demand_id' => $demand1->id,
            'batch_code' => 'BATCH-CMK-' . date('Ymd') . '-01',
            'total_quantity' => 650,
            'status' => 'collecting',
        ]);

        // Item 1: Status 'packing' (Sedang Dikemas oleh Petani)
        $batchItem1 = \App\Models\CollectiveBatchItem::create([
            'collective_batch_id' => $batch1->id,
            'harvest_plan_id' => $hpCabai->id,
            'contributed_quantity' => 250,
            'accepted_quantity' => 250,
            'unit_price' => 35000,
            'status' => 'packing',
            'accepted_at' => now()->subDays(2),
            'packed_at' => now()->subHours(6),
        ]);

        \App\Models\Agreement::create([
            'collective_batch_item_id' => $batchItem1->id,
            'status' => 'accepted',
            'confirmed_at' => now()->subDays(2),
            'notes' => 'Disetujui pembeli, petani sedang mengemas panen.',
        ]);

        // Item 2: Status 'packing' HARI KE-11 (Mendapat PERINGATAN SLA >10 hari segera kirim!)
        \App\Models\CollectiveBatchItem::create([
            'collective_batch_id' => $batch1->id,
            'harvest_plan_id' => $hpCabai->id,
            'contributed_quantity' => 100,
            'accepted_quantity' => 100,
            'unit_price' => 35000,
            'status' => 'packing',
            'accepted_at' => now()->subDays(11), // 11 hari lalu -> Trigger Peringatan
            'packed_at' => now()->subDays(11),
        ]);

        // Item 4: Status 'shipped' dari Bu Siti (Sudah Dikirim, siap Pembeli klik 'Sudah Diterima')
        \App\Models\CollectiveBatchItem::create([
            'collective_batch_id' => $batch1->id,
            'harvest_plan_id' => $hpSitiCabai->id,
            'contributed_quantity' => 200,
            'accepted_quantity' => 200,
            'unit_price' => 35000,
            'status' => 'shipped',
            'accepted_at' => now()->subDays(4),
            'packed_at' => now()->subDays(2),
            'shipped_at' => now()->subDay(),
        ]);

        // Item 5: Status 'completed' (Sudah Selesai & Uang Sudah Masuk ke Petani)
        $completedItem = \App\Models\CollectiveBatchItem::create([
            'collective_batch_id' => $batch1->id,
            'harvest_plan_id' => $hpCabai->id,
            'contributed_quantity' => 100,
            'accepted_quantity' => 100,
            'unit_price' => 35000,
            'status' => 'completed',
            'accepted_at' => now()->subDays(8),
            'packed_at' => now()->subDays(6),
            'shipped_at' => now()->subDays(4),
        ]);

        \App\Models\FarmerPayout::create([
            'payment_id' => null,
            'collective_batch_item_id' => $completedItem->id,
            'order_item_id' => null,
            'farmer_id' => $farmerUser->id,
            'gross_amount' => 100 * 35000,
            'deduction_amount' => 0,
            'net_amount' => 100 * 35000,
            'status' => 'paid',
            'paid_at' => now()->subDays(3),
        ]);

        // Permintaan kedua (belum terisi / open)
        $demand2 = \App\Models\BuyerDemand::create([
            'buyer_id' => $buyerUser->id,
            'commodity_id' => $createdCommodities['bawang-merah-brebes']->id,
            'required_quantity' => 600,
            'fulfilled_quantity' => 0,
            'buyer_price' => 38000,
            'required_grade' => 'Grade Super',
            'needed_date' => now()->addDays(12)->toDateString(),
            'deadline_at' => now()->addDays(6),
            'delivery_location' => 'Dapur Sentral Restoran Nusantara Rasa, Kota Bandung',
            'status' => 'open',
        ]);

        \App\Models\CollectiveBatch::create([
            'buyer_demand_id' => $demand2->id,
            'batch_code' => 'BATCH-BMB-' . date('Ymd') . '-02',
            'total_quantity' => 0,
            'status' => 'collecting',
        ]);
    }
}

