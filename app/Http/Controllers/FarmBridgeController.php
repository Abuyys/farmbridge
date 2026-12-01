<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Models\User;
use App\Models\Commodity;
use App\Models\PriceReference;
use App\Models\ProductListing;
use App\Models\BuyerDemand;
use App\Models\CollectiveBatch;
use App\Models\CollectiveBatchItem;
use App\Models\HarvestPlan;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\FarmerPayout;
use App\Models\Agreement;

class FarmBridgeController extends Controller
{
    /**
     * Resolve role dan user aktif dari session simulasi
     */
    private function resolveCurrentContext(): array
    {
        $currentRole = session('active_role', 'guest');
        $activeUserId = session('active_user_id');
        $currentUser = null;

        if ($currentRole === 'farmer') {
            if ($activeUserId) {
                $currentUser = User::with('farmerProfile')
                    ->where('role', 'farmer')
                    ->find($activeUserId);
            }
            if (!$currentUser) {
                $currentUser = User::with('farmerProfile')->where('role', 'farmer')->first();
            }
        } elseif ($currentRole === 'buyer') {
            $currentUser = User::with('buyerProfile')->where('role', 'buyer')->first();
        } elseif ($currentRole === 'admin') {
            $currentUser = User::where('role', 'admin')->first();
        }

        return [$currentRole, $currentUser];
    }

