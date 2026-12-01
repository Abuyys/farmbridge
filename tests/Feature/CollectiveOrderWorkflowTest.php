<?php

namespace Tests\Feature;

use App\Models\BuyerDemand;
use App\Models\CollectiveBatchItem;
use App\Models\Commodity;
use App\Models\FarmerPayout;
use App\Models\Order;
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
        $demand = BuyerDemand::where('status', 'open')->firstOrFail();
        $initialFulfilled = (float) $demand->fulfilled_quantity;
        $budi = User::where('email', 'petani@farmbridge.com')->firstOrFail();

        // 1. Petani ikut kolektif -> LANGSUNG status 'packing', kuota langsung bertambah & SLA timer aktif
        $this->post(route('farmbridge.switch-role'), ['account' => 'farmer:' . $budi->id]);
        $this->post(route('farmbridge.contribute'), [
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
        $this->post(route('farmbridge.ship-contribution'), [
            'item_id' => $item->id,
        ])->assertSessionHas('success');

        $item->refresh();
        $this->assertEquals('shipped', $item->status);
        $this->assertNotNull($item->shipped_at);

        // 3a. Admin tidak boleh memicu pencairan dana
        $this->post(route('farmbridge.switch-role'), ['account' => 'admin']);
        $this->post(route('farmbridge.confirm-receipt'), [
            'item_id' => $item->id,
        ])->assertSessionHas('error');
        $this->assertEquals('shipped', $item->fresh()->status);

        // 3b. Pembeli klik "Sudah Diterima" -> status 'completed' & FarmerPayout otomatis 'paid' ke petani
        $this->post(route('farmbridge.switch-role'), ['account' => 'buyer']);
        $this->post(route('farmbridge.confirm-receipt'), [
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
        $demand = BuyerDemand::where('status', 'open')->firstOrFail();
        $budi = User::where('email', 'petani@farmbridge.com')->firstOrFail();

        $this->post(route('farmbridge.switch-role'), ['account' => 'farmer:' . $budi->id]);
        $this->post(route('farmbridge.contribute'), [
            'demand_id' => $demand->id,
            'contributed_quantity' => 80,
        ])->assertSessionHas('success');

        $item = CollectiveBatchItem::whereHas('collectiveBatch', function ($q) use ($demand) {
            $q->where('buyer_demand_id', $demand->id);
        })->latest('id')->firstOrFail();

        $fulfilledAfterContribute = (float) $demand->fresh()->fulfilled_quantity;

        // Simulasi hari ke-11 -> harus muncul peringatan kirim
        $this->post(route('farmbridge.simulate-sla'), [
            'item_id' => $item->id,
            'days' => 11,
        ])->assertRedirect();

        $item->refresh();
        $this->assertTrue($item->isWarningPeriod());
        $this->assertFalse($item->isAutoCancelPeriod());

        $responseH11 = $this->get('/');
        $responseH11->assertStatus(200);
        $responseH11->assertSee('PERINGATAN H+11');
        $this->assertEquals('packing', $item->fresh()->status);

        // Simulasi hari ke-14 -> membuka '/' otomatis membatalkan dan mengembalikan kuota
        $this->post(route('farmbridge.simulate-sla'), [
            'item_id' => $item->id,
            'days' => 14,
        ])->assertRedirect();

        $responseH14 = $this->get('/');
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
        $commodity = Commodity::where('is_active', true)->firstOrFail();

        $budiProduct = ProductListing::where('farmer_id', $budi->id)->firstOrFail();
        $sitiProduct = ProductListing::where('farmer_id', $siti->id)->firstOrFail();

        // Masuk sebagai Pak Budi -> hanya melihat produk Pak Budi dan tidak bisa beli
        $this->post(route('farmbridge.switch-role'), ['account' => 'farmer:' . $budi->id]);
        $budiView = $this->get('/');
        $budiView->assertStatus(200);
        $budiView->assertSee($budiProduct->title);
        $budiView->assertDontSee($sitiProduct->title);
        $budiView->assertDontSee('Beli Sekarang');

        $orderCountBefore = Order::count();
        $this->post(route('farmbridge.buy'), [
            'product_id' => $sitiProduct->id,
            'quantity' => 5,
            'delivery_address' => 'Alamat Test',
        ])->assertSessionHas('error');
        $this->assertEquals($orderCountBefore, Order::count());

        // Pak Budi CREATE barang jualan baru
        $this->post(route('farmbridge.create-listing'), [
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
        $this->post(route('farmbridge.update-listing'), [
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
        $this->post(route('farmbridge.update-listing'), [
            'listing_id' => $sitiProduct->id,
            'commodity_id' => $commodity->id,
            'title' => 'Hack Siti Product',
            'price_per_unit' => 1000,
            'available_quantity' => 1,
            'status' => 'active',
        ])->assertSessionHas('error');
        $this->assertNotEquals('Hack Siti Product', $sitiProduct->fresh()->title);

        $this->post(route('farmbridge.delete-listing'), [
            'listing_id' => $sitiProduct->id,
        ])->assertSessionHas('error');
        $this->assertNotNull(ProductListing::find($sitiProduct->id));

        // Pak Budi DELETE barang jualan miliknya sendiri (yang belum pernah dibeli)
        $this->post(route('farmbridge.delete-listing'), [
            'listing_id' => $newListing->id,
        ])->assertSessionHas('success');
        $this->assertNull(ProductListing::find($newListing->id));
    }

    public function test_admin_can_manage_commodities_prices_and_monitor_platform(): void
    {
        // Non-admin tidak boleh kelola komoditas
        $this->post(route('farmbridge.switch-role'), ['account' => 'buyer']);
        $this->post(route('farmbridge.admin.commodities.store'), [
            'name' => 'Wortel Uji',
            'unit' => 'kg',
        ])->assertSessionHas('error');

        // Masuk sebagai Admin
        $this->post(route('farmbridge.switch-role'), ['account' => 'admin']);
        $adminView = $this->get('/');
        $adminView->assertStatus(200);
        $adminView->assertSee('Panel Kelola & Monitoring Admin');

        // Admin tambah komoditas + harga acuan awal
        $this->post(route('farmbridge.admin.commodities.store'), [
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
        $this->post(route('farmbridge.admin.commodities.update'), [
            'commodity_id' => $commodity->id,
            'name' => 'Wortel Brastagi Super',
            'unit' => 'kg',
            'description' => 'Kualitas ekspor.',
        ])->assertSessionHas('success');
        $this->assertEquals('Wortel Brastagi Super', $commodity->fresh()->name);

        // Admin toggle nonaktifkan
        $this->post(route('farmbridge.admin.commodities.toggle'), [
            'commodity_id' => $commodity->id,
        ])->assertSessionHas('success');
        $this->assertFalse($commodity->fresh()->is_active);

        // Admin tambah referensi harga baru
        $this->post(route('farmbridge.admin.prices.store'), [
            'commodity_id' => $commodity->id,
            'price' => 15500,
            'market_location' => 'Pasar Induk Caringin',
            'source' => 'Admin FarmBridge',
        ])->assertSessionHas('success');
        $this->assertEquals(2, PriceReference::where('commodity_id', $commodity->id)->count());
    }
}
