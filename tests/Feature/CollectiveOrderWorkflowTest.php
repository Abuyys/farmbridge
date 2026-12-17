<?php

namespace Tests\Feature;

use App\Models\Agreement;
use App\Models\BuyerDemand;
use App\Models\CollectiveBatchItem;
use App\Models\Commodity;
use App\Models\FarmerPayout;
use App\Models\HarvestPlan;
use App\Models\MatchRecommendation;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PriceReference;
use App\Models\ProductListing;
use App\Models\Refund;
use App\Models\User;
use App\Services\QrisService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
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
        $responseH11->assertSee('SLA Shipping Warning:');
        $this->assertEquals('packing', $item->fresh()->status);

        // Simulasi hari ke-14 -> membuka '/' otomatis membatalkan dan mengembalikan kuota
        $this->actingAs($budi)->post(route('farmbridge.simulate-sla'), [
            'item_id' => $item->id,
            'days' => 14,
        ])->assertRedirect();

        $responseH14 = $this->actingAs($budi)->get('/');
        $responseH14->assertStatus(200);
        $responseH14->assertSee('dibatalkan otomatis');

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
        $budiView->assertDontSee('Buy Now');
        $budiView->assertDontSee('+ Cart');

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
        $buyerView->assertSee('Buy Now');
        $buyerView->assertSee('+ Cart');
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
        $adminView->assertSee('Admin Management &amp; Monitoring', false);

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
        $guestView->assertDontSee('SLA Shipping Warning:');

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
        $budiView->assertSee('SLA Shipping Warning:');

        // Pembeli dan Admin tidak melihat banner peringatan SLA milik Pak Budi
        $buyerView = $this->actingAs($buyer)->get('/');
        $buyerView->assertStatus(200);
        $buyerView->assertDontSee('SLA Shipping Warning:');

        $adminView = $this->actingAs($admin)->get('/');
        $adminView->assertStatus(200);
        $adminView->assertDontSee('SLA Shipping Warning:');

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
            $sitiView->assertDontSee('SLA Shipping Warning:');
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

        // Pembeli membeli produk Bu Siti -> menunggu pembayaran QRIS, lalu selesaikan pembayaran -> status 'packing'
        $this->actingAs($buyer)->post(route('farmbridge.buy'), [
            'product_id' => $sitiProduct->id,
            'quantity' => 5,
            'delivery_address' => 'Dapur Sentral Restoran Nusantara',
            'payment_method' => 'qris',
        ])->assertSessionHas('success');

        $orderItem = OrderItem::where('product_listing_id', $sitiProduct->id)->latest('id')->firstOrFail();
        $order = $orderItem->order;

        $this->assertEquals('pending', $orderItem->status);
        $this->actingAs($buyer)->post(route('farmbridge.payments.complete', $order->payment))->assertSessionHas('success');

        $orderItem->refresh();
        $order->refresh();
        $this->assertEquals('packing', $orderItem->status);
        $this->assertEquals('packing', $order->status);
        $this->assertNotNull($orderItem->packed_at);

        // Halaman Bu Siti menampilkan pesanan masuk dengan kode order-nya
        $sitiView = $this->actingAs($siti)->get('/');
        $sitiView->assertStatus(200);
        $sitiView->assertSee('Purchase Orders');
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
        $this->assertNotNull($payout->payment_id);
    }

    public function test_payments_are_recorded_on_marketplace_and_collective_orders_and_linked_to_payouts(): void
    {
        $budi = User::where('email', 'petani@farmbridge.com')->firstOrFail();
        $buyer = User::where('email', 'buyer@farmbridge.com')->firstOrFail();
        $commodity = Commodity::where('is_active', true)->firstOrFail();
        $listing = ProductListing::where('farmer_id', $budi->id)->where('available_quantity', '>=', 4)->firstOrFail();

        // 1. Pembelian Marketplace otomatis mencatat tabel payments dan tertaut ke FarmerPayout
        $this->actingAs($buyer)->post(route('farmbridge.buy'), [
            'product_id' => $listing->id,
            'quantity' => 4,
            'delivery_address' => 'Gudang Pembeli Test',
        ])->assertSessionHas('success');

        $orderItem = OrderItem::where('product_listing_id', $listing->id)->latest('id')->firstOrFail();
        $mktPayment = Payment::where('order_id', $orderItem->order_id)->first();
        $this->assertNotNull($mktPayment);
        $this->assertEquals('marketplace', $mktPayment->payment_type);
        $this->assertEquals('pending', $mktPayment->status);
        $this->actingAs($buyer)->post(route('farmbridge.payments.complete', $mktPayment))->assertSessionHas('success');
        $mktPayment->refresh();
        $this->assertEquals('paid', $mktPayment->status);
        $this->assertEquals((float) $orderItem->subtotal, (float) $mktPayment->amount);

        $this->actingAs($budi)->post(route('farmbridge.ship-order-item'), ['order_item_id' => $orderItem->id])->assertSessionHas('success');
        $this->actingAs($buyer)->post(route('farmbridge.confirm-order-receipt'), ['order_item_id' => $orderItem->id])->assertSessionHas('success');

        $mktPayout = FarmerPayout::where('order_item_id', $orderItem->id)->firstOrFail();
        $this->assertEquals($mktPayment->id, $mktPayout->payment_id);

        // 2. Collective Order otomatis mencatat Payment escrow & tertaut ke FarmerPayout
        $this->actingAs($buyer)->post(route('farmbridge.create-demand'), [
            'commodity_id' => $commodity->id,
            'required_quantity' => 200,
            'buyer_price' => 20000,
            'needed_date' => now()->addDays(7)->toDateString(),
            'delivery_location' => 'Gudang Kolektif',
        ])->assertSessionHas('success');

        $demand = BuyerDemand::latest('id')->firstOrFail();
        $colPayment = Payment::where('buyer_demand_id', $demand->id)->first();
        $this->assertNotNull($colPayment);
        $this->assertEquals('collective', $colPayment->payment_type);
        $this->actingAs($buyer)->post(route('farmbridge.payments.complete', $colPayment))->assertSessionHas('success');
        $this->assertEquals('paid', $colPayment->fresh()->status);
        $this->assertEquals(200 * (float) $demand->buyer_price, (float) $colPayment->amount);

        $this->actingAs($budi)->post(route('farmbridge.contribute'), [
            'demand_id' => $demand->id,
            'contributed_quantity' => 50,
        ])->assertSessionHas('success');

        $batchItem = CollectiveBatchItem::whereHas('collectiveBatch', fn ($q) => $q->where('buyer_demand_id', $demand->id))->latest('id')->firstOrFail();
        $this->actingAs($budi)->post(route('farmbridge.ship-contribution'), ['item_id' => $batchItem->id])->assertSessionHas('success');
        $this->actingAs($buyer)->post(route('farmbridge.confirm-receipt'), ['item_id' => $batchItem->id])->assertSessionHas('success');

        $colPayout = FarmerPayout::where('collective_batch_item_id', $batchItem->id)->firstOrFail();
        $this->assertEquals($colPayment->id, $colPayout->payment_id);
    }

    public function test_collective_demand_deadline_expiration_and_automatic_refund_calculation(): void
    {
        $budi = User::where('email', 'petani@farmbridge.com')->firstOrFail();
        $siti = User::where('email', 'siti@farmbridge.com')->firstOrFail();
        $buyer = User::where('email', 'buyer@farmbridge.com')->firstOrFail();
        $commodity = Commodity::where('is_active', true)->firstOrFail();

        // Pembeli buat permintaan 1000 kg (harga otomatis sistem = Acuan Pasar + Ongkir)
        $this->actingAs($buyer)->post(route('farmbridge.create-demand'), [
            'commodity_id' => $commodity->id,
            'required_quantity' => 1000,
            'needed_date' => now()->addDays(10)->toDateString(),
            'delivery_location' => 'Gudang Nusantara Bandung',
        ])->assertSessionHas('success');

        $demand = BuyerDemand::latest('id')->firstOrFail();
        $unitPrice = (float) $demand->buyer_price;
        $this->assertGreaterThan(0, $unitPrice);

        $payment = Payment::where('buyer_demand_id', $demand->id)->firstOrFail();
        $this->actingAs($buyer)->post(route('farmbridge.payments.complete', $payment))->assertSessionHas('success');
        $payment->refresh();
        $this->assertEquals(1000 * $unitPrice, (float) $payment->amount);

        // Petani berkontribusi 600 kg (kurang 400 kg)
        $this->actingAs($budi)->post(route('farmbridge.contribute'), [
            'demand_id' => $demand->id,
            'contributed_quantity' => 600,
        ])->assertSessionHas('success');

        $item = CollectiveBatchItem::whereHas('collectiveBatch', fn ($q) => $q->where('buyer_demand_id', $demand->id))->latest('id')->firstOrFail();

        // Simulasi deadline berakhir -> kunjungi '/' otomatis menutup demand & membuat Refund untuk 400 kg
        $this->actingAs($buyer)->post(route('farmbridge.simulate-deadline'), [
            'demand_id' => $demand->id,
        ])->assertSessionHas('success');

        $buyerView = $this->actingAs($buyer)->get('/');
        $buyerView->assertStatus(200);
        $buyerView->assertSee('Penutupan Deadline Kolektif:');

        $demand->refresh();
        $payment->refresh();
        $this->assertEquals('expired', $demand->status);
        $this->assertEquals('expired', $demand->collectiveBatch->status);
        $this->assertEquals('partially_refunded', $payment->status);

        $refunds = Refund::where('payment_id', $payment->id)->get();
        $this->assertCount(1, $refunds);
        $this->assertEquals(400 * $unitPrice, (float) $refunds->first()->amount);
        $this->assertEquals('completed', $refunds->first()->status);

        // Idempoten: kunjungi '/' lagi tidak menggandakan refund
        $this->actingAs($buyer)->get('/')->assertStatus(200);
        $this->assertEquals(1, Refund::where('payment_id', $payment->id)->count());

        // Petani tidak bisa ikut memasok demand yang sudah lewat deadline / expired
        $this->actingAs($siti)->post(route('farmbridge.contribute'), [
            'demand_id' => $demand->id,
            'contributed_quantity' => 100,
        ])->assertSessionHas('error');
        $this->assertEquals(600, (float) $demand->fresh()->fulfilled_quantity);

        // Jika pasokan 600 kg tadi kemudian terkena SLA auto-cancel H+14, selisih 600 kg ikut di-refund
        $this->actingAs($budi)->post(route('farmbridge.simulate-sla'), [
            'item_id' => $item->id,
            'days' => 14,
        ])->assertRedirect();

        $this->actingAs($buyer)->get('/')->assertStatus(200);

        $this->assertEquals('auto_cancelled', $item->fresh()->status);
        $this->assertEquals(0, (float) $demand->fresh()->fulfilled_quantity);
        $this->assertEquals('refunded', $payment->fresh()->status);
        $this->assertEquals(1000 * $unitPrice, (float) Refund::where('payment_id', $payment->id)->sum('amount'));
    }

    public function test_buyer_can_pay_escrow_for_unpaid_legacy_demand_and_view_payment_refund_history(): void
    {
        $buyer = User::where('email', 'buyer@farmbridge.com')->firstOrFail();
        $commodity = Commodity::where('is_active', true)->firstOrFail();

        $legacyDemand = BuyerDemand::create([
            'buyer_id' => $buyer->id,
            'commodity_id' => $commodity->id,
            'required_quantity' => 250,
            'fulfilled_quantity' => 0,
            'buyer_price' => 12000,
            'required_grade' => 'Grade A',
            'needed_date' => now()->addDays(6)->toDateString(),
            'deadline_at' => now()->addDays(3),
            'delivery_location' => 'Gudang Legacy Test',
            'status' => 'open',
        ]);

        // Bayar escrow untuk demand lama yang belum ada catatan payment lalu selesaikan pembayaran
        $this->actingAs($buyer)->post(route('farmbridge.pay-demand'), [
            'demand_id' => $legacyDemand->id,
        ])->assertSessionHas('success');

        $payment = Payment::where('buyer_demand_id', $legacyDemand->id)->first();
        $this->assertNotNull($payment);
        $this->actingAs($buyer)->post(route('farmbridge.payments.complete', $payment))->assertSessionHas('success');
        $this->assertEquals(250 * 12000, (float) $payment->amount);

        // Bayar ulang harus ditolak agar idempoten
        $this->actingAs($buyer)->post(route('farmbridge.pay-demand'), [
            'demand_id' => $legacyDemand->id,
        ])->assertSessionHas('error');

        // Dashboard pembeli menampilkan kartu riwayat pembayaran & refund
        $view = $this->actingAs($buyer)->get('/');
        $view->assertStatus(200);
        $view->assertSee('Payments &amp; Automatic Refunds', false);
        $view->assertSee($payment->payment_reference);
    }

    public function test_farmer_can_crud_harvest_plans_independently_and_other_farmer_is_blocked(): void
    {
        $budi = User::where('email', 'petani@farmbridge.com')->firstOrFail();
        $siti = User::where('email', 'siti@farmbridge.com')->firstOrFail();

        // Create HarvestPlan dengan komoditas baru (tanpa grade)
        $this->actingAs($budi)->post(route('farmbridge.harvest-plans.store'), [
            'commodity_name' => 'Buncis Organik Uji',
            'commodity_unit' => 'kg',
            'estimated_quantity' => 180,
            'estimated_harvest_date' => now()->addDays(4)->toDateString(),
            'notes' => 'Siap panen minggu ini.',
        ])->assertSessionHas('success');

        $commodity = Commodity::where('name', 'Buncis Organik Uji')->firstOrFail();
        $plan = HarvestPlan::where('farmer_id', $budi->id)->where('commodity_id', $commodity->id)->firstOrFail();
        $this->assertEquals(180, (float) $plan->available_quantity);
        $this->assertEquals('published', $plan->status);

        // Update HarvestPlan milik sendiri
        $this->actingAs($budi)->post(route('farmbridge.harvest-plans.update'), [
            'harvest_plan_id' => $plan->id,
            'commodity_name' => 'Buncis Organik Uji',
            'commodity_unit' => 'kg',
            'estimated_quantity' => 220,
            'available_quantity' => 200,
            'estimated_harvest_date' => now()->addDays(5)->toDateString(),
            'notes' => 'Perbarui stok.',
            'status' => 'published',
        ])->assertSessionHas('success');

        $this->assertEquals(200, (float) $plan->fresh()->available_quantity);
        $this->assertNull($plan->fresh()->grade);

        // Bu Siti tidak boleh mengubah atau menghapus HarvestPlan Pak Budi
        $this->actingAs($siti)->post(route('farmbridge.harvest-plans.update'), [
            'harvest_plan_id' => $plan->id,
            'commodity_id' => $commodity->id,
            'estimated_quantity' => 999,
            'available_quantity' => 999,
            'estimated_harvest_date' => now()->addDays(5)->toDateString(),
            'status' => 'published',
        ])->assertSessionHas('error');

        $this->actingAs($siti)->post(route('farmbridge.harvest-plans.delete'), [
            'harvest_plan_id' => $plan->id,
        ])->assertSessionHas('error');
        $this->assertNotNull(HarvestPlan::find($plan->id));

        // Pak Budi menghapus rencana panen yang belum teralokasi
        $this->actingAs($budi)->post(route('farmbridge.harvest-plans.delete'), [
            'harvest_plan_id' => $plan->id,
        ])->assertSessionHas('success');
        $this->assertNull(HarvestPlan::find($plan->id));
    }

    public function test_smart_matching_recommends_harvest_plan_and_farmer_can_accept_match_into_packing(): void
    {
        $siti = User::where('email', 'siti@farmbridge.com')->firstOrFail();
        $buyer = User::where('email', 'buyer@farmbridge.com')->firstOrFail();

        // Bu Siti terbitkan rencana panen 150 kg Brokoli
        $this->actingAs($siti)->post(route('farmbridge.harvest-plans.store'), [
            'commodity_name' => 'Brokoli Segar Uji',
            'commodity_unit' => 'kg',
            'estimated_quantity' => 150,
            'estimated_harvest_date' => now()->addDays(5)->toDateString(),
            'grade' => 'Grade A',
            'notes' => 'Blok C Ciwidey',
        ])->assertSessionHas('success');

        $commodity = Commodity::where('name', 'Brokoli Segar Uji')->firstOrFail();
        $plan = HarvestPlan::where('farmer_id', $siti->id)->where('commodity_id', $commodity->id)->firstOrFail();

        // Pembeli buka permintaan kolektif 100 kg Brokoli -> otomatis generate Smart Match
        $this->actingAs($buyer)->post(route('farmbridge.create-demand'), [
            'commodity_id' => $commodity->id,
            'required_quantity' => 100,
            'buyer_price' => 22000,
            'needed_date' => now()->addDays(7)->toDateString(),
            'delivery_location' => 'Gudang Nusantara Bandung',
            'required_grade' => 'Grade A',
        ])->assertSessionHas('success');

        $demand = BuyerDemand::where('commodity_id', $commodity->id)->latest('id')->firstOrFail();
        $rec = MatchRecommendation::with('items')->where('buyer_demand_id', $demand->id)->first();
        $this->assertNotNull($rec);
        $this->assertGreaterThanOrEqual(90, (float) $rec->match_score);
        $this->assertEquals(100, (float) $rec->total_quantity);
        $this->assertEquals($plan->id, $rec->items->first()->harvest_plan_id);

        // Pembeli & Petani bisa menjalankan generate-matches & melihat rekomendasi di dashboard
        $this->actingAs($buyer)->post(route('farmbridge.generate-matches'), [
            'demand_id' => $demand->id,
        ])->assertSessionHas('success');

        $rec = MatchRecommendation::where('buyer_demand_id', $demand->id)->latest('id')->firstOrFail();

        $sitiView = $this->actingAs($siti)->get('/');
        $sitiView->assertStatus(200);
        $sitiView->assertSee('Smart Matching Recommendations');
        $sitiView->assertSee('Brokoli Segar Uji');

        // Bu Siti menerima rekomendasi Smart Match -> status langsung 'packing' & Agreement tercatat
        $this->actingAs($siti)->post(route('farmbridge.contribute'), [
            'demand_id' => $demand->id,
            'harvest_plan_id' => $plan->id,
            'match_recommendation_id' => $rec->id,
            'contributed_quantity' => 100,
        ])->assertSessionHas('success');

        $this->assertEquals('selected', $rec->fresh()->status);
        $this->assertEquals(50, (float) $plan->fresh()->available_quantity);
        $this->assertEquals('partially_allocated', $plan->fresh()->status);
        $this->assertEquals('fulfilled', $demand->fresh()->status);

        $item = CollectiveBatchItem::whereHas('collectiveBatch', fn ($q) => $q->where('buyer_demand_id', $demand->id))->firstOrFail();
        $agreement = Agreement::where('collective_batch_item_id', $item->id)->firstOrFail();
        $this->assertEquals('accepted', $agreement->status);

        $buyerView = $this->actingAs($buyer)->get('/');
        $buyerView->assertSee('#AGR-' . str_pad($agreement->id, 4, '0', STR_PAD_LEFT));
    }

    public function test_farmer_can_manually_cancel_packing_contribution_and_restore_quotas_and_agreement(): void
    {
        $budi = User::where('email', 'petani@farmbridge.com')->firstOrFail();
        $buyer = User::where('email', 'buyer@farmbridge.com')->firstOrFail();
        $commodity = Commodity::where('is_active', true)->firstOrFail();

        $this->actingAs($budi)->post(route('farmbridge.harvest-plans.store'), [
            'commodity_id' => $commodity->id,
            'estimated_quantity' => 100,
            'estimated_harvest_date' => now()->addDays(4)->toDateString(),
            'grade' => 'Grade A',
        ])->assertSessionHas('success');

        $plan = HarvestPlan::where('farmer_id', $budi->id)->latest('id')->firstOrFail();

        $this->actingAs($buyer)->post(route('farmbridge.create-demand'), [
            'commodity_id' => $commodity->id,
            'required_quantity' => 200,
            'buyer_price' => 25000,
            'needed_date' => now()->addDays(7)->toDateString(),
            'delivery_location' => 'Gudang Cancel Test',
        ])->assertSessionHas('success');

        $demand = BuyerDemand::latest('id')->firstOrFail();

        // Kontribusi 40 kg menggunakan rencana panen -> available jadi 60
        $this->actingAs($budi)->post(route('farmbridge.contribute'), [
            'demand_id' => $demand->id,
            'harvest_plan_id' => $plan->id,
            'contributed_quantity' => 40,
        ])->assertSessionHas('success');

        $this->assertEquals(60, (float) $plan->fresh()->available_quantity);
        $this->assertEquals(40, (float) $demand->fresh()->fulfilled_quantity);

        $item = CollectiveBatchItem::whereHas('collectiveBatch', fn ($q) => $q->where('buyer_demand_id', $demand->id))->latest('id')->firstOrFail();

        // Petani batalkan manual sebelum dikirim -> kuota demand & harvest plan pulih, Agreement 'cancelled'
        $this->actingAs($budi)->post(route('farmbridge.cancel-contribution'), [
            'item_id' => $item->id,
        ])->assertSessionHas('success');

        $this->assertEquals('cancelled', $item->fresh()->status);
        $this->assertEquals(0, (float) $demand->fresh()->fulfilled_quantity);
        $this->assertEquals('open', $demand->fresh()->status);
        $this->assertEquals(100, (float) $plan->fresh()->available_quantity);
        $this->assertEquals('cancelled', Agreement::where('collective_batch_item_id', $item->id)->firstOrFail()->status);

        // Jika sudah dikirim ('shipped'), tidak boleh dibatalkan lagi
        $this->actingAs($budi)->post(route('farmbridge.contribute'), [
            'demand_id' => $demand->id,
            'harvest_plan_id' => $plan->id,
            'contributed_quantity' => 40,
        ])->assertSessionHas('success');

        $shippedItem = CollectiveBatchItem::whereHas('collectiveBatch', fn ($q) => $q->where('buyer_demand_id', $demand->id))->latest('id')->firstOrFail();
        $this->actingAs($budi)->post(route('farmbridge.ship-contribution'), ['item_id' => $shippedItem->id])->assertSessionHas('success');

        $this->actingAs($budi)->post(route('farmbridge.cancel-contribution'), [
            'item_id' => $shippedItem->id,
        ])->assertSessionHas('error');
        $this->assertEquals('shipped', $shippedItem->fresh()->status);
    }

    public function test_marketplace_and_collective_search_and_filter_work(): void
    {
        $buyer = User::where('email', 'buyer@farmbridge.com')->firstOrFail();
        $commodity = Commodity::where('is_active', true)->firstOrFail();

        // Filter Marketplace berdasarkan kata kunci q='Kentang'
        $mktRes = $this->actingAs($buyer)->get('/?tab=marketplace&q=Kentang');
        $mktRes->assertStatus(200);
        $mktRes->assertSee('Kentang Granola');
        $mktRes->assertViewHas('products', function ($products) {
            return $products->contains(fn ($p) => str_contains($p->title, 'Kentang Granola'))
                && !$products->contains(fn ($p) => $p->title === 'Jagung Manis Madu Pipil Renyah');
        });

        // Buat permintaan kolektif unik untuk uji pencarian Collective Order
        $this->actingAs($buyer)->post(route('farmbridge.create-demand'), [
            'commodity_id' => $commodity->id,
            'required_quantity' => 350,
            'buyer_price' => 27000,
            'needed_date' => now()->addDays(8)->toDateString(),
            'delivery_location' => 'Gudang Pencarian Khusus Cimahi',
            'required_grade' => 'Grade Premium Cimahi',
        ])->assertSessionHas('success');

        $colMatch = $this->actingAs($buyer)->get('/?tab=collective&cq=Cimahi&c_status=open');
        $colMatch->assertStatus(200);
        $colMatch->assertSee('Gudang Pencarian Khusus Cimahi');

        $colNoMatch = $this->actingAs($buyer)->get('/?tab=collective&cq=TidakAdaLokasiXYZ');
        $colNoMatch->assertStatus(200);
        $colNoMatch->assertDontSee('Gudang Pencarian Khusus Cimahi');
    }

    public function test_farmer_can_upload_replace_and_delete_product_image(): void
    {
        $budi = User::where('email', 'petani@farmbridge.com')->firstOrFail();
        $tinyPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

        $photo1 = UploadedFile::fake()->createWithContent('tomat-segar.png', $tinyPng);

        // Create listing dengan foto produk
        $this->actingAs($budi)->post(route('farmbridge.create-listing'), [
            'commodity_name' => 'Tomat Cherry Foto Uji',
            'commodity_unit' => 'kg',
            'title' => 'Tomat Cherry Foto Segar',
            'price_per_unit' => 25000,
            'initial_quantity' => 50,
            'grade' => 'Grade A',
            'image' => $photo1,
        ])->assertSessionHas('success');

        $listing = ProductListing::where('title', 'Tomat Cherry Foto Segar')->firstOrFail();
        $this->assertNotNull($listing->image_path);
        $firstPath = public_path($listing->image_path);
        $this->assertTrue(File::exists($firstPath));

        $view = $this->actingAs($budi)->get('/');
        $view->assertStatus(200);
        $view->assertSee($listing->image_path);

        // Update listing dengan foto pengganti -> foto lama terhapus, foto baru tersimpan
        $photo2 = UploadedFile::fake()->createWithContent('tomat-baru.png', $tinyPng);
        $this->actingAs($budi)->post(route('farmbridge.update-listing'), [
            'listing_id' => $listing->id,
            'commodity_name' => 'Tomat Cherry Foto Uji',
            'commodity_unit' => 'kg',
            'title' => 'Tomat Cherry Foto Updated',
            'price_per_unit' => 26000,
            'available_quantity' => 45,
            'status' => 'active',
            'image' => $photo2,
        ])->assertSessionHas('success');

        $listing->refresh();
        $secondPath = public_path($listing->image_path);
        $this->assertNotEquals($firstPath, $secondPath);
        $this->assertFalse(File::exists($firstPath));
        $this->assertTrue(File::exists($secondPath));

        // Hapus listing -> file foto ikut terhapus dari disk
        $this->actingAs($budi)->post(route('farmbridge.delete-listing'), [
            'listing_id' => $listing->id,
        ])->assertSessionHas('success');

        $this->assertNull(ProductListing::find($listing->id));
        $this->assertFalse(File::exists($secondPath));
    }

    public function test_admin_monitoring_panel_displays_orders_collective_payments_refunds_and_users(): void
    {
        $admin = User::where('email', 'admin@farmbridge.com')->firstOrFail();
        $buyer = User::where('email', 'buyer@farmbridge.com')->firstOrFail();
        $budi = User::where('email', 'petani@farmbridge.com')->firstOrFail();

        $listing = ProductListing::where('farmer_id', $budi->id)->where('available_quantity', '>=', 2)->firstOrFail();
        $this->actingAs($buyer)->post(route('farmbridge.buy'), [
            'product_id' => $listing->id,
            'quantity' => 2,
            'delivery_address' => 'Gudang Monitor Admin Test',
        ])->assertSessionHas('success');

        $order = Order::latest('id')->firstOrFail();

        $adminView = $this->actingAs($admin)->get('/?tab=my_activity');
        $adminView->assertStatus(200);
        $adminView->assertSee('All Marketplace Orders Monitoring');
        $adminView->assertSee('All Farmer Product Listings Monitoring');
        $adminView->assertSee('All Collective Demands Monitoring');
        $adminView->assertSee('All Payments &amp; Refunds', false);
        $adminView->assertSee('All Platform Users Monitoring');
        $adminView->assertSee($order->order_code);
    }

    public function test_buyer_can_add_update_remove_and_checkout_shopping_cart(): void
    {
        $buyer = User::where('email', 'buyer@farmbridge.com')->firstOrFail();
        $budi = User::where('email', 'petani@farmbridge.com')->firstOrFail();
        $siti = User::where('email', 'siti@farmbridge.com')->firstOrFail();

        $budiListing = ProductListing::where('farmer_id', $budi->id)->where('status', 'active')->where('available_quantity', '>=', 10)->firstOrFail();
        $sitiListing = ProductListing::where('farmer_id', $siti->id)->where('status', 'active')->where('available_quantity', '>=', 10)->firstOrFail();

        $budiStockBefore = (float) $budiListing->available_quantity;
        $sitiStockBefore = (float) $sitiListing->available_quantity;

        // Tambah 2 produk ke keranjang
        $this->actingAs($buyer)->post(route('farmbridge.cart.add'), [
            'product_id' => $budiListing->id,
            'quantity' => 3,
        ])->assertSessionHas('success');

        $this->actingAs($buyer)->post(route('farmbridge.cart.add'), [
            'product_id' => $sitiListing->id,
            'quantity' => 2,
        ])->assertSessionHas('success');

        // Update qty produk Pak Budi di keranjang menjadi 5
        $this->actingAs($buyer)->post(route('farmbridge.cart.update'), [
            'product_id' => $budiListing->id,
            'quantity' => 5,
        ])->assertSessionHas('success');

        // Halaman utama menampilkan keranjang dengan 2 produk
        $cartView = $this->actingAs($buyer)->get('/');
        $cartView->assertStatus(200);
        $cartView->assertSee('My Shopping Cart');
        $cartView->assertSee($budiListing->title);

        // Hapus & tambah lagi produk Bu Siti untuk menguji remove
        $this->actingAs($buyer)->post(route('farmbridge.cart.remove'), [
            'product_id' => $sitiListing->id,
        ])->assertSessionHas('success');
        $this->actingAs($buyer)->post(route('farmbridge.cart.add'), [
            'product_id' => $sitiListing->id,
            'quantity' => 4,
        ])->assertSessionHas('success');

        // Checkout keranjang -> selesai bayar -> 1 Order, 2 OrderItem (packing), 1 Payment, keranjang kosong
        $this->actingAs($buyer)->post(route('farmbridge.cart.checkout'), [
            'delivery_address' => 'Gudang Sentral Keranjang Bandung',
        ])->assertSessionHas('success');

        $this->assertEmpty(session('cart', []));
        $order = Order::with(['items', 'payment'])->latest('id')->firstOrFail();
        $expectedTotal = (5 * (float) $budiListing->price_per_unit) + (4 * (float) $sitiListing->price_per_unit);

        $this->actingAs($buyer)->post(route('farmbridge.payments.complete', $order->payment))->assertSessionHas('success');
        $order->refresh();

        $this->assertCount(2, $order->items);
        $this->assertEquals($expectedTotal, (float) $order->total_amount);
        $this->assertEquals('packing', $order->status);
        $this->assertNotNull($order->payment);
        $this->assertEquals($expectedTotal, (float) $order->payment->amount);

        $this->assertEquals($budiStockBefore - 5, (float) $budiListing->fresh()->available_quantity);
        $this->assertEquals($sitiStockBefore - 4, (float) $sitiListing->fresh()->available_quantity);

        // Pak Budi kirim item-nya dulu -> order masih 'packing' karena Bu Siti masih kemas
        $budiItem = $order->items->firstWhere('product_listing_id', $budiListing->id);
        $sitiItem = $order->items->firstWhere('product_listing_id', $sitiListing->id);
        $this->actingAs($budi)->post(route('farmbridge.ship-order-item'), ['order_item_id' => $budiItem->id])->assertSessionHas('success');
        $this->assertEquals('shipped', $budiItem->fresh()->status);
        $this->assertEquals('packing', $order->fresh()->status);

        // Bu Siti kirim item-nya -> order menjadi 'shipped'
        $this->actingAs($siti)->post(route('farmbridge.ship-order-item'), ['order_item_id' => $sitiItem->id])->assertSessionHas('success');
        $this->assertEquals('shipped', $order->fresh()->status);
    }

    public function test_collective_demand_allows_typed_commodity_and_system_computes_price_from_market_plus_shipping(): void
    {
        $buyer = User::where('email', 'buyer@farmbridge.com')->firstOrFail();
        $cabai = Commodity::where('slug', 'cabai-merah-keriting')->firstOrFail();
        $latestMarketPrice = (float) PriceReference::where('commodity_id', $cabai->id)->latest('recorded_at')->latest('id')->firstOrFail()->price;

        // Pembeli ketik nama komoditas dan mencoba kirim buyer_price manual (harus diabaikan oleh sistem)
        $this->actingAs($buyer)->post(route('farmbridge.create-demand'), [
            'commodity_name' => 'Cabai Merah Keriting',
            'commodity_unit' => 'kg',
            'required_quantity' => 500,
            'buyer_price' => 1000, // Harus diabaikan sistem
            'needed_date' => now()->addDays(7)->toDateString(),
            'delivery_location' => 'Gudang Sentral Bandung',
        ])->assertSessionHas('success');

        $demandBandung = BuyerDemand::latest('id')->firstOrFail();
        // Zona Bandung = +1500
        $this->assertEquals($latestMarketPrice + 1500, (float) $demandBandung->buyer_price);

        // Pembeli ketik komoditas baru yang belum ada di DB + lokasi luar Jabar (>= 1000 kg -> ongkir 2500 - 300 = 2200)
        $this->actingAs($buyer)->post(route('farmbridge.create-demand'), [
            'commodity_name' => 'Bawang Putih Kating Sistem Uji',
            'commodity_unit' => 'kg',
            'required_quantity' => 1200,
            'needed_date' => now()->addDays(9)->toDateString(),
            'delivery_location' => 'Pasar Induk Surabaya',
        ])->assertSessionHas('success');

        $newComm = Commodity::where('name', 'Bawang Putih Kating Sistem Uji')->firstOrFail();
        $autoRef = PriceReference::where('commodity_id', $newComm->id)->firstOrFail();
        $demandSurabaya = BuyerDemand::where('commodity_id', $newComm->id)->firstOrFail();
        $this->assertEquals((float) $autoRef->price + 2200, (float) $demandSurabaya->buyer_price);
    }

    public function test_admin_can_toggle_marketplace_listings_active_and_inactive(): void
    {
        $admin = User::where('email', 'admin@farmbridge.com')->firstOrFail();
        $buyer = User::where('email', 'buyer@farmbridge.com')->firstOrFail();
        $budi = User::where('email', 'petani@farmbridge.com')->firstOrFail();
        $commodity = Commodity::where('is_active', true)->firstOrFail();

        $listing = ProductListing::create([
            'farmer_id' => $budi->id,
            'commodity_id' => $commodity->id,
            'title' => 'Produk Toggle Uji Unik Admin',
            'description' => 'Produk uji aktivasi/nonaktif Admin.',
            'price_per_unit' => 25000,
            'initial_quantity' => 50,
            'available_quantity' => 50,
            'grade' => 'Grade A',
            'harvest_date' => now()->toDateString(),
            'status' => 'active',
        ]);

        // Admin nonaktifkan barang di marketplace
        $this->actingAs($admin)->post(route('farmbridge.admin.listings.toggle'), [
            'listing_id' => $listing->id,
        ])->assertSessionHas('success');
        $this->assertEquals('inactive', $listing->fresh()->status);

        // Bersihkan flash session Admin sebelum simulasi request user lain (Pembeli)
        session()->flush();

        // Pembeli tidak lagi melihat barang yang dinonaktifkan di marketplace
        $this->actingAs($buyer)->get('/')->assertDontSee($listing->title);

        // Admin masih melihat barang nonaktif di marketplace agar bisa mengaktifkannya kembali
        $adminView = $this->actingAs($admin)->get('/');
        $adminView->assertSee($listing->title);
        $adminView->assertSee('Activate Product');

        // Admin aktifkan kembali
        $this->actingAs($admin)->post(route('farmbridge.admin.listings.toggle'), [
            'listing_id' => $listing->id,
        ])->assertSessionHas('success');
        $this->assertEquals('active', $listing->fresh()->status);
    }

    public function test_admin_can_use_all_farmer_and_buyer_functions(): void
    {
        $admin = User::where('email', 'admin@farmbridge.com')->firstOrFail();
        $budi = User::where('email', 'petani@farmbridge.com')->firstOrFail();
        $budiListing = ProductListing::where('farmer_id', $budi->id)->where('status', 'active')->where('available_quantity', '>=', 5)->firstOrFail();

        // 1. Admin menggunakan fungsi Petani: buat listing & rencana panen sendiri
        $this->actingAs($admin)->post(route('farmbridge.create-listing'), [
            'commodity_name' => 'Selada Romaine Admin',
            'commodity_unit' => 'kg',
            'title' => 'Selada Romaine Kebun Admin',
            'price_per_unit' => 28000,
            'initial_quantity' => 40,
            'grade' => 'Grade A',
        ])->assertSessionHas('success');
        $adminListing = ProductListing::where('title', 'Selada Romaine Kebun Admin')->firstOrFail();
        $this->assertEquals($admin->id, $adminListing->farmer_id);

        $this->actingAs($admin)->post(route('farmbridge.harvest-plans.store'), [
            'commodity_name' => 'Cabai Merah Keriting',
            'commodity_unit' => 'kg',
            'estimated_quantity' => 90,
            'estimated_harvest_date' => now()->addDays(4)->toDateString(),
            'grade' => 'Grade A',
        ])->assertSessionHas('success');

        // 2. Admin menggunakan fungsi Pembeli: tambah ke keranjang, checkout, & buat permintaan kolektif
        $this->actingAs($admin)->post(route('farmbridge.cart.add'), [
            'product_id' => $budiListing->id,
            'quantity' => 2,
        ])->assertSessionHas('success');
        $this->actingAs($admin)->post(route('farmbridge.cart.checkout'), [
            'delivery_address' => 'Kantor Pusat FarmBridge Bandung',
        ])->assertSessionHas('success');

        $this->actingAs($admin)->post(route('farmbridge.create-demand'), [
            'commodity_name' => 'Cabai Merah Keriting',
            'commodity_unit' => 'kg',
            'required_quantity' => 150,
            'needed_date' => now()->addDays(8)->toDateString(),
            'delivery_location' => 'Gudang Admin Bandung',
        ])->assertSessionHas('success');
        $adminDemand = BuyerDemand::where('buyer_id', $admin->id)->latest('id')->firstOrFail();

        // 3. Admin menggunakan fungsi Petani: ikut memasok permintaan kolektif -> kirim -> konfirmasi terima
        $this->actingAs($admin)->post(route('farmbridge.contribute'), [
            'demand_id' => $adminDemand->id,
            'contributed_quantity' => 30,
        ])->assertSessionHas('success');

        $item = CollectiveBatchItem::whereHas('collectiveBatch', fn ($q) => $q->where('buyer_demand_id', $adminDemand->id))->latest('id')->firstOrFail();
        $this->actingAs($admin)->post(route('farmbridge.ship-contribution'), ['item_id' => $item->id])->assertSessionHas('success');
        $this->actingAs($admin)->post(route('farmbridge.confirm-receipt'), ['item_id' => $item->id])->assertSessionHas('success');
        $this->assertEquals('completed', $item->fresh()->status);

        // UI admin menampilkan tab Purchase Orders, Harvest Plans & Smart Match, & Cart
        $adminView = $this->actingAs($admin)->get('/');
        $adminView->assertStatus(200);
        $adminView->assertSee('Purchase Orders');
        $adminView->assertSee('Harvest Plans &amp; Smart Match', false);
        $adminView->assertSee('Cart');
    }

    public function test_admin_can_reset_any_user_password(): void
    {
        $admin = User::where('email', 'admin@farmbridge.com')->firstOrFail();
        $siti = User::where('email', 'siti@farmbridge.com')->firstOrFail();
        $buyer = User::where('email', 'buyer@farmbridge.com')->firstOrFail();

        // Non-admin tidak boleh mereset password user lain
        $this->actingAs($buyer)->post(route('farmbridge.admin.users.reset-password'), [
            'user_id' => $siti->id,
            'new_password' => 'hacked123',
        ])->assertRedirect(route('farmbridge.index'));

        // Admin berhasil reset password Bu Siti
        $this->actingAs($admin)->post(route('farmbridge.admin.users.reset-password'), [
            'user_id' => $siti->id,
            'new_password' => 'passwordBaru99',
        ])->assertSessionHas('success');

        // Pastikan Bu Siti bisa login dengan password baru (dan gagal dengan password lama)
        $this->post(route('logout'));
        $this->post(route('login.attempt'), [
            'email' => $siti->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->post(route('login.attempt'), [
            'email' => $siti->email,
            'password' => 'passwordBaru99',
        ])->assertRedirect(route('farmbridge.index'));
        $this->assertAuthenticatedAs($siti);
    }

    public function test_matured_harvest_plan_automatically_enters_marketplace_products_and_syncs_with_sales(): void
    {
        $budi = User::where('email', 'petani@farmbridge.com')->firstOrFail();
        $buyer = User::where('email', 'buyer@farmbridge.com')->firstOrFail();

        // 1. Buat rencana panen masa depan (+5 hari) -> belum otomatis masuk ProductListing
        $this->actingAs($budi)->post(route('farmbridge.harvest-plans.store'), [
            'commodity_name' => 'Timun Organik Jadwal Uji',
            'commodity_unit' => 'kg',
            'estimated_quantity' => 80,
            'target_price' => 24000,
            'estimated_harvest_date' => now()->addDays(5)->toDateString(),
            'grade' => 'Grade A',
            'notes' => 'Dipanen serentak minggu depan.',
        ])->assertSessionHas('success');

        $commodity = Commodity::where('name', 'Timun Organik Jadwal Uji')->firstOrFail();
        $plan = HarvestPlan::where('farmer_id', $budi->id)->where('commodity_id', $commodity->id)->firstOrFail();
        $this->assertEquals('published', $plan->status);
        $this->assertNull(ProductListing::where('harvest_plan_id', $plan->id)->first());

        // 2. Simulasi waktu panen tiba via simulate-harvest-due -> langsung masuk ProductListing & status harvested
        $this->actingAs($budi)->post(route('farmbridge.simulate-harvest-due'), [
            'harvest_plan_id' => $plan->id,
        ])->assertSessionHas('success');

        $listing = ProductListing::where('harvest_plan_id', $plan->id)->first();
        $this->assertNotNull($listing);
        $this->assertEquals('active', $listing->status);
        $this->assertEquals(80, (float) $listing->available_quantity);
        $this->assertEquals(24000, (float) $listing->price_per_unit);
        $this->assertEquals('harvested', $plan->fresh()->status);

        // Mengakses '/' lagi tidak boleh menggandakan ProductListing
        $this->actingAs($budi)->get('/')->assertStatus(200);
        $this->assertEquals(1, ProductListing::where('harvest_plan_id', $plan->id)->count());

        // 3. Pembeli membeli 20 kg dari produk hasil panen -> stok ProductListing & HarvestPlan keduanya berkurang 20 kg
        $this->actingAs($buyer)->post(route('farmbridge.buy'), [
            'product_id' => $listing->id,
            'quantity' => 20,
            'delivery_address' => 'Gudang Nusantara Bandung',
            'payment_method' => 'qris',
        ])->assertSessionHas('success');

        $this->assertEquals(60, (float) $listing->fresh()->available_quantity);
        $this->assertEquals(60, (float) $plan->fresh()->available_quantity);

        // 4. Rencana panen baru yang tanggal panennya <= hari ini langsung masuk produk saat dibuat
        $this->actingAs($budi)->post(route('farmbridge.harvest-plans.store'), [
            'commodity_name' => 'Bayam Hijau Langsung Panen',
            'commodity_unit' => 'ikat',
            'estimated_quantity' => 45,
            'estimated_harvest_date' => now()->toDateString(),
            'grade' => 'Grade A',
        ])->assertSessionHas('success');

        $bayamComm = Commodity::where('name', 'Bayam Hijau Langsung Panen')->firstOrFail();
        $bayamPlan = HarvestPlan::where('farmer_id', $budi->id)->where('commodity_id', $bayamComm->id)->firstOrFail();
        $bayamListing = ProductListing::where('harvest_plan_id', $bayamPlan->id)->first();
        $this->assertNotNull($bayamListing);
        $this->assertEquals('harvested', $bayamPlan->fresh()->status);
    }

    public function test_farmer_can_delete_product_even_after_being_ordered_preserving_order_history(): void
    {
        $budi = User::where('email', 'petani@farmbridge.com')->firstOrFail();
        $buyer = User::where('email', 'buyer@farmbridge.com')->firstOrFail();

        $this->actingAs($budi)->post(route('farmbridge.create-listing'), [
            'commodity_name' => 'Terong Ungu Hapus Uji',
            'commodity_unit' => 'kg',
            'title' => 'Terong Ungu Siap Hapus',
            'price_per_unit' => 14000,
            'initial_quantity' => 50,
            'grade' => 'Grade A',
        ])->assertSessionHas('success');

        $listing = ProductListing::where('title', 'Terong Ungu Siap Hapus')->firstOrFail();

        // Pembeli membeli produk ini (tercipta OrderItem) & juga punya item di keranjang
        $this->actingAs($buyer)->post(route('farmbridge.buy'), [
            'product_id' => $listing->id,
            'quantity' => 3,
            'delivery_address' => 'Dapur Buyer Hapus Uji',
        ])->assertSessionHas('success');

        $orderItem = OrderItem::where('product_listing_id', $listing->id)->firstOrFail();

        // Petani tetap bisa menghapus produk yang sudah pernah dibeli
        $this->actingAs($budi)->post(route('farmbridge.delete-listing'), [
            'listing_id' => $listing->id,
        ])->assertSessionHas('success');

        // Produk hilang dari query Marketplace aktif / standar
        $this->assertNull(ProductListing::find($listing->id));

        // Pembeli yang mengunjungi '/' tidak melihat produk tersebut di marketplace
        session()->flush();
        $this->actingAs($buyer)->get('/')->assertStatus(200);

        // Histori OrderItem tetap aman & relasi withTrashed() tetap dapat dibaca tanpa error
        $reloadedItem = OrderItem::with('productListing')->findOrFail($orderItem->id);
        $this->assertNotNull($reloadedItem->productListing);
        $this->assertEquals('Terong Ungu Siap Hapus', $reloadedItem->productListing->title);
    }

    public function test_payments_support_qris_transfer_virtual_account_ewallet_and_cod(): void
    {
        $budi = User::where('email', 'petani@farmbridge.com')->firstOrFail();
        $buyer = User::where('email', 'buyer@farmbridge.com')->firstOrFail();
        $commodity = Commodity::where('is_active', true)->firstOrFail();
        $listing = ProductListing::where('farmer_id', $budi->id)->where('status', 'active')->where('available_quantity', '>=', 15)->firstOrFail();

        // 1. Metode QRIS saat beli langsung
        $this->actingAs($buyer)->post(route('farmbridge.buy'), [
            'product_id' => $listing->id,
            'quantity' => 2,
            'delivery_address' => 'Alamat QRIS',
            'payment_method' => 'qris',
        ])->assertSessionHas('success');
        $qrisPay = Payment::latest('id')->firstOrFail();
        $this->assertEquals('qris', $qrisPay->payment_method);

        // 2. Metode E-Wallet saat checkout keranjang
        $this->actingAs($buyer)->post(route('farmbridge.cart.add'), [
            'product_id' => $listing->id,
            'quantity' => 2,
        ])->assertSessionHas('success');
        $this->actingAs($buyer)->post(route('farmbridge.cart.checkout'), [
            'delivery_address' => 'Alamat E-Wallet',
            'payment_method' => 'ewallet',
        ])->assertSessionHas('success');
        $ewalletPay = Payment::latest('id')->firstOrFail();
        $this->assertEquals('ewallet', $ewalletPay->payment_method);

        // 3. Metode Virtual Account saat buat permintaan kolektif
        $this->actingAs($buyer)->post(route('farmbridge.create-demand'), [
            'commodity_id' => $commodity->id,
            'required_quantity' => 50,
            'needed_date' => now()->addDays(6)->toDateString(),
            'delivery_location' => 'Gudang VA Bandung',
            'payment_method' => 'virtual_account',
        ])->assertSessionHas('success');
        $vaPay = Payment::latest('id')->firstOrFail();
        $this->assertEquals('virtual_account', $vaPay->payment_method);

        // 4. Metode COD pada payDemand & validasi menolak metode tidak sah
        $legacyDemand = BuyerDemand::create([
            'buyer_id' => $buyer->id,
            'commodity_id' => $commodity->id,
            'required_quantity' => 40,
            'fulfilled_quantity' => 0,
            'buyer_price' => 15000,
            'required_grade' => 'Grade A',
            'needed_date' => now()->addDays(5)->toDateString(),
            'deadline_at' => now()->addDays(3),
            'delivery_location' => 'Gudang COD',
            'status' => 'open',
        ]);

        $this->actingAs($buyer)->post(route('farmbridge.pay-demand'), [
            'demand_id' => $legacyDemand->id,
            'payment_method' => 'bitcoin',
        ])->assertSessionHasErrors('payment_method');

        $this->actingAs($buyer)->post(route('farmbridge.pay-demand'), [
            'demand_id' => $legacyDemand->id,
            'payment_method' => 'cod',
        ])->assertSessionHas('success');
        $this->assertEquals('cod', Payment::where('buyer_demand_id', $legacyDemand->id)->firstOrFail()->payment_method);
    }

    public function test_buyer_can_cancel_packing_order_with_farmer_alert_and_cannot_cancel_after_shipped(): void
    {
        $budi = User::where('email', 'petani@farmbridge.com')->firstOrFail();
        $buyer = User::where('email', 'buyer@farmbridge.com')->firstOrFail();
        $commodity = Commodity::where('is_active', true)->firstOrFail();

        $listing = ProductListing::create([
            'farmer_id' => $budi->id,
            'commodity_id' => $commodity->id,
            'title' => 'Cabai Cancel Uji Unik',
            'price_per_unit' => 30000,
            'initial_quantity' => 50,
            'available_quantity' => 50,
            'harvest_date' => now()->toDateString(),
            'status' => 'active',
        ]);

        // 1. Pembeli pesan 10 kg & selesaikan pembayaran QRIS -> status 'packing'
        $this->actingAs($buyer)->post(route('farmbridge.buy'), [
            'product_id' => $listing->id,
            'quantity' => 10,
            'delivery_address' => 'Jl. Braga No. 12 Bandung',
            'payment_method' => 'qris',
        ])->assertSessionHas('success');

        $this->assertEquals(40, (float) $listing->fresh()->available_quantity);
        $orderItem = OrderItem::where('product_listing_id', $listing->id)->latest('id')->firstOrFail();
        $this->actingAs($buyer)->post(route('farmbridge.payments.complete', $orderItem->order->payment))->assertSessionHas('success');

        // Pembeli membatalkan saat masih 'packing' -> berhasil, stok pulih, refund tercetak, & petani dapat alert
        $this->actingAs($buyer)->post(route('farmbridge.cancel-order-item'), [
            'order_item_id' => $orderItem->id,
            'reason' => 'Salah pilih jumlah pesanan.',
        ])->assertSessionHas('success');

        $orderItem->refresh();
        $this->assertEquals('cancelled', $orderItem->status);
        $this->assertNotNull($orderItem->cancelled_at);
        $this->assertNull($orderItem->farmer_seen_cancelled_at);
        $this->assertEquals(50, (float) $listing->fresh()->available_quantity);
        $this->assertEquals('cancelled', $orderItem->order->fresh()->status);

        $refund = Refund::where('payment_id', $orderItem->order->payment->id)->first();
        $this->assertNotNull($refund);
        $this->assertEquals(300000, (float) $refund->amount);

        // Petani membuka dashboard -> pemberitahuan pembatalan langsung muncul
        $farmerView = $this->actingAs($budi)->get('/');
        $farmerView->assertStatus(200);
        $farmerView->assertSee('Order Cancellation Notice');
        $farmerView->assertSee('Salah pilih jumlah pesanan.');

        // Petani menandai notif dibaca -> alert hilang
        $this->actingAs($budi)->post(route('farmbridge.farmer.dismiss-cancelled-alert'), [
            'order_item_id' => $orderItem->id,
        ])->assertSessionHas('success');
        $this->assertNotNull($orderItem->fresh()->farmer_seen_cancelled_at);

        // 2. Pembeli pesan ulang 5 kg (COD -> langsung packing) -> petani kirim ('shipped') -> pembeli tidak boleh batal lagi
        $this->actingAs($buyer)->post(route('farmbridge.buy'), [
            'product_id' => $listing->id,
            'quantity' => 5,
            'delivery_address' => 'Jl. Braga No. 12 Bandung',
            'payment_method' => 'cod',
        ])->assertSessionHas('success');

        $shippedOrderItem = OrderItem::where('product_listing_id', $listing->id)->latest('id')->firstOrFail();
        $this->actingAs($budi)->post(route('farmbridge.ship-order-item'), [
            'order_item_id' => $shippedOrderItem->id,
        ])->assertSessionHas('success');

        $this->actingAs($buyer)->post(route('farmbridge.cancel-order-item'), [
            'order_item_id' => $shippedOrderItem->id,
        ])->assertSessionHas('error');

        $this->assertEquals('shipped', $shippedOrderItem->fresh()->status);
    }

    public function test_buyer_can_add_optional_delivery_notes_on_direct_and_cart_checkout(): void
    {
        $budi = User::where('email', 'petani@farmbridge.com')->firstOrFail();
        $buyer = User::where('email', 'buyer@farmbridge.com')->firstOrFail();
        $listing = ProductListing::where('farmer_id', $budi->id)->where('status', 'active')->where('available_quantity', '>=', 10)->firstOrFail();

        // 1. Direct Buy dengan catatan pengiriman opsional (patokan rumah) & COD agar langsung masuk ke petani
        $this->actingAs($buyer)->post(route('farmbridge.buy'), [
            'product_id' => $listing->id,
            'quantity' => 2,
            'delivery_address' => 'Komplek Melati Blok C5',
            'delivery_notes' => 'Rumah pagar hijau sebelah masjid',
            'payment_method' => 'cod',
        ])->assertSessionHas('success');

        $orderWithNote = Order::latest('id')->firstOrFail();
        $this->assertEquals('Rumah pagar hijau sebelah masjid', $orderWithNote->delivery_notes);

        // Catatan pengiriman terlihat oleh Petani maupun Pembeli
        $this->actingAs($budi)->get('/')->assertSee('Rumah pagar hijau sebelah masjid');
        $this->actingAs($buyer)->get('/')->assertSee('Rumah pagar hijau sebelah masjid');

        // 2. Checkout keranjang TANPA catatan pengiriman (opsional -> tetap berhasil, null)
        $this->actingAs($buyer)->post(route('farmbridge.cart.add'), [
            'product_id' => $listing->id,
            'quantity' => 2,
        ])->assertSessionHas('success');

        $this->actingAs($buyer)->post(route('farmbridge.cart.checkout'), [
            'delivery_address' => 'Jl. Asia Afrika No. 88',
        ])->assertSessionHas('success');

        $orderWithoutNote = Order::latest('id')->firstOrFail();
        $this->assertNull($orderWithoutNote->delivery_notes);
    }

    public function test_grade_is_removed_and_smart_matching_matches_even_harvested_plans_without_grade(): void
    {
        $siti = User::where('email', 'siti@farmbridge.com')->firstOrFail();
        $buyer = User::where('email', 'buyer@farmbridge.com')->firstOrFail();

        // Petani punya rencana panen yang sudah berstatus 'harvested' dan masih ada stok tersedia
        $this->actingAs($siti)->post(route('farmbridge.harvest-plans.store'), [
            'commodity_name' => 'Wortel Manis Match Uji',
            'commodity_unit' => 'kg',
            'estimated_quantity' => 120,
            'target_price' => 16000,
            'estimated_harvest_date' => now()->toDateString(),
        ])->assertSessionHas('success');

        $comm = Commodity::where('name', 'Wortel Manis Match Uji')->firstOrFail();
        $plan = HarvestPlan::where('farmer_id', $siti->id)->where('commodity_id', $comm->id)->firstOrFail();
        $this->assertEquals('harvested', $plan->status);

        // Pembeli membuka permintaan dengan kata kunci komoditas serupa ('Wortel') tanpa grade
        $this->actingAs($buyer)->post(route('farmbridge.create-demand'), [
            'commodity_name' => 'Wortel',
            'commodity_unit' => 'kg',
            'required_quantity' => 80,
            'needed_date' => now()->addDays(4)->toDateString(),
            'delivery_location' => 'Gudang Cihampelas Bandung',
        ])->assertSessionHas('success');

        $demand = BuyerDemand::latest('id')->firstOrFail();
        $this->assertNull($demand->required_grade);

        // Smart Matching tetap menemukan HarvestPlan meskipun statusnya sudah harvested & nama komoditas parsial
        $rec = MatchRecommendation::with('items')->where('buyer_demand_id', $demand->id)->first();
        $this->assertNotNull($rec);
        $this->assertEquals($plan->id, $rec->items->first()->harvest_plan_id);
        $this->assertGreaterThan(70, (float) $rec->match_score);

        // Tab Match pembeli menampilkan tombol Find Farmers & Chat Farmer
        $buyerView = $this->actingAs($buyer)->get('/?tab=smart_matching');
        $buyerView->assertStatus(200);
        $buyerView->assertSee('Find Farmers');
        $buyerView->assertSee('Chat Farmer');
    }

    public function test_farmer_and_buyer_can_chat_and_fetch_messages(): void
    {
        $budi = User::where('email', 'petani@farmbridge.com')->firstOrFail();
        $buyer = User::where('email', 'buyer@farmbridge.com')->firstOrFail();

        // Pembeli mengirim pesan chat ke Pak Budi
        $this->actingAs($buyer)->post(route('farmbridge.chat.send'), [
            'receiver_id' => $budi->id,
            'message' => 'Halo Pak Budi, apakah cabainya ready pagi ini?',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('chat_messages', [
            'sender_id' => $buyer->id,
            'receiver_id' => $budi->id,
            'message' => 'Halo Pak Budi, apakah cabainya ready pagi ini?',
        ]);

        // Pak Budi mengambil pesan lewat endpoint chat/messages (otomatis menandai read_at)
        $jsonRes = $this->actingAs($budi)->getJson(route('farmbridge.chat.messages', ['partner_id' => $buyer->id]));
        $jsonRes->assertStatus(200)
            ->assertJsonPath('ok', true)
            ->assertJsonFragment(['message' => 'Halo Pak Budi, apakah cabainya ready pagi ini?']);

        // Pak Budi membalas via JSON endpoint
        $replyRes = $this->actingAs($budi)->postJson(route('farmbridge.chat.send'), [
            'receiver_id' => $buyer->id,
            'message' => 'Ready kak, stok baru panen jam 5 subuh!',
        ]);
        $replyRes->assertStatus(201)->assertJsonPath('ok', true);

        $buyerChatView = $this->actingAs($buyer)->get('/?tab=chat');
        $buyerChatView->assertStatus(200);
        $buyerChatView->assertSee('Ready kak, stok baru panen jam 5 subuh!');
    }

    public function test_qris_shopee_checkout_shows_payment_code_page_and_saves_proof_to_database(): void
    {
        $budi = User::where('email', 'petani@farmbridge.com')->firstOrFail();
        $buyer = User::where('email', 'buyer@farmbridge.com')->firstOrFail();
        $listing = ProductListing::where('farmer_id', $budi->id)->where('status', 'active')->where('available_quantity', '>=', 10)->firstOrFail();

        // 1. Pembeli memilih QRIS lalu Buy -> redirect ke halaman Kode Pembayaran, Order masih 'pending'
        $response = $this->actingAs($buyer)->post(route('farmbridge.buy'), [
            'product_id' => $listing->id,
            'quantity' => 3,
            'delivery_address' => 'Jl. Riau No. 45 Bandung',
            'delivery_notes' => 'Depan gerbang coklat',
            'payment_method' => 'qris',
        ]);

        $payment = Payment::latest('id')->firstOrFail();
        $order = $payment->order;
        $orderItem = $order->items->firstOrFail();

        $response->assertRedirect(route('farmbridge.payments.show', $payment));
        $this->assertEquals('qris', $payment->payment_method);
        $this->assertEquals('pending', $payment->status);
        $this->assertNotNull($payment->expires_at);
        $this->assertEquals('pending', $order->status);
        $this->assertEquals('pending', $orderItem->status);

        // Sebelum pembayaran diselesaikan, petani tidak boleh mengirim barang
        $this->actingAs($budi)->post(route('farmbridge.ship-order-item'), [
            'order_item_id' => $orderItem->id,
        ])->assertSessionHas('error');

        // 2. Halaman Kode Pembayaran menampilkan nominal, QRIS, tombol Simpan kode QR, & form selesai bayar
        $qrisPage = $this->actingAs($buyer)->get(route('farmbridge.payments.show', $payment));
        $qrisPage->assertStatus(200);
        $qrisPage->assertSee('Kode pembayaran');
        $qrisPage->assertSee('Menunggu pembayaran');
        $qrisPage->assertSee('Simpan kode QR');
        $qrisPage->assertSee('Selesaikan Pembayaran');

        // 3. Pembeli upload bukti pembayaran & selesaikan pembayaran -> status jadi 'paid', bukti tersimpan di DB, pesanan masuk 'packing'
        $tinyPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $proofFile = UploadedFile::fake()->createWithContent('bukti-qris.png', $tinyPng);

        $completeRes = $this->actingAs($buyer)->post(route('farmbridge.payments.complete', $payment), [
            'payment_proof' => $proofFile,
            'proof_note' => 'Sudah scan QRIS via GoPay a.n. Nusantara',
        ]);

        $completeRes->assertRedirect(route('farmbridge.payments.show', $payment))
            ->assertSessionHas('success');

        $payment->refresh();
        $this->assertEquals('paid', $payment->status);
        $this->assertNotNull($payment->paid_at);
        $this->assertNotNull($payment->proof_uploaded_at);
        $this->assertNotNull($payment->proof_image_path);
        $this->assertEquals('Sudah scan QRIS via GoPay a.n. Nusantara', $payment->proof_note);
        $this->assertTrue(File::exists(public_path($payment->proof_image_path)));

        // Order dan OrderItem berubah jadi 'packing' (masuk ke petani)
        $this->assertEquals('packing', $order->fresh()->status);
        $this->assertEquals('packing', $orderItem->fresh()->status);

        // Halaman bukti pembayaran menampilkan status selesai & gambar bukti dari DB
        $donePage = $this->actingAs($buyer)->get(route('farmbridge.payments.show', $payment));
        $donePage->assertStatus(200);
        $donePage->assertSee('Pembayaran Selesai');
        $donePage->assertSee($payment->proof_image_path);
        $donePage->assertSee('Sudah scan QRIS via GoPay a.n. Nusantara');

        // Hapus file bukti dummy test agar folder public/uploads tetap bersih
        File::delete(public_path($payment->proof_image_path));
    }

    public function test_farmer_product_and_harvest_plan_prices_are_bounded_within_10_percent_of_market_price(): void
    {
        $budi = User::where('email', 'petani@farmbridge.com')->firstOrFail();

        $commodity = Commodity::create([
            'name' => 'Komoditas Batas Uji 10 Persen',
            'slug' => 'komoditas-batas-uji-10-persen-' . uniqid(),
            'unit' => 'kg',
            'is_active' => true,
        ]);

        PriceReference::create([
            'commodity_id' => $commodity->id,
            'price' => 40000,
            'market_location' => 'Rata-rata Nasional',
            'source' => 'PIHPS Bank Indonesia (bi.go.id)',
            'recorded_at' => now()->toDateString(),
        ]);

        // Batas sah adalah 36.000 (-10%) sampai 44.000 (+10%)
        // 1. Terlalu murah (-11% -> 35.500) ditolak saat create listing
        $this->actingAs($budi)->post(route('farmbridge.create-listing'), [
            'commodity_id' => $commodity->id,
            'title' => 'Produk Terlalu Murah',
            'price_per_unit' => 35500,
            'initial_quantity' => 20,
        ])->assertSessionHas('error');
        $this->assertNull(ProductListing::where('title', 'Produk Terlalu Murah')->first());

        // 2. Terlalu mahal (+11% -> 44.500) ditolak saat create listing
        $this->actingAs($budi)->post(route('farmbridge.create-listing'), [
            'commodity_id' => $commodity->id,
            'title' => 'Produk Terlalu Mahal',
            'price_per_unit' => 44500,
            'initial_quantity' => 20,
        ])->assertSessionHas('error');
        $this->assertNull(ProductListing::where('title', 'Produk Terlalu Mahal')->first());

        // 3. Tepat batas bawah 36.000 (-10%) diterima saat create, dan tepat batas atas 44.000 (+10%) diterima saat update
        $this->actingAs($budi)->post(route('farmbridge.create-listing'), [
            'commodity_id' => $commodity->id,
            'title' => 'Produk Batas Bawah Sah',
            'price_per_unit' => 36000,
            'initial_quantity' => 20,
        ])->assertSessionHas('success');

        $listing = ProductListing::where('title', 'Produk Batas Bawah Sah')->firstOrFail();

        $this->actingAs($budi)->post(route('farmbridge.update-listing'), [
            'listing_id' => $listing->id,
            'commodity_id' => $commodity->id,
            'title' => 'Produk Batas Atas Sah',
            'price_per_unit' => 45000, // melebihi +10%
            'available_quantity' => 20,
            'status' => 'active',
        ])->assertSessionHas('error');
        $this->assertEquals(36000, (float) $listing->fresh()->price_per_unit);

        $this->actingAs($budi)->post(route('farmbridge.update-listing'), [
            'listing_id' => $listing->id,
            'commodity_id' => $commodity->id,
            'title' => 'Produk Batas Atas Sah',
            'price_per_unit' => 44000,
            'available_quantity' => 20,
            'status' => 'active',
        ])->assertSessionHas('success');
        $this->assertEquals(44000, (float) $listing->fresh()->price_per_unit);

        // 4. Batas ±10% juga berlaku pada target_price Rencana Panen (create & update)
        $this->actingAs($budi)->post(route('farmbridge.harvest-plans.store'), [
            'commodity_id' => $commodity->id,
            'estimated_quantity' => 50,
            'target_price' => 49000,
            'estimated_harvest_date' => now()->addDays(5)->toDateString(),
        ])->assertSessionHas('error');

        $this->actingAs($budi)->post(route('farmbridge.harvest-plans.store'), [
            'commodity_id' => $commodity->id,
            'estimated_quantity' => 50,
            'target_price' => 42000,
            'estimated_harvest_date' => now()->addDays(5)->toDateString(),
        ])->assertSessionHas('success');

        $plan = HarvestPlan::where('farmer_id', $budi->id)->where('commodity_id', $commodity->id)->firstOrFail();

        $this->actingAs($budi)->post(route('farmbridge.harvest-plans.update'), [
            'harvest_plan_id' => $plan->id,
            'commodity_id' => $commodity->id,
            'estimated_quantity' => 50,
            'available_quantity' => 50,
            'target_price' => 30000,
            'estimated_harvest_date' => now()->addDays(5)->toDateString(),
            'status' => 'published',
        ])->assertSessionHas('error');
        $this->assertEquals(42000, (float) $plan->fresh()->target_price);
    }

    public function test_bi_pihps_live_sync_endpoint_updates_market_price_references(): void
    {
        $budi = User::where('email', 'petani@farmbridge.com')->firstOrFail();
        $buyer = User::where('email', 'buyer@farmbridge.com')->firstOrFail();
        $admin = User::where('email', 'admin@farmbridge.com')->firstOrFail();
        $syncDate = now()->format('d/m/Y');
        $isoDate = now()->toDateString();

        Http::fake([
            'www.bi.go.id/*' => Http::response([
                'data' => [
                    [
                        'no' => 6,
                        'name' => 'Cabai Merah Keriting ',
                        'level' => 2,
                        $syncDate => '88,500',
                    ],
                    [
                        'no' => 2,
                        'name' => 'Bawang Merah Ukuran Sedang',
                        'level' => 2,
                        $syncDate => '42,750',
                    ],
                    [
                        'no' => 7,
                        'name' => 'Cabai Rawit Merah',
                        'level' => 2,
                        $syncDate => '105,200',
                    ],
                    [
                        'no' => 11,
                        'name' => 'Daging Ayam Ras Segar',
                        'level' => 2,
                        $syncDate => '40,800',
                    ],
                    [
                        'no' => 12,
                        'name' => 'Minyak Goreng Curah',
                        'level' => 2,
                        $syncDate => '20,050',
                    ],
                    [
                        'no' => 13,
                        'name' => 'Gula Pasir Lokal',
                        'level' => 2,
                        $syncDate => '19,800',
                    ],
                    [
                        'no' => 14,
                        'name' => 'Telur Ayam Ras Segar',
                        'level' => 2,
                        $syncDate => '30,550',
                    ],
                ],
            ], 200),
        ]);

        // Petani dan Pembeli tidak boleh memicu sinkronisasi harga & tidak melihat tombol perbarui di dashboard
        $this->actingAs($budi)->get('/')->assertDontSee(route('farmbridge.pihps.sync'), false);
        $this->actingAs($buyer)->get('/')->assertDontSee(route('farmbridge.pihps.sync'), false);

        $this->actingAs($budi)
            ->post(route('farmbridge.pihps.sync'), ['_tab' => 'prices'])
            ->assertSessionHas('error');
        $this->actingAs($buyer)
            ->post(route('farmbridge.pihps.sync'), ['_tab' => 'prices'])
            ->assertSessionHas('error');

        // Hanya Admin yang dapat melihat tombol & memicu sinkronisasi PIHPS Bank Indonesia
        $this->actingAs($admin)->get('/')->assertSee(route('farmbridge.pihps.sync'), false);

        $this->actingAs($admin)
            ->post(route('farmbridge.pihps.sync'), ['_tab' => 'prices'])
            ->assertSessionHas('success');

        $cabai = Commodity::where('name', 'Cabai Merah Keriting')->firstOrFail();
        $cabaiRef = PriceReference::where('commodity_id', $cabai->id)
            ->where('source', 'PIHPS Bank Indonesia (bi.go.id)')
            ->whereDate('recorded_at', $isoDate)
            ->first();
        $this->assertNotNull($cabaiRef);
        $this->assertEquals(88500, (float) $cabaiRef->price);

        $bawang = Commodity::where('name', 'Bawang Merah Brebes')->firstOrFail();
        $bawangRef = PriceReference::where('commodity_id', $bawang->id)
            ->where('source', 'PIHPS Bank Indonesia (bi.go.id)')
            ->whereDate('recorded_at', $isoDate)
            ->first();
        $this->assertNotNull($bawangRef);
        $this->assertEquals(42750, (float) $bawangRef->price);

        $rawit = Commodity::where('name', 'Cabai Rawit Merah')->first();
        $this->assertNotNull($rawit);
        $rawitRef = PriceReference::where('commodity_id', $rawit->id)
            ->where('source', 'PIHPS Bank Indonesia (bi.go.id)')
            ->whereDate('recorded_at', $isoDate)
            ->first();
        $this->assertNotNull($rawitRef);
        $this->assertEquals(105200, (float) $rawitRef->price);

        // Komoditas non-hasil panen (daging, minyak, gula, telur) tidak ikut disinkronkan
        foreach (['Daging Ayam Ras', 'Minyak Goreng Curah', 'Gula Pasir Lokal', 'Telur Ayam Ras'] as $excludedName) {
            $excludedCommodity = Commodity::where('name', $excludedName)->first();
            if ($excludedCommodity) {
                $this->assertNull(
                    PriceReference::where('commodity_id', $excludedCommodity->id)
                        ->where('source', 'PIHPS Bank Indonesia (bi.go.id)')
                        ->first()
                );
            }
        }
    }

    public function test_collective_demands_are_scoped_per_buyer_account(): void
    {
        $ownerBuyer = User::where('email', 'buyer@farmbridge.com')->firstOrFail();
        $otherBuyer = User::create([
            'name' => 'Pembeli Baru Tanpa Kolektif',
            'email' => 'buyer.kosong@farmbridge.com',
            'password' => bcrypt('password'),
            'role' => 'buyer',
        ]);
        $commodity = Commodity::where('is_active', true)->firstOrFail();

        // Pembeli A membuat permintaan kolektif khusus
        $this->actingAs($ownerBuyer)->post(route('farmbridge.create-demand'), [
            'commodity_id' => $commodity->id,
            'required_quantity' => 200,
            'needed_date' => now()->addDays(6)->toDateString(),
            'delivery_location' => 'Gudang Eksklusif Pembeli Satu',
        ])->assertSessionHas('success');

        // Pembeli A melihat permintaan kolektif miliknya sendiri
        $this->actingAs($ownerBuyer)
            ->get('/?tab=collective')
            ->assertStatus(200)
            ->assertSee('Gudang Eksklusif Pembeli Satu');

        // Pembeli B yang belum membuat kolektif tidak melihat kolektif milik Pembeli A (kosong)
        $otherView = $this->actingAs($otherBuyer)->get('/?tab=collective');
        $otherView->assertStatus(200);
        $otherView->assertDontSee('Gudang Eksklusif Pembeli Satu');
        $otherView->assertViewHas('demands', fn ($demands) => $demands->isEmpty());
        $otherView->assertSee('Belum ada permintaan kolektif.');
    }

    public function test_dynamic_qris_embeds_exact_checkout_amount_on_payment_page(): void
    {
        $budi = User::where('email', 'petani@farmbridge.com')->firstOrFail();
        $buyer = User::where('email', 'buyer@farmbridge.com')->firstOrFail();
        $commodity = Commodity::create([
            'name' => 'Komoditas QRIS Dinamis Uji',
            'slug' => 'komoditas-qris-dinamis-uji-' . uniqid(),
            'unit' => 'kg',
            'is_active' => true,
        ]);

        $listing = ProductListing::create([
            'farmer_id' => $budi->id,
            'commodity_id' => $commodity->id,
            'title' => 'Cabai QRIS Dinamis Nominal',
            'price_per_unit' => 19400,
            'initial_quantity' => 10,
            'available_quantity' => 10,
            'harvest_date' => now()->toDateString(),
            'status' => 'active',
        ]);

        // Checkout 3 unit x 19.400 = 58.200 via QRIS
        $this->actingAs($buyer)->post(route('farmbridge.buy'), [
            'product_id' => $listing->id,
            'quantity' => 3,
            'delivery_address' => 'Jl. Asia Afrika No. 10 Bandung',
            'payment_method' => 'qris',
        ])->assertRedirect();

        $payment = Payment::latest('id')->firstOrFail();
        $this->assertEquals(58200, (float) $payment->amount);

        $qrisService = app(QrisService::class);
        $payload = $qrisService->generateDynamicPayload((float) $payment->amount);
        $tags = $qrisService->parseTlvMap($payload);

        // Point of Initiation Method harus '12' (Dynamic QRIS) & Tag '54' tepat 58200 & CRC16 valid
        $this->assertSame('12', $tags['01'] ?? null);
        $this->assertSame('58200', $tags['54'] ?? null);
        $this->assertSame($tags['63'] ?? '', $qrisService->crc16CcittFalse(substr($payload, 0, -4)));

        $page = $this->actingAs($buyer)->get(route('farmbridge.payments.show', $payment));
        $page->assertStatus(200);
        $page->assertSee('data:image/svg+xml;base64,', false);
        $page->assertSee('Nominal Rp58.200 terisi otomatis');
    }

    public function test_pihps_push_api_endpoint_validates_token_and_updates_prices(): void
    {
        $isoDate = now()->toDateString();

        // 1. Jika PIHPS_SYNC_TOKEN belum diatur di .env server -> tolak 503
        config(['services.pihps.sync_token' => '']);
        $this->postJson(route('api.pihps.push'), [
            'items' => [
                ['name' => 'Cabai Merah Keriting', 'unit' => 'kg', 'price' => 89000, 'date' => $isoDate],
            ],
        ])->assertStatus(503);

        // 2. Token salah / kosong -> tolak 401
        config(['services.pihps.sync_token' => 'secret-token-segaria']);
        $this->withHeaders(['X-Pihps-Token' => 'token-salah'])
            ->postJson(route('api.pihps.push'), [
                'items' => [
                    ['name' => 'Cabai Merah Keriting', 'unit' => 'kg', 'price' => 89000, 'date' => $isoDate],
                ],
            ])->assertStatus(401);

        // 3. Token valid -> 200 OK & harga tersimpan ke PriceReference
        $this->withHeaders(['X-Pihps-Token' => 'secret-token-segaria'])
            ->postJson(route('api.pihps.push'), [
                'items' => [
                    ['name' => 'Cabai Merah Keriting', 'unit' => 'kg', 'price' => 89500, 'date' => $isoDate],
                    ['name' => 'Bawang Merah Brebes', 'unit' => 'kg', 'price' => 43200, 'date' => $isoDate],
                ],
            ])
            ->assertStatus(200)
            ->assertJsonPath('ok', true)
            ->assertJsonPath('synced', 2);

        $cabai = Commodity::where('name', 'Cabai Merah Keriting')->firstOrFail();
        $cabaiRef = PriceReference::where('commodity_id', $cabai->id)
            ->where('source', 'PIHPS Bank Indonesia (bi.go.id)')
            ->whereDate('recorded_at', $isoDate)
            ->first();
        $this->assertNotNull($cabaiRef);
        $this->assertEquals(89500, (float) $cabaiRef->price);
    }

    public function test_pihps_sync_command_can_push_live_bi_prices_to_remote_server(): void
    {
        $syncDate = now()->format('d/m/Y');

        Http::fake([
            'www.bi.go.id/*' => Http::response([
                'data' => [
                    [
                        'no' => 6,
                        'name' => 'Cabai Merah Keriting ',
                        'level' => 2,
                        $syncDate => '91,450',
                    ],
                ],
            ], 200),
            'https://segaria.domcloud.dev/api/pihps/push' => Http::response([
                'ok' => true,
                'synced' => 1,
                'message' => 'Berhasil menyinkronkan 1 harga komoditas.',
            ], 200),
        ]);

        $this->artisan('pihps:sync', [
            '--url' => 'https://segaria.domcloud.dev',
            '--token' => 'secret-token-segaria',
            '--remote-only' => true,
        ])->assertExitCode(0);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://segaria.domcloud.dev/api/pihps/push'
                && $request->header('X-Pihps-Token') === ['secret-token-segaria']
                && $request->data()['items'][0]['name'] === 'Cabai Merah Keriting'
                && $request->data()['items'][0]['price'] === 91450;
        });
    }

    public function test_pihps_sync_can_export_json_and_admin_can_import_it(): void
    {
        $admin = User::where('email', 'admin@farmbridge.com')->firstOrFail();
        $budi = User::where('email', 'petani@farmbridge.com')->firstOrFail();
        $syncDate = now()->format('d/m/Y');
        $isoDate = now()->toDateString();
        $exportPath = storage_path('app/test-pihps-export.json');
        if (File::exists($exportPath)) {
            File::delete($exportPath);
        }

        Http::fake([
            'www.bi.go.id/*' => Http::response([
                'data' => [
                    [
                        'no' => 6,
                        'name' => 'Cabai Merah Keriting ',
                        'level' => 2,
                        $syncDate => '92,300',
                    ],
                    [
                        'no' => 2,
                        'name' => 'Bawang Merah Ukuran Sedang',
                        'level' => 2,
                        $syncDate => '43,900',
                    ],
                ],
            ], 200),
        ]);

        // 1. Export JSON dari command artisan
        $this->artisan('pihps:sync', [
            '--export' => true,
            '--output' => $exportPath,
            '--remote-only' => true,
        ])->assertExitCode(0);

        $this->assertTrue(File::exists($exportPath));
        $jsonContent = File::get($exportPath);

        // 2. Petani dilarang mengunggah JSON harga PIHPS
        $jsonUploadForbidden = UploadedFile::fake()->createWithContent('pihps-prices.json', $jsonContent);
        $this->actingAs($budi)->post(route('farmbridge.pihps.import'), [
            'pihps_file' => $jsonUploadForbidden,
        ])->assertSessionHas('error');

        // 3. Admin dapat mengunggah JSON hasil export & harga langsung terupdate
        $jsonUploadAdmin = UploadedFile::fake()->createWithContent('pihps-prices.json', $jsonContent);
        $this->actingAs($admin)->post(route('farmbridge.pihps.import'), [
            'pihps_file' => $jsonUploadAdmin,
            '_tab' => 'prices',
        ])->assertSessionHas('success');

        $cabai = Commodity::where('name', 'Cabai Merah Keriting')->firstOrFail();
        $cabaiRef = PriceReference::where('commodity_id', $cabai->id)
            ->where('source', 'PIHPS Bank Indonesia (bi.go.id)')
            ->whereDate('recorded_at', $isoDate)
            ->firstOrFail();
        $this->assertEquals(92300, (float) $cabaiRef->price);

        $this->actingAs($admin)->get('/')->assertSee(route('farmbridge.pihps.import'), false);

        File::delete($exportPath);
    }
}