    /**
     * Tampilan utama platform FarmBridge (Marketplace & Collective Order)
     */
    public function index(Request $request)
    {
        // 0. Evaluasi Otomatis Batas SLA 14 Hari:
        // Jika pasokan berstatus 'accepted' atau 'packing' dan sudah >= 14 hari belum dikirim ('shipped'), batalkan otomatis!
        $expiredItems = CollectiveBatchItem::with('collectiveBatch.buyerDemand')
            ->whereIn('status', ['accepted', 'packing'])
            ->whereNotNull('accepted_at')
            ->where('accepted_at', '<=', now()->subDays(14))
            ->get();

        $newlyAutoCancelled = [];
        foreach ($expiredItems as $exp) {
            DB::transaction(function () use ($exp, &$newlyAutoCancelled) {
                $exp->status = 'auto_cancelled';
                $exp->cancelled_at = now();
                $exp->save();

                $demand = $exp->collectiveBatch?->buyerDemand;
                if ($demand) {
                    $demand->fulfilled_quantity = max(0, $demand->fulfilled_quantity - $exp->accepted_quantity);
                    if ($demand->fulfilled_quantity >= $demand->required_quantity) {
                        $demand->status = 'fulfilled';
                    } elseif ($demand->fulfilled_quantity > 0) {
                        $demand->status = 'partially_fulfilled';
                    } else {
                        $demand->status = 'open';
                    }
                    $demand->save();
                }

                $batch = $exp->collectiveBatch;
                if ($batch) {
                    $batch->total_quantity = max(0, $batch->total_quantity - $exp->accepted_quantity);
                    $batch->save();
                }

                Agreement::where('collective_batch_item_id', $exp->id)->update([
                    'status' => 'cancelled',
                    'notes' => 'Dibatalkan otomatis oleh sistem karena melewati batas waktu 14 hari tanpa pengiriman.',
                ]);

                $newlyAutoCancelled[] = $exp;
            });
        }

        // 1. Dapatkan simulasi user aktif dari session
        [$currentRole, $currentUser] = $this->resolveCurrentContext();

        // 2. Data Marketplace:
        // Petani hanya melihat barang yang dia jual sendiri (dan tidak bisa membeli).
        // Pembeli, Tamu, dan Admin melihat semua listing aktif di marketplace.
        if ($currentRole === 'farmer' && $currentUser) {
            $products = ProductListing::with(['farmer.farmerProfile', 'commodity'])
                ->where('farmer_id', $currentUser->id)
                ->latest()
                ->get();
        } else {
            $products = ProductListing::with(['farmer.farmerProfile', 'commodity'])
                ->where('status', 'active')
                ->latest()
                ->get();
        }

        // 3. Data Collective Order (Permintaan Pembeli Partai Besar)
        $demands = BuyerDemand::with(['buyer.buyerProfile', 'commodity', 'collectiveBatch.items.harvestPlan.farmer'])
            ->latest()
            ->get();

        // Hitung peringatan SLA (>= 10 hari belum dikirim)
        $slaWarningQuery = CollectiveBatchItem::with(['collectiveBatch.buyerDemand.commodity', 'harvestPlan.farmer'])
            ->whereIn('status', ['accepted', 'packing'])
            ->whereNotNull('accepted_at')
            ->where('accepted_at', '<=', now()->subDays(10));

        if ($currentRole === 'farmer' && $currentUser) {
            $slaWarningQuery->whereHas('harvestPlan', function ($q) use ($currentUser) {
                $q->where('farmer_id', $currentUser->id);
            });
        }
        $slaWarningItems = $slaWarningQuery->get();

        // 4. Referensi Harga Pasar PIHPS
        $priceReferences = PriceReference::with('commodity')
            ->latest('recorded_at')
            ->get();

        // 5. Komoditas aktif untuk form tambah & semua komoditas untuk kelola Admin
        $commodities = Commodity::where('is_active', true)->get();
        $allCommodities = Commodity::withCount(['productListings', 'buyerDemands'])->latest()->get();

        // 6. Daftar petani untuk dropdown ganti akun demo
        $demoFarmers = User::with('farmerProfile')->where('role', 'farmer')->get();

        // 7. Data Riwayat & Monitoring sesuai role
        $myOrders = collect();
        $myDemands = collect();
        $myContributions = collect();
        $myPayouts = collect();
        $adminStats = [];

        if ($currentUser && $currentRole === 'buyer') {
            $myOrders = Order::with('items.productListing.commodity')
                ->where('buyer_id', $currentUser->id)
                ->latest()
                ->get();

            $myDemands = BuyerDemand::with(['commodity', 'collectiveBatch.items.harvestPlan.farmer'])
                ->where('buyer_id', $currentUser->id)
                ->latest()
                ->get();
        } elseif ($currentUser && $currentRole === 'farmer') {
            $myContributions = CollectiveBatchItem::with(['collectiveBatch.buyerDemand.commodity', 'harvestPlan', 'farmerPayout'])
                ->whereHas('harvestPlan', function ($q) use ($currentUser) {
                    $q->where('farmer_id', $currentUser->id);
                })
                ->latest()
                ->get();

            $myPayouts = FarmerPayout::with('collectiveBatchItem.collectiveBatch.buyerDemand.commodity')
                ->where('farmer_id', $currentUser->id)
                ->latest()
                ->get();
        } elseif ($currentRole === 'admin') {
            $adminStats = [
                'total_users' => User::count(),
                'total_farmers' => User::where('role', 'farmer')->count(),
                'total_buyers' => User::where('role', 'buyer')->count(),
                'total_commodities' => Commodity::count(),
                'total_listings' => ProductListing::count(),
                'total_demands' => BuyerDemand::count(),
                'total_orders' => Order::count(),
                'total_orders_value' => Order::sum('total_amount'),
                'total_payouts_count' => FarmerPayout::where('status', 'paid')->count(),
                'total_payouts_value' => FarmerPayout::where('status', 'paid')->sum('net_amount'),
                'recent_payouts' => FarmerPayout::with(['farmer', 'collectiveBatchItem.collectiveBatch.buyerDemand.commodity'])->latest()->take(10)->get(),
                'recent_orders' => Order::with(['buyer', 'items.productListing'])->latest()->take(10)->get(),
                'all_users' => User::with(['farmerProfile', 'buyerProfile'])->latest()->get(),
                'all_contributions' => CollectiveBatchItem::with(['harvestPlan.farmer', 'collectiveBatch.buyerDemand.commodity'])->latest()->take(15)->get(),
            ];
        }

        return view('farmbridge', compact(
            'currentRole',
            'currentUser',
            'demoFarmers',
            'products',
            'demands',
            'priceReferences',
            'commodities',
            'allCommodities',
            'myOrders',
            'myDemands',
            'myContributions',
            'myPayouts',
            'adminStats',
            'slaWarningItems',
            'newlyAutoCancelled'
        ));
    }

