<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
     * Halaman Utama Platform FarmBridge (Marketplace & Collective Order)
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

        // 1. Dapatkan user yang sedang login via Laravel Auth
        $currentUser = Auth::user();
        if ($currentUser) {
            $currentUser->load(['farmerProfile', 'buyerProfile']);
        }
        $currentRole = $currentUser ? $currentUser->role : 'guest';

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

        // 3. Data Collective Order (hanya untuk pengguna yang sudah login; guest tidak ada kolektif)
        if ($currentRole === 'guest') {
            $demands = collect();
        } else {
            $demands = BuyerDemand::with(['buyer.buyerProfile', 'commodity', 'collectiveBatch.items.harvestPlan.farmer'])
                ->latest()
                ->get();
        }

        // Hitung peringatan SLA (>= 10 hari belum dikirim) HANYA untuk akun petani pemilik item tsb
        $slaWarningItems = collect();
        if ($currentRole === 'farmer' && $currentUser) {
            $slaWarningItems = CollectiveBatchItem::with(['collectiveBatch.buyerDemand.commodity', 'harvestPlan.farmer'])
                ->whereIn('status', ['accepted', 'packing'])
                ->whereNotNull('accepted_at')
                ->where('accepted_at', '<=', now()->subDays(10))
                ->whereHas('harvestPlan', function ($q) use ($currentUser) {
                    $q->where('farmer_id', $currentUser->id);
                })
                ->get();
        }

        // Filter notifikasi auto-cancel hanya untuk petani pemilik item yang dibatalkan
        if ($currentRole === 'farmer' && $currentUser) {
            $newlyAutoCancelled = collect($newlyAutoCancelled)
                ->filter(fn ($it) => $it->harvestPlan && $it->harvestPlan->farmer_id === $currentUser->id)
                ->values()
                ->all();
        } else {
            $newlyAutoCancelled = [];
        }

        // 4. Referensi Harga Pasar PIHPS
        $priceReferences = PriceReference::with('commodity')
            ->latest('recorded_at')
            ->get();

        // 5. Komoditas aktif untuk form & semua komoditas untuk kelola Admin
        $commodities = Commodity::where('is_active', true)->get();
        $allCommodities = Commodity::withCount(['productListings', 'buyerDemands'])->latest()->get();

        // 6. Data Riwayat & Monitoring sesuai role user yang login
        $myOrders = collect();
        $myDemands = collect();
        $incomingOrders = collect();
        $myContributions = collect();
        $myPayouts = collect();
        $adminStats = [];

        if ($currentUser && $currentRole === 'buyer') {
            $myOrders = Order::with('items.productListing.commodity', 'items.productListing.farmer')
                ->where('buyer_id', $currentUser->id)
                ->latest()
                ->get();

            $myDemands = BuyerDemand::with(['commodity', 'collectiveBatch.items.harvestPlan.farmer'])
                ->where('buyer_id', $currentUser->id)
                ->latest()
                ->get();
        } elseif ($currentUser && $currentRole === 'farmer') {
            $incomingOrders = OrderItem::with(['order.buyer.buyerProfile', 'productListing.commodity'])
                ->whereHas('productListing', function ($q) use ($currentUser) {
                    $q->where('farmer_id', $currentUser->id);
                })
                ->latest()
                ->get();

            $myContributions = CollectiveBatchItem::with(['collectiveBatch.buyerDemand.commodity', 'harvestPlan', 'farmerPayout'])
                ->whereHas('harvestPlan', function ($q) use ($currentUser) {
                    $q->where('farmer_id', $currentUser->id);
                })
                ->latest()
                ->get();

            $myPayouts = FarmerPayout::with([
                'collectiveBatchItem.collectiveBatch.buyerDemand.commodity',
                'orderItem.productListing.commodity',
            ])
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
                'recent_payouts' => FarmerPayout::with(['farmer', 'collectiveBatchItem.collectiveBatch.buyerDemand.commodity', 'orderItem.productListing.commodity'])->latest()->take(10)->get(),
                'recent_orders' => Order::with(['buyer', 'items.productListing'])->latest()->take(10)->get(),
                'all_users' => User::with(['farmerProfile', 'buyerProfile'])->latest()->get(),
                'all_contributions' => CollectiveBatchItem::with(['harvestPlan.farmer', 'collectiveBatch.buyerDemand.commodity'])->latest()->take(15)->get(),
            ];
        }

        return view('farmbridge', compact(
            'currentRole',
            'currentUser',
            'products',
            'demands',
            'priceReferences',
            'commodities',
            'allCommodities',
            'myOrders',
            'myDemands',
            'incomingOrders',
            'myContributions',
            'myPayouts',
            'adminStats',
            'slaWarningItems',
            'newlyAutoCancelled'
        ));
    }

    /**
     * Pembeli membeli produk langsung di Direct Marketplace (khusus role buyer)
     */
    public function buyProduct(Request $request)
    {
        session()->flash('active_tab', 'marketplace');

        $request->validate([
            'product_id' => 'required|exists:product_listings,id',
            'quantity' => 'required|numeric|min:1',
            'delivery_address' => 'required|string|max:500',
        ]);

        $buyer = Auth::user();
        $qty = (float) $request->quantity;

        $result = DB::transaction(function () use ($request, $qty, $buyer) {
            $product = ProductListing::with('commodity')
                ->where('id', $request->product_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($product->status !== 'active' || $qty > $product->available_quantity) {
                return ['ok' => false, 'message' => "Stok tidak mencukupi! Sisa stok tersedia hanya {$product->available_quantity} {$product->commodity->unit}."];
            }

            $subtotal = $qty * $product->price_per_unit;

            $order = Order::create([
                'buyer_id' => $buyer->id,
                'order_code' => 'ORD-' . date('Ymd') . '-' . strtoupper(Str::random(5)),
                'subtotal' => $subtotal,
                'total_amount' => $subtotal,
                'delivery_address' => $request->delivery_address,
                'status' => 'packing',
            ]);

            OrderItem::create([
                'order_id' => $order->id,
                'product_listing_id' => $product->id,
                'quantity' => $qty,
                'unit_price' => $product->price_per_unit,
                'subtotal' => $subtotal,
                'status' => 'packing',
                'packed_at' => now(),
            ]);

            $product->available_quantity -= $qty;
            if ($product->available_quantity <= 0) {
                $product->available_quantity = 0;
                $product->status = 'sold_out';
            }
            $product->save();

            return ['ok' => true, 'product' => $product];
        });

        if (!$result['ok']) {
            return redirect()->back()->with('error', $result['message']);
        }

        $product = $result['product'];
        return redirect()->back()->with('success', "Pembelian {$qty} {$product->commodity->unit} {$product->title} berhasil! Pesanan langsung masuk ke daftar pembelian petani (status Sedang Dikemas).");
    }

    /**
     * Petani mengubah status pesanan pembelian marketplace menjadi SEDANG DIKIRIM
     */
    public function shipOrderItem(Request $request)
    {
        session()->flash('active_tab', $request->input('_tab', 'incoming_orders'));

        $request->validate([
            'order_item_id' => 'required|exists:order_items,id',
        ]);

        $farmer = Auth::user();
        $orderItem = OrderItem::with(['order', 'productListing'])->findOrFail($request->order_item_id);

        if ($orderItem->productListing->farmer_id !== $farmer->id) {
            return redirect()->back()->with('error', 'Anda tidak dapat memproses pesanan milik petani lain.');
        }

        if ($orderItem->status !== 'packing') {
            return redirect()->back()->with('error', 'Pesanan harus berstatus Sedang Dikemas sebelum dikirim.');
        }

        DB::transaction(function () use ($orderItem) {
            $orderItem->status = 'shipped';
            $orderItem->shipped_at = now();
            $orderItem->save();

            $orderItem->order->status = 'shipped';
            $orderItem->order->save();
        });

        return redirect()->back()->with('success', 'Pesanan berhasil dikirim! Menunggu pembeli mengonfirmasi barang sudah diterima.');
    }

    /**
     * Pembeli mengonfirmasi pesanan Direct Marketplace SUDAH DITERIMA -> Selesai & Dana Cair ke Petani
     */
    public function confirmOrderReceipt(Request $request)
    {
        session()->flash('active_tab', $request->input('_tab', 'my_activity'));

        $request->validate([
            'order_item_id' => 'required|exists:order_items,id',
        ]);

        $buyer = Auth::user();
        $orderItem = OrderItem::with(['order', 'productListing.farmer'])->findOrFail($request->order_item_id);

        if ($orderItem->order->buyer_id !== $buyer->id) {
            return redirect()->back()->with('error', 'Anda hanya dapat mengonfirmasi pesanan milik Anda sendiri.');
        }

        if ($orderItem->status !== 'shipped') {
            return redirect()->back()->with('error', 'Konfirmasi diterima hanya bisa dilakukan setelah petani mengubah status menjadi Dikirim.');
        }

        DB::transaction(function () use ($orderItem) {
            $orderItem->status = 'completed';
            $orderItem->save();

            $allCompleted = $orderItem->order->items()->where('status', '!=', 'completed')->count() === 0;
            if ($allCompleted) {
                $orderItem->order->status = 'completed';
                $orderItem->order->save();
            }

            FarmerPayout::create([
                'payment_id' => null,
                'collective_batch_item_id' => null,
                'order_item_id' => $orderItem->id,
                'farmer_id' => $orderItem->productListing->farmer_id,
                'gross_amount' => $orderItem->subtotal,
                'deduction_amount' => 0,
                'net_amount' => $orderItem->subtotal,
                'status' => 'paid',
                'paid_at' => now(),
            ]);
        });

        $amount = number_format($orderItem->subtotal, 0, ',', '.');
        return redirect()->back()->with('success', "Pesanan dikonfirmasi SUDAH DITERIMA! Dana Rp {$amount} otomatis masuk ke {$orderItem->productListing->farmer->name}.");
    }

    /**
     * Petani ikut kolektif -> LANGSUNG masuk status SEDANG DIKEMAS (packing)
     */
    public function contributeDemand(Request $request)
    {
        session()->flash('active_tab', 'collective');

        $request->validate([
            'demand_id' => 'required|exists:buyer_demands,id',
            'contributed_quantity' => 'required|numeric|min:1',
        ]);

        $farmer = Auth::user();
        $qty = (float) $request->contributed_quantity;

        $result = DB::transaction(function () use ($request, $qty, $farmer) {
            $demand = BuyerDemand::with(['collectiveBatch', 'commodity'])
                ->where('id', $request->demand_id)
                ->lockForUpdate()
                ->firstOrFail();

            $remainingNeeded = $demand->required_quantity - $demand->fulfilled_quantity;

            if ($remainingNeeded <= 0) {
                return ['ok' => false, 'message' => 'Permintaan ini sudah terpenuhi sepenuhnya!'];
            }

            if ($qty > $remainingNeeded) {
                return ['ok' => false, 'message' => "Kuantitas melebihi sisa kebutuhan ({$remainingNeeded} {$demand->commodity->unit})!"];
            }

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

            return ['ok' => true, 'demand' => $demand];
        });

        if (!$result['ok']) {
            return redirect()->back()->with('error', $result['message']);
        }

        $demand = $result['demand'];
        return redirect()->back()->with('success', "Berhasil ikut kolektif {$qty} {$demand->commodity->unit}! Status langsung masuk ke SEDANG DIKEMAS (timer SLA 14 hari aktif).");
    }

    /**
     * Petani mengubah status menjadi SEDANG DIKIRIM
     */
    public function shipContribution(Request $request)
    {
        session()->flash('active_tab', $request->input('_tab', 'collective'));

        $request->validate([
            'item_id' => 'required|exists:collective_batch_items,id',
        ]);

        $farmer = Auth::user();
        $item = CollectiveBatchItem::with('harvestPlan')->findOrFail($request->item_id);

        if ($item->harvestPlan->farmer_id !== $farmer->id) {
            return redirect()->back()->with('error', 'Anda tidak dapat mengubah status pasokan milik petani lain.');
        }

        if (!in_array($item->status, ['accepted', 'packing'])) {
            return redirect()->back()->with('error', 'Item harus berstatus Sedang Dikemas sebelum dikirim!');
        }

        $item->status = 'shipped';
        $item->shipped_at = now();
        $item->save();

        return redirect()->back()->with('success', 'Status pasokan berhasil diubah menjadi: SEDANG DIKIRIM! Menunggu konfirmasi penerimaan dari pembeli.');
    }

    /**
     * Pembeli konfirmasi SUDAH DITERIMA -> Status Selesai & Uang Otomatis Masuk ke Petani
     */
    public function confirmReceipt(Request $request)
    {
        session()->flash('active_tab', $request->input('_tab', 'collective'));

        $request->validate([
            'item_id' => 'required|exists:collective_batch_items,id',
        ]);

        $buyer = Auth::user();
        $item = CollectiveBatchItem::with(['collectiveBatch.buyerDemand', 'harvestPlan.farmer'])->findOrFail($request->item_id);

        if ($item->collectiveBatch->buyerDemand->buyer_id !== $buyer->id) {
            return redirect()->back()->with('error', 'Anda hanya dapat mengonfirmasi penerimaan untuk permintaan milik Anda sendiri.');
        }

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
        return redirect()->back()->with('success', "Barang dikonfirmasi SUDAH DITERIMA! Status selesai dan dana sebesar Rp {$payoutAmount} otomatis masuk ke {$item->harvestPlan->farmer->name}.");
    }

    /**
     * Cari komoditas berdasarkan nama (atau buat baru jika petani mengetik komoditas baru)
     */
    private function resolveOrCreateCommodity(?int $commodityId, ?string $commodityName, ?string $unit = 'kg'): Commodity
    {
        if (!empty($commodityName)) {
            $cleanName = trim($commodityName);
            $existing = Commodity::whereRaw('LOWER(name) = ?', [Str::lower($cleanName)])->first();
            if ($existing) {
                return $existing;
            }

            $baseSlug = Str::slug($cleanName) ?: 'komoditas';
            $slug = $baseSlug;
            $counter = 1;
            while (Commodity::where('slug', $slug)->exists()) {
                $slug = $baseSlug . '-' . $counter++;
            }

            return Commodity::create([
                'name' => $cleanName,
                'slug' => $slug,
                'unit' => trim((string) $unit) ?: 'kg',
                'description' => 'Komoditas ditambahkan oleh petani.',
                'is_active' => true,
            ]);
        }

        return Commodity::findOrFail($commodityId);
    }

    /**
     * Petani membuat listing jualan baru di Direct Marketplace (CREATE)
     */
    public function createListing(Request $request)
    {
        session()->flash('active_tab', 'marketplace');

        $request->validate([
            'commodity_name' => 'required_without:commodity_id|nullable|string|max:100',
            'commodity_id' => 'required_without:commodity_name|nullable|exists:commodities,id',
            'commodity_unit' => 'nullable|string|max:30',
            'title' => 'required|string|max:255',
            'price_per_unit' => 'required|numeric|min:500',
            'initial_quantity' => 'required|numeric|min:1',
            'grade' => 'nullable|string|max:50',
            'description' => 'nullable|string|max:1000',
            'status' => 'nullable|in:active,draft,inactive',
        ]);

        $farmer = Auth::user();
        $commodity = $this->resolveOrCreateCommodity(
            $request->input('commodity_id'),
            $request->input('commodity_name'),
            $request->input('commodity_unit', 'kg')
        );

        ProductListing::create([
            'farmer_id' => $farmer->id,
            'commodity_id' => $commodity->id,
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

        $request->validate([
            'listing_id' => 'required|exists:product_listings,id',
            'commodity_name' => 'required_without:commodity_id|nullable|string|max:100',
            'commodity_id' => 'required_without:commodity_name|nullable|exists:commodities,id',
            'commodity_unit' => 'nullable|string|max:30',
            'title' => 'required|string|max:255',
            'price_per_unit' => 'required|numeric|min:500',
            'available_quantity' => 'required|numeric|min:0',
            'grade' => 'nullable|string|max:50',
            'description' => 'nullable|string|max:1000',
            'status' => 'required|in:draft,active,sold_out,inactive',
        ]);

        $farmer = Auth::user();
        $listing = ProductListing::findOrFail($request->listing_id);

        if ($listing->farmer_id !== $farmer->id) {
            return redirect()->back()->with('error', 'Anda tidak memiliki akses untuk mengubah barang jualan milik petani lain.');
        }

        $commodity = $this->resolveOrCreateCommodity(
            $request->input('commodity_id'),
            $request->input('commodity_name'),
            $request->input('commodity_unit', 'kg')
        );

        $status = $request->status;
        if ((float) $request->available_quantity <= 0 && $status === 'active') {
            $status = 'sold_out';
        }

        $listing->update([
            'commodity_id' => $commodity->id,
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

        $request->validate([
            'listing_id' => 'required|exists:product_listings,id',
        ]);

        $farmer = Auth::user();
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

        $request->validate([
            'commodity_id' => 'required|exists:commodities,id',
            'required_quantity' => 'required|numeric|min:10',
            'buyer_price' => 'required|numeric|min:500',
            'needed_date' => 'required|date|after:today',
            'delivery_location' => 'required|string|max:500',
            'required_grade' => 'nullable|string|max:50',
        ]);

        $buyer = Auth::user();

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
