<?php

namespace Tests\Feature;

use App\Models\BuyerDemand;
use App\Models\CollectiveBatchItem;
use App\Models\Commodity;
use App\Models\FarmerPayout;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PriceReference;
use App\Models\ProductListing;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CollectiveOrderWorkflowTest extends TestCase
{
    use DatabaseTransactions;

    public function test_full_collective_order_direct_to_packing_until_buyer_payout(): void
    {
        $budi = User::where('email', 'petani@farmbridge.com')->firstOrFail();
        $buyer = User::where('email', 'buyer@farmbridge.com')->firstOrFail();
        $admin = User::where('email', 'admin@farmbridge.com')->firstOrFail();
        $commodity = Commodity::where('is_active', true)->firstOrFail();

        // 0. Pembeli buat permintaan kolektif baru
        $this->actingAs($buyer)->post(route('farmbridge.create-demand'), [
            'commodity_id' => $commodity->id,
            'required_quantity' => 500,
            'buyer_price' => 30000,
            'needed_date' => now()->addDays(7)->toDateString(),
            'delivery_location' => 'Gudang Nusantara Bandung',
            'required_grade' => 'Grade A',
        ])->assertSessionHas('success');

        $demand = BuyerDemand::latest('id')->firstOrFail();
        $initialFulfilled = (float) $demand->fulfilled_quantity;

        // 1. Petani ikut kolektif -> LANGSUNG status 'packing', kuota langsung bertambah & SLA timer aktif
        $this->actingAs($budi)->post(route('farmbridge.contribute'), [
            'demand_id' => $demand->id,
            'contributed_quantity' => 50,
        ])->assertSessionHas('success');

        $item = CollectiveBatchItem::whereHas('collectiveBatch', function ($q) use ($demand) {
            $q->where('buyer_demand_id', $demand->id);
        })->latest('id')->firstOrFail();

        $this->assertEquals('packing', $item->status);
        $this->assertEquals(50, (float) $item->accepted_quantity);
        $this->assertNotNull($item->accepted_at);
        $this->assertNotNull($item->packed_at);
        $this->assertEquals($initialFulfilled + 50, (float) $demand->fresh()->fulfilled_quantity);

        // 2. Petani ubah status -> 'shipped' (Sedang Dikirim)
        $this->actingAs($budi)->post(route('farmbridge.ship-contribution'), [
            'item_id' => $item->id,
        ])->assertSessionHas('success');

        $item->refresh();
        $this->assertEquals('shipped', $item->status);
        $this->assertNotNull($item->shipped_at);

        // 3a. Admin tidak boleh memicu pencairan dana (diblokir middleware role:buyer)
        $this->actingAs($admin)->post(route('farmbridge.confirm-receipt'), [
            'item_id' => $item->id,
        ])->assertSessionHas('error');
        $this->assertEquals('shipped', $item->fresh()->status);

        // 3b. Pembeli klik "Sudah Diterima" -> status 'completed' & FarmerPayout otomatis 'paid' ke petani
        $this->actingAs($buyer)->post(route('farmbridge.confirm-receipt'), [
            'item_id' => $item->id,
        ])->assertSessionHas('success');

        $item->refresh();
        $this->assertEquals('completed', $item->status);

        $payout = FarmerPayout::where('collective_batch_item_id', $item->id)->first();
        $this->assertNotNull($payout);
        $this->assertEquals('paid', $payout->status);
        $this->assertEquals($budi->id, $payout->farmer_id);
        $this->assertEquals(50 * (float) $demand->buyer_price, (float) $payout->net_amount);
    }

    public function test_sla_10_day_warning_and_14_day_auto_cancel_from_packing(): void
    {
        $budi = User::where('email', 'petani@farmbridge.com')->firstOrFail();
        $buyer = User::where('email', 'buyer@farmbridge.com')->firstOrFail();
        $commodity = Commodity::where('is_active', true)->firstOrFail();

        $this->actingAs($buyer)->post(route('farmbridge.create-demand'), [
            'commodity_id' => $commodity->id,
            'required_quantity' => 400,
            'buyer_price' => 25000,
            'needed_date' => now()->addDays(10)->toDateString(),
            'delivery_location' => 'Gudang Nusantara Bandung',
        ])->assertSessionHas('success');

        $demand = BuyerDemand::latest('id')->firstOrFail();

        $this->actingAs($budi)->post(route('farmbridge.contribute'), [
            'demand_id' => $demand->id,
            'contributed_quantity' => 80,
        ])->assertSessionHas('success');

        $item = CollectiveBatchItem::whereHas('collectiveBatch', function ($q) use ($demand) {
            $q->where('buyer_demand_id', $demand->id);
        })->latest('id')->firstOrFail();

        $fulfilledAfterContribute = (float) $demand->fresh()->fulfilled_quantity;

        // Simulasi hari ke-11 -> harus muncul peringatan kirim
        $this->actingAs($budi)->post(route('farmbridge.simulate-sla'), [
            'item_id' => $item->id,
            'days' => 11,
        ])->assertRedirect();

        $item->refresh();
        $this->assertTrue($item->isWarningPeriod());
        $this->assertFalse($item->isAutoCancelPeriod());

        $responseH11 = $this->actingAs($budi)->get('/');
        $responseH11->assertStatus(200);
        $responseH11->assertSee('PERINGATAN H+11');
        $this->assertEquals('packing', $item->fresh()->status);

        // Simulasi hari ke-14 -> membuka '/' otomatis membatalkan dan mengembalikan kuota
        $this->actingAs($budi)->post(route('farmbridge.simulate-sla'), [
            'item_id' => $item->id,
            'days' => 14,
        ])->assertRedirect();

        $responseH14 = $this->actingAs($budi)->get('/');
        $responseH14->assertStatus(200);
        $responseH14->assertSee('DIBATALKAN OTOMATIS');

        $item->refresh();
        $this->assertEquals('auto_cancelled', $item->status);
        $this->assertNotNull($item->cancelled_at);
        $this->assertEquals($fulfilledAfterContribute - 80, (float) $demand->fresh()->fulfilled_quantity);
    }

    public function test_farmer_cannot_buy_only_sees_own_listings_and_has_crud(): void
    {
        $budi = User::where('email', 'petani@farmbridge.com')->firstOrFail();
        $siti = User::where('email', 'siti@farmbridge.com')->firstOrFail();
        $buyer = User::where('email', 'buyer@farmbridge.com')->firstOrFail();
        $commodity = Commodity::where('is_active', true)->firstOrFail();

        $budiProduct = ProductListing::where('farmer_id', $budi->id)->firstOrFail();
        $sitiProduct = ProductListing::where('farmer_id', $siti->id)->firstOrFail();

        // Login sebagai Pak Budi -> hanya melihat produk Pak Budi dan tidak bisa beli
        $budiView = $this->actingAs($budi)->get('/');
        $budiView->assertStatus(200);
        $budiView->assertSee($budiProduct->title);
        $budiView->assertDontSee($sitiProduct->title);
        $budiView->assertDontSee('Beli Sekarang');

        $orderCountBefore = Order::count();
        $this->actingAs($budi)->post(route('farmbridge.buy'), [
            'product_id' => $sitiProduct->id,
            'quantity' => 5,
            'delivery_address' => 'Alamat Test',
        ])->assertSessionHas('error');
        $this->assertEquals($orderCountBefore, Order::count());

        // Pak Budi CREATE barang jualan baru
        $this->actingAs($budi)->post(route('farmbridge.create-listing'), [
            'commodity_id' => $commodity->id,
            'title' => 'Cabai Rawit Super Pak Budi',
            'price_per_unit' => 42000,
            'initial_quantity' => 120,
            'grade' => 'Grade A',
            'description' => 'Segar petik pagi.',
        ])->assertSessionHas('success');

        $newListing = ProductListing::where('title', 'Cabai Rawit Super Pak Budi')->firstOrFail();
        $this->assertEquals($budi->id, $newListing->farmer_id);

        // Pak Budi UPDATE barang jualan miliknya
        $this->actingAs($budi)->post(route('farmbridge.update-listing'), [
            'listing_id' => $newListing->id,
            'commodity_id' => $commodity->id,
            'title' => 'Cabai Rawit Super Pak Budi (Updated)',
            'price_per_unit' => 45000,
            'available_quantity' => 150,
            'grade' => 'Grade A+',
            'description' => 'Update stok.',
            'status' => 'active',
        ])->assertSessionHas('success');

        $this->assertEquals('Cabai Rawit Super Pak Budi (Updated)', $newListing->fresh()->title);
        $this->assertEquals(45000, (float) $newListing->fresh()->price_per_unit);

        // Pak Budi TIDAK boleh update atau delete produk milik Bu Siti
        $this->actingAs($budi)->post(route('farmbridge.update-listing'), [
            'listing_id' => $sitiProduct->id,
            'commodity_id' => $commodity->id,
            'title' => 'Hack Siti Product',
            'price_per_unit' => 1000,
            'available_quantity' => 1,
            'status' => 'active',
        ])->assertSessionHas('error');
        $this->assertNotEquals('Hack Siti Product', $sitiProduct->fresh()->title);

        $this->actingAs($budi)->post(route('farmbridge.delete-listing'), [
            'listing_id' => $sitiProduct->id,
        ])->assertSessionHas('error');
        $this->assertNotNull(ProductListing::find($sitiProduct->id));

        // Pak Budi DELETE barang jualan miliknya sendiri
        $this->actingAs($budi)->post(route('farmbridge.delete-listing'), [
            'listing_id' => $newListing->id,
        ])->assertSessionHas('success');
        $this->assertNull(ProductListing::find($newListing->id));

        // Login sebagai Bu Siti -> hanya lihat produk Bu Siti
        $sitiView = $this->actingAs($siti)->get('/');
        $sitiView->assertStatus(200);
        $sitiView->assertSee($sitiProduct->title);
        $sitiView->assertDontSee($budiProduct->title);

        // Login sebagai Pembeli -> melihat semua produk dan bisa beli
        $buyerView = $this->actingAs($buyer)->get('/');
        $buyerView->assertStatus(200);
        $buyerView->assertSee($budiProduct->title);
        $buyerView->assertSee($sitiProduct->title);
        $buyerView->assertSee('Beli Sekarang');
    }

    public function test_admin_can_manage_commodities_prices_and_monitor_platform(): void
    {
        $buyer = User::where('email', 'buyer@farmbridge.com')->firstOrFail();
        $admin = User::where('email', 'admin@farmbridge.com')->firstOrFail();

        // Non-admin tidak boleh kelola komoditas
        $this->actingAs($buyer)->post(route('farmbridge.admin.commodities.store'), [
            'name' => 'Wortel Uji',
            'unit' => 'kg',
        ])->assertSessionHas('error');

        // Login sebagai Admin
        $adminView = $this->actingAs($admin)->get('/');
        $adminView->assertStatus(200);
        $adminView->assertSee('Panel Kelola & Monitoring Admin');

        // Admin tambah komoditas + harga acuan awal
        $this->actingAs($admin)->post(route('farmbridge.admin.commodities.store'), [
            'name' => 'Wortel Brastagi',
            'unit' => 'kg',
            'description' => 'Wortel segar manis dataran tinggi.',
            'initial_price' => 14000,
        ])->assertSessionHas('success');

        $commodity = Commodity::where('name', 'Wortel Brastagi')->firstOrFail();
        $this->assertTrue($commodity->is_active);
        $this->assertDatabaseHas('price_references', [
            'commodity_id' => $commodity->id,
            'price' => 14000,
        ]);

        // Admin ubah komoditas
        $this->actingAs($admin)->post(route('farmbridge.admin.commodities.update'), [
            'commodity_id' => $commodity->id,
            'name' => 'Wortel Brastagi Super',
            'unit' => 'kg',
            'description' => 'Kualitas ekspor.',
        ])->assertSessionHas('success');
        $this->assertEquals('Wortel Brastagi Super', $commodity->fresh()->name);

        // Admin toggle nonaktifkan
        $this->actingAs($admin)->post(route('farmbridge.admin.commodities.toggle'), [
            'commodity_id' => $commodity->id,
        ])->assertSessionHas('success');
        $this->assertFalse($commodity->fresh()->is_active);

        // Admin tambah referensi harga baru
        $this->actingAs($admin)->post(route('farmbridge.admin.prices.store'), [
            'commodity_id' => $commodity->id,
            'price' => 15500,
            'market_location' => 'Pasar Induk Caringin',
            'source' => 'Admin FarmBridge',
        ])->assertSessionHas('success');
        $this->assertEquals(2, PriceReference::where('commodity_id', $commodity->id)->count());
    }

    public function test_guest_cannot_see_collective_order_and_sla_warning_is_scoped_to_affected_farmer_only(): void
    {
        $budi = User::where('email', 'petani@farmbridge.com')->firstOrFail();
        $siti = User::where('email', 'siti@farmbridge.com')->firstOrFail();
        $buyer = User::where('email', 'buyer@farmbridge.com')->firstOrFail();
        $admin = User::where('email', 'admin@farmbridge.com')->firstOrFail();
        $commodity = Commodity::where('is_active', true)->firstOrFail();

        // Guest tidak boleh melihat Collective Order maupun peringatan SLA
        $guestView = $this->get('/');
        $guestView->assertStatus(200);
        $guestView->assertDontSee('Collective Order (Partai Besar)');
        $guestView->assertDontSee('Permintaan Kolektif (Urun Pasok)');
        $guestView->assertDontSee('Peringatan Pengiriman SLA');

        // Buat item H+11 khusus milik Pak Budi
        $this->actingAs($buyer)->post(route('farmbridge.create-demand'), [
            'commodity_id' => $commodity->id,
            'required_quantity' => 300,
            'buyer_price' => 28000,
            'needed_date' => now()->addDays(7)->toDateString(),
            'delivery_location' => 'Gudang Nusantara Bandung',
        ])->assertSessionHas('success');

        $demand = BuyerDemand::latest('id')->firstOrFail();

        $this->actingAs($budi)->post(route('farmbridge.contribute'), [
            'demand_id' => $demand->id,
            'contributed_quantity' => 30,
        ])->assertSessionHas('success');

        $budiItem = CollectiveBatchItem::whereHas('collectiveBatch', function ($q) use ($demand) {
            $q->where('buyer_demand_id', $demand->id);
        })->latest('id')->firstOrFail();

        $this->actingAs($budi)->post(route('farmbridge.simulate-sla'), [
            'item_id' => $budiItem->id,
            'days' => 11,
        ])->assertRedirect();

        // Pak Budi melihat peringatan SLA
        $budiView = $this->actingAs($budi)->get('/');
        $budiView->assertStatus(200);
        $budiView->assertSee('Peringatan Pengiriman SLA');

        // Pembeli dan Admin tidak melihat banner peringatan SLA milik Pak Budi
        $buyerView = $this->actingAs($buyer)->get('/');
        $buyerView->assertStatus(200);
        $buyerView->assertDontSee('Peringatan Pengiriman SLA');

        $adminView = $this->actingAs($admin)->get('/');
        $adminView->assertStatus(200);
        $adminView->assertDontSee('Peringatan Pengiriman SLA');

        // Bu Siti (jika tidak punya item >10 hari) tidak melihat peringatan SLA milik Pak Budi
        $sitiHasOverdue = CollectiveBatchItem::whereHas('harvestPlan', function ($q) use ($siti) {
            $q->where('farmer_id', $siti->id);
        })
            ->whereIn('status', ['accepted', 'packing'])
            ->whereNotNull('accepted_at')
            ->where('accepted_at', '<=', now()->subDays(10))
            ->exists();

        if (!$sitiHasOverdue) {
            $sitiView = $this->actingAs($siti)->get('/');
            $sitiView->assertStatus(200);
            $sitiView->assertDontSee('Peringatan Pengiriman SLA');
        }
    }

    public function test_farmer_can_type_custom_commodity_name_when_creating_and_updating_listing(): void
    {
        $budi = User::where('email', 'petani@farmbridge.com')->firstOrFail();

        $this->actingAs($budi)->post(route('farmbridge.create-listing'), [
            'commodity_name' => 'Kangkung Hidroponik Uji',
            'commodity_unit' => 'ikat',
            'title' => 'Kangkung Segar Tanpa Pestisida',
            'price_per_unit' => 6000,
            'initial_quantity' => 75,
            'grade' => 'Grade A',
            'description' => 'Panen hidroponik pagi hari.',
        ])->assertSessionHas('success');

        $createdCommodity = Commodity::where('name', 'Kangkung Hidroponik Uji')->first();
        $this->assertNotNull($createdCommodity);
        $this->assertEquals('ikat', $createdCommodity->unit);

        $listing = ProductListing::where('title', 'Kangkung Segar Tanpa Pestisida')->firstOrFail();
        $this->assertEquals($createdCommodity->id, $listing->commodity_id);

        // Update dengan mengetik komoditas baru lainnya
        $this->actingAs($budi)->post(route('farmbridge.update-listing'), [
            'listing_id' => $listing->id,
            'commodity_name' => 'Bayam Merah Segar Uji',
            'commodity_unit' => 'ikat',
            'title' => 'Bayam Merah Hidroponik',
            'price_per_unit' => 7500,
            'available_quantity' => 60,
            'grade' => 'Grade A',
            'description' => 'Update komoditas.',
            'status' => 'active',
        ])->assertSessionHas('success');

        $updatedCommodity = Commodity::where('name', 'Bayam Merah Segar Uji')->first();
        $this->assertNotNull($updatedCommodity);
        $this->assertEquals($updatedCommodity->id, $listing->fresh()->commodity_id);
        $this->assertEquals('Bayam Merah Hidroponik', $listing->fresh()->title);
    }

    public function test_marketplace_direct_order_packing_shipped_and_buyer_confirmation_payout(): void
    {
        $budi = User::where('email', 'petani@farmbridge.com')->firstOrFail();
        $siti = User::where('email', 'siti@farmbridge.com')->firstOrFail();
        $buyer = User::where('email', 'buyer@farmbridge.com')->firstOrFail();

        $sitiProduct = ProductListing::where('farmer_id', $siti->id)
            ->where('available_quantity', '>=', 5)
            ->firstOrFail();

        // Pembeli membeli produk Bu Siti -> langsung masuk sebagai 'packing'
        $this->actingAs($buyer)->post(route('farmbridge.buy'), [
            'product_id' => $sitiProduct->id,
            'quantity' => 5,
            'delivery_address' => 'Dapur Sentral Restoran Nusantara',
        ])->assertSessionHas('success');

        $orderItem = OrderItem::where('product_listing_id', $sitiProduct->id)->latest('id')->firstOrFail();
        $order = $orderItem->order;

        $this->assertEquals('packing', $orderItem->status);
        $this->assertEquals('packing', $order->status);
        $this->assertNotNull($orderItem->packed_at);

        // Halaman Bu Siti menampilkan pesanan masuk dengan kode order-nya
        $sitiView = $this->actingAs($siti)->get('/');
        $sitiView->assertStatus(200);
        $sitiView->assertSee('Pesanan Pembelian');
        $sitiView->assertSee($order->order_code);

        // Pak Budi tidak boleh mengirim pesanan milik Bu Siti
        $this->actingAs($budi)->post(route('farmbridge.ship-order-item'), [
            'order_item_id' => $orderItem->id,
        ])->assertSessionHas('error');
        $this->assertEquals('packing', $orderItem->fresh()->status);

        // Bu Siti ubah status pesanan menjadi 'shipped'
        $this->actingAs($siti)->post(route('farmbridge.ship-order-item'), [
            'order_item_id' => $orderItem->id,
        ])->assertSessionHas('success');

        $orderItem->refresh();
        $this->assertEquals('shipped', $orderItem->status);
        $this->assertNotNull($orderItem->shipped_at);
        $this->assertEquals('shipped', $order->fresh()->status);

        // Pembeli klik Sudah Diterima -> status 'completed' & FarmerPayout otomatis masuk ke Bu Siti
        $this->actingAs($buyer)->post(route('farmbridge.confirm-order-receipt'), [
            'order_item_id' => $orderItem->id,
        ])->assertSessionHas('success');

        $orderItem->refresh();
        $this->assertEquals('completed', $orderItem->status);
        $this->assertEquals('completed', $order->fresh()->status);

        $payout = FarmerPayout::where('order_item_id', $orderItem->id)->first();
        $this->assertNotNull($payout);
        $this->assertEquals('paid', $payout->status);
        $this->assertEquals($siti->id, $payout->farmer_id);
        $this->assertEquals((float) $orderItem->subtotal, (float) $payout->net_amount);
    }
}