    /**
     * Switch User untuk mempermudah pengujian & demonstrasi role
     */
    public function switchRole(Request $request)
    {
        $account = $request->input('account');
        $role = $request->input('role', 'guest');
        $userId = $request->input('user_id');

        if ($account) {
            if (str_starts_with($account, 'farmer:')) {
                $id = (int) str_replace('farmer:', '', $account);
                $farmer = User::where('role', 'farmer')->find($id);
                $role = 'farmer';
                $userId = $farmer?->id;
            } else {
                $role = $account;
                $userId = null;
            }
        }

        session([
            'active_role' => $role,
            'active_user_id' => $userId,
        ]);

        if ($role === 'farmer') {
            $farmer = $userId
                ? User::where('role', 'farmer')->find($userId)
                : User::where('role', 'farmer')->first();
            $label = ($farmer?->name ?? 'Petani') . ' (Petani)';
        } elseif ($role === 'buyer') {
            $buyer = User::where('role', 'buyer')->first();
            $label = ($buyer?->name ?? 'Pembeli') . ' (Pembeli)';
        } elseif ($role === 'admin') {
            $label = 'Admin FarmBridge (Monitoring)';
        } else {
            $label = 'Pengunjung (Tamu)';
        }

        return redirect()->back()->with('success', 'Berhasil beralih mode sebagai: ' . $label);
    }

    /**
     * Beli produk langsung di Direct Marketplace (DILARANG untuk Petani)
     */
    public function buyProduct(Request $request)
    {
        session()->flash('active_tab', 'marketplace');

        if (session('active_role') === 'farmer') {
            return redirect()->back()->with('error', 'Akun petani tidak dapat membeli barang di Marketplace. Petani hanya menjual dan mengelola hasil panennya sendiri.');
        }

        $request->validate([
            'product_id' => 'required|exists:product_listings,id',
            'quantity' => 'required|numeric|min:1',
            'delivery_address' => 'required|string|max:500',
        ]);

        $product = ProductListing::with('commodity')->findOrFail($request->product_id);
        $qty = (float) $request->quantity;

        if ($qty > $product->available_quantity) {
            return redirect()->back()->with('error', "Stok tidak mencukupi! Sisa stok tersedia hanya {$product->available_quantity} {$product->commodity->unit}.");
        }

        $buyer = User::where('role', 'buyer')->first();
        if (!$buyer) {
            return redirect()->back()->with('error', 'Akun pembeli tidak ditemukan.');
        }

        DB::transaction(function () use ($product, $qty, $buyer, $request) {
            $subtotal = $qty * $product->price_per_unit;

            $order = Order::create([
                'buyer_id' => $buyer->id,
                'order_code' => 'ORD-' . date('Ymd') . '-' . strtoupper(Str::random(5)),
                'subtotal' => $subtotal,
                'total_amount' => $subtotal,
                'delivery_address' => $request->delivery_address,
                'status' => 'paid',
            ]);

            OrderItem::create([
                'order_id' => $order->id,
                'product_listing_id' => $product->id,
                'quantity' => $qty,
                'unit_price' => $product->price_per_unit,
                'subtotal' => $subtotal,
                'status' => 'paid',
            ]);

            $product->available_quantity -= $qty;
            if ($product->available_quantity <= 0) {
                $product->available_quantity = 0;
                $product->status = 'sold_out';
            }
            $product->save();
        });

        return redirect()->back()->with('success', "Pembelian {$qty} {$product->commodity->unit} {$product->title} berhasil! Stok otomatis terpotong di database MySQL.");
    }

