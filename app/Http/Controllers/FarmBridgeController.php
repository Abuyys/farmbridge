<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use App\Services\QrisService;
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
use App\Models\Payment;
use App\Models\Refund;
use App\Models\MatchRecommendation;
use App\Models\MatchItem;
use App\Models\ChatMessage;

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
                $exp->loadMissing(['harvestPlan', 'collectiveBatch.buyerDemand.commodity']);
                $exp->status = 'auto_cancelled';
                $exp->cancelled_at = now();
                $exp->save();

                $qty = (float) $exp->accepted_quantity;
                $harvestPlan = $exp->harvestPlan;
                if ($harvestPlan && $qty > 0) {
                    $harvestPlan->available_quantity = (float) $harvestPlan->available_quantity + $qty;
                    $harvestPlan->estimated_quantity = max((float) $harvestPlan->estimated_quantity, (float) $harvestPlan->available_quantity);
                    $hasActiveAllocations = $harvestPlan->collectiveBatchItems()
                        ->whereIn('status', ['accepted', 'packing', 'shipped', 'completed'])
                        ->exists();
                    $harvestPlan->status = $hasActiveAllocations ? 'partially_allocated' : 'published';
                    $harvestPlan->save();

                    $farmerUser = User::find($harvestPlan->farmer_id);
                    $commodity = $exp->collectiveBatch?->buyerDemand?->commodity ?? $harvestPlan->commodity;
                    if ($farmerUser && $commodity) {
                        $this->syncFarmerProductStockForContribution($farmerUser, $commodity, $harvestPlan, $qty, false);
                    }
                }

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

        // 0b. Evaluasi Penutupan Permintaan Kolektif yang Melewati Deadline & Proses Refund Otomatis
        $newlyClosedDemands = $this->closeExpiredDemandsAndProcessRefunds();

        // 0c. Sinkronisasi Otomatis Rencana Panen yang Sudah Jatuh Tempo ke Produk Marketplace
        $newlyHarvestedProducts = $this->syncMaturedHarvestPlansToProducts();

        // 1. Dapatkan user yang sedang login via Laravel Auth
        $currentUser = Auth::user();
        if ($currentUser) {
            $currentUser->load(['farmerProfile', 'buyerProfile']);
        }
        $currentRole = $currentUser ? $currentUser->role : 'guest';

        // Filter pencarian & pengurutan Marketplace & Collective Order
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'commodity' => $request->query('commodity', ''),
            'sort' => $request->query('sort', 'latest'),
            'cq' => trim((string) $request->query('cq', '')),
            'c_commodity' => $request->query('c_commodity', ''),
            'c_status' => $request->query('c_status', ''),
        ];
        $allowedTabs = ['marketplace', 'incoming_orders', 'collective', 'smart_matching', 'prices', 'chat', 'my_activity'];
        $requestedTab = (string) $request->query('tab', '');
        $initialTab = session('active_tab', in_array($requestedTab, $allowedTabs, true) ? $requestedTab : 'marketplace');

        // 2. Data Marketplace:
        // Petani hanya melihat barang yang dia jual sendiri (dan tidak bisa membeli).
        // Admin melihat semua barang (aktif & nonaktif) agar bisa mengaktifkan/menonaktifkan.
        // Pembeli dan Tamu melihat semua listing aktif di marketplace.
        $productsQuery = ProductListing::with(['farmer.farmerProfile', 'commodity']);
        if ($currentRole === 'farmer' && $currentUser) {
            $productsQuery->where('farmer_id', $currentUser->id);
        } elseif ($currentRole !== 'admin') {
            $productsQuery->where('status', 'active');
        }

        if ($filters['q'] !== '') {
            $term = '%' . $filters['q'] . '%';
            $productsQuery->where(function ($sub) use ($term) {
                $sub->where('title', 'like', $term)
                    ->orWhere('description', 'like', $term)
                    ->orWhereHas('commodity', fn ($cq) => $cq->where('name', 'like', $term))
                    ->orWhereHas('farmer', fn ($fq) => $fq->where('name', 'like', $term))
                    ->orWhereHas('farmer.farmerProfile', fn ($fp) => $fp->where('city', 'like', $term));
            });
        }
        if ($filters['commodity'] !== '' && is_numeric($filters['commodity'])) {
            $productsQuery->where('commodity_id', (int) $filters['commodity']);
        }

        match ($filters['sort']) {
            'price_asc' => $productsQuery->orderBy('price_per_unit', 'asc'),
            'price_desc' => $productsQuery->orderBy('price_per_unit', 'desc'),
            default => $productsQuery->latest(),
        };
        $products = $productsQuery->get();

        // 3. Data Collective Order (hanya untuk pengguna yang sudah login; guest tidak ada kolektif)
        if ($currentRole === 'guest') {
            $demands = collect();
        } else {
            $demandsQuery = BuyerDemand::with([
                'buyer.buyerProfile',
                'commodity',
                'payment.refunds',
                'collectiveBatch.items.harvestPlan.farmer',
                'collectiveBatch.items.agreement',
                'matchRecommendations.items.harvestPlan.farmer',
            ]);

            if ($currentRole === 'buyer' && $currentUser) {
                $demandsQuery->where('buyer_id', $currentUser->id);
            }

            if ($filters['cq'] !== '') {
                $cterm = '%' . $filters['cq'] . '%';
                $demandsQuery->where(function ($sub) use ($cterm) {
                    $sub->where('delivery_location', 'like', $cterm)
                        ->orWhereHas('commodity', fn ($cq) => $cq->where('name', 'like', $cterm))
                        ->orWhereHas('buyer', fn ($bq) => $bq->where('name', 'like', $cterm));
                });
            }
            if ($filters['c_commodity'] !== '' && is_numeric($filters['c_commodity'])) {
                $demandsQuery->where('commodity_id', (int) $filters['c_commodity']);
            }
            if (in_array($filters['c_status'], ['open', 'partially_fulfilled', 'fulfilled', 'expired', 'cancelled'], true)) {
                $demandsQuery->where('status', $filters['c_status']);
            }

            $demands = $demandsQuery->latest()->get();
        }

        // Hitung peringatan SLA (>= 10 hari belum dikirim) HANYA untuk akun petani/admin pemilik item tsb
        $slaWarningItems = collect();
        if (in_array($currentRole, ['farmer', 'admin'], true) && $currentUser) {
            $slaWarningItems = CollectiveBatchItem::with(['collectiveBatch.buyerDemand.commodity', 'harvestPlan.farmer'])
                ->whereIn('status', ['accepted', 'packing'])
                ->whereNotNull('accepted_at')
                ->where('accepted_at', '<=', now()->subDays(10))
                ->whereHas('harvestPlan', function ($q) use ($currentUser) {
                    $q->where('farmer_id', $currentUser->id);
                })
                ->get();
        }

        // Filter notifikasi auto-cancel hanya untuk pemilik item yang dibatalkan
        if (in_array($currentRole, ['farmer', 'admin'], true) && $currentUser) {
            $newlyAutoCancelled = collect($newlyAutoCancelled)
                ->filter(fn ($it) => $it->harvestPlan && $it->harvestPlan->farmer_id === $currentUser->id)
                ->values()
                ->all();
        } else {
            $newlyAutoCancelled = [];
        }

        // Filter notifikasi penutupan deadline & refund hanya untuk pemilik demand
        if (in_array($currentRole, ['buyer', 'admin'], true) && $currentUser) {
            $newlyClosedDemands = collect($newlyClosedDemands)
                ->filter(fn ($dm) => $dm->buyer_id === $currentUser->id)
                ->values()
                ->all();
        } else {
            $newlyClosedDemands = [];
        }

        // 4. Referensi Harga Pasar PIHPS
        $priceReferences = PriceReference::with('commodity')
            ->latest('recorded_at')
            ->latest('id')
            ->get();

        // Peta harga acuan terbaru per komoditas (batas ±10% petani & kalkulasi kolektif sistem)
        $latestCommodityPrices = [];
        foreach ($priceReferences as $pr) {
            if ($pr->commodity && !isset($latestCommodityPrices[$pr->commodity->id])) {
                $marketPrice = (float) $pr->price;
                $latestCommodityPrices[$pr->commodity->id] = [
                    'name' => $pr->commodity->name,
                    'unit' => $pr->commodity->unit,
                    'price' => $marketPrice,
                    'min_price' => (int) round($marketPrice * 0.90),
                    'max_price' => (int) round($marketPrice * 1.10),
                    'source' => $pr->source,
                    'recorded_at' => optional($pr->recorded_at)->format('Y-m-d') ?? (string) $pr->recorded_at,
                ];
            }
        }

        // 5. Komoditas aktif untuk form & semua komoditas untuk kelola Admin
        $commodities = Commodity::where('is_active', true)->get();
        $allCommodities = Commodity::withCount(['productListings', 'buyerDemands'])->latest()->get();

        // 5b. Keranjang Belanja (Session Cart untuk Pembeli & Admin)
        $cartItems = collect();
        $cartTotal = 0.0;
        if ($currentUser && in_array($currentRole, ['buyer', 'admin'], true)) {
            $rawCart = session('cart', []);
            if (!empty($rawCart)) {
                $cartProducts = ProductListing::with(['commodity', 'farmer'])
                    ->whereIn('id', array_keys($rawCart))
                    ->where('status', 'active')
                    ->get()
                    ->keyBy('id');

                foreach ($rawCart as $pid => $qty) {
                    $prod = $cartProducts->get((int) $pid);
                    if (!$prod || $prod->available_quantity <= 0) {
                        continue;
                    }
                    $safeQty = min((float) $qty, (float) $prod->available_quantity);
                    if ($safeQty <= 0) {
                        continue;
                    }
                    $lineTotal = $safeQty * (float) $prod->price_per_unit;
                    $cartTotal += $lineTotal;
                    $cartItems->push((object) [
                        'product' => $prod,
                        'quantity' => $safeQty,
                        'subtotal' => $lineTotal,
                    ]);
                }
            }
        }

        // 6. Data Riwayat & Monitoring sesuai role user yang login
        $myOrders = collect();
        $myDemands = collect();
        $openBuyerDemands = collect();
        $marketplaceMatchSuggestions = collect();
        $myPayments = collect();
        $myRefunds = collect();
        $myHarvestPlans = collect();
        $myAgreements = collect();
        $smartMatches = collect();
        $incomingOrders = collect();
        $cancelledOrderAlerts = collect();
        $myContributions = collect();
        $myPayouts = collect();
        $adminStats = [];
        $chatContacts = collect();
        $chatThreads = [];
        $unreadChatCount = 0;
        $activeChatPartnerId = $request->query('chat_with') ?? session('active_chat_partner_id');

        if ($currentUser && in_array($currentRole, ['buyer', 'admin'], true)) {
            $myOrders = Order::with(['items.productListing.commodity', 'items.productListing.farmer', 'payment'])
                ->where('buyer_id', $currentUser->id)
                ->latest()
                ->get();

            $myDemands = BuyerDemand::with([
                'commodity',
                'payment.refunds',
                'collectiveBatch.items.harvestPlan.farmer',
                'collectiveBatch.items.agreement',
                'matchRecommendations.items.harvestPlan.farmer',
            ])
                ->where('buyer_id', $currentUser->id)
                ->latest()
                ->get();

            $openBuyerDemands = $myDemands->filter(function (BuyerDemand $d) {
                $rem = (float) $d->required_quantity - (float) $d->fulfilled_quantity;
                return in_array($d->status, ['open', 'partially_fulfilled'], true)
                    && $rem > 0
                    && !($d->deadline_at && $d->deadline_at->isPast());
            })->values();

            // Pastikan setiap permintaan kolektif terbuka yang belum punya rekomendasi langsung dicocokkan otomatis
            foreach ($openBuyerDemands as $openDemand) {
                if ($openDemand->matchRecommendations->isEmpty()) {
                    $this->computeMatchesForDemand($openDemand);
                }
            }

            $myPayments = Payment::with(['buyerDemand.commodity', 'order', 'refunds'])
                ->where(function ($q) use ($currentUser) {
                    $q->whereHas('order', fn ($oq) => $oq->where('buyer_id', $currentUser->id))
                      ->orWhereHas('buyerDemand', fn ($dq) => $dq->where('buyer_id', $currentUser->id));
                })
                ->latest()
                ->get();

            $myRefunds = Refund::with(['payment.buyerDemand.commodity', 'payment.order'])
                ->whereHas('payment', function ($pq) use ($currentUser) {
                    $pq->whereHas('buyerDemand', fn ($dq) => $dq->where('buyer_id', $currentUser->id))
                       ->orWhereHas('order', fn ($oq) => $oq->where('buyer_id', $currentUser->id));
                })
                ->latest()
                ->get();

            $myAgreements = Agreement::with([
                'collectiveBatchItem.collectiveBatch.buyerDemand.commodity',
                'collectiveBatchItem.collectiveBatch.buyerDemand.buyer',
                'collectiveBatchItem.harvestPlan.farmer',
            ])
                ->whereHas('collectiveBatchItem.collectiveBatch.buyerDemand', fn ($dq) => $dq->where('buyer_id', $currentUser->id))
                ->latest()
                ->get();

            $smartMatches = MatchRecommendation::with([
                'buyerDemand.commodity',
                'buyerDemand.buyer.buyerProfile',
                'items.harvestPlan.farmer.farmerProfile',
                'items.harvestPlan.productListing',
            ])
                ->whereHas('buyerDemand', fn ($dq) => $dq->where('buyer_id', $currentUser->id))
                ->latest('generated_at')
                ->get();

            // Rekomendasi produk Marketplace aktif yang cocok dengan kebutuhan terbuka pembeli
            if ($openBuyerDemands->isNotEmpty()) {
                $wantedCommodityIds = $openBuyerDemands->pluck('commodity_id')->unique()->values();
                $marketplaceMatchSuggestions = ProductListing::with(['commodity', 'farmer.farmerProfile'])
                    ->where('status', 'active')
                    ->where('available_quantity', '>', 0)
                    ->whereIn('commodity_id', $wantedCommodityIds)
                    ->latest()
                    ->take(9)
                    ->get();
            }
        }

        if ($currentUser && in_array($currentRole, ['farmer', 'admin'], true)) {
            $incomingOrders = OrderItem::with(['order.buyer.buyerProfile', 'order.payment', 'productListing.commodity'])
                ->where('status', '!=', 'pending')
                ->whereHas('productListing', function ($q) use ($currentUser) {
                    $q->withTrashed()->where('farmer_id', $currentUser->id);
                })
                ->latest()
                ->get();

            $cancelledOrderAlerts = OrderItem::with(['order.buyer.buyerProfile', 'productListing.commodity'])
                ->where('status', 'cancelled')
                ->whereNull('farmer_seen_cancelled_at')
                ->whereHas('productListing', function ($q) use ($currentUser) {
                    $q->withTrashed()->where('farmer_id', $currentUser->id);
                })
                ->latest('cancelled_at')
                ->get();

            $myContributions = CollectiveBatchItem::with([
                'collectiveBatch.buyerDemand.commodity',
                'collectiveBatch.buyerDemand.buyer',
                'harvestPlan',
                'agreement',
                'farmerPayout',
            ])
                ->whereHas('harvestPlan', function ($q) use ($currentUser) {
                    $q->where('farmer_id', $currentUser->id);
                })
                ->latest()
                ->get();

            $myHarvestPlans = HarvestPlan::with(['commodity', 'collectiveBatchItems', 'productListing'])
                ->where('farmer_id', $currentUser->id)
                ->latest()
                ->get();

            $farmerAgreements = Agreement::with([
                'collectiveBatchItem.collectiveBatch.buyerDemand.commodity',
                'collectiveBatchItem.collectiveBatch.buyerDemand.buyer',
                'collectiveBatchItem.harvestPlan.farmer',
            ])
                ->whereHas('collectiveBatchItem.harvestPlan', fn ($hq) => $hq->where('farmer_id', $currentUser->id))
                ->latest()
                ->get();
            $myAgreements = $myAgreements->merge($farmerAgreements)->unique('id')->sortByDesc('id')->values();

            $farmerMatches = MatchRecommendation::with([
                'buyerDemand.commodity',
                'buyerDemand.buyer.buyerProfile',
                'items' => fn ($iq) => $iq->whereHas('harvestPlan', fn ($hq) => $hq->where('farmer_id', $currentUser->id))->with('harvestPlan'),
            ])
                ->whereHas('buyerDemand', fn ($dq) => $dq->whereIn('status', ['open', 'partially_fulfilled']))
                ->whereHas('items.harvestPlan', fn ($hq) => $hq->where('farmer_id', $currentUser->id))
                ->latest('generated_at')
                ->get();
            $smartMatches = $smartMatches->merge($farmerMatches)->unique('id')->sortByDesc('generated_at')->values();

            $myPayouts = FarmerPayout::with([
                'collectiveBatchItem.collectiveBatch.buyerDemand.commodity',
                'orderItem.productListing.commodity',
            ])
                ->where('farmer_id', $currentUser->id)
                ->latest()
                ->get();
        }

        if ($currentUser) {
            $contactRoles = match ($currentRole) {
                'buyer' => ['farmer', 'admin'],
                'farmer' => ['buyer', 'admin'],
                default => ['farmer', 'buyer'],
            };
            $chatContacts = User::with(['farmerProfile', 'buyerProfile'])
                ->where('id', '!=', $currentUser->id)
                ->whereIn('role', $contactRoles)
                ->orderBy('name')
                ->get();

            $allMyMessages = ChatMessage::with(['sender', 'receiver', 'productListing', 'buyerDemand.commodity'])
                ->where(function ($q) use ($currentUser) {
                    $q->where('sender_id', $currentUser->id)
                      ->orWhere('receiver_id', $currentUser->id);
                })
                ->orderBy('created_at')
                ->orderBy('id')
                ->get();

            foreach ($allMyMessages as $msg) {
                $partnerId = $msg->sender_id === $currentUser->id ? $msg->receiver_id : $msg->sender_id;
                if (!isset($chatThreads[$partnerId])) {
                    $chatThreads[$partnerId] = [];
                }
                $chatThreads[$partnerId][] = $msg;
                if ($msg->receiver_id === $currentUser->id && $msg->read_at === null) {
                    $unreadChatCount++;
                }
            }

            if (!$activeChatPartnerId && $chatContacts->isNotEmpty()) {
                $latestMsg = $allMyMessages->last();
                if ($latestMsg) {
                    $activeChatPartnerId = $latestMsg->sender_id === $currentUser->id
                        ? $latestMsg->receiver_id
                        : $latestMsg->sender_id;
                } else {
                    $activeChatPartnerId = $chatContacts->first()->id;
                }
            }
        }

        if ($currentRole === 'admin') {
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
                'total_payments_value' => Payment::sum('amount'),
                'total_refunds_value' => Refund::where('status', 'completed')->sum('amount'),
                'recent_payouts' => FarmerPayout::with(['farmer', 'collectiveBatchItem.collectiveBatch.buyerDemand.commodity', 'orderItem.productListing.commodity'])->latest()->take(10)->get(),
                'recent_orders' => Order::with(['buyer', 'items.productListing', 'payment'])->latest()->take(10)->get(),
                'recent_refunds' => Refund::with(['payment.buyerDemand.buyer', 'payment.buyerDemand.commodity'])->latest()->take(10)->get(),
                'all_orders' => Order::with(['buyer.buyerProfile', 'items.productListing.commodity', 'items.productListing.farmer', 'payment'])->latest()->get(),
                'all_demands' => BuyerDemand::with(['buyer.buyerProfile', 'commodity', 'payment.refunds', 'collectiveBatch'])->latest()->get(),
                'all_payments' => Payment::with(['order.buyer', 'buyerDemand.buyer', 'buyerDemand.commodity', 'refunds'])->latest()->get(),
                'all_refunds' => Refund::with(['payment.buyerDemand.buyer', 'payment.buyerDemand.commodity', 'payment.order.buyer'])->latest()->get(),
                'all_listings' => ProductListing::with(['farmer.farmerProfile', 'commodity'])->latest()->get(),
                'all_users' => User::with(['farmerProfile', 'buyerProfile'])->latest()->get(),
                'all_contributions' => CollectiveBatchItem::with(['harvestPlan.farmer', 'collectiveBatch.buyerDemand.commodity'])->latest()->take(15)->get(),
            ];
        }

        if (in_array($currentRole, ['farmer', 'admin'], true) && $currentUser) {
            $newlyHarvestedProducts = collect($newlyHarvestedProducts)
                ->filter(fn ($pl) => $pl->farmer_id === $currentUser->id)
                ->values()
                ->all();
        } else {
            $newlyHarvestedProducts = [];
        }

        $paymentMethods = Payment::METHODS;

        return view('farmbridge', compact(
            'currentRole',
            'currentUser',
            'initialTab',
            'filters',
            'products',
            'demands',
            'priceReferences',
            'latestCommodityPrices',
            'paymentMethods',
            'commodities',
            'allCommodities',
            'cartItems',
            'cartTotal',
            'myOrders',
            'myDemands',
            'openBuyerDemands',
            'marketplaceMatchSuggestions',
            'myPayments',
            'myRefunds',
            'myHarvestPlans',
            'myAgreements',
            'smartMatches',
            'incomingOrders',
            'cancelledOrderAlerts',
            'myContributions',
            'myPayouts',
            'adminStats',
            'chatContacts',
            'chatThreads',
            'unreadChatCount',
            'activeChatPartnerId',
            'slaWarningItems',
            'newlyAutoCancelled',
            'newlyClosedDemands',
            'newlyHarvestedProducts'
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
            'delivery_notes' => 'nullable|string|max:500',
            'payment_method' => 'nullable|in:' . implode(',', array_keys(Payment::METHODS)),
        ]);

        $buyer = Auth::user();
        $qty = (float) $request->quantity;
        $paymentMethod = $request->input('payment_method', 'qris');
        $isOnlinePayment = in_array($paymentMethod, Payment::ONLINE_METHODS, true);
        $deliveryNotes = $request->filled('delivery_notes') ? trim((string) $request->delivery_notes) : null;

        $result = DB::transaction(function () use ($request, $qty, $buyer, $paymentMethod, $isOnlinePayment, $deliveryNotes) {
            $product = ProductListing::with('commodity')
                ->where('id', $request->product_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($product->status !== 'active' || $qty > $product->available_quantity) {
                return ['ok' => false, 'message' => "Stok tidak mencukupi! Sisa stok tersedia hanya {$product->available_quantity} {$product->commodity->unit}."];
            }

            $subtotal = $qty * $product->price_per_unit;
            $initialStatus = $isOnlinePayment ? 'pending' : 'packing';

            $order = Order::create([
                'buyer_id' => $buyer->id,
                'order_code' => 'ORD-' . date('Ymd') . '-' . strtoupper(Str::random(5)),
                'subtotal' => $subtotal,
                'total_amount' => $subtotal,
                'delivery_address' => $request->delivery_address,
                'delivery_notes' => $deliveryNotes,
                'status' => $initialStatus,
            ]);

            OrderItem::create([
                'order_id' => $order->id,
                'product_listing_id' => $product->id,
                'quantity' => $qty,
                'unit_price' => $product->price_per_unit,
                'subtotal' => $subtotal,
                'status' => $initialStatus,
                'packed_at' => $isOnlinePayment ? null : now(),
            ]);

            $payment = Payment::create([
                'buyer_demand_id' => null,
                'order_id' => $order->id,
                'payment_reference' => 'PAY-MKT-' . date('Ymd') . '-' . strtoupper(Str::random(6)),
                'amount' => $subtotal,
                'payment_type' => 'marketplace',
                'payment_method' => $paymentMethod,
                'status' => $isOnlinePayment ? 'pending' : 'paid',
                'paid_at' => $isOnlinePayment ? null : now(),
                'expires_at' => $isOnlinePayment ? now()->addHours(24) : null,
            ]);

            $product->available_quantity -= $qty;
            if ($product->available_quantity <= 0) {
                $product->available_quantity = 0;
                $product->status = 'sold_out';
            }
            $product->save();

            // Sinkronkan penjualan marketplace ke HarvestPlan terkait bila ada
            if ($product->harvest_plan_id) {
                $linkedPlan = HarvestPlan::where('id', $product->harvest_plan_id)->lockForUpdate()->first();
                if ($linkedPlan) {
                    $linkedPlan->available_quantity = max(0, (float) $linkedPlan->available_quantity - $qty);
                    $linkedPlan->save();
                }
            }

            return ['ok' => true, 'product' => $product, 'payment' => $payment];
        });

        if (!$result['ok']) {
            return redirect()->back()->with('error', $result['message']);
        }

        $product = $result['product'];
        $payment = $result['payment'];
        $methodLabel = $payment->payment_method_label;

        if ($isOnlinePayment) {
            return redirect()->route('farmbridge.payments.show', $payment)
                ->with('success', "Pesanan dibuat! Silakan selesaikan pembayaran via {$methodLabel} sebelum jatuh tempo.");
        }

        return redirect()->back()->with('success', "Pembelian {$qty} {$product->commodity->unit} {$product->title} via {$methodLabel} berhasil! Pesanan langsung masuk ke daftar pembelian petani (status Sedang Dikemas).");
    }

    /**
     * Pembeli menambahkan barang ke keranjang belanja (session cart)
     */
    public function addToCart(Request $request)
    {
        session()->flash('active_tab', $request->input('_tab', 'marketplace'));

        $request->validate([
            'product_id' => 'required|exists:product_listings,id',
            'quantity' => 'required|numeric|min:1',
        ]);

        $product = ProductListing::with('commodity')->findOrFail($request->product_id);
        $qtyToAdd = (float) $request->quantity;

        if ($product->status !== 'active' || $product->available_quantity <= 0) {
            return redirect()->back()->with('error', 'Produk ini sedang tidak aktif atau stoknya habis.');
        }

        $cart = session('cart', []);
        $currentQty = (float) ($cart[$product->id] ?? 0);
        $newTotalQty = $currentQty + $qtyToAdd;

        if ($newTotalQty > (float) $product->available_quantity) {
            return redirect()->back()->with('error', "Jumlah melebihi stok tersedia! Sisa stok hanya {$product->available_quantity} {$product->commodity->unit} (di keranjang sudah {$currentQty}).");
        }

        $cart[$product->id] = $newTotalQty;
        session(['cart' => $cart]);

        return redirect()->back()->with('success', "{$qtyToAdd} {$product->commodity->unit} {$product->title} ditambahkan ke keranjang belanja.");
    }

    /**
     * Pembeli mengubah jumlah barang di keranjang belanja
     */
    public function updateCart(Request $request)
    {
        session()->flash('active_tab', $request->input('_tab', 'marketplace'));

        $request->validate([
            'product_id' => 'required|exists:product_listings,id',
            'quantity' => 'required|numeric|min:0',
        ]);

        $cart = session('cart', []);
        $product = ProductListing::with('commodity')->findOrFail($request->product_id);
        $qty = (float) $request->quantity;

        if ($qty <= 0) {
            unset($cart[$product->id]);
            session(['cart' => $cart]);
            return redirect()->back()->with('success', "{$product->title} dihapus dari keranjang.");
        }

        if ($qty > (float) $product->available_quantity) {
            return redirect()->back()->with('error', "Stok {$product->title} hanya tersisa {$product->available_quantity} {$product->commodity->unit}.");
        }

        $cart[$product->id] = $qty;
        session(['cart' => $cart]);

        return redirect()->back()->with('success', "Jumlah {$product->title} di keranjang diperbarui menjadi {$qty} {$product->commodity->unit}.");
    }

    /**
     * Pembeli menghapus barang dari keranjang belanja
     */
    public function removeFromCart(Request $request)
    {
        session()->flash('active_tab', $request->input('_tab', 'marketplace'));

        $request->validate([
            'product_id' => 'required|integer',
        ]);

        $cart = session('cart', []);
        unset($cart[(int) $request->product_id]);
        session(['cart' => $cart]);

        return redirect()->back()->with('success', 'Item dihapus dari keranjang belanja.');
    }

    /**
     * Pembeli melakukan checkout item keranjang (dari items[] tercentang atau fallback session cart) menjadi 1 Order + OrderItem + Payment
     */
    public function checkoutCart(Request $request)
    {
        session()->flash('active_tab', $request->input('_tab', 'marketplace'));

        $request->validate([
            'delivery_address' => 'required|string|max:500',
            'delivery_notes' => 'nullable|string|max:500',
            'payment_method' => 'nullable|in:' . implode(',', array_keys(Payment::METHODS)),
            'items' => 'nullable|array',
            'items.*.product_id' => 'required_with:items|integer|min:1',
            'items.*.quantity' => 'required_with:items|numeric|min:1',
        ]);

        $requestedItems = $request->input('items');
        $usingExplicitItems = is_array($requestedItems) && count($requestedItems) > 0;

        if ($usingExplicitItems) {
            $cart = [];
            foreach ($requestedItems as $entry) {
                $pid = (int) ($entry['product_id'] ?? 0);
                $qty = (float) ($entry['quantity'] ?? 0);
                if ($pid > 0 && $qty > 0) {
                    $cart[$pid] = ($cart[$pid] ?? 0) + $qty;
                }
            }
        } else {
            $cart = session('cart', []);
        }

        if (empty($cart)) {
            return redirect()->back()->with('error', 'Keranjang belanja masih kosong.');
        }

        $buyer = Auth::user();
        $paymentMethod = $request->input('payment_method', 'qris');
        $isOnlinePayment = in_array($paymentMethod, Payment::ONLINE_METHODS, true);
        $deliveryNotes = $request->filled('delivery_notes') ? trim((string) $request->delivery_notes) : null;

        $result = DB::transaction(function () use ($cart, $request, $buyer, $paymentMethod, $isOnlinePayment, $deliveryNotes) {
            $lockedItems = [];
            $grandTotal = 0.0;

            foreach ($cart as $productId => $qty) {
                $qty = (float) $qty;
                if ($qty <= 0) {
                    continue;
                }

                $product = ProductListing::with('commodity')
                    ->where('id', (int) $productId)
                    ->lockForUpdate()
                    ->first();

                if (!$product || $product->status !== 'active' || $qty > (float) $product->available_quantity) {
                    $title = $product?->title ?? "Produk #{$productId}";
                    return ['ok' => false, 'message' => "Stok {$title} tidak mencukupi atau sudah nonaktif."];
                }

                $lineSubtotal = $qty * (float) $product->price_per_unit;
                $grandTotal += $lineSubtotal;
                $lockedItems[] = [
                    'product' => $product,
                    'qty' => $qty,
                    'subtotal' => $lineSubtotal,
                ];
            }

            if (empty($lockedItems)) {
                return ['ok' => false, 'message' => 'Tidak ada produk valid di keranjang belanja.'];
            }

            $initialStatus = $isOnlinePayment ? 'pending' : 'packing';

            $order = Order::create([
                'buyer_id' => $buyer->id,
                'order_code' => 'ORD-' . date('Ymd') . '-' . strtoupper(Str::random(5)),
                'subtotal' => $grandTotal,
                'total_amount' => $grandTotal,
                'delivery_address' => $request->delivery_address,
                'delivery_notes' => $deliveryNotes,
                'status' => $initialStatus,
            ]);

            foreach ($lockedItems as $entry) {
                $product = $entry['product'];
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_listing_id' => $product->id,
                    'quantity' => $entry['qty'],
                    'unit_price' => $product->price_per_unit,
                    'subtotal' => $entry['subtotal'],
                    'status' => $initialStatus,
                    'packed_at' => $isOnlinePayment ? null : now(),
                ]);

                $product->available_quantity -= $entry['qty'];
                if ($product->available_quantity <= 0) {
                    $product->available_quantity = 0;
                    $product->status = 'sold_out';
                }
                $product->save();

                if ($product->harvest_plan_id) {
                    $linkedPlan = HarvestPlan::where('id', $product->harvest_plan_id)->lockForUpdate()->first();
                    if ($linkedPlan) {
                        $linkedPlan->available_quantity = max(0, (float) $linkedPlan->available_quantity - $entry['qty']);
                        $linkedPlan->save();
                    }
                }
            }

            $payment = Payment::create([
                'buyer_demand_id' => null,
                'order_id' => $order->id,
                'payment_reference' => 'PAY-MKT-' . date('Ymd') . '-' . strtoupper(Str::random(6)),
                'amount' => $grandTotal,
                'payment_type' => 'marketplace',
                'payment_method' => $paymentMethod,
                'status' => $isOnlinePayment ? 'pending' : 'paid',
                'paid_at' => $isOnlinePayment ? null : now(),
                'expires_at' => $isOnlinePayment ? now()->addHours(24) : null,
            ]);

            return ['ok' => true, 'order' => $order, 'count' => count($lockedItems), 'payment' => $payment];
        });

        if (!$result['ok']) {
            return redirect()->back()->with('error', $result['message']);
        }

        if ($usingExplicitItems) {
            $sessionCart = session('cart', []);
            if (!empty($sessionCart)) {
                foreach (array_keys($cart) as $pid) {
                    unset($sessionCart[$pid]);
                }
                session(['cart' => $sessionCart]);
            }
            session()->flash('checked_out_product_ids', array_keys($cart));
        } else {
            session()->forget('cart');
        }

        $formatted = number_format($result['order']->total_amount, 0, ',', '.');
        $payment = $result['payment'];
        $methodLabel = $payment->payment_method_label;

        if ($isOnlinePayment) {
            return redirect()->route('farmbridge.payments.show', $payment)
                ->with('success', "Pesanan {$result['order']->order_code} (Rp {$formatted}) dibuat! Silakan selesaikan pembayaran via {$methodLabel}.");
        }

        return redirect()->back()->with('success', "Checkout {$result['count']} produk via {$methodLabel} berhasil ({$result['order']->order_code}, Total Rp {$formatted})! Pesanan masuk ke Petani sebagai Sedang Dikemas.");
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

            $stillPacking = $orderItem->order->items()->where('status', 'packing')->exists();
            $orderItem->order->status = $stillPacking ? 'packing' : 'shipped';
            $orderItem->order->save();
        });

        return redirect()->back()->with('success', 'Pesanan berhasil dikirim! Menunggu pembeli mengonfirmasi barang sudah diterima.');
    }

    /**
     * Pembeli membatalkan pesanan Direct Marketplace selama barang belum dikirim (status masih 'packing')
     * Stok produk dikembalikan, refund dicatat bila sudah dibayar, dan pemberitahuan langsung muncul di petani.
     */
    public function cancelOrderItem(Request $request)
    {
        session()->flash('active_tab', $request->input('_tab', 'my_activity'));

        $request->validate([
            'order_item_id' => 'required|exists:order_items,id',
            'reason' => 'nullable|string|max:255',
        ]);

        $user = Auth::user();

        $result = DB::transaction(function () use ($request, $user) {
            $orderItem = OrderItem::with([
                'order.payment.refunds',
                'productListing' => fn ($q) => $q->withTrashed(),
            ])
                ->where('id', $request->order_item_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($orderItem->order->buyer_id !== $user->id && !$user->isAdmin()) {
                return ['ok' => false, 'message' => 'Anda hanya dapat membatalkan pesanan milik Anda sendiri.'];
            }

            if (!in_array($orderItem->status, ['pending', 'packing'], true)) {
                return ['ok' => false, 'message' => 'Pesanan tidak dapat dibatalkan karena barang sudah dikirim atau sudah diproses lebih lanjut.'];
            }

            $wasPending = $orderItem->status === 'pending';
            $reason = trim((string) $request->input('reason', '')) ?: 'Dibatalkan oleh pembeli sebelum pengiriman.';
            $orderItem->status = 'cancelled';
            $orderItem->cancelled_at = now();
            $orderItem->cancellation_reason = $reason;
            $orderItem->farmer_seen_cancelled_at = $wasPending ? now() : null;
            $orderItem->save();

            // Kembalikan stok produk dan stok Rencana Panen bila masih aktif
            $product = $orderItem->productListing;
            if ($product) {
                $qty = (float) $orderItem->quantity;
                if (!$product->trashed()) {
                    $product->available_quantity = (float) $product->available_quantity + $qty;
                    if ($product->status === 'sold_out' && $product->available_quantity > 0) {
                        $product->status = 'active';
                    }
                    $product->save();
                }

                if ($product->harvest_plan_id) {
                    $linkedPlan = HarvestPlan::where('id', $product->harvest_plan_id)->lockForUpdate()->first();
                    if ($linkedPlan) {
                        $linkedPlan->available_quantity = (float) $linkedPlan->available_quantity + $qty;
                        $linkedPlan->save();
                    }
                }
            }

            // Sinkronkan status Order induk
            $order = $orderItem->order;
            $remainingStatuses = $order->items()->pluck('status');
            if ($remainingStatuses->every(fn ($st) => $st === 'cancelled')) {
                $order->status = 'cancelled';
            } elseif ($remainingStatuses->contains('packing')) {
                $order->status = 'packing';
            } elseif ($remainingStatuses->contains('shipped')) {
                $order->status = 'shipped';
            } elseif ($remainingStatuses->contains('completed')) {
                $order->status = 'completed';
            }
            $order->save();

            // Catat refund otomatis apabila order sudah dibayar, atau tutup pembayaran pending yang dibatalkan
            $payment = $order->payment;
            if ($payment && in_array($payment->status, ['paid', 'partially_refunded'], true)) {
                $productTitle = $product?->title ?? 'Produk Marketplace';
                Refund::create([
                    'payment_id' => $payment->id,
                    'refund_reference' => 'RFD-ORD-' . date('Ymd') . '-' . strtoupper(Str::random(6)),
                    'amount' => (float) $orderItem->subtotal,
                    'reason' => "Pembatalan pesanan {$order->order_code} ({$productTitle}): {$reason}",
                    'status' => 'completed',
                    'refunded_at' => now(),
                ]);

                $payment->status = $order->status === 'cancelled' ? 'refunded' : 'partially_refunded';
                $payment->save();
            } elseif ($payment && $payment->status === 'pending') {
                $activeSubtotal = (float) $order->items()->where('status', '!=', 'cancelled')->sum('subtotal');
                if ($activeSubtotal <= 0) {
                    $payment->status = 'failed';
                } else {
                    $payment->amount = $activeSubtotal;
                }
                $payment->save();
            }

            return ['ok' => true, 'item' => $orderItem];
        });

        if (!$result['ok']) {
            return redirect()->back()->with('error', $result['message']);
        }

        return redirect()->back()->with('success', 'Pesanan berhasil dibatalkan! Stok dikembalikan dan pemberitahuan langsung dikirim ke petani.');
    }

    /**
     * Petani menandai pemberitahuan pembatalan pesanan sudah dibaca
     */
    public function dismissCancelledOrderAlert(Request $request)
    {
        session()->flash('active_tab', $request->input('_tab', 'incoming_orders'));

        $farmer = Auth::user();
        $query = OrderItem::where('status', 'cancelled')
            ->whereNull('farmer_seen_cancelled_at')
            ->whereHas('productListing', fn ($q) => $q->withTrashed()->where('farmer_id', $farmer->id));

        if ($request->filled('order_item_id')) {
            $query->where('id', $request->order_item_id);
        }

        $query->update(['farmer_seen_cancelled_at' => now()]);

        return redirect()->back()->with('success', 'Pemberitahuan pembatalan pesanan telah ditandai dibaca.');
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
        $orderItem = OrderItem::with(['order.payment', 'productListing.farmer'])->findOrFail($request->order_item_id);

        if ($orderItem->order->buyer_id !== $buyer->id) {
            return redirect()->back()->with('error', 'Anda hanya dapat mengonfirmasi pesanan milik Anda sendiri.');
        }

        if ($orderItem->status !== 'shipped') {
            return redirect()->back()->with('error', 'Konfirmasi diterima hanya bisa dilakukan setelah petani mengubah status menjadi Dikirim.');
        }

        DB::transaction(function () use ($orderItem) {
            $orderItem->status = 'completed';
            $orderItem->save();

            $allCompleted = $orderItem->order->items()->whereNotIn('status', ['completed', 'cancelled'])->count() === 0;
            if ($allCompleted) {
                $orderItem->order->status = 'completed';
                $orderItem->order->save();
            }

            FarmerPayout::create([
                'payment_id' => $orderItem->order->payment?->id,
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
        session()->flash('active_tab', $request->input('_tab', 'collective'));

        $request->validate([
            'demand_id' => 'required|exists:buyer_demands,id',
            'contributed_quantity' => 'required|numeric|min:1',
            'harvest_plan_id' => 'nullable|exists:harvest_plans,id',
            'match_recommendation_id' => 'nullable|exists:match_recommendations,id',
        ]);

        $farmer = Auth::user();
        $qty = (float) $request->contributed_quantity;

        $result = DB::transaction(function () use ($request, $qty, $farmer) {
            $demand = BuyerDemand::with(['collectiveBatch', 'commodity'])
                ->where('id', $request->demand_id)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($demand->status, ['expired', 'cancelled', 'fulfilled']) || ($demand->deadline_at && $demand->deadline_at->isPast())) {
                return ['ok' => false, 'message' => 'Permintaan kolektif ini sudah ditutup atau melewati batas waktu (deadline).'];
            }

            $remainingNeeded = $demand->required_quantity - $demand->fulfilled_quantity;

            if ($remainingNeeded <= 0) {
                return ['ok' => false, 'message' => 'Permintaan ini sudah terpenuhi sepenuhnya!'];
            }

            if ($qty > $remainingNeeded) {
                return ['ok' => false, 'message' => "Kuantitas melebihi sisa kebutuhan ({$remainingNeeded} {$demand->commodity->unit})!"];
            }

            if ($request->filled('harvest_plan_id')) {
                $harvestPlan = HarvestPlan::where('id', $request->harvest_plan_id)
                    ->where('farmer_id', $farmer->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($harvestPlan->commodity_id !== $demand->commodity_id) {
                    return ['ok' => false, 'message' => 'Komoditas rencana panen tidak sesuai dengan permintaan kolektif.'];
                }
                if ($qty > (float) $harvestPlan->available_quantity) {
                    return ['ok' => false, 'message' => "Sisa kapasitas rencana panen hanya {$harvestPlan->available_quantity} {$demand->commodity->unit}."];
                }
            } else {
                $harvestPlan = HarvestPlan::where('farmer_id', $farmer->id)
                    ->where('commodity_id', $demand->commodity_id)
                    ->orderByDesc('available_quantity')
                    ->lockForUpdate()
                    ->first();

                if (!$harvestPlan) {
                    $harvestPlan = HarvestPlan::create([
                        'farmer_id' => $farmer->id,
                        'commodity_id' => $demand->commodity_id,
                        'estimated_quantity' => $qty * 2,
                        'available_quantity' => $qty * 2,
                        'estimated_harvest_date' => $demand->needed_date,
                        'grade' => $demand->required_grade ?? 'Grade A',
                        'notes' => 'Alokasi panen untuk Collective Order ' . $demand->id,
                        'status' => 'partially_allocated',
                    ]);
                }
            }

            $harvestPlan->available_quantity = max(0, (float) $harvestPlan->available_quantity - $qty);
            $harvestPlan->status = $harvestPlan->available_quantity <= 0 ? 'fully_allocated' : 'partially_allocated';
            $harvestPlan->save();

            // Kurangi otomatis stok produk jualan petani (baik yang tertaut ke rencana panen maupun produk komoditas sejenis)
            if ($demand->commodity) {
                $this->syncFarmerProductStockForContribution($farmer, $demand->commodity, $harvestPlan, $qty, true);
            }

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

            if ($request->filled('match_recommendation_id')) {
                MatchRecommendation::where('id', $request->match_recommendation_id)
                    ->where('buyer_demand_id', $demand->id)
                    ->update(['status' => 'selected']);
            }

            return ['ok' => true, 'demand' => $demand];
        });

        if (!$result['ok']) {
            return redirect()->back()->with('error', $result['message']);
        }

        $demand = $result['demand'];
        return redirect()->back()->with('success', "Berhasil ikut kolektif {$qty} {$demand->commodity->unit}! Status langsung masuk ke SEDANG DIKEMAS (timer SLA 14 hari aktif).");
    }

    /**
     * Petani membatalkan kontribusi kolektif secara manual sebelum barang dikirim
     */
    public function cancelContribution(Request $request)
    {
        session()->flash('active_tab', $request->input('_tab', 'collective'));

        $request->validate([
            'item_id' => 'required|exists:collective_batch_items,id',
        ]);

        $farmer = Auth::user();

        $result = DB::transaction(function () use ($request, $farmer) {
            $item = CollectiveBatchItem::with(['harvestPlan', 'collectiveBatch.buyerDemand.payment.refunds'])
                ->where('id', $request->item_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($item->harvestPlan->farmer_id !== $farmer->id) {
                return ['ok' => false, 'message' => 'Anda tidak dapat membatalkan pasokan milik petani lain.'];
            }

            if (!in_array($item->status, ['accepted', 'packing'])) {
                return ['ok' => false, 'message' => 'Pasokan hanya dapat dibatalkan sebelum berstatus Sedang Dikirim.'];
            }

            $qty = (float) $item->accepted_quantity;
            $item->status = 'cancelled';
            $item->cancelled_at = now();
            $item->save();

            $harvestPlan = $item->harvestPlan;
            $harvestPlan->available_quantity += $qty;
            $harvestPlan->estimated_quantity = max((float) $harvestPlan->estimated_quantity, (float) $harvestPlan->available_quantity);
            $hasActiveAllocations = $harvestPlan->collectiveBatchItems()
                ->whereIn('status', ['accepted', 'packing', 'shipped', 'completed'])
                ->exists();
            $harvestPlan->status = $hasActiveAllocations ? 'partially_allocated' : 'published';
            $harvestPlan->save();

            $batch = $item->collectiveBatch;
            $demand = $batch?->buyerDemand;

            if ($demand && $demand->commodity) {
                $this->syncFarmerProductStockForContribution($farmer, $demand->commodity, $harvestPlan, $qty, false);
            }
            if ($demand) {
                $demand->fulfilled_quantity = max(0, (float) $demand->fulfilled_quantity - $qty);
                if ($demand->deadline_at && $demand->deadline_at->isPast() && $demand->fulfilled_quantity < $demand->required_quantity) {
                    $demand->status = 'expired';
                } elseif ($demand->fulfilled_quantity >= $demand->required_quantity) {
                    $demand->status = 'fulfilled';
                } elseif ($demand->fulfilled_quantity > 0) {
                    $demand->status = 'partially_fulfilled';
                } else {
                    $demand->status = 'open';
                }
                $demand->save();

                if ($batch) {
                    $batch->total_quantity = max(0, (float) $batch->total_quantity - $qty);
                    $batch->status = $demand->status === 'expired' ? 'expired' : ($demand->status === 'fulfilled' ? 'fulfilled' : 'collecting');
                    $batch->save();
                }

                if ($demand->status === 'expired') {
                    $unfulfilled = max(0, (float) $demand->required_quantity - (float) $demand->fulfilled_quantity);
                    $this->reconcileDemandRefund($demand, $unfulfilled);
                }
            }

            Agreement::where('collective_batch_item_id', $item->id)->update([
                'status' => 'cancelled',
                'notes' => 'Dibatalkan secara manual oleh petani sebelum pengiriman.',
            ]);

            return ['ok' => true, 'qty' => $qty];
        });

        if (!$result['ok']) {
            return redirect()->back()->with('error', $result['message']);
        }

        return redirect()->back()->with('success', "Kontribusi pasokan sebesar {$result['qty']} berhasil dibatalkan dan kuota dikembalikan.");
    }

    /**
     * Sinkronkan stok ProductListing milik petani saat ikut/batal kolektif.
     * - Prioritaskan produk yang terhubung langsung dengan HarvestPlan (`harvest_plan_id`).
     * - Jika tidak ada yang terhubung, kurangi/pulihkan stok produk aktif komoditas yang sama milik petani tersebut.
     */
    private function syncFarmerProductStockForContribution(
        User $farmer,
        Commodity $commodity,
        HarvestPlan $harvestPlan,
        float $qty,
        bool $deduct = true
    ): void {
        if ($qty <= 0) {
            return;
        }

        $linkedListing = ProductListing::where('harvest_plan_id', $harvestPlan->id)
            ->where('farmer_id', $farmer->id)
            ->lockForUpdate()
            ->first();

        if ($linkedListing) {
            if ($deduct) {
                $linkedListing->available_quantity = max(0, (float) $linkedListing->available_quantity - $qty);
                if ($linkedListing->available_quantity <= 0 && $linkedListing->status === 'active') {
                    $linkedListing->status = 'sold_out';
                }
            } else {
                $linkedListing->available_quantity = (float) $linkedListing->available_quantity + $qty;
                $linkedListing->initial_quantity = max((float) $linkedListing->initial_quantity, (float) $linkedListing->available_quantity);
                if ($linkedListing->available_quantity > 0 && $linkedListing->status === 'sold_out') {
                    $linkedListing->status = 'active';
                }
            }
            $linkedListing->save();
            return;
        }

        if ($deduct) {
            $remaining = $qty;
            $listings = ProductListing::where('farmer_id', $farmer->id)
                ->where('commodity_id', $commodity->id)
                ->whereNull('harvest_plan_id')
                ->whereIn('status', ['active', 'draft'])
                ->where('available_quantity', '>', 0)
                ->orderByDesc('available_quantity')
                ->lockForUpdate()
                ->get();

            foreach ($listings as $listing) {
                if ($remaining <= 0) {
                    break;
                }
                $avail = (float) $listing->available_quantity;
                $take = min($remaining, $avail);
                $listing->available_quantity = max(0, $avail - $take);
                if ($listing->available_quantity <= 0 && $listing->status === 'active') {
                    $listing->status = 'sold_out';
                }
                $listing->save();
                $remaining -= $take;
            }
        } else {
            $remaining = $qty;
            $listings = ProductListing::where('farmer_id', $farmer->id)
                ->where('commodity_id', $commodity->id)
                ->whereNull('harvest_plan_id')
                ->whereIn('status', ['active', 'sold_out', 'draft'])
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($listings as $listing) {
                if ($remaining <= 0) {
                    break;
                }
                $avail = (float) $listing->available_quantity;
                $cap = (float) $listing->initial_quantity;
                $room = max(0, $cap - $avail);
                if ($room <= 0) {
                    continue;
                }
                $giveBack = min($remaining, $room);
                $listing->available_quantity = $avail + $giveBack;
                if ($listing->available_quantity > 0 && $listing->status === 'sold_out') {
                    $listing->status = 'active';
                }
                $listing->save();
                $remaining -= $giveBack;
            }
        }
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
        $item = CollectiveBatchItem::with(['collectiveBatch.buyerDemand.payment', 'harvestPlan.farmer'])->findOrFail($request->item_id);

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
                'payment_id' => $item->collectiveBatch->buyerDemand->payment?->id,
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
     * Simpan file foto publik ke subfolder public/uploads/<folder> dan hapus foto lama bila ada
     */
    private function storePublicImage(UploadedFile $file, string $folder, string $prefix, ?string $oldPath = null): string
    {
        $directory = public_path('uploads/' . trim($folder, '/'));
        File::ensureDirectoryExists($directory);

        $extension = $file->getClientOriginalExtension() ?: 'jpg';
        $filename = $prefix . '-' . time() . '-' . Str::random(6) . '.' . strtolower($extension);
        $file->move($directory, $filename);

        if ($oldPath && File::exists(public_path($oldPath))) {
            File::delete(public_path($oldPath));
        }

        return 'uploads/' . trim($folder, '/') . '/' . $filename;
    }

    /**
     * Simpan file foto produk ke public/uploads/products dan hapus foto lama bila ada
     */
    private function storeProductImage(UploadedFile $file, ?string $oldPath = null): string
    {
        return $this->storePublicImage($file, 'products', 'prod', $oldPath);
    }

    /**
     * Validasi batas harga jual/target petani maksimal ±10% dari harga acuan pasar komoditas.
     * Mengembalikan pesan error bila di luar batas, atau null jika valid / belum ada acuan pasar.
     */
    private function validateFarmerPriceAgainstMarket(Commodity $commodity, ?float $price): ?string
    {
        if ($price === null) {
            return null;
        }

        $latestRef = PriceReference::where('commodity_id', $commodity->id)
            ->latest('recorded_at')
            ->latest('id')
            ->first();

        if (!$latestRef || (float) $latestRef->price <= 0) {
            return null;
        }

        $marketPrice = (float) $latestRef->price;
        $minAllowed = (int) round($marketPrice * 0.90);
        $maxAllowed = (int) round($marketPrice * 1.10);

        if ($price < $minAllowed || $price > $maxAllowed) {
            $unit = $commodity->unit ?? 'kg';
            $marketFmt = number_format($marketPrice, 0, ',', '.');
            $minFmt = number_format($minAllowed, 0, ',', '.');
            $maxFmt = number_format($maxAllowed, 0, ',', '.');

            return "Harga \"{$commodity->name}\" harus dalam batas ±10% dari harga pasar (Rp {$marketFmt}/{$unit}), yaitu antara Rp {$minFmt} dan Rp {$maxFmt}/{$unit}.";
        }

        return null;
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
            'harvest_plan_id' => 'nullable|exists:harvest_plans,id',
            'title' => 'required|string|max:255',
            'price_per_unit' => 'required|numeric|min:500',
            'initial_quantity' => 'required|numeric|min:1',
            'grade' => 'nullable|string|max:50',
            'description' => 'nullable|string|max:1000',
            'status' => 'nullable|in:active,draft,inactive',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $farmer = Auth::user();
        $commodity = $this->resolveOrCreateCommodity(
            $request->input('commodity_id'),
            $request->input('commodity_name'),
            $request->input('commodity_unit', 'kg')
        );

        if ($priceError = $this->validateFarmerPriceAgainstMarket($commodity, (float) $request->price_per_unit)) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['price_per_unit' => $priceError])
                ->with('error', $priceError);
        }

        $harvestPlanId = null;
        if ($request->filled('harvest_plan_id')) {
            $plan = HarvestPlan::where('id', $request->harvest_plan_id)
                ->where('farmer_id', $farmer->id)
                ->firstOrFail();
            $harvestPlanId = $plan->id;
        }

        $imagePath = $request->hasFile('image')
            ? $this->storeProductImage($request->file('image'))
            : null;

        ProductListing::create([
            'farmer_id' => $farmer->id,
            'commodity_id' => $commodity->id,
            'harvest_plan_id' => $harvestPlanId,
            'title' => $request->title,
            'description' => $request->description,
            'price_per_unit' => $request->price_per_unit,
            'initial_quantity' => $request->initial_quantity,
            'available_quantity' => $request->initial_quantity,
            'grade' => $request->filled('grade') ? $request->grade : null,
            'harvest_date' => now()->toDateString(),
            'image_path' => $imagePath,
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
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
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

        if ($priceError = $this->validateFarmerPriceAgainstMarket($commodity, (float) $request->price_per_unit)) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['price_per_unit' => $priceError])
                ->with('error', $priceError);
        }

        $status = $request->status;
        if ((float) $request->available_quantity <= 0 && $status === 'active') {
            $status = 'sold_out';
        }

        $imagePath = $listing->image_path;
        if ($request->hasFile('image')) {
            $imagePath = $this->storeProductImage($request->file('image'), $listing->image_path);
        }

        $listing->update([
            'commodity_id' => $commodity->id,
            'title' => $request->title,
            'description' => $request->description,
            'price_per_unit' => $request->price_per_unit,
            'initial_quantity' => max($listing->initial_quantity, (float) $request->available_quantity),
            'available_quantity' => $request->available_quantity,
            'grade' => $request->filled('grade') ? $request->grade : null,
            'image_path' => $imagePath,
            'status' => $status,
        ]);

        if ($listing->harvest_plan_id) {
            $plan = HarvestPlan::find($listing->harvest_plan_id);
            if ($plan) {
                $plan->available_quantity = $request->available_quantity;
                $plan->estimated_quantity = max((float) $plan->estimated_quantity, (float) $request->available_quantity);
                $plan->save();
            }
        }

        return redirect()->back()->with('success', "Barang jualan \"{$listing->title}\" berhasil diperbarui!");
    }

    /**
     * Petani menghapus barang jualannya sendiri di Direct Marketplace (DELETE)
     * Mendukung penghapusan penuh meskipun produk sudah pernah memiliki riwayat order (SoftDelete agar histori order tetap aman).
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

        $title = $listing->title;
        $oldImagePath = $listing->image_path;

        // Bersihkan item dari keranjang session aktif jika ada
        $cart = session('cart', []);
        if (isset($cart[$listing->id])) {
            unset($cart[$listing->id]);
            session(['cart' => $cart]);
        }

        if ($oldImagePath && File::exists(public_path($oldImagePath))) {
            File::delete(public_path($oldImagePath));
        }

        if ($listing->orderItems()->exists()) {
            $listing->image_path = null;
            $listing->status = 'inactive';
            $listing->save();
            $listing->delete();
        } else {
            $listing->forceDelete();
        }

        return redirect()->back()->with('success', "Barang jualan \"{$title}\" berhasil dihapus!");
    }

    /**
     * Hitung harga kolektif otomatis oleh sistem: Harga Acuan Pasar + Ongkos Kirim per satuan
     */
    private function calculateSystemCollectivePrice(Commodity $commodity, string $deliveryLocation, float $requiredQuantity): array
    {
        $priceRef = PriceReference::where('commodity_id', $commodity->id)
            ->latest('recorded_at')
            ->latest('id')
            ->first();

        if (!$priceRef) {
            $priceRef = PriceReference::create([
                'commodity_id' => $commodity->id,
                'price' => 15000,
                'market_location' => 'Referensi Nasional',
                'source' => 'Estimasi Acuan Sistem FarmBridge',
                'recorded_at' => now()->toDateString(),
            ]);
        }

        $marketPrice = (float) $priceRef->price;
        $locLower = Str::lower($deliveryLocation);

        // Ongkos kirim per satuan ditentukan sistem berdasarkan zona lokasi & efisiensi volume
        if (str_contains($locLower, 'bandung') || str_contains($locLower, 'cimahi') || str_contains($locLower, 'lembang')) {
            $shippingPerUnit = 1500.0;
        } elseif (str_contains($locLower, 'jawa barat') || str_contains($locLower, 'jakarta') || str_contains($locLower, 'bogor') || str_contains($locLower, 'bekasi') || str_contains($locLower, 'depok')) {
            $shippingPerUnit = 2000.0;
        } else {
            $shippingPerUnit = 2500.0;
        }

        if ($requiredQuantity >= 1000) {
            $shippingPerUnit = max(1200.0, $shippingPerUnit - 300.0);
        }

        return [
            'market_price' => $marketPrice,
            'shipping_per_unit' => $shippingPerUnit,
            'total_unit_price' => $marketPrice + $shippingPerUnit,
        ];
    }

    /**
     * Pembeli membuat permintaan pesanan kolektif baru (Collective Order)
     * Komoditas bisa diketik bebas & harga per satuan ditentukan oleh sistem (Harga Acuan Pasar + Ongkos Kirim).
     */
    public function createDemand(Request $request)
    {
        session()->flash('active_tab', 'collective');

        $request->validate([
            'commodity_name' => 'required_without:commodity_id|nullable|string|max:100',
            'commodity_id' => 'required_without:commodity_name|nullable|exists:commodities,id',
            'commodity_unit' => 'nullable|string|max:30',
            'required_quantity' => 'required|numeric|min:10',
            'needed_date' => 'required|date|after:today',
            'delivery_location' => 'required|string|max:500',
            'required_grade' => 'nullable|string|max:50',
            'payment_method' => 'nullable|in:' . implode(',', array_keys(Payment::METHODS)),
        ]);

        $buyer = Auth::user();
        $paymentMethod = $request->input('payment_method', 'qris');
        $isOnlinePayment = in_array($paymentMethod, Payment::ONLINE_METHODS, true);

        $commodity = $this->resolveOrCreateCommodity(
            $request->input('commodity_id'),
            $request->input('commodity_name'),
            $request->input('commodity_unit', 'kg')
        );

        $pricing = $this->calculateSystemCollectivePrice(
            $commodity,
            $request->delivery_location,
            (float) $request->required_quantity
        );
        $systemUnitPrice = $pricing['total_unit_price'];

        $created = DB::transaction(function () use ($request, $buyer, $commodity, $systemUnitPrice, $paymentMethod, $isOnlinePayment) {
            $demand = BuyerDemand::create([
                'buyer_id' => $buyer->id,
                'commodity_id' => $commodity->id,
                'required_quantity' => $request->required_quantity,
                'fulfilled_quantity' => 0,
                'buyer_price' => $systemUnitPrice,
                'required_grade' => $request->filled('required_grade') ? $request->required_grade : null,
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

            $payment = Payment::create([
                'buyer_demand_id' => $demand->id,
                'order_id' => null,
                'payment_reference' => 'PAY-COL-' . date('Ymd') . '-' . strtoupper(Str::random(6)),
                'amount' => (float) $request->required_quantity * $systemUnitPrice,
                'payment_type' => 'collective',
                'payment_method' => $paymentMethod,
                'status' => $isOnlinePayment ? 'pending' : 'paid',
                'paid_at' => $isOnlinePayment ? null : now(),
                'expires_at' => $isOnlinePayment ? now()->addHours(24) : null,
            ]);

            return ['demand' => $demand, 'payment' => $payment];
        });

        $demand = $created['demand'];
        $payment = $created['payment'];
        $this->computeMatchesForDemand($demand);

        $unitLabel = $commodity->unit ?? 'kg';
        $priceFmt = number_format($systemUnitPrice, 0, ',', '.');
        $marketFmt = number_format($pricing['market_price'], 0, ',', '.');
        $shipFmt = number_format($pricing['shipping_per_unit'], 0, ',', '.');
        $methodLabel = Payment::METHODS[$paymentMethod] ?? strtoupper($paymentMethod);

        if ($isOnlinePayment) {
            return redirect()->route('farmbridge.payments.show', $payment)
                ->with('success', "Permintaan kolektif {$commodity->name} dipasang! Harga sistem Rp {$priceFmt}/{$unitLabel}. Silakan selesaikan pembayaran escrow via {$methodLabel}.");
        }

        return redirect()->back()->with('success', "Permintaan kolektif {$commodity->name} dipasang via {$methodLabel}! Harga sistem Rp {$priceFmt}/{$unitLabel} (Acuan Pasar Rp {$marketFmt} + Ongkir Rp {$shipFmt}).");
    }

    /**
     * Sinkronisasi otomatis semua Rencana Panen yang sudah tiba waktunya (estimated_harvest_date <= hari ini) ke Marketplace ProductListing
     */
    private function syncMaturedHarvestPlansToProducts(): array
    {
        $converted = [];

        $duePlans = HarvestPlan::with(['commodity', 'farmer'])
            ->whereIn('status', ['published', 'partially_allocated'])
            ->where('available_quantity', '>', 0)
            ->whereDate('estimated_harvest_date', '<=', now()->toDateString())
            ->get();

        foreach ($duePlans as $plan) {
            $listing = $this->syncSingleHarvestPlanToProduct($plan);
            if ($listing) {
                $converted[] = $listing;
            }
        }

        return $converted;
    }

    /**
     * Konversi satu Rencana Panen jatuh tempo menjadi ProductListing Marketplace yang terhubung dengan penjualan
     */
    private function syncSingleHarvestPlanToProduct(HarvestPlan $plan): ?ProductListing
    {
        return DB::transaction(function () use ($plan) {
            $lockedPlan = HarvestPlan::with('commodity')
                ->where('id', $plan->id)
                ->lockForUpdate()
                ->first();

            if (!$lockedPlan || (float) $lockedPlan->available_quantity <= 0) {
                return null;
            }

            if ($lockedPlan->estimated_harvest_date && $lockedPlan->estimated_harvest_date->startOfDay()->isFuture()) {
                return null;
            }

            $existingListing = ProductListing::withTrashed()
                ->where('harvest_plan_id', $lockedPlan->id)
                ->first();

            if ($existingListing) {
                if ($lockedPlan->status !== 'harvested') {
                    $lockedPlan->status = 'harvested';
                    $lockedPlan->save();
                }
                return null;
            }

            $latestRef = PriceReference::where('commodity_id', $lockedPlan->commodity_id)
                ->latest('recorded_at')
                ->latest('id')
                ->first();

            $unitPrice = (float) ($lockedPlan->target_price ?? 0);
            if ($unitPrice <= 0) {
                $unitPrice = $latestRef ? (float) $latestRef->price : 15000.0;
            } elseif ($latestRef && (float) $latestRef->price > 0) {
                $minAllowed = round((float) $latestRef->price * 0.90);
                $maxAllowed = round((float) $latestRef->price * 1.10);
                $unitPrice = min(max($unitPrice, $minAllowed), $maxAllowed);
            }

            $commodityName = $lockedPlan->commodity->name ?? 'Komoditas';

            $listing = ProductListing::create([
                'farmer_id' => $lockedPlan->farmer_id,
                'commodity_id' => $lockedPlan->commodity_id,
                'harvest_plan_id' => $lockedPlan->id,
                'title' => "Hasil Panen {$commodityName}",
                'description' => $lockedPlan->notes ?: ('Otomatis masuk Marketplace sesuai jadwal panen ' . optional($lockedPlan->estimated_harvest_date)->format('d M Y') . '.'),
                'price_per_unit' => $unitPrice,
                'initial_quantity' => $lockedPlan->available_quantity,
                'available_quantity' => $lockedPlan->available_quantity,
                'grade' => null,
                'harvest_date' => $lockedPlan->estimated_harvest_date ?? now()->toDateString(),
                'status' => 'active',
            ]);

            $lockedPlan->status = 'harvested';
            $lockedPlan->save();

            return $listing;
        });
    }

    /**
     * Simulasi / trigger waktu panen tiba agar Rencana Panen langsung masuk ke Produk Marketplace
     */
    public function simulateHarvestDue(Request $request)
    {
        session()->flash('active_tab', $request->input('_tab', 'marketplace'));

        $request->validate([
            'harvest_plan_id' => 'required|exists:harvest_plans,id',
        ]);

        $user = Auth::user();
        $plan = HarvestPlan::with('commodity')->findOrFail($request->harvest_plan_id);

        if ($plan->farmer_id !== $user->id && !$user->isAdmin()) {
            return redirect()->back()->with('error', 'Anda tidak memiliki akses untuk memanen rencana panen milik petani lain.');
        }

        if ((float) $plan->available_quantity <= 0) {
            return redirect()->back()->with('error', 'Sisa kapasitas rencana panen sudah habis (0).');
        }

        $plan->estimated_harvest_date = now()->toDateString();
        $plan->save();

        $listing = $this->syncSingleHarvestPlanToProduct($plan);
        if (!$listing) {
            return redirect()->back()->with('error', 'Rencana panen ini sudah pernah diterbitkan ke produk marketplace sebelumnya.');
        }

        return redirect()->back()->with('success', "Waktu panen tiba! Rencana panen \"{$plan->commodity->name}\" otomatis masuk ke Produk Marketplace ({$listing->title}).");
    }

    /**
     * Petani membuat Rencana Panen mandiri (CREATE HarvestPlan) & perbarui Smart Match
     * Jika tanggal panen <= hari ini, otomatis masuk ke ProductListing Marketplace.
     */
    public function storeHarvestPlan(Request $request)
    {
        session()->flash('active_tab', $request->input('_tab', 'smart_matching'));

        $request->validate([
            'commodity_id' => 'nullable|required_without:commodity_name|exists:commodities,id',
            'commodity_name' => 'nullable|required_without:commodity_id|string|max:100',
            'commodity_unit' => 'nullable|string|max:30',
            'estimated_quantity' => 'required|numeric|min:1',
            'target_price' => 'nullable|numeric|min:500',
            'estimated_harvest_date' => 'required|date',
            'grade' => 'nullable|string|max:50',
            'notes' => 'nullable|string|max:500',
        ]);

        $farmer = Auth::user();
        $commodity = $this->resolveOrCreateCommodity(
            $request->input('commodity_id'),
            $request->input('commodity_name'),
            $request->input('commodity_unit', 'kg')
        );

        if ($request->filled('target_price')) {
            if ($priceError = $this->validateFarmerPriceAgainstMarket($commodity, (float) $request->target_price)) {
                return redirect()->back()
                    ->withInput()
                    ->withErrors(['target_price' => $priceError])
                    ->with('error', $priceError);
            }
        }

        $plan = HarvestPlan::create([
            'farmer_id' => $farmer->id,
            'commodity_id' => $commodity->id,
            'estimated_quantity' => $request->estimated_quantity,
            'available_quantity' => $request->estimated_quantity,
            'target_price' => $request->input('target_price'),
            'estimated_harvest_date' => $request->estimated_harvest_date,
            'grade' => $request->filled('grade') ? $request->grade : null,
            'notes' => $request->notes,
            'status' => 'published',
        ]);

        // Jika waktu panen sudah tiba (hari ini atau terlewat), langsung masuk ke produk marketplace
        $autoListing = $this->syncSingleHarvestPlanToProduct($plan);

        BuyerDemand::where('commodity_id', $commodity->id)
            ->whereIn('status', ['open', 'partially_fulfilled'])
            ->where(function ($q) {
                $q->whereNull('deadline_at')->orWhere('deadline_at', '>', now());
            })
            ->each(fn (BuyerDemand $d) => $this->computeMatchesForDemand($d));

        if ($autoListing) {
            return redirect()->back()->with('success', "Rencana panen \"{$commodity->name}\" sudah masuk jadwal panen & otomatis diterbitkan ke Produk Marketplace!");
        }

        return redirect()->back()->with('success', "Rencana panen \"{$commodity->name}\" ({$plan->estimated_quantity} {$commodity->unit}) berhasil diterbitkan & dicocokkan dengan permintaan!");
    }

    /**
     * Petani memperbarui Rencana Panen miliknya (UPDATE HarvestPlan)
     */
    public function updateHarvestPlan(Request $request)
    {
        session()->flash('active_tab', $request->input('_tab', 'smart_matching'));

        $request->validate([
            'harvest_plan_id' => 'required|exists:harvest_plans,id',
            'commodity_id' => 'nullable|required_without:commodity_name|exists:commodities,id',
            'commodity_name' => 'nullable|required_without:commodity_id|string|max:100',
            'commodity_unit' => 'nullable|string|max:30',
            'estimated_quantity' => 'required|numeric|min:1',
            'available_quantity' => 'required|numeric|min:0',
            'target_price' => 'nullable|numeric|min:500',
            'estimated_harvest_date' => 'required|date',
            'grade' => 'nullable|string|max:50',
            'notes' => 'nullable|string|max:500',
            'status' => 'required|in:draft,published,partially_allocated,fully_allocated,harvested,cancelled',
        ]);

        $farmer = Auth::user();
        $plan = HarvestPlan::findOrFail($request->harvest_plan_id);

        if ($plan->farmer_id !== $farmer->id) {
            return redirect()->back()->with('error', 'Anda tidak dapat mengubah rencana panen milik petani lain.');
        }

        $commodity = $this->resolveOrCreateCommodity(
            $request->input('commodity_id'),
            $request->input('commodity_name'),
            $request->input('commodity_unit', 'kg')
        );

        if ($request->filled('target_price')) {
            if ($priceError = $this->validateFarmerPriceAgainstMarket($commodity, (float) $request->target_price)) {
                return redirect()->back()
                    ->withInput()
                    ->withErrors(['target_price' => $priceError])
                    ->with('error', $priceError);
            }
        }

        $resolvedStatus = $request->status;
        if ($resolvedStatus === 'published') {
            if ($plan->productListing()->withTrashed()->exists()) {
                $resolvedStatus = 'harvested';
            } elseif ((float) $request->available_quantity <= 0) {
                $resolvedStatus = 'fully_allocated';
            } elseif ($plan->collectiveBatchItems()->whereIn('status', ['accepted', 'packing', 'shipped', 'completed'])->exists()) {
                $resolvedStatus = 'partially_allocated';
            }
        }

        $plan->update([
            'commodity_id' => $commodity->id,
            'estimated_quantity' => max((float) $request->estimated_quantity, (float) $request->available_quantity),
            'available_quantity' => $request->available_quantity,
            'target_price' => $request->filled('target_price') ? $request->target_price : $plan->target_price,
            'estimated_harvest_date' => $request->estimated_harvest_date,
            'grade' => $request->filled('grade') ? $request->grade : null,
            'notes' => $request->notes,
            'status' => $resolvedStatus,
        ]);

        // Sinkronkan ke ProductListing terkait bila sudah masuk Marketplace
        $linkedListing = ProductListing::where('harvest_plan_id', $plan->id)->first();
        if ($linkedListing) {
            $linkedListing->available_quantity = $request->available_quantity;
            if ((float) $request->available_quantity <= 0 && $linkedListing->status === 'active') {
                $linkedListing->status = 'sold_out';
            }
            if ($request->filled('target_price')) {
                $linkedListing->price_per_unit = $request->target_price;
            }
            $linkedListing->save();
        } else {
            $this->syncSingleHarvestPlanToProduct($plan);
        }

        BuyerDemand::where('commodity_id', $commodity->id)
            ->whereIn('status', ['open', 'partially_fulfilled'])
            ->where(function ($q) {
                $q->whereNull('deadline_at')->orWhere('deadline_at', '>', now());
            })
            ->each(fn (BuyerDemand $d) => $this->computeMatchesForDemand($d));

        return redirect()->back()->with('success', "Rencana panen \"{$commodity->name}\" berhasil diperbarui!");
    }

    /**
     * Petani menghapus Rencana Panen miliknya (DELETE HarvestPlan)
     */
    public function deleteHarvestPlan(Request $request)
    {
        session()->flash('active_tab', $request->input('_tab', 'smart_matching'));

        $request->validate([
            'harvest_plan_id' => 'required|exists:harvest_plans,id',
        ]);

        $farmer = Auth::user();
        $plan = HarvestPlan::with('commodity')->findOrFail($request->harvest_plan_id);

        if ($plan->farmer_id !== $farmer->id) {
            return redirect()->back()->with('error', 'Anda tidak dapat menghapus rencana panen milik petani lain.');
        }

        if ($plan->collectiveBatchItems()->exists()) {
            return redirect()->back()->with('error', 'Rencana panen ini sudah terhubung dengan riwayat pasokan kolektif. Ubah statusnya menjadi Dibatalkan (cancelled) saja.');
        }

        $name = $plan->commodity->name ?? 'Komoditas';
        $plan->delete();

        return redirect()->back()->with('success', "Rencana panen \"{$name}\" berhasil dihapus.");
    }

    /**
     * Memicu generator Smart Matching untuk satu permintaan kolektif
     */
    public function generateMatches(Request $request)
    {
        session()->flash('active_tab', $request->input('_tab', 'smart_matching'));

        $request->validate([
            'demand_id' => 'required|exists:buyer_demands,id',
        ]);

        $user = Auth::user();
        $demand = BuyerDemand::with('commodity')->findOrFail($request->demand_id);

        if ($user->isBuyer() && $demand->buyer_id !== $user->id) {
            return redirect()->back()->with('error', 'Anda hanya dapat menjalankan Smart Match untuk permintaan milik Anda sendiri.');
        }

        $rec = $this->computeMatchesForDemand($demand);
        if (!$rec) {
            return redirect()->back()->with('error', "Belum ditemukan rencana panen petani yang tersedia untuk komoditas {$demand->commodity->name}.");
        }

        return redirect()->back()->with('success', "Smart Match berhasil! Ditemukan {$rec->items()->count()} petani cocok (Skor {$rec->match_score}/100, Total {$rec->total_quantity} {$demand->commodity->unit}).");
    }

    /**
     * Algoritma Smart Matching: mencocokkan BuyerDemand terbuka dengan HarvestPlan petani
     * Termasuk rencana yang sudah dipanen ('harvested') bila masih memiliki sisa stok tersedia.
     */
    private function computeMatchesForDemand(BuyerDemand $demand): ?MatchRecommendation
    {
        if (in_array($demand->status, ['expired', 'cancelled', 'fulfilled']) || ($demand->deadline_at && $demand->deadline_at->isPast())) {
            return null;
        }

        $remainingNeeded = max(0, (float) $demand->required_quantity - (float) $demand->fulfilled_quantity);
        if ($remainingNeeded <= 0) {
            return null;
        }

        $demand->loadMissing('commodity');

        $plans = HarvestPlan::with('commodity')
            ->where('commodity_id', $demand->commodity_id)
            ->where('available_quantity', '>', 0)
            ->whereIn('status', ['published', 'partially_allocated', 'harvested'])
            ->get();

        // Fallback pencocokan berdasarkan kata kunci nama komoditas jika belum ada kecocokan ID persis
        if ($plans->isEmpty() && $demand->commodity) {
            $keywords = collect(preg_split('/\s+/', Str::lower(trim($demand->commodity->name))))
                ->filter(fn ($w) => strlen($w) >= 3)
                ->values();

            if ($keywords->isNotEmpty()) {
                $plans = HarvestPlan::with('commodity')
                    ->where('available_quantity', '>', 0)
                    ->whereIn('status', ['published', 'partially_allocated', 'harvested'])
                    ->whereHas('commodity', function ($cq) use ($keywords) {
                        $cq->where(function ($sub) use ($keywords) {
                            foreach ($keywords as $word) {
                                $sub->orWhereRaw('LOWER(name) LIKE ?', ['%' . $word . '%']);
                            }
                        });
                    })
                    ->get();
            }
        }

        // Hapus rekomendasi lama yang masih berstatus 'generated' agar selalu segar
        MatchRecommendation::where('buyer_demand_id', $demand->id)
            ->where('status', 'generated')
            ->delete();

        if ($plans->isEmpty()) {
            return null;
        }

        $scoredPlans = $plans->map(function (HarvestPlan $plan) use ($demand, $remainingNeeded) {
            // Komoditas persis = 55 poin, mirip nama komoditas = 45 poin
            $score = ($plan->commodity_id === $demand->commodity_id) ? 55.0 : 45.0;

            if ($plan->estimated_harvest_date && $demand->needed_date) {
                $harvestDate = \Carbon\Carbon::parse($plan->estimated_harvest_date);
                $neededDate = \Carbon\Carbon::parse($demand->needed_date);
                if ($harvestDate->lessThanOrEqualTo($neededDate)) {
                    $score += 30.0;
                } elseif ($harvestDate->diffInDays($neededDate) <= 7) {
                    $score += 15.0;
                }
            }

            $qtyBonus = min(15.0, round(((float) $plan->available_quantity / max(1.0, $remainingNeeded)) * 15.0, 2));
            $score = min(100.0, round($score + $qtyBonus, 2));

            return ['plan' => $plan, 'score' => $score];
        })->sortByDesc('score')->values();

        $allocatedItems = [];
        $stillNeeded = $remainingNeeded;
        $totalMatchedQty = 0.0;
        $weightedScoreSum = 0.0;

        foreach ($scoredPlans as $entry) {
            if ($stillNeeded <= 0) {
                break;
            }
            $plan = $entry['plan'];
            $allocQty = min((float) $plan->available_quantity, $stillNeeded);
            if ($allocQty <= 0) {
                continue;
            }
            $allocatedItems[] = [
                'harvest_plan_id' => $plan->id,
                'matched_quantity' => $allocQty,
                'match_score' => $entry['score'],
            ];
            $totalMatchedQty += $allocQty;
            $weightedScoreSum += ($entry['score'] * $allocQty);
            $stillNeeded -= $allocQty;
        }

        if (empty($allocatedItems) || $totalMatchedQty <= 0) {
            return null;
        }

        $overallScore = round($weightedScoreSum / $totalMatchedQty, 2);

        return DB::transaction(function () use ($demand, $overallScore, $totalMatchedQty, $allocatedItems) {
            $rec = MatchRecommendation::create([
                'buyer_demand_id' => $demand->id,
                'match_score' => $overallScore,
                'total_quantity' => $totalMatchedQty,
                'status' => 'generated',
                'generated_at' => now(),
            ]);

            foreach ($allocatedItems as $mi) {
                MatchItem::create([
                    'match_recommendation_id' => $rec->id,
                    'harvest_plan_id' => $mi['harvest_plan_id'],
                    'matched_quantity' => $mi['matched_quantity'],
                    'match_score' => $mi['match_score'],
                ]);
            }

            return $rec->load('items');
        });
    }

    /**
     * Pembeli membayar / mengunci dana kolektif untuk permintaan yang belum punya catatan Payment
     */
    public function payDemand(Request $request)
    {
        session()->flash('active_tab', $request->input('_tab', 'collective'));

        $request->validate([
            'demand_id' => 'required|exists:buyer_demands,id',
            'payment_method' => 'nullable|in:' . implode(',', array_keys(Payment::METHODS)),
        ]);

        $buyer = Auth::user();
        $paymentMethod = $request->input('payment_method', 'qris');
        $isOnlinePayment = in_array($paymentMethod, Payment::ONLINE_METHODS, true);
        $result = DB::transaction(function () use ($request, $buyer, $paymentMethod, $isOnlinePayment) {
            $demand = BuyerDemand::with(['commodity', 'payment'])
                ->where('id', $request->demand_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($demand->buyer_id !== $buyer->id && !$buyer->isAdmin()) {
                return ['ok' => false, 'message' => 'Anda hanya dapat membayar permintaan kolektif milik Anda sendiri.'];
            }

            if ($demand->payment && $demand->payment->status !== 'pending') {
                return ['ok' => false, 'message' => 'Pembayaran untuk permintaan kolektif ini sudah tercatat.'];
            }

            if ($demand->payment && $demand->payment->status === 'pending') {
                $existingPayment = $demand->payment;
                $existingPayment->payment_method = $paymentMethod;
                if (!$isOnlinePayment) {
                    $existingPayment->status = 'paid';
                    $existingPayment->paid_at = now();
                    $existingPayment->expires_at = null;
                } else {
                    $existingPayment->expires_at = $existingPayment->expires_at ?? now()->addHours(24);
                }
                $existingPayment->save();
                return ['ok' => true, 'payment' => $existingPayment];
            }

            $amount = (float) $demand->required_quantity * (float) $demand->buyer_price;
            $payment = Payment::create([
                'buyer_demand_id' => $demand->id,
                'order_id' => null,
                'payment_reference' => 'PAY-COL-' . date('Ymd') . '-' . strtoupper(Str::random(6)),
                'amount' => $amount,
                'payment_type' => 'collective',
                'payment_method' => $paymentMethod,
                'status' => $isOnlinePayment ? 'pending' : 'paid',
                'paid_at' => $isOnlinePayment ? null : now(),
                'expires_at' => $isOnlinePayment ? now()->addHours(24) : null,
            ]);

            return ['ok' => true, 'payment' => $payment];
        });

        if (!$result['ok']) {
            return redirect()->back()->with('error', $result['message']);
        }

        $payment = $result['payment'];
        $formatted = number_format($payment->amount, 0, ',', '.');
        $methodLabel = $payment->payment_method_label;

        if ($isOnlinePayment && $payment->status === 'pending') {
            return redirect()->route('farmbridge.payments.show', $payment)
                ->with('success', "Kode pembayaran escrow Rp {$formatted} via {$methodLabel} dibuat! Silakan selesaikan pembayaran.");
        }

        return redirect()->back()->with('success', "Pembayaran escrow kolektif Rp {$formatted} via {$methodLabel} berhasil dicatat ({$payment->payment_reference}).");
    }

    /**
     * Helper Simulasi Penutupan Deadline Collective Order (memajukan deadline_at ke masa lalu untuk uji refund)
     */
    public function simulateDemandDeadline(Request $request)
    {
        session()->flash('active_tab', $request->input('_tab', 'collective'));

        $request->validate([
            'demand_id' => 'required|exists:buyer_demands,id',
        ]);

        $user = Auth::user();
        $demand = BuyerDemand::findOrFail($request->demand_id);

        if ($demand->buyer_id !== $user->id && !$user->isAdmin()) {
            return redirect()->back()->with('error', 'Anda tidak memiliki izin menutup deadline permintaan ini.');
        }

        $demand->deadline_at = now()->subMinute();
        $demand->save();

        return redirect()->back()->with('success', 'Simulasi deadline berakhir dijalankan! Permintaan ditutup dan sisa dana yang belum terpenuhi dihitung sebagai refund.');
    }

    /**
     * Tutup semua permintaan kolektif yang melewati deadline_at & proses refund selisih yang tidak terpenuhi
     */
    private function closeExpiredDemandsAndProcessRefunds(): array
    {
        $closedDemands = [];

        $candidates = BuyerDemand::with(['commodity', 'collectiveBatch', 'payment.refunds'])
            ->where('deadline_at', '<=', now())
            ->where(function ($q) {
                $q->whereIn('status', ['open', 'partially_fulfilled'])
                  ->orWhereHas('payment', fn ($pq) => $pq->where('status', 'paid'));
            })
            ->get();

        foreach ($candidates as $candidate) {
            DB::transaction(function () use ($candidate, &$closedDemands) {
                $demand = BuyerDemand::with(['commodity', 'collectiveBatch', 'payment.refunds'])
                    ->where('id', $candidate->id)
                    ->lockForUpdate()
                    ->first();

                if (!$demand || in_array($demand->status, ['cancelled'])) {
                    return;
                }

                $unfulfilledQty = max(0, (float) $demand->required_quantity - (float) $demand->fulfilled_quantity);
                $wasOpen = in_array($demand->status, ['open', 'partially_fulfilled']);

                if ($unfulfilledQty <= 0) {
                    if ($wasOpen) {
                        $demand->status = 'fulfilled';
                        $demand->save();
                        if ($demand->collectiveBatch) {
                            $demand->collectiveBatch->update(['status' => 'fulfilled']);
                        }
                    }
                    return;
                }

                if ($wasOpen || $demand->status === 'fulfilled') {
                    $demand->status = 'expired';
                    $demand->save();
                    if ($demand->collectiveBatch) {
                        $demand->collectiveBatch->update(['status' => 'expired']);
                    }
                }

                $createdRefund = $this->reconcileDemandRefund($demand, $unfulfilledQty);
                if ($wasOpen || $createdRefund !== null) {
                    $closedDemands[] = $demand->fresh(['commodity', 'payment.refunds']);
                }
            });
        }

        return $closedDemands;
    }

    /**
     * Rekonsiliasi idempoten untuk memastikan nominal refund sesuai kuantitas yang tidak terpenuhi
     */
    private function reconcileDemandRefund(BuyerDemand $demand, float $unfulfilledQty): ?Refund
    {
        $payment = $demand->payment;
        if (!$payment || $unfulfilledQty <= 0 || !in_array($payment->status, ['paid', 'partially_refunded'], true)) {
            return null;
        }

        $targetRefundTotal = round($unfulfilledQty * (float) $demand->buyer_price, 2);
        $alreadyRefunded = round((float) $payment->refunds()
            ->whereIn('status', ['pending', 'processing', 'completed'])
            ->sum('amount'), 2);

        $delta = round($targetRefundTotal - $alreadyRefunded, 2);
        if ($delta <= 0) {
            return null;
        }

        $unit = $demand->commodity->unit ?? 'kg';
        $refund = Refund::create([
            'payment_id' => $payment->id,
            'refund_reference' => 'RFD-COL-' . date('Ymd') . '-' . strtoupper(Str::random(6)),
            'amount' => $delta,
            'reason' => "Penutupan deadline kolektif ({$demand->commodity->name}): kekurangan " . number_format($unfulfilledQty, 0, ',', '.') . " {$unit} dari target " . number_format($demand->required_quantity, 0, ',', '.') . " {$unit}.",
            'status' => 'completed',
            'refunded_at' => now(),
        ]);

        $payment->status = ((float) $demand->fulfilled_quantity <= 0) ? 'refunded' : 'partially_refunded';
        $payment->save();

        return $refund;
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

    /**
     * Admin: Aktifkan / Nonaktifkan barang di halaman Marketplace
     */
    public function toggleListingStatus(Request $request)
    {
        session()->flash('active_tab', $request->input('_tab', 'marketplace'));

        $request->validate([
            'listing_id' => 'required|exists:product_listings,id',
        ]);

        $listing = ProductListing::findOrFail($request->listing_id);

        if ($listing->status === 'active') {
            $listing->status = 'inactive';
            $stateLabel = 'DINONAKTIFKAN';
        } else {
            if ((float) $listing->available_quantity <= 0) {
                return redirect()->back()->with('error', "Produk \"{$listing->title}\" stoknya 0 sehingga tidak bisa diaktifkan.");
            }
            $listing->status = 'active';
            $stateLabel = 'DIAKTIFKAN';
        }

        $listing->save();

        return redirect()->back()->with('success', "Barang marketplace \"{$listing->title}\" berhasil {$stateLabel} oleh Admin!");
    }

    /**
     * Admin: Reset Password User
     */
    public function resetUserPassword(Request $request)
    {
        session()->flash('active_tab', $request->input('_tab', 'my_activity'));

        $request->validate([
            'user_id' => 'required|exists:users,id',
            'new_password' => 'required|string|min:6|max:100',
        ]);

        $targetUser = User::findOrFail($request->user_id);
        $targetUser->password = Hash::make($request->new_password);
        $targetUser->save();

        return redirect()->back()->with('success', "Password akun \"{$targetUser->name}\" ({$targetUser->email}) berhasil direset oleh Admin!");
    }

    /**
     * Kirim pesan chat antar Petani dan Pembeli (serta Admin)
     */
    public function sendChatMessage(Request $request)
    {
        $request->validate([
            'receiver_id' => 'required|exists:users,id',
            'message' => 'required|string|max:1000',
            'product_listing_id' => 'nullable|exists:product_listings,id',
            'buyer_demand_id' => 'nullable|exists:buyer_demands,id',
        ]);

        $sender = Auth::user();
        $receiverId = (int) $request->receiver_id;

        if ($receiverId === $sender->id) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => 'Tidak dapat mengirim pesan ke akun sendiri.'], 422);
            }
            return redirect()->back()->with('error', 'Tidak dapat mengirim pesan ke akun sendiri.');
        }

        $chat = ChatMessage::create([
            'sender_id' => $sender->id,
            'receiver_id' => $receiverId,
            'product_listing_id' => $request->input('product_listing_id'),
            'buyer_demand_id' => $request->input('buyer_demand_id'),
            'message' => trim((string) $request->message),
        ]);

        $chat->load(['sender', 'receiver', 'productListing', 'buyerDemand.commodity']);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => [
                    'id' => $chat->id,
                    'sender_id' => $chat->sender_id,
                    'receiver_id' => $chat->receiver_id,
                    'sender_name' => $chat->sender?->name ?? 'User',
                    'message' => $chat->message,
                    'created_label' => $chat->created_at?->format('H:i') ?? '',
                    'date_label' => $chat->created_at?->format('d M Y') ?? '',
                ],
            ], 201);
        }

        session()->flash('active_tab', $request->input('_tab', 'chat'));
        session()->flash('active_chat_partner_id', $receiverId);

        return redirect()->back()->with('success', 'Pesan berhasil dikirim.');
    }

    /**
     * Ambil riwayat pesan chat antara user login dan partner tertentu (+ tandai sudah dibaca)
     */
    public function fetchChatMessages(Request $request)
    {
        $request->validate([
            'partner_id' => 'required|exists:users,id',
        ]);

        $user = Auth::user();
        $partnerId = (int) $request->query('partner_id');

        ChatMessage::where('sender_id', $partnerId)
            ->where('receiver_id', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        $messages = ChatMessage::with(['sender'])
            ->where(function ($q) use ($user, $partnerId) {
                $q->where(function ($s) use ($user, $partnerId) {
                    $s->where('sender_id', $user->id)->where('receiver_id', $partnerId);
                })->orWhere(function ($r) use ($user, $partnerId) {
                    $r->where('sender_id', $partnerId)->where('receiver_id', $user->id);
                });
            })
            ->orderBy('created_at')
            ->orderBy('id')
            ->get()
            ->map(fn (ChatMessage $m) => [
                'id' => $m->id,
                'sender_id' => $m->sender_id,
                'receiver_id' => $m->receiver_id,
                'sender_name' => $m->sender?->name ?? 'User',
                'message' => $m->message,
                'created_label' => $m->created_at?->format('H:i') ?? '',
                'date_label' => $m->created_at?->format('d M Y') ?? '',
            ])
            ->values();

        return response()->json([
            'ok' => true,
            'messages' => $messages,
        ]);
    }

    /**
     * Cek apakah user yang login berhak mengakses / melihat pembayaran ini
     */
    private function canAccessPayment(User $user, Payment $payment): bool
    {
        if ($user->isAdmin()) {
            return true;
        }
        $ownerId = $payment->order?->buyer_id ?? $payment->buyerDemand?->buyer_id;
        if ($ownerId === $user->id) {
            return true;
        }
        if ($payment->order) {
            return $payment->order->items->contains(fn ($it) => $it->productListing?->farmer_id === $user->id);
        }
        return false;
    }

    /**
     * Halaman Kode Pembayaran (QRIS / Virtual Account / Transfer / E-Wallet) ala Shopee
     * Menampilkan nominal, batas waktu kedaluwarsa, QRIS + Simpan Kode QR, & form upload bukti pembayaran
     */
    public function showPayment(Payment $payment)
    {
        $payment->load([
            'order.items.productListing' => fn ($q) => $q->withTrashed()->with(['commodity', 'farmer.farmerProfile']),
            'order.buyer.buyerProfile',
            'buyerDemand.commodity',
            'buyerDemand.buyer.buyerProfile',
            'refunds',
        ]);

        $user = Auth::user();
        if (!$this->canAccessPayment($user, $payment)) {
            return redirect()->route('farmbridge.index')->with('error', 'Anda tidak memiliki akses ke halaman pembayaran ini.');
        }

        if ($payment->status === 'pending' && !$payment->expires_at) {
            $payment->expires_at = ($payment->created_at ?? now())->copy()->addHours(24);
            $payment->save();
        }

        $qrisService = app(QrisService::class);
        $qrisPayload = null;
        $qrisDataUri = null;
        $qrisMerchant = $qrisService->getMerchantInfo();

        if ($payment->payment_method === 'qris') {
            $qrisPayload = $qrisService->generateDynamicPayload((float) $payment->amount);
            $qrisDataUri = $qrisService->generateQrDataUri($qrisPayload);
        }

        return view('payments.show', compact('payment', 'qrisPayload', 'qrisDataUri', 'qrisMerchant'));
    }

    /**
     * Menyelesaikan pembayaran dari halaman Kode Pembayaran, menyimpan bukti ke database,
     * dan mengubah pesanan dari pending menjadi packing (masuk ke Petani)
     */
    public function completePayment(Request $request, Payment $payment)
    {
        $user = Auth::user();
        $payment->load(['order.items', 'buyerDemand']);

        $ownerId = $payment->order?->buyer_id ?? $payment->buyerDemand?->buyer_id;
        if ($ownerId !== $user->id && !$user->isAdmin()) {
            return redirect()->route('farmbridge.index')->with('error', 'Hanya pembeli pemilik transaksi yang dapat menyelesaikan pembayaran ini.');
        }

        $request->validate([
            'payment_proof' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'proof_note' => 'nullable|string|max:255',
        ]);

        $result = DB::transaction(function () use ($request, $payment) {
            $lockedPayment = Payment::with(['order.items', 'buyerDemand'])
                ->where('id', $payment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPayment->status === 'paid') {
                return ['ok' => false, 'message' => 'Pembayaran ini sudah selesai sebelumnya.'];
            }

            if ($lockedPayment->status !== 'pending') {
                return ['ok' => false, 'message' => 'Pembayaran ini tidak dalam status menunggu pembayaran.'];
            }

            $proofPath = $lockedPayment->proof_image_path;
            if ($request->hasFile('payment_proof')) {
                $proofPath = $this->storePublicImage($request->file('payment_proof'), 'payments', 'proof', $proofPath);
            }

            $proofNote = trim((string) $request->input('proof_note', ''));
            if ($proofNote === '') {
                $proofNote = "Bukti pembayaran {$lockedPayment->payment_method_label} tersimpan ({$lockedPayment->payment_reference})";
            }

            $lockedPayment->status = 'paid';
            $lockedPayment->paid_at = now();
            $lockedPayment->proof_image_path = $proofPath;
            $lockedPayment->proof_uploaded_at = now();
            $lockedPayment->proof_note = $proofNote;
            $lockedPayment->save();

            if ($lockedPayment->order_id) {
                $order = Order::where('id', $lockedPayment->order_id)->lockForUpdate()->first();
                if ($order && $order->status === 'pending') {
                    $order->status = 'packing';
                    $order->save();

                    OrderItem::where('order_id', $order->id)
                        ->where('status', 'pending')
                        ->update([
                            'status' => 'packing',
                            'packed_at' => now(),
                        ]);
                }
            }

            return ['ok' => true, 'payment' => $lockedPayment];
        });

        if (!$result['ok']) {
            return redirect()->route('farmbridge.payments.show', $payment)->with('error', $result['message']);
        }

        $donePayment = $result['payment'];
        return redirect()->route('farmbridge.payments.show', $donePayment)
            ->with('success', "Pembayaran {$donePayment->payment_method_label} selesai! Bukti pembayaran tersimpan di database.");
    }
}