    /**
     * Tahap 1: Petani ikut kolektif -> LANGSUNG masuk status SEDANG DIKEMAS (packing)
     * Tidak perlu melalui draf persetujuan pembeli lagi.
     */
    public function contributeDemand(Request $request)
    {
        session()->flash('active_tab', 'collective');

        if (in_array(session('active_role'), ['buyer', 'admin'])) {
            return redirect()->back()->with('error', 'Hanya akun Petani yang dapat mengajukan pasokan panen kolektif.');
        }

        $request->validate([
            'demand_id' => 'required|exists:buyer_demands,id',
            'contributed_quantity' => 'required|numeric|min:1',
        ]);

        $demand = BuyerDemand::with(['collectiveBatch', 'commodity'])->findOrFail($request->demand_id);
        $qty = (float) $request->contributed_quantity;
        $remainingNeeded = $demand->required_quantity - $demand->fulfilled_quantity;

        if ($remainingNeeded <= 0) {
            return redirect()->back()->with('error', 'Permintaan ini sudah terpenuhi sepenuhnya!');
        }

        if ($qty > $remainingNeeded) {
            return redirect()->back()->with('error', "Kuantitas melebihi sisa kebutuhan ({$remainingNeeded} {$demand->commodity->unit})!");
        }

        [$currentRole, $currentUser] = $this->resolveCurrentContext();
        $farmer = ($currentRole === 'farmer' && $currentUser)
            ? $currentUser
            : User::where('role', 'farmer')->first();

        if (!$farmer) {
            return redirect()->back()->with('error', 'Akun petani tidak ditemukan.');
        }

        DB::transaction(function () use ($demand, $qty, $farmer) {
            $harvestPlan = HarvestPlan::firstOrCreate(
                [
                    'farmer_id' => $farmer->id,
                    'commodity_id' => $demand->commodity_id,
                ],
                [
                    'estimated_quantity' => $qty * 2,
                    'available_quantity' => $qty * 2,
                    'estimated_harvest_date' => $demand->needed_date,
                    'grade' => $demand->required_grade ?? 'Grade A',
                    'notes' => 'Alokasi panen untuk Collective Order ' . $demand->id,
                    'status' => 'partially_allocated',
                ]
            );

            $batch = $demand->collectiveBatch;
            if (!$batch) {
                $batch = CollectiveBatch::create([
                    'buyer_demand_id' => $demand->id,
                    'batch_code' => 'BATCH-' . strtoupper(Str::random(8)),
                    'total_quantity' => 0,
                    'status' => 'collecting',
                ]);
            }

            $now = now();
            // Langsung masuk status 'packing' (Sedang Dikemas) dan menambah kuota permintaan
            $item = CollectiveBatchItem::create([
                'collective_batch_id' => $batch->id,
                'harvest_plan_id' => $harvestPlan->id,
                'contributed_quantity' => $qty,
                'accepted_quantity' => $qty,
                'unit_price' => $demand->buyer_price,
                'status' => 'packing',
                'accepted_at' => $now,
                'packed_at' => $now,
            ]);

            Agreement::create([
                'collective_batch_item_id' => $item->id,
                'status' => 'accepted',
                'confirmed_at' => $now,
                'notes' => 'Petani ikut kolektif dan langsung masuk tahap Sedang Dikemas.',
            ]);

            $demand->fulfilled_quantity += $qty;
            if ($demand->fulfilled_quantity >= $demand->required_quantity) {
                $demand->status = 'fulfilled';
                $batch->status = 'fulfilled';
            } else {
                $demand->status = 'partially_fulfilled';
            }
            $demand->save();

            $batch->total_quantity += $qty;
            $batch->save();
        });

        return redirect()->back()->with('success', "Berhasil ikut kolektif {$qty} {$demand->commodity->unit} ({$farmer->name})! Status langsung masuk ke SEDANG DIKEMAS (timer SLA 14 hari aktif).");
    }

    /**
     * Tahap 2: Petani mengubah status menjadi SEDANG DIKIRIM
     */
    public function shipContribution(Request $request)
    {
        session()->flash('active_tab', $request->input('_tab', 'collective'));

        if (in_array(session('active_role'), ['buyer', 'admin'])) {
            return redirect()->back()->with('error', 'Hanya Petani yang dapat mengubah status menjadi Sedang Dikirim.');
        }

        $request->validate([
            'item_id' => 'required|exists:collective_batch_items,id',
        ]);

        $item = CollectiveBatchItem::with('harvestPlan')->findOrFail($request->item_id);

        [$currentRole, $currentUser] = $this->resolveCurrentContext();
        if ($currentRole === 'farmer' && $currentUser && $item->harvestPlan->farmer_id !== $currentUser->id) {
            return redirect()->back()->with('error', 'Anda tidak dapat mengubah status pasokan milik petani lain.');
        }

        if (!in_array($item->status, ['accepted', 'packing'])) {
            return redirect()->back()->with('error', 'Item harus berstatus Disetujui atau Sedang Dikemas sebelum dikirim!');
        }

        $item->status = 'shipped';
        $item->shipped_at = now();
        $item->save();

        return redirect()->back()->with('success', 'Status pasokan berhasil diubah menjadi: SEDANG DIKIRIM! Menunggu konfirmasi penerimaan dari pembeli.');
    }

    /**
     * Tahap 5 & 6: Pembeli konfirmasi SUDAH DITERIMA -> Status Selesai & Uang Otomatis Masuk ke Petani
     */
    public function confirmReceipt(Request $request)
    {
        session()->flash('active_tab', $request->input('_tab', 'collective'));

        if (in_array(session('active_role'), ['farmer', 'admin'])) {
            return redirect()->back()->with('error', 'Pencairan dana hanya dipicu setelah Pembeli mengonfirmasi barang sudah diterima.');
        }

        $request->validate([
            'item_id' => 'required|exists:collective_batch_items,id',
        ]);

        $item = CollectiveBatchItem::with(['collectiveBatch.buyerDemand', 'harvestPlan.farmer'])->findOrFail($request->item_id);

        if ($item->status !== 'shipped') {
            return redirect()->back()->with('error', 'Konfirmasi penerimaan hanya bisa dilakukan setelah petani mengirim barang (status Sedang Dikirim).');
        }

        DB::transaction(function () use ($item) {
            $item->status = 'completed';
            $item->save();

            $gross = $item->accepted_quantity * $item->unit_price;
            FarmerPayout::create([
                'payment_id' => null,
                'collective_batch_item_id' => $item->id,
                'order_item_id' => null,
                'farmer_id' => $item->harvestPlan->farmer_id,
                'gross_amount' => $gross,
                'deduction_amount' => 0,
                'net_amount' => $gross,
                'status' => 'paid',
                'paid_at' => now(),
            ]);

            Agreement::where('collective_batch_item_id', $item->id)->update([
                'status' => 'completed',
            ]);
        });

        $payoutAmount = number_format($item->accepted_quantity * $item->unit_price, 0, ',', '.');
        return redirect()->back()->with('success', "Barang dikonfirmasi SUDAH DITERIMA oleh Pembeli! Status selesai dan dana sebesar Rp {$payoutAmount} otomatis masuk ke {$item->harvestPlan->farmer->name}.");
    }

    /**
     * Petani membuat listing jualan baru di Direct Marketplace (CREATE)
     */
    public function createListing(Request $request)
    {
        session()->flash('active_tab', 'marketplace');

        if (in_array(session('active_role'), ['buyer', 'admin'])) {
            return redirect()->back()->with('error', 'Hanya akun Petani yang dapat menambahkan barang jualan baru.');
        }

        $request->validate([
            'commodity_id' => 'required|exists:commodities,id',
            'title' => 'required|string|max:255',
            'price_per_unit' => 'required|numeric|min:500',
            'initial_quantity' => 'required|numeric|min:1',
            'grade' => 'nullable|string|max:50',
            'description' => 'nullable|string|max:1000',
            'status' => 'nullable|in:active,draft,inactive',
        ]);

        [$currentRole, $currentUser] = $this->resolveCurrentContext();
        $farmer = ($currentRole === 'farmer' && $currentUser)
            ? $currentUser
            : User::where('role', 'farmer')->first();

        ProductListing::create([
            'farmer_id' => $farmer->id,
            'commodity_id' => $request->commodity_id,
            'title' => $request->title,
            'description' => $request->description,
            'price_per_unit' => $request->price_per_unit,
            'initial_quantity' => $request->initial_quantity,
            'available_quantity' => $request->initial_quantity,
            'grade' => $request->grade ?? 'Grade A',
            'harvest_date' => now()->toDateString(),
            'status' => $request->input('status', 'active'),
        ]);

        return redirect()->back()->with('success', "Produk panen baru milik {$farmer->name} berhasil ditambahkan!");
    }

    /**
     * Petani mengubah barang jualannya sendiri di Direct Marketplace (UPDATE)
     */
    public function updateListing(Request $request)
    {
        session()->flash('active_tab', 'marketplace');

        if (in_array(session('active_role'), ['buyer', 'admin'])) {
            return redirect()->back()->with('error', 'Hanya akun Petani yang dapat mengubah barang jualannya.');
        }

        $request->validate([
            'listing_id' => 'required|exists:product_listings,id',
            'commodity_id' => 'required|exists:commodities,id',
            'title' => 'required|string|max:255',
            'price_per_unit' => 'required|numeric|min:500',
            'available_quantity' => 'required|numeric|min:0',
            'grade' => 'nullable|string|max:50',
            'description' => 'nullable|string|max:1000',
            'status' => 'required|in:draft,active,sold_out,inactive',
        ]);

        [$currentRole, $currentUser] = $this->resolveCurrentContext();
        $farmer = ($currentRole === 'farmer' && $currentUser)
            ? $currentUser
            : User::where('role', 'farmer')->first();

        $listing = ProductListing::findOrFail($request->listing_id);

        if ($listing->farmer_id !== $farmer->id) {
            return redirect()->back()->with('error', 'Anda tidak memiliki akses untuk mengubah barang jualan milik petani lain.');
        }

        $status = $request->status;
        if ((float) $request->available_quantity <= 0 && $status === 'active') {
            $status = 'sold_out';
        }

        $listing->update([
            'commodity_id' => $request->commodity_id,
            'title' => $request->title,
            'description' => $request->description,
            'price_per_unit' => $request->price_per_unit,
            'initial_quantity' => max($listing->initial_quantity, (float) $request->available_quantity),
            'available_quantity' => $request->available_quantity,
            'grade' => $request->grade ?? 'Grade A',
            'status' => $status,
        ]);

        return redirect()->back()->with('success', "Barang jualan \"{$listing->title}\" berhasil diperbarui!");
    }

    /**
     * Petani menghapus barang jualannya sendiri di Direct Marketplace (DELETE)
     */
    public function deleteListing(Request $request)
    {
        session()->flash('active_tab', 'marketplace');

        if (in_array(session('active_role'), ['buyer', 'admin'])) {
            return redirect()->back()->with('error', 'Hanya akun Petani yang dapat menghapus barang jualannya.');
        }

        $request->validate([
            'listing_id' => 'required|exists:product_listings,id',
        ]);

        [$currentRole, $currentUser] = $this->resolveCurrentContext();
        $farmer = ($currentRole === 'farmer' && $currentUser)
            ? $currentUser
            : User::where('role', 'farmer')->first();

        $listing = ProductListing::findOrFail($request->listing_id);

        if ($listing->farmer_id !== $farmer->id) {
            return redirect()->back()->with('error', 'Anda tidak memiliki akses untuk menghapus barang jualan milik petani lain.');
        }

        if ($listing->orderItems()->exists()) {
            return redirect()->back()->with('error', "Produk \"{$listing->title}\" sudah pernah dibeli pembeli sehingga tidak bisa dihapus permanen. Ubah statusnya menjadi Nonaktif lewat tombol Edit.");
        }

        $title = $listing->title;
        $listing->delete();

        return redirect()->back()->with('success', "Barang jualan \"{$title}\" berhasil dihapus!");
    }

    /**
     * Pembeli membuat permintaan pesanan kolektif baru (Collective Order)
     */
    public function createDemand(Request $request)
    {
        session()->flash('active_tab', 'collective');

        if (in_array(session('active_role'), ['farmer', 'admin'])) {
            return redirect()->back()->with('error', 'Hanya akun Pembeli yang dapat membuat permintaan pasokan kolektif.');
        }

        $request->validate([
            'commodity_id' => 'required|exists:commodities,id',
            'required_quantity' => 'required|numeric|min:10',
            'buyer_price' => 'required|numeric|min:500',
            'needed_date' => 'required|date|after:today',
            'delivery_location' => 'required|string|max:500',
            'required_grade' => 'nullable|string|max:50',
        ]);

        $buyer = User::where('role', 'buyer')->first();

        DB::transaction(function () use ($request, $buyer) {
            $demand = BuyerDemand::create([
                'buyer_id' => $buyer->id,
                'commodity_id' => $request->commodity_id,
                'required_quantity' => $request->required_quantity,
                'fulfilled_quantity' => 0,
                'buyer_price' => $request->buyer_price,
                'required_grade' => $request->required_grade ?? 'Grade A',
                'needed_date' => $request->needed_date,
                'deadline_at' => now()->addDays(5),
                'delivery_location' => $request->delivery_location,
                'status' => 'open',
            ]);

            CollectiveBatch::create([
                'buyer_demand_id' => $demand->id,
                'batch_code' => 'BATCH-' . strtoupper(Str::random(8)),
                'total_quantity' => 0,
                'status' => 'collecting',
            ]);
        });

        return redirect()->back()->with('success', 'Permintaan pasokan kolektif berhasil dipasang! Petani sekarang dapat ikut berkontribusi.');
    }

    /**
     * Helper Simulasi Pengujian SLA (Memajukan hari untuk pengujian peringatan 10 hari & auto-cancel 14 hari)
     */
    public function simulateSla(Request $request)
    {
        session()->flash('active_tab', 'collective');

        $request->validate([
            'item_id' => 'required|exists:collective_batch_items,id',
            'days' => 'required|integer',
        ]);

        $item = CollectiveBatchItem::findOrFail($request->item_id);
        $item->accepted_at = now()->subDays((int) $request->days);
        $item->save();

        return redirect()->back()->with('success', "Simulasi waktu berhasil! Waktu mulai pengemasan dimajukan ke {$request->days} hari yang lalu untuk menguji SLA.");
    }

    /**
     * Admin: Tambah Komoditas Baru (+ Harga Acuan awal jika diisi)
     */
    public function storeCommodity(Request $request)
    {
        session()->flash('active_tab', $request->input('_tab', 'my_activity'));

        if (session('active_role') !== 'admin') {
            return redirect()->back()->with('error', 'Hanya Admin yang dapat mengelola data komoditas.');
        }

        $request->validate([
            'name' => 'required|string|max:100',
            'unit' => 'required|string|max:30',
            'description' => 'nullable|string|max:500',
            'initial_price' => 'nullable|numeric|min:100',
        ]);

        $baseSlug = Str::slug($request->name);
        $slug = $baseSlug;
        $counter = 1;
        while (Commodity::where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $counter++;
        }

        DB::transaction(function () use ($request, $slug) {
            $commodity = Commodity::create([
                'name' => $request->name,
                'slug' => $slug,
                'unit' => $request->unit,
                'description' => $request->description,
                'is_active' => true,
            ]);

            if ($request->filled('initial_price')) {
                PriceReference::create([
                    'commodity_id' => $commodity->id,
                    'price' => $request->initial_price,
                    'market_location' => 'Pasar Induk Kramat Jati',
                    'source' => 'Admin FarmBridge / PIHPS',
                    'recorded_at' => now()->toDateString(),
                ]);
            }
        });

        return redirect()->back()->with('success', "Komoditas \"{$request->name}\" berhasil ditambahkan oleh Admin!");
    }

    /**
     * Admin: Ubah Data Komoditas
     */
    public function updateCommodity(Request $request)
    {
        session()->flash('active_tab', $request->input('_tab', 'my_activity'));

        if (session('active_role') !== 'admin') {
            return redirect()->back()->with('error', 'Hanya Admin yang dapat mengubah data komoditas.');
        }

        $request->validate([
            'commodity_id' => 'required|exists:commodities,id',
            'name' => 'required|string|max:100',
            'unit' => 'required|string|max:30',
            'description' => 'nullable|string|max:500',
        ]);

        $commodity = Commodity::findOrFail($request->commodity_id);
        $commodity->update([
            'name' => $request->name,
            'unit' => $request->unit,
            'description' => $request->description,
        ]);

        return redirect()->back()->with('success', "Data komoditas \"{$commodity->name}\" berhasil diperbarui!");
    }

    /**
     * Admin: Aktifkan / Nonaktifkan Komoditas
     */
    public function toggleCommodity(Request $request)
    {
        session()->flash('active_tab', $request->input('_tab', 'my_activity'));

        if (session('active_role') !== 'admin') {
            return redirect()->back()->with('error', 'Hanya Admin yang dapat mengaktifkan/menonaktifkan komoditas.');
        }

        $request->validate([
            'commodity_id' => 'required|exists:commodities,id',
        ]);

        $commodity = Commodity::findOrFail($request->commodity_id);
        $commodity->is_active = !$commodity->is_active;
        $commodity->save();

        $stateLabel = $commodity->is_active ? 'DIAKTIFKAN' : 'DINONAKTIFKAN';
        return redirect()->back()->with('success', "Komoditas \"{$commodity->name}\" berhasil {$stateLabel}!");
    }

    /**
     * Admin: Tambah Referensi Harga Pasar Baru
     */
    public function storePriceReference(Request $request)
    {
        session()->flash('active_tab', $request->input('_tab', 'prices'));

        if (session('active_role') !== 'admin') {
            return redirect()->back()->with('error', 'Hanya Admin yang dapat menambah referensi harga pasar.');
        }

        $request->validate([
            'commodity_id' => 'required|exists:commodities,id',
            'price' => 'required|numeric|min:100',
            'market_location' => 'required|string|max:255',
            'source' => 'required|string|max:255',
        ]);

        PriceReference::create([
            'commodity_id' => $request->commodity_id,
            'price' => $request->price,
            'market_location' => $request->market_location,
            'source' => $request->source,
            'recorded_at' => now()->toDateString(),
        ]);

        return redirect()->back()->with('success', 'Referensi harga pasar baru berhasil dicatat oleh Admin!');
    }
}
