@php
    $buyerBusinessName = $currentUser?->buyerProfile?->business_name ?: ($currentUser?->name ?? 'Pembeli');

    $fallbackProductImages = [
        'cabai-merah-keriting' => 'uploads/products/prod-1797218436-PZ4Yqa.jpg',
        'cabai' => 'uploads/products/prod-1797218436-PZ4Yqa.jpg',
        'kentang-granola' => 'uploads/products/prod-1797218548-rj70CH.jpeg',
        'kentang' => 'uploads/products/prod-1797218548-rj70CH.jpeg',
        'bawang-merah-brebes' => 'uploads/products/prod-1797218594-pELFvy.jpg',
        'bawang' => 'uploads/products/prod-1797218594-pELFvy.jpg',
    ];

    $resolveProductImg = function ($prod) use ($fallbackProductImages) {
        if (!empty($prod->image_path)) {
            return asset($prod->image_path);
        }
        $slug = strtolower((string) ($prod->commodity->slug ?? ''));
        $name = strtolower((string) ($prod->commodity->name ?? $prod->title ?? ''));
        if (isset($fallbackProductImages[$slug]) && file_exists(public_path($fallbackProductImages[$slug]))) {
            return asset($fallbackProductImages[$slug]);
        }
        foreach ($fallbackProductImages as $key => $relPath) {
            if (str_contains($name, $key) && file_exists(public_path($relPath))) {
                return asset($relPath);
            }
        }
        return '';
    };

    $totalPayments = isset($myPayments) ? $myPayments->sum('amount') : 0;
    $totalRefunds = isset($myRefunds) ? $myRefunds->sum('amount') : 0;

    $shippedDirectOrder = null;
    $shippedDirectItem = null;
    $packingDirectItem = null;

    if (isset($myOrders)) {
        foreach ($myOrders as $ord) {
            foreach ($ord->items as $it) {
                if (!$shippedDirectItem && $it->status === 'shipped') {
                    $shippedDirectOrder = $ord;
                    $shippedDirectItem = $it;
                }
                if (!$packingDirectItem && $it->status === 'packing') {
                    $packingDirectItem = $it;
                }
            }
        }
    }

    $shippedCollectiveDemand = null;
    $shippedCollectiveItem = null;
    if (!$shippedDirectItem && isset($myDemands)) {
        foreach ($myDemands as $md) {
            if ($md->collectiveBatch) {
                foreach ($md->collectiveBatch->items as $cItem) {
                    if ($cItem->status === 'shipped') {
                        $shippedCollectiveDemand = $md;
                        $shippedCollectiveItem = $cItem;
                        break 2;
                    }
                }
            }
        }
    }

    $highlightDemand = null;
    if (isset($myDemands) && $myDemands->count() > 0) {
        $highlightDemand = $myDemands->first(fn($d) => in_array($d->status, ['open', 'partially_fulfilled'])) ?? $myDemands->first();
    }
    $highlightPercent = ($highlightDemand && $highlightDemand->required_quantity > 0)
        ? min(100, round(($highlightDemand->fulfilled_quantity / $highlightDemand->required_quantity) * 100))
        : 0;
    $highlightDaysLeft = ($highlightDemand && $highlightDemand->deadline_at)
        ? (int) now()->diffInDays($highlightDemand->deadline_at, false)
        : null;

    $openDemandsCount = isset($demands) ? $demands->filter(fn($d) => in_array($d->status, ['open', 'partially_fulfilled']) && !($d->deadline_at && $d->deadline_at->isPast()))->count() : 0;
    $smartMatchesCount = isset($smartMatches) ? $smartMatches->count() : 0;
    $hasActiveMarketFilters = !empty($filters['q']) || !empty($filters['commodity']) || (($filters['sort'] ?? 'latest') !== 'latest');
    $explicitBuyerTab = request()->query('tab') ?: session('active_tab');
    $buyerStartTab = ($explicitBuyerTab || $hasActiveMarketFilters) ? ($initialTab ?? 'marketplace') : 'home';
    $buyerCity = $currentUser?->buyerProfile?->city ?: 'Indonesia';
    $activeOrderCount = isset($myOrders) ? $myOrders->count() : 0;

    $sidebarPrices = collect();
    if (isset($priceReferences) && $priceReferences->count() > 0) {
        $sidebarPrices = $priceReferences
            ->filter(fn($r) => $r->commodity !== null)
            ->groupBy('commodity_id')
            ->map(function ($group) {
                $latest = $group->first();
                $prev = $group->skip(1)->first();
                $trend = null;
                if ($prev && (float) $latest->price > (float) $prev->price) {
                    $trend = 'up';
                } elseif ($prev && (float) $latest->price < (float) $prev->price) {
                    $trend = 'down';
                }
                return (object) [
                    'name' => $latest->commodity->name,
                    'unit' => $latest->commodity->unit ?: 'kg',
                    'price' => (float) $latest->price,
                    'trend' => $trend,
                ];
            })
            ->take(3)
            ->values();
    }

    $productsMap = collect($products ?? [])->mapWithKeys(function ($prod) use ($resolveProductImg) {
        return [
            $prod->id => [
                'id' => $prod->id,
                'title' => $prod->title,
                'description' => $prod->description,
                'price_per_unit' => (float) $prod->price_per_unit,
                'available_quantity' => (float) $prod->available_quantity,
                'image_url' => $resolveProductImg($prod),
                'commodity_name' => $prod->commodity?->name ?? '',
                'unit' => $prod->commodity?->unit ?? 'kg',
                'commodity' => [
                    'id' => $prod->commodity?->id,
                    'name' => $prod->commodity?->name ?? '',
                    'unit' => $prod->commodity?->unit ?? 'kg',
                ],
                'seller_id' => $prod->farmer_id,
                'seller_name' => $prod->farmer?->farmerProfile?->farm_name ?: ($prod->farmer?->name ?? ''),
                'seller_city' => $prod->farmer?->farmerProfile?->city ?? '',
            ],
        ];
    })->all();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SegaRia | Pembeli</title>
    @include('partials.favicon')
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        ground: '#F4F6F9',
                        surface: '#FFFFFF',
                        brand: '#075C46',
                        'brand-hover': '#054434',
                        'brand-bright': '#0D8A6A',
                        'brand-soft': '#ECFDF5',
                        wallet: '#075985',
                        'wallet-soft': '#E0F2FE',
                        coral: '#B91C1C',
                        'coral-soft': '#FEE2E2',
                        amber: '#B45309',
                        'amber-soft': '#FEF3C7',
                        violet: '#5B21B6',
                        'violet-soft': '#EDE9FE',
                        ink: '#0F172A',
                        'ink-muted': '#64748B',
                        line: '#E2E8F0'
                    },
                    fontFamily: {
                        display: ['"Plus Jakarta Sans"', 'sans-serif'],
                        body: ['"Plus Jakarta Sans"', 'sans-serif']
                    }
                }
            }
        }
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        [x-cloak] { display: none !important; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-spinner::-webkit-outer-spin-button,
        .no-spinner::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
        .no-spinner { -moz-appearance: textfield; }
        @media (max-width: 399px) {
            .hide-under-400 { display: none !important; }
        }
    </style>
    @include('partials.buyer-cart-storage')
    <script>
        window.__FB_PRODUCTS = @js($productsMap);
    </script>
</head>
<body class="bg-ground text-ink font-body antialiased min-h-screen overflow-x-hidden"
      x-data="{
          activeTab: '{{ $buyerStartTab }}',
          avatarMenuOpen: false,
          selectedDemandView: null,
          showFilterBar: {{ (($filters['sort'] ?? 'latest') !== 'latest') ? 'true' : 'false' }},
          showDemoTools: false,
          detailModal: false,
          detailProduct: null,
          detailQty: 1,
          buyModal: false,
          cartModal: false,
          checkoutSummaryModal: false,
          newDemandModal: false,
          cancelOrderModal: false,
          cancelOrderTarget: null,
          selectedProduct: null,
          buyQty: 1,
          cartItems: [],
          deliveryAddress: @js($currentUser?->buyerProfile?->address ?? 'Jl. Merdeka No. 10, Bandung'),
          deliveryNotes: '',
          init() {
              if (window.FarmBridgeCartStorage) {
                  const checkedOutIds = @js(session('checked_out_product_ids', []));
                  if (Array.isArray(checkedOutIds) && checkedOutIds.length > 0) {
                      window.FarmBridgeCartStorage.removeItems(checkedOutIds);
                  }
                  this.cartItems = window.FarmBridgeCartStorage.syncWithCatalog(window.__FB_PRODUCTS || {});
              }
          },
          switchTab(tab) {
              if (tab === 'collective') {
                  this.selectedDemandView = null;
              }
              this.activeTab = tab;
              this.avatarMenuOpen = false;
              window.scrollTo({ top: 0, behavior: 'smooth' });
          },
          openChatWith(partnerId) {
              if (!partnerId) return;
              this.closeAllModals();
              this.switchTab('chat');
              window.dispatchEvent(new CustomEvent('fb-open-chat', { detail: { partnerId: Number(partnerId) } }));
          },
          openFilterBar() {
              if (this.activeTab !== 'marketplace') {
                  this.switchTab('marketplace');
                  this.showFilterBar = true;
              } else {
                  this.showFilterBar = !this.showFilterBar;
              }
          },
          openProductDetail(productId) {
              const p = (window.__FB_PRODUCTS || {})[productId];
              if (!p) return;
              this.detailProduct = p;
              this.detailQty = p.available_quantity > 0 ? 1 : 0;
              this.detailModal = true;
          },
          openBuyProduct(productId, qty) {
              const p = (window.__FB_PRODUCTS || {})[productId];
              if (!p) return;
              const maxStock = Math.max(1, Math.floor(Number(p.available_quantity || 1)));
              const initialQty = qty !== undefined ? Number(qty) : 1;
              this.selectedProduct = p;
              this.buyQty = Math.min(maxStock, Math.max(1, initialQty));
              this.detailModal = false;
              this.buyModal = true;
          },
          addToCart(productId, qty) {
              const p = (window.__FB_PRODUCTS || {})[productId];
              if (!p || !window.FarmBridgeCartStorage) return;
              const res = window.FarmBridgeCartStorage.addItem(p, qty || 1);
              this.cartItems = res.items;
              if (res.status === 'out_of_stock') {
                  window.dispatchEvent(new CustomEvent('fb-toast', { detail: { type: 'error', message: 'Stok ' + p.title + ' sedang habis.' } }));
              } else if (res.status === 'max_reached') {
                  window.dispatchEvent(new CustomEvent('fb-toast', { detail: { type: 'warning', message: 'Jumlah maksimal stok tersedia untuk ' + p.title + ' sudah tercapai.' } }));
              } else if (res.status === 'updated') {
                  window.dispatchEvent(new CustomEvent('fb-toast', { detail: { type: 'success', message: 'Jumlah di keranjang diperbarui: ' + p.title + ' (' + res.qty + ' ' + p.unit + ').' } }));
              } else {
                  window.dispatchEvent(new CustomEvent('fb-toast', { detail: { type: 'success', message: 'Ditambahkan ke keranjang: ' + p.title + '.' } }));
              }
          },
          updateCartQty(productId, nextQty) {
              if (!window.FarmBridgeCartStorage) return;
              const live = (window.__FB_PRODUCTS || {})[productId];
              const maxStock = live ? live.available_quantity : undefined;
              this.cartItems = window.FarmBridgeCartStorage.updateQuantity(productId, nextQty, maxStock);
          },
          removeCartItem(productId) {
              if (!window.FarmBridgeCartStorage) return;
              this.cartItems = window.FarmBridgeCartStorage.removeItem(productId);
          },
          toggleCartItem(productId, checked) {
              if (!window.FarmBridgeCartStorage) return;
              this.cartItems = window.FarmBridgeCartStorage.toggleItem(productId, checked);
          },
          toggleCartSeller(sellerId, checked) {
              if (!window.FarmBridgeCartStorage) return;
              this.cartItems = window.FarmBridgeCartStorage.toggleSeller(sellerId, checked);
          },
          toggleAllCart(checked) {
              if (!window.FarmBridgeCartStorage) return;
              this.cartItems = window.FarmBridgeCartStorage.toggleAll(checked);
          },
          get cartTypeCount() {
              return this.cartItems.length;
          },
          get cartGroups() {
              const map = {};
              for (const item of this.cartItems) {
                  const key = String(item.seller_id || 0);
                  if (!map[key]) {
                      map[key] = {
                          seller_id: item.seller_id || 0,
                          seller_name: item.seller_name || 'Petani Mitra',
                          seller_city: item.seller_city || '',
                          items: []
                      };
                  }
                  map[key].items.push(item);
              }
              return Object.values(map);
          },
          get allCartChecked() {
              return this.cartItems.length > 0 && this.cartItems.every(i => i.checked);
          },
          get checkedCartItems() {
              return this.cartItems.filter(i => i.checked);
          },
          get checkedCartGroups() {
              const map = {};
              for (const item of this.checkedCartItems) {
                  const key = String(item.seller_id || 0);
                  if (!map[key]) {
                      map[key] = {
                          seller_id: item.seller_id || 0,
                          seller_name: item.seller_name || 'Petani Mitra',
                          seller_city: item.seller_city || '',
                          items: []
                      };
                  }
                  map[key].items.push(item);
              }
              return Object.values(map);
          },
          get checkedCartTotal() {
              return this.checkedCartItems.reduce((sum, item) => sum + (Number(item.price || 0) * Number(item.qty || 0)), 0);
          },
          openCheckoutSummary() {
              if (this.checkedCartItems.length === 0) return;
              this.cartModal = false;
              this.checkoutSummaryModal = true;
          },
          openCancelOrderConfirm(itemData) {
              this.cancelOrderTarget = itemData;
              this.cancelOrderModal = true;
          },
          closeAllModals() {
              this.detailModal = false;
              this.buyModal = false;
              this.cartModal = false;
              this.checkoutSummaryModal = false;
              this.newDemandModal = false;
              this.cancelOrderModal = false;
          },
          get pageTitle() {
              const titles = {
                  home: 'Beranda',
                  marketplace: 'Marketplace',
                  collective: 'Kolektif',
                  smart_matching: 'Smart Match',
                  prices: 'Harga PIHPS',
                  chat: 'Chat Petani',
                  my_activity: 'Riwayat & Escrow'
              };
              return titles[this.activeTab] || 'Beranda';
          }
      }"
      @keydown.escape.window="closeAllModals(); avatarMenuOpen = false">

    @include('partials.toast')

    <div class="min-h-screen flex flex-col">

        <!-- Gojek-Style Top Emerald Header (Tanpa Sidebar) -->
        <header class="sticky top-0 z-30 bg-brand text-white shadow-md">
            <div class="max-w-7xl mx-auto px-3 sm:px-6 py-2.5 sm:py-3 flex flex-wrap md:flex-nowrap items-center justify-between gap-2 sm:gap-4">
                <!-- Left: SegaRia Brand (Klik kembali ke Beranda) -->
                <div class="flex items-center gap-2 min-w-0 shrink-0">
                    <button type="button" @click="switchTab('home')"
                            class="flex items-center gap-2.5 text-left group cursor-pointer focus:outline-none min-h-[40px]">
                        <div class="inline-flex items-center gap-2 bg-white px-2.5 sm:px-3 py-1.5 rounded-2xl shadow-xs group-hover:scale-[1.02] transition-transform shrink-0">
                            @include('partials.brand-logo', ['boxClass' => 'w-7 h-7 rounded-xl border-0 shadow-none p-0.5', 'svgClass' => 'w-6 h-6'])
                            <span class="font-display font-extrabold text-[15px] sm:text-lg tracking-tight leading-none text-ink">
                                Sega<span class="text-[#034433]">Ria</span>
                            </span>
                        </div>
                        <div class="hidden sm:block min-w-0">
                            <div class="text-xs font-bold text-white truncate max-w-[170px]">{{ $buyerBusinessName }}</div>
                            <div class="text-[11px] font-medium text-emerald-100/90 truncate max-w-[170px]">{{ $buyerCity }}</div>
                        </div>
                    </button>
                </div>

                <!-- Center: Search Bar + Filter Icon -->
                <div class="order-last md:order-none w-full md:w-auto md:flex-1 md:max-w-lg flex items-center gap-2 min-w-0">
                    <form action="{{ route('farmbridge.index') }}" method="GET" class="flex-1 min-w-0 relative">
                        <input type="hidden" name="tab" value="marketplace">
                        @if(!empty($filters['commodity']))
                            <input type="hidden" name="commodity" value="{{ $filters['commodity'] }}">
                        @endif
                        @if(!empty($filters['sort']) && $filters['sort'] !== 'latest')
                            <input type="hidden" name="sort" value="{{ $filters['sort'] }}">
                        @endif
                        <svg class="w-4 h-4 text-ink-muted absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                        </svg>
                        <input type="text" name="q" value="{{ $filters['q'] ?? '' }}"
                               placeholder="Cari komoditas atau daerah..."
                               class="w-full min-h-[40px] pl-10 pr-4 py-2 rounded-full bg-white text-ink border-0 text-xs placeholder:text-ink-muted shadow-xs focus:ring-2 focus:ring-emerald-200 transition-all">
                    </form>
                    <button type="button" @click="openFilterBar()"
                            :class="showFilterBar && activeTab === 'marketplace' ? 'bg-white text-brand border-white' : 'bg-white/15 hover:bg-white/25 text-white border-white/25'"
                            class="w-10 h-10 rounded-full border flex items-center justify-center shrink-0 transition-colors cursor-pointer"
                            aria-label="Tampilkan filter" title="Filter Katalog">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-9.75 0h9.75" />
                        </svg>
                    </button>
                </div>

                <!-- Right: Keranjang, + Kolektif, Akun (Ikon Orang) -->
                <div class="flex items-center gap-1.5 sm:gap-2 shrink-0 ml-auto md:ml-0">
                    <button type="button" @click="cartModal = true"
                            class="relative inline-flex items-center justify-center gap-1.5 min-w-[40px] min-h-[40px] px-2.5 sm:px-3.5 py-2 rounded-full bg-white/15 hover:bg-white/25 text-white border border-white/20 text-xs font-bold transition-colors cursor-pointer"
                            aria-label="Keranjang">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272M6 20.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm12.75 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0z" />
                        </svg>
                        <span class="hidden sm:inline">Keranjang</span>
                        <span x-show="cartTypeCount > 0" x-cloak x-text="cartTypeCount"
                              class="px-1.5 py-0.5 rounded-full text-[10px] bg-yellow-300 text-ink font-extrabold tabular-nums"></span>
                    </button>

                    <button type="button" @click="newDemandModal = true"
                            class="inline-flex items-center justify-center gap-1 w-10 h-10 min-[400px]:w-auto min-[400px]:h-auto min-[400px]:min-h-[40px] min-[400px]:px-3.5 min-[400px]:py-2 rounded-full bg-white hover:bg-emerald-50 text-brand text-xs font-extrabold shadow-xs transition-colors cursor-pointer shrink-0"
                            aria-label="Buat Permintaan Kolektif">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        <span class="hide-under-400">Kolektif</span>
                    </button>

                    <!-- Profile Menu Dropdown (Person Icon) -->
                    <div class="relative" @click.outside="avatarMenuOpen = false">
                        <button type="button" @click="avatarMenuOpen = !avatarMenuOpen"
                                class="w-10 h-10 rounded-full bg-white/15 hover:bg-white/25 border border-white/25 text-white flex items-center justify-center cursor-pointer transition-colors"
                                aria-label="Menu akun" :aria-expanded="avatarMenuOpen">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                            </svg>
                        </button>

                        <div x-show="avatarMenuOpen" x-cloak x-transition
                             class="absolute right-0 top-full mt-2 w-56 bg-surface rounded-2xl border border-line shadow-xl py-2 z-40 text-ink">
                            <div class="px-4 py-2 border-b border-line/70">
                                <div class="font-display font-bold text-xs text-ink truncate">{{ $buyerBusinessName }}</div>
                                <div class="text-[11px] font-semibold text-ink-muted">Akun Pembeli · {{ $buyerCity }}</div>
                            </div>
                            @if(Route::has('profile.edit'))
                                <a href="{{ route('profile.edit') }}"
                                   class="px-4 py-2.5 text-xs font-semibold text-ink hover:bg-ground flex items-center gap-2.5 transition-colors">
                                    <svg class="w-4 h-4 text-ink-muted shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                                    </svg>
                                    <span>Profil Usaha</span>
                                </a>
                            @endif
                            @if(Route::has('logout'))
                                <form action="{{ route('logout') }}" method="POST">
                                    @csrf
                                    <button type="submit"
                                            class="w-full px-4 py-2.5 text-xs font-bold text-coral hover:bg-coral-soft flex items-center gap-2.5 text-left transition-colors cursor-pointer">
                                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" />
                                        </svg>
                                        <span>Keluar</span>
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <!-- Main Workspace Container -->
        <div class="flex-1 min-w-0 flex flex-col">
            <main class="flex-1 max-w-7xl w-full mx-auto px-3 sm:px-6 py-4 sm:py-6 space-y-5">

                @if($currentUser && !$currentUser->hasCompleteProfile())
                    <div class="px-4 py-3 rounded-2xl bg-surface border border-line flex flex-wrap items-center justify-between gap-3 text-xs shadow-2xs">
                        <span class="font-semibold text-ink-muted">Alamat pengiriman usaha Anda belum lengkap. Lengkapi agar proses checkout lebih cepat.</span>
                        <a href="{{ route('profile.edit') }}" class="px-3.5 py-1.5 rounded-full bg-brand hover:bg-brand-hover text-white font-bold transition-colors">Lengkapi Profil</a>
                    </div>
                @endif

                <!-- ========================================================= -->
                <!-- BERANDA PEMBELA (GOJEK STYLE - BANYAK IKON WARNA WARNI)     -->
                <!-- ========================================================= -->
                <section x-show="activeTab === 'home'"
                         x-transition:enter="transition ease-out duration-250"
                         x-transition:enter-start="opacity-0 translate-y-2"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         class="space-y-6">

                    <!-- Row 1: Bento Wallet Biru Laut + Grid Menu Warna-Warni -->
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-5 items-stretch">
                        <!-- Left: Wallet & Escrow Card (Biru Laut) -->
                        <div class="lg:col-span-4 bg-gradient-to-br from-wallet via-[#0369A1] to-[#0C4A6E] rounded-2xl sm:rounded-3xl p-4 sm:p-6 text-white shadow-md flex flex-col justify-between relative overflow-hidden">
                            <div class="absolute -right-8 -top-8 w-32 h-32 rounded-full bg-white/10 pointer-events-none"></div>
                            <div class="relative z-10">
                                <div class="flex items-center justify-between gap-2 mb-2.5 sm:mb-3">
                                    <span class="inline-flex items-center gap-1.5 text-[10px] sm:text-[11px] font-bold uppercase tracking-wider bg-white/15 px-2.5 sm:px-3 py-1 rounded-full">
                                        <span class="w-2 h-2 rounded-full bg-emerald-300"></span>
                                        Escrow SegaRia
                                    </span>
                                    <span class="text-[11px] font-semibold text-sky-100">Dana Terlindungi</span>
                                </div>
                                <div class="text-xs text-sky-100">Total Transaksi Escrow</div>
                                <div class="font-display font-extrabold text-xl sm:text-3xl tracking-tight tabular-nums mt-0.5">
                                    Rp {{ number_format($totalPayments, 0, ',', '.') }}
                                </div>

                                <div class="grid grid-cols-2 gap-2.5 mt-3 sm:mt-4 pt-3 border-t border-white/15 text-xs">
                                    <div>
                                        <div class="text-[11px] text-sky-100/85">Auto-Refund</div>
                                        <div class="font-bold tabular-nums mt-0.5">Rp {{ number_format($totalRefunds, 0, ',', '.') }}</div>
                                    </div>
                                    <div>
                                        <div class="text-[11px] text-sky-100/85">Total Pesanan</div>
                                        <div class="font-bold tabular-nums mt-0.5">{{ $activeOrderCount }} Transaksi</div>
                                    </div>
                                </div>
                            </div>

                            <div class="relative z-10 grid grid-cols-3 gap-2 mt-4 sm:mt-5">
                                <button type="button" @click="newDemandModal = true"
                                        class="min-h-[40px] py-2 px-2 rounded-xl sm:rounded-2xl bg-white hover:bg-sky-50 text-wallet font-bold text-[11px] text-center shadow-xs transition-colors cursor-pointer">
                                    + Kolektif
                                </button>
                                <button type="button" @click="switchTab('my_activity')"
                                        class="min-h-[40px] py-2 px-2 rounded-xl sm:rounded-2xl bg-white/15 hover:bg-white/25 text-white font-bold text-[11px] text-center transition-colors cursor-pointer">
                                    Riwayat
                                </button>
                                <button type="button" @click="switchTab('prices')"
                                        class="min-h-[40px] py-2 px-2 rounded-xl sm:rounded-2xl bg-white/15 hover:bg-white/25 text-white font-bold text-[11px] text-center transition-colors cursor-pointer">
                                    Cek Harga
                                </button>
                            </div>
                        </div>

                        <!-- Right: Panel Ikon Layanan Warna-Warni ala Gojek -->
                        <div class="lg:col-span-8 bg-surface rounded-2xl sm:rounded-3xl border border-line/80 p-3.5 sm:p-6 shadow-[0_2px_10px_rgba(15,23,42,0.03)] flex flex-col justify-between">
                            <div class="flex items-center justify-between gap-2 mb-3 sm:mb-4">
                                <div>
                                    <h2 class="font-display font-extrabold text-[15px] sm:text-lg text-ink">Layanan Utama SegaRia</h2>
                                    <p class="text-[11px] sm:text-xs text-ink-muted">Pilih fitur belanja, urun pasok kolektif, atau cek harga pasar</p>
                                </div>
                                <span class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-brand-soft text-brand text-[11px] font-bold">
                                    {{ $products->count() }} Produk Siap Panen
                                </span>
                            </div>

                            <div class="grid grid-cols-4 sm:grid-cols-5 gap-1.5 sm:gap-3">
                                <!-- 1. Belanja Panen -->
                                <button type="button" @click="switchTab('marketplace')"
                                        class="group p-2 sm:p-3 rounded-xl sm:rounded-2xl hover:bg-ground/90 border border-transparent hover:border-line/70 flex flex-col items-center text-center gap-1.5 sm:gap-2 transition-all duration-200 cursor-pointer active:scale-95">
                                    <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-2xl bg-emerald-100 text-emerald-700 group-hover:bg-emerald-600 group-hover:text-white flex items-center justify-center shadow-xs transition-colors">
                                        <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 21v-7.5a.75.75 0 01.75-.75h3a.75.75 0 01.75.75V21m-4.5 0H2.36m11.14 0H18m0 0h3.64m-1.39 0V9.349m-16.5 11.65V9.35m0 0a3.001 3.001 0 003.75-.615A2.993 2.993 0 009.75 9.75c.896 0 1.7-.393 2.25-1.016a2.993 2.993 0 002.25 1.016c.896 0 1.7-.393 2.25-1.016a3.001 3.001 0 003.75.614" />
                                        </svg>
                                    </div>
                                    <span class="text-[11px] sm:text-xs font-bold text-ink leading-tight">Belanja Panen</span>
                                </button>

                                <!-- 2. Urun Pasok / Kolektif -->
                                <button type="button" @click="switchTab('collective')"
                                        class="relative group p-2 sm:p-3 rounded-xl sm:rounded-2xl hover:bg-ground/90 border border-transparent hover:border-line/70 flex flex-col items-center text-center gap-1.5 sm:gap-2 transition-all duration-200 cursor-pointer active:scale-95">
                                    @if($openDemandsCount > 0)
                                        <span class="absolute top-1 right-1 sm:top-2 sm:right-2 px-1.5 py-0.5 rounded-full bg-sky-600 text-white text-[9px] sm:text-[10px] font-extrabold tabular-nums shadow-xs">{{ $openDemandsCount }}</span>
                                    @endif
                                    <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-2xl bg-sky-100 text-sky-700 group-hover:bg-sky-600 group-hover:text-white flex items-center justify-center shadow-xs transition-colors">
                                        <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0zm6 3a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0zm-13.5 0a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z" />
                                        </svg>
                                    </div>
                                    <span class="text-[11px] sm:text-xs font-bold text-ink leading-tight">Urun Pasok</span>
                                </button>

                                <!-- 3. Smart Match -->
                                <button type="button" @click="switchTab('smart_matching')"
                                        class="relative group p-2 sm:p-3 rounded-xl sm:rounded-2xl hover:bg-ground/90 border border-transparent hover:border-line/70 flex flex-col items-center text-center gap-1.5 sm:gap-2 transition-all duration-200 cursor-pointer active:scale-95">
                                    @if($smartMatchesCount > 0)
                                        <span class="absolute top-1 right-1 sm:top-2 sm:right-2 px-1.5 py-0.5 rounded-full bg-purple-600 text-white text-[9px] sm:text-[10px] font-extrabold tabular-nums shadow-xs">{{ $smartMatchesCount }}</span>
                                    @endif
                                    <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-2xl bg-purple-100 text-purple-700 group-hover:bg-purple-600 group-hover:text-white flex items-center justify-center shadow-xs transition-colors">
                                        <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3.75l1.35 4.1a4.5 4.5 0 002.8 2.8L20.25 12l-4.1 1.35a4.5 4.5 0 00-2.8 2.8L12 20.25l-1.35-4.1a4.5 4.5 0 00-2.8-2.8L3.75 12l4.1-1.35a4.5 4.5 0 002.8-2.8L12 3.75z" />
                                        </svg>
                                    </div>
                                    <span class="text-[11px] sm:text-xs font-bold text-ink leading-tight">Smart Match</span>
                                </button>

                                <!-- 4. Harga PIHPS -->
                                <button type="button" @click="switchTab('prices')"
                                        class="group p-2 sm:p-3 rounded-xl sm:rounded-2xl hover:bg-ground/90 border border-transparent hover:border-line/70 flex flex-col items-center text-center gap-1.5 sm:gap-2 transition-all duration-200 cursor-pointer active:scale-95">
                                    <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-2xl bg-[#FEF3C7] text-[#B45309] group-hover:bg-[#D97706] group-hover:text-white flex items-center justify-center shadow-xs transition-colors">
                                        <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
                                        </svg>
                                    </div>
                                    <span class="text-[11px] sm:text-xs font-bold text-ink leading-tight">Harga PIHPS</span>
                                </button>

                                <!-- 5. Chat Petani -->
                                <button type="button" @click="switchTab('chat')"
                                        class="relative group p-2 sm:p-3 rounded-xl sm:rounded-2xl hover:bg-ground/90 border border-transparent hover:border-line/70 flex flex-col items-center text-center gap-1.5 sm:gap-2 transition-all duration-200 cursor-pointer active:scale-95">
                                    @if(($unreadChatCount ?? 0) > 0)
                                        <span class="absolute top-1 right-1 sm:top-2 sm:right-2 px-1.5 py-0.5 rounded-full bg-teal-600 text-white text-[9px] sm:text-[10px] font-extrabold tabular-nums shadow-xs">{{ $unreadChatCount }}</span>
                                    @endif
                                    <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-2xl bg-teal-100 text-teal-700 group-hover:bg-teal-600 group-hover:text-white flex items-center justify-center shadow-xs transition-colors">
                                        <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 9.75a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 01-2.555-.337A5.972 5.972 0 015.41 20.97a5.969 5.969 0 01-.474-.065 4.48 4.48 0 00.978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25z" />
                                        </svg>
                                    </div>
                                    <span class="text-[11px] sm:text-xs font-bold text-ink leading-tight">Chat Petani</span>
                                </button>

                                <!-- 6. Keranjang Belanja -->
                                <button type="button" @click="cartModal = true"
                                        class="relative group p-2 sm:p-3 rounded-xl sm:rounded-2xl hover:bg-ground/90 border border-transparent hover:border-line/70 flex flex-col items-center text-center gap-1.5 sm:gap-2 transition-all duration-200 cursor-pointer active:scale-95">
                                    <span x-show="cartTypeCount > 0" x-cloak x-text="cartTypeCount"
                                          class="absolute top-1 right-1 sm:top-2 sm:right-2 px-1.5 py-0.5 rounded-full bg-rose-600 text-white text-[9px] sm:text-[10px] font-extrabold tabular-nums shadow-xs"></span>
                                    <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-2xl bg-rose-100 text-rose-600 group-hover:bg-rose-600 group-hover:text-white flex items-center justify-center shadow-xs transition-colors">
                                        <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272M6 20.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm12.75 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0z" />
                                        </svg>
                                    </div>
                                    <span class="text-[11px] sm:text-xs font-bold text-ink leading-tight">Keranjang</span>
                                </button>

                                <!-- 7. Lacak Kiriman -->
                                <button type="button" @click="switchTab('my_activity')"
                                        class="group p-2 sm:p-3 rounded-xl sm:rounded-2xl hover:bg-ground/90 border border-transparent hover:border-line/70 flex flex-col items-center text-center gap-1.5 sm:gap-2 transition-all duration-200 cursor-pointer active:scale-95">
                                    <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-2xl bg-indigo-100 text-indigo-700 group-hover:bg-indigo-600 group-hover:text-white flex items-center justify-center shadow-xs transition-colors">
                                        <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 00-10.026 0 1.106 1.106 0 00-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12" />
                                        </svg>
                                    </div>
                                    <span class="text-[11px] sm:text-xs font-bold text-ink leading-tight">Lacak Kiriman</span>
                                </button>

                                <!-- 8. Buat Kolektif -->
                                <button type="button" @click="newDemandModal = true"
                                        class="group p-2 sm:p-3 rounded-xl sm:rounded-2xl hover:bg-ground/90 border border-transparent hover:border-line/70 flex flex-col items-center text-center gap-1.5 sm:gap-2 transition-all duration-200 cursor-pointer active:scale-95">
                                    <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-2xl bg-lime-100 text-lime-700 group-hover:bg-lime-600 group-hover:text-white flex items-center justify-center shadow-xs transition-colors">
                                        <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v6m3-3H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                    </div>
                                    <span class="text-[11px] sm:text-xs font-bold text-ink leading-tight">Buat Kolektif</span>
                                </button>

                                <!-- 9. Riwayat & Escrow -->
                                <button type="button" @click="switchTab('my_activity')"
                                        class="group p-2 sm:p-3 rounded-xl sm:rounded-2xl hover:bg-ground/90 border border-transparent hover:border-line/70 flex flex-col items-center text-center gap-1.5 sm:gap-2 transition-all duration-200 cursor-pointer active:scale-95">
                                    <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-2xl bg-orange-100 text-orange-700 group-hover:bg-orange-500 group-hover:text-white flex items-center justify-center shadow-xs transition-colors">
                                        <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                                        </svg>
                                    </div>
                                    <span class="text-[11px] sm:text-xs font-bold text-ink leading-tight">Riwayat &amp; Akad</span>
                                </button>

                                <!-- 10. Profil Usaha -->
                                <a href="{{ route('profile.edit') }}"
                                   class="group p-2 sm:p-3 rounded-xl sm:rounded-2xl hover:bg-ground/90 border border-transparent hover:border-line/70 flex flex-col items-center text-center gap-1.5 sm:gap-2 transition-all duration-200 cursor-pointer active:scale-95">
                                    <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-2xl bg-cyan-100 text-cyan-700 group-hover:bg-cyan-600 group-hover:text-white flex items-center justify-center shadow-xs transition-colors">
                                        <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                                        </svg>
                                    </div>
                                    <span class="text-[11px] sm:text-xs font-bold text-ink leading-tight">Profil Usaha</span>
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Row 2: Notifikasi Pengiriman / Progres Kolektif (Jika Ada) -->
                    @if($shippedDirectItem || $highlightDemand)
                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                            @if($shippedDirectItem && $shippedDirectOrder)
                                <div class="bg-surface rounded-3xl border border-line/80 p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-2xs">
                                    <div class="flex items-start gap-3 min-w-0">
                                        <div class="w-10 h-10 rounded-2xl bg-indigo-100 text-indigo-700 flex items-center justify-center shrink-0">
                                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25" />
                                            </svg>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="text-[11px] font-bold text-indigo-700 uppercase tracking-wide">Pesanan Dalam Pengiriman</div>
                                            <div class="font-display font-bold text-sm text-ink truncate">{{ $shippedDirectItem->product?->title ?? 'Produk Panen' }} ({{ number_format($shippedDirectItem->quantity, 0, ',', '.') }} {{ $shippedDirectItem->product?->commodity?->unit ?? 'kg' }})</div>
                                            <div class="text-xs text-ink-muted">Konfirmasi jika barang sudah tiba agar dana cair ke petani.</div>
                                        </div>
                                    </div>
                                    <button type="button" @click="switchTab('my_activity')"
                                            class="px-4 py-2 rounded-full bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shrink-0 transition-colors cursor-pointer">
                                        Lacak &amp; Konfirmasi
                                    </button>
                                </div>
                            @endif

                            @if($highlightDemand)
                                <div class="bg-surface rounded-3xl border border-line/80 p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-2xs">
                                    <div class="min-w-0 flex-1 space-y-2">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-[11px] font-bold text-sky-700 uppercase tracking-wide">Permintaan Kolektif Aktif</span>
                                            <span class="text-[11px] font-bold text-ink tabular-nums">{{ $highlightPercent }}%</span>
                                        </div>
                                        <div class="font-display font-bold text-sm text-ink truncate">
                                            {{ $highlightDemand->commodity?->name ?? 'Komoditas' }} · {{ number_format($highlightDemand->fulfilled_quantity, 0, ',', '.') }} / {{ number_format($highlightDemand->required_quantity, 0, ',', '.') }} {{ $highlightDemand->commodity?->unit ?? 'kg' }}
                                        </div>
                                        <div class="w-full h-2 rounded-full bg-ground overflow-hidden">
                                            <div class="h-full rounded-full bg-gradient-to-r from-brand to-brand-bright" style="width: {{ $highlightPercent }}%"></div>
                                        </div>
                                    </div>
                                    <button type="button" @click="switchTab('collective')"
                                            class="px-4 py-2 rounded-full bg-brand-soft hover:bg-brand text-brand hover:text-white text-xs font-bold shrink-0 transition-colors cursor-pointer">
                                        Lihat Kolektif
                                    </button>
                                </div>
                            @endif
                        </div>
                    @endif

                    <!-- Row 3: Banner Promosi Panen Segar -->
                    <div class="rounded-2xl sm:rounded-3xl bg-gradient-to-r from-brand via-[#0A6B52] to-emerald-700 p-4 sm:p-7 text-white shadow-sm relative overflow-hidden">
                        <div class="absolute right-0 bottom-0 w-52 h-52 rounded-full bg-white/10 translate-x-12 translate-y-12 pointer-events-none"></div>
                        <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-3.5 sm:gap-4">
                            <div class="space-y-1 sm:space-y-1.5 max-w-2xl">
                                <span class="inline-block px-2.5 sm:px-3 py-0.5 sm:py-1 rounded-full bg-white/15 text-[10px] sm:text-[11px] font-bold tracking-wide uppercase">
                                    Panen Langsung dari Kebun Mitra
                                </span>
                                <h2 class="font-display font-extrabold text-lg sm:text-2xl leading-snug">
                                    Pasokan Segar Harian &amp; Partai Besar Lebih Mudah di SegaRia
                                </h2>
                                <p class="text-xs sm:text-sm text-emerald-50/90">
                                    Belanja langsung dari petani terpercaya, pantau harga PIHPS harian, atau kumpulkan pasokan dari beberapa kebun sekaligus lewat Kolektif Order.
                                </p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                <button type="button" @click="switchTab('marketplace')"
                                        class="min-h-[40px] px-4 sm:px-5 py-2 rounded-full bg-white hover:bg-emerald-50 text-brand font-extrabold text-xs sm:text-sm shadow-xs transition-colors cursor-pointer">
                                    Mulai Belanja &rarr;
                                </button>
                                <button type="button" @click="switchTab('collective')"
                                        class="min-h-[40px] px-4 py-2 rounded-full border border-white/35 hover:bg-white/15 text-white font-bold text-xs sm:text-sm transition-colors cursor-pointer">
                                    Buka Kolektif
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Row 4: Etalase Panen Pilihan di Beranda -->
                    <div class="bg-surface rounded-2xl sm:rounded-3xl border border-line/80 p-3.5 sm:p-6 shadow-[0_2px_10px_rgba(15,23,42,0.03)] space-y-3.5 sm:space-y-4">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <h3 class="font-display font-extrabold text-[15px] sm:text-lg text-ink">Panen Segar Pilihan</h3>
                                <p class="text-[11px] sm:text-xs text-ink-muted">Langsung dari petani mitra dengan harga wajar</p>
                            </div>
                            <button type="button" @click="switchTab('marketplace')"
                                    class="min-h-[36px] px-3 sm:px-3.5 py-1.5 rounded-full bg-brand-soft hover:bg-brand text-brand hover:text-white text-[11px] sm:text-xs font-bold transition-colors cursor-pointer shrink-0">
                                Semua Katalog &rarr;
                            </button>
                        </div>

                        <div class="grid grid-cols-1 min-[480px]:grid-cols-2 lg:grid-cols-3 gap-3.5 sm:gap-5">
                            @forelse($products->take(6) as $prod)
                                @php $imgUrl = $resolveProductImg($prod); @endphp
                                <div class="group bg-ground/40 hover:bg-surface rounded-2xl border border-line/80 overflow-hidden flex flex-col hover:shadow-md transition-all duration-200">
                                    <button type="button" @click="openProductDetail({{ $prod->id }})"
                                            class="relative w-full aspect-[4/3] bg-ground overflow-hidden text-left cursor-pointer block focus:outline-none">
                                        @if($imgUrl !== '')
                                            <img src="{{ $imgUrl }}" alt="{{ $prod->title }}"
                                                 class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                                        @else
                                            <div class="w-full h-full flex flex-col items-center justify-center gap-1.5 bg-gradient-to-br from-brand-soft/60 to-ground text-brand/60">
                                                <svg class="w-10 h-10" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" />
                                                </svg>
                                                <span class="text-[11px] font-semibold text-ink-muted">{{ $prod->commodity->name }}</span>
                                            </div>
                                        @endif
                                        <span class="absolute top-2.5 left-2.5 px-2.5 py-0.5 rounded-full bg-white/95 text-brand text-[10px] font-bold shadow-xs">
                                            {{ $prod->commodity->name }}
                                        </span>
                                    </button>
                                    <div class="p-4 flex-1 flex flex-col justify-between gap-3">
                                        <div>
                                            <button type="button" @click="openProductDetail({{ $prod->id }})"
                                                    class="text-left w-full font-display font-bold text-sm text-ink hover:text-brand line-clamp-1 cursor-pointer transition-colors">
                                                {{ $prod->title }}
                                            </button>
                                            <div class="text-xs text-ink-muted mt-0.5 truncate">
                                                {{ $prod->farmer?->farmerProfile?->farm_name ?: $prod->farmer->name }}
                                                @if($prod->farmer?->farmerProfile?->city) · {{ $prod->farmer->farmerProfile->city }} @endif
                                            </div>
                                            <div class="flex items-center justify-between gap-2 mt-2.5">
                                                <span class="font-display font-extrabold text-base text-brand tabular-nums">
                                                    Rp {{ number_format($prod->price_per_unit, 0, ',', '.') }}<span class="text-xs font-medium text-ink-muted">/{{ $prod->commodity->unit }}</span>
                                                </span>
                                                <span class="text-xs font-semibold text-ink-muted tabular-nums">{{ number_format($prod->available_quantity, 0, ',', '.') }} {{ $prod->commodity->unit }}</span>
                                            </div>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <button type="button" @click.stop="addToCart({{ $prod->id }}, 1)"
                                                    class="px-3 py-2 rounded-full bg-brand-soft hover:bg-brand text-brand hover:text-white text-xs font-bold transition-colors cursor-pointer shrink-0">+ Keranjang</button>
                                            <button type="button" @click.stop="openBuyProduct({{ $prod->id }})"
                                                    class="flex-1 py-2 px-3 rounded-full bg-brand hover:bg-brand-hover text-white text-xs font-bold transition-colors cursor-pointer text-center">Beli Langsung</button>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="col-span-full py-8 text-center text-xs text-ink-muted">Belum ada produk panen tersedia saat ini.</div>
                            @endforelse
                        </div>
                    </div>

                    <!-- Row 5: Cuplikan Harga Acuan Pasar Hari Ini + Panduan Singkat -->
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-5">
                        <div class="lg:col-span-7 bg-surface rounded-3xl border border-line/80 p-4 sm:p-6 shadow-[0_2px_10px_rgba(15,23,42,0.03)] space-y-3.5">
                            <div class="flex items-center justify-between gap-2">
                                <div>
                                    <h3 class="font-display font-extrabold text-base text-ink">Harga Acuan Pasar Hari Ini</h3>
                                    <p class="text-xs text-ink-muted">Referensi harga komoditas PIHPS</p>
                                </div>
                                <button type="button" @click="switchTab('prices')" class="text-xs font-bold text-brand hover:underline cursor-pointer">
                                    Lihat Semua &rarr;
                                </button>
                            </div>
                            @if($sidebarPrices->count() > 0)
                                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5 sm:gap-3">
                                    @foreach($sidebarPrices as $sp)
                                        <button type="button" @click="switchTab('prices')"
                                                class="text-left p-3 sm:p-3.5 rounded-2xl bg-ground/70 hover:bg-brand-soft/60 border border-line/80 transition-colors cursor-pointer">
                                            <div class="text-[11px] sm:text-xs font-bold text-ink truncate">{{ $sp->name }}</div>
                                            <div class="font-display font-extrabold text-sm sm:text-base text-brand tabular-nums mt-1">
                                                Rp {{ number_format($sp->price, 0, ',', '.') }}<span class="text-[10px] sm:text-[11px] font-medium text-ink-muted">/{{ $sp->unit }}</span>
                                            </div>
                                        </button>
                                    @endforeach
                                </div>
                            @else
                                <p class="text-xs text-ink-muted py-4">Belum ada data harga pasar hari ini.</p>
                            @endif
                        </div>

                        <div class="lg:col-span-5 bg-surface rounded-3xl border border-line/80 p-4 sm:p-6 shadow-[0_2px_10px_rgba(15,23,42,0.03)] flex flex-col justify-between gap-3">
                            <div>
                                <h3 class="font-display font-extrabold text-base text-ink">Jaminan Transaksi SegaRia</h3>
                                <p class="text-xs text-ink-muted mt-0.5">Belanja aman dengan perlindungan sistem escrow</p>
                            </div>
                            <ul class="space-y-2 text-xs text-ink-muted">
                                <li class="flex items-center gap-2"><span class="w-5 h-5 rounded-full bg-emerald-100 text-emerald-700 font-bold flex items-center justify-center shrink-0">1</span><span>Dana ditahan aman hingga barang Anda terima</span></li>
                                <li class="flex items-center gap-2"><span class="w-5 h-5 rounded-full bg-sky-100 text-sky-700 font-bold flex items-center justify-center shrink-0">2</span><span>Auto-refund bila kuota kolektif tidak penuh</span></li>
                                <li class="flex items-center gap-2"><span class="w-5 h-5 rounded-full bg-[#FEF3C7] text-[#B45309] font-bold flex items-center justify-center shrink-0">3</span><span>Negosiasi &amp; pantau kiriman langsung lewat Chat</span></li>
                            </ul>
                        </div>
                    </div>
                </section>

                <!-- ========================================================= -->
                <!-- SUB-PAGE BAR (TAMPIL SAAT MENINGGALKAN BERANDA)          -->
                <!-- ========================================================= -->
                <div x-show="activeTab !== 'home'" x-cloak
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0 -translate-y-1"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     class="bg-surface rounded-2xl border border-line/80 px-3 sm:px-4 py-2.5 shadow-2xs flex flex-wrap items-center justify-between gap-2.5">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <button type="button" @click="switchTab('home')"
                                class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-brand-soft hover:bg-brand text-brand hover:text-white text-xs font-bold transition-colors cursor-pointer shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                            </svg>
                            <span>Beranda</span>
                        </button>
                        <span class="text-line">/</span>
                        <h1 class="font-display font-extrabold text-sm sm:text-base text-ink truncate" x-text="pageTitle"></h1>
                    </div>

                    <!-- Quick Menu Switcher Pills -->
                    <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar max-w-full">
                        <button type="button" @click="switchTab('marketplace')" :class="activeTab === 'marketplace' ? 'bg-brand text-white border-brand' : 'bg-ground text-ink-muted hover:text-ink border-line/70'" class="px-3 py-1.5 rounded-full text-[11px] font-bold border whitespace-nowrap transition-colors cursor-pointer shrink-0">Marketplace</button>
                        <button type="button" @click="switchTab('collective')" :class="activeTab === 'collective' ? 'bg-brand text-white border-brand' : 'bg-ground text-ink-muted hover:text-ink border-line/70'" class="px-3 py-1.5 rounded-full text-[11px] font-bold border whitespace-nowrap transition-colors cursor-pointer shrink-0">Kolektif</button>
                        <button type="button" @click="switchTab('smart_matching')" :class="activeTab === 'smart_matching' ? 'bg-brand text-white border-brand' : 'bg-ground text-ink-muted hover:text-ink border-line/70'" class="px-3 py-1.5 rounded-full text-[11px] font-bold border whitespace-nowrap transition-colors cursor-pointer shrink-0">Smart Match</button>
                        <button type="button" @click="switchTab('prices')" :class="activeTab === 'prices' ? 'bg-brand text-white border-brand' : 'bg-ground text-ink-muted hover:text-ink border-line/70'" class="px-3 py-1.5 rounded-full text-[11px] font-bold border whitespace-nowrap transition-colors cursor-pointer shrink-0">Harga</button>
                        <button type="button" @click="switchTab('chat')" :class="activeTab === 'chat' ? 'bg-brand text-white border-brand' : 'bg-ground text-ink-muted hover:text-ink border-line/70'" class="px-3 py-1.5 rounded-full text-[11px] font-bold border whitespace-nowrap transition-colors cursor-pointer shrink-0">Chat</button>
                        <button type="button" @click="switchTab('my_activity')" :class="activeTab === 'my_activity' ? 'bg-brand text-white border-brand' : 'bg-ground text-ink-muted hover:text-ink border-line/70'" class="px-3 py-1.5 rounded-full text-[11px] font-bold border whitespace-nowrap transition-colors cursor-pointer shrink-0">Riwayat</button>
                    </div>
                </div>

                <!-- ========================================== -->
                <!-- TAB 1: MARKETPLACE (LANGSUNG KATALOG)      -->
                <!-- ========================================== -->
                <section id="buyer-catalog" x-show="activeTab === 'marketplace'"
                         x-transition:enter="transition ease-out duration-250"
                         x-transition:enter-start="opacity-0 translate-y-2"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         class="bg-surface rounded-3xl border border-line/80 p-4 sm:p-6 shadow-[0_2px_10px_rgba(15,23,42,0.03)] space-y-4">
                    <div class="space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="font-display font-extrabold text-lg sm:text-xl text-ink">Katalog</h2>
                            @if($hasActiveMarketFilters)
                                <a href="{{ route('farmbridge.index', ['tab' => 'marketplace']) }}"
                                   class="px-3 py-1 rounded-full bg-brand-soft text-brand text-xs font-bold whitespace-nowrap">Reset</a>
                            @endif
                        </div>

                        <!-- Commodity Category Chips (hidden scrollbar, horizontally scrollable) -->
                        <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-0.5">
                            <a href="{{ route('farmbridge.index', array_filter(['tab' => 'marketplace', 'q' => $filters['q'] ?? null, 'sort' => ($filters['sort'] ?? 'latest') !== 'latest' ? $filters['sort'] : null])) }}"
                               class="px-3.5 py-1.5 rounded-full text-xs font-bold whitespace-nowrap border transition-colors shrink-0 {{ empty($filters['commodity']) ? 'bg-brand text-white border-brand shadow-xs' : 'bg-ground text-ink border-line/80 hover:bg-brand-soft hover:text-brand' }}">
                                Semua
                            </a>
                            @foreach($commodities as $c)
                                @php $isSelectedComm = (string)($filters['commodity'] ?? '') === (string)$c->id; @endphp
                                <a href="{{ route('farmbridge.index', array_filter(['tab' => 'marketplace', 'commodity' => $c->id, 'q' => $filters['q'] ?? null, 'sort' => ($filters['sort'] ?? 'latest') !== 'latest' ? $filters['sort'] : null])) }}"
                                   class="px-3.5 py-1.5 rounded-full text-xs font-bold whitespace-nowrap border transition-colors shrink-0 {{ $isSelectedComm ? 'bg-brand text-white border-brand shadow-xs' : 'bg-ground text-ink border-line/80 hover:bg-brand-soft hover:text-brand' }}">
                                    {{ $c->name }}
                                </a>
                            @endforeach
                        </div>
                    </div>

                    <!-- Advanced Filter Bar -->
                    <form x-show="showFilterBar" x-cloak x-transition action="{{ route('farmbridge.index') }}" method="GET"
                          class="p-3 rounded-2xl bg-ground grid grid-cols-1 sm:grid-cols-3 gap-2 items-center">
                        <input type="hidden" name="tab" value="marketplace">
                        <input type="hidden" name="q" value="{{ $filters['q'] ?? '' }}">
                        <select name="commodity" class="px-3 py-2 rounded-xl border border-line bg-surface text-xs text-ink">
                            <option value="">Semua Komoditas</option>
                            @foreach($commodities as $c)
                                <option value="{{ $c->id }}" {{ (string)($filters['commodity'] ?? '') === (string)$c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                            @endforeach
                        </select>
                        <select name="sort" class="px-3 py-2 rounded-xl border border-line bg-surface text-xs text-ink">
                            <option value="latest" {{ ($filters['sort'] ?? 'latest') === 'latest' ? 'selected' : '' }}>Terbaru</option>
                            <option value="price_asc" {{ ($filters['sort'] ?? '') === 'price_asc' ? 'selected' : '' }}>Harga Termurah</option>
                            <option value="price_desc" {{ ($filters['sort'] ?? '') === 'price_desc' ? 'selected' : '' }}>Harga Termahal</option>
                        </select>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-brand hover:bg-brand-hover text-white font-bold text-xs cursor-pointer transition-colors">Terapkan</button>
                    </form>

                    <!-- Product Catalog Grid (4:3 Image Ratio, 3-state responsive) -->
                    <div class="grid grid-cols-1 min-[480px]:grid-cols-2 lg:grid-cols-3 gap-3.5 sm:gap-4">
                        @forelse($products as $prod)
                            @php $prodImg = $resolveProductImg($prod); @endphp
                            <article class="group min-w-0 rounded-2xl border border-line/80 bg-surface overflow-hidden flex flex-col hover:border-brand/40 hover:shadow-sm transition-all">
                                <button type="button"
                                        @click="openProductDetail({{ $prod->id }})"
                                        class="relative w-full aspect-[4/3] bg-ground overflow-hidden block text-left cursor-pointer focus:outline-none">
                                    @if($prodImg)
                                        <img src="{{ $prodImg }}" alt="{{ $prod->title }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                                    @else
                                        <div class="w-full h-full bg-gradient-to-br from-brand-soft via-emerald-50 to-wallet-soft flex flex-col items-center justify-center text-brand">
                                            <svg class="w-10 h-10" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" />
                                            </svg>
                                            <span class="text-xs font-bold mt-1.5">{{ $prod->commodity->name }}</span>
                                        </div>
                                    @endif
                                </button>

                                <div class="p-4 flex-1 flex flex-col justify-between gap-2.5 min-w-0">
                                    <div class="min-w-0">
                                        <div class="flex items-center justify-between text-[11px] text-ink-muted gap-2">
                                            <span class="truncate">{{ $prod->commodity->name }}@if($prod->farmer?->farmerProfile?->city) · {{ $prod->farmer->farmerProfile->city }}@endif</span>
                                            <span class="tabular-nums shrink-0">{{ number_format($prod->available_quantity, 0, ',', '.') }} {{ $prod->commodity->unit }}</span>
                                        </div>
                                        <h3 @click="openProductDetail({{ $prod->id }})"
                                            class="font-display font-bold text-sm text-ink mt-1 line-clamp-1 hover:text-brand transition-colors cursor-pointer">
                                            {{ $prod->title }}
                                        </h3>
                                    </div>

                                    <div class="pt-2.5 border-t border-line/70 space-y-2.5">
                                        <div class="font-display font-extrabold text-base text-ink tabular-nums">
                                            Rp {{ number_format($prod->price_per_unit, 0, ',', '.') }}<span class="text-xs font-normal text-ink-muted">/{{ $prod->commodity->unit }}</span>
                                        </div>
                                        @if($prod->available_quantity <= 0)
                                            <button type="button" disabled @click.stop class="w-full py-2 rounded-full text-xs font-bold bg-ground text-ink-muted cursor-not-allowed">Habis</button>
                                        @else
                                            <div class="grid grid-cols-2 gap-2">
                                                <button type="button"
                                                        @click.stop="addToCart({{ $prod->id }}, 1)"
                                                        class="w-full py-2 px-2 rounded-full text-xs font-bold bg-ground hover:bg-brand-soft text-ink hover:text-brand transition-colors cursor-pointer active:scale-[0.98]">
                                                    + Keranjang
                                                </button>
                                                <button type="button"
                                                        @click.stop="openBuyProduct({{ $prod->id }})"
                                                        class="w-full py-2 px-2 rounded-full text-xs font-bold bg-brand hover:bg-brand-hover text-white transition-colors cursor-pointer active:scale-[0.98]">
                                                    Beli Langsung
                                                </button>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </article>
                        @empty
                            <div class="sm:col-span-2 lg:col-span-3 py-12 text-center space-y-2">
                                <p class="text-xs font-semibold text-ink-muted">Tidak ada produk yang cocok.</p>
                                @if($hasActiveMarketFilters)
                                    <a href="{{ route('farmbridge.index', ['tab' => 'marketplace']) }}" class="inline-block px-4 py-1.5 rounded-full bg-brand text-white text-xs font-bold">Reset Filter</a>
                                @endif
                            </div>
                        @endforelse
                    </div>
                </section>

                <!-- ========================================== -->
                <!-- TAB 2: KOLEKTIF (+ KARTU PROGRES KOLEKTIF) -->
                <!-- ========================================== -->
                <section x-show="activeTab === 'collective'" x-cloak
                         x-transition:enter="transition ease-out duration-250"
                         x-transition:enter-start="opacity-0 translate-y-2"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         class="space-y-5">

                    <!-- Kartu Progres Kolektif (Hanya di Halaman Kolektif, dari Data Nyata) -->
                    @if($highlightDemand)
                        <div class="bg-surface rounded-3xl border border-line/80 p-5 shadow-[0_2px_10px_rgba(15,23,42,0.03)] space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-brand-soft text-brand shrink-0">Progres Kolektif</span>
                                    <h3 class="font-display font-bold text-sm sm:text-base text-ink truncate">
                                        {{ $highlightDemand->commodity->name ?? 'Komoditas' }}
                                    </h3>
                                </div>
                                <button type="button" @click="selectedDemandView = {{ $highlightDemand->id }}"
                                        class="text-xs font-bold text-brand hover:underline cursor-pointer shrink-0">
                                    Lihat Detail &rarr;
                                </button>
                            </div>

                            <div class="w-full h-2.5 bg-ground rounded-full overflow-hidden">
                                <div class="h-full bg-brand rounded-full transition-all" style="width: {{ $highlightPercent }}%"></div>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-ink-muted tabular-nums">
                                <span>
                                    Terkumpul <strong class="text-ink">{{ number_format($highlightDemand->fulfilled_quantity, 0, ',', '.') }}</strong>
                                    dari target <strong class="text-ink">{{ number_format($highlightDemand->required_quantity, 0, ',', '.') }} {{ $highlightDemand->commodity->unit ?? 'kg' }}</strong>
                                    (<strong class="text-brand">{{ $highlightPercent }}%</strong>)
                                </span>
                                @if($highlightDaysLeft !== null)
                                    <span class="font-semibold {{ $highlightDaysLeft < 0 ? 'text-coral' : ($highlightDaysLeft <= 2 ? 'text-amber' : 'text-ink-muted') }}">
                                        {{ $highlightDaysLeft < 0 ? 'Batas waktu berakhir' : ($highlightDaysLeft === 0 ? 'Sisa waktu: Hari ini' : 'Sisa waktu: ' . $highlightDaysLeft . ' hari lagi') }}
                                    </span>
                                @endif
                            </div>
                        </div>
                    @endif

                    <div class="bg-surface rounded-3xl border border-line/80 p-4 sm:p-6 shadow-[0_2px_10px_rgba(15,23,42,0.03)] space-y-5">
                        <div class="flex items-center justify-between gap-3">
                            <h2 class="font-display font-extrabold text-lg sm:text-xl text-ink">Permintaan Kolektif</h2>
                            <button type="button" @click="newDemandModal = true"
                                    class="px-4 py-1.5 rounded-full bg-brand hover:bg-brand-hover text-white font-bold text-xs cursor-pointer">
                                + Buat
                            </button>
                        </div>

                        <!-- MASTER LIST -->
                        <div x-show="selectedDemandView === null" class="space-y-4">
                            <form action="{{ route('farmbridge.index') }}" method="GET" class="p-3 rounded-2xl bg-ground grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2 items-center">
                                <input type="hidden" name="tab" value="collective">
                                <input type="text" name="cq" value="{{ $filters['cq'] ?? '' }}" placeholder="Cari komoditas atau kota..." class="lg:col-span-2 px-3.5 py-2 rounded-xl border border-line bg-surface text-xs">
                                <select name="c_commodity" class="px-3 py-2 rounded-xl border border-line bg-surface text-xs">
                                    <option value="">Komoditas</option>
                                    @foreach($commodities as $c)<option value="{{ $c->id }}" {{ (string)($filters['c_commodity'] ?? '') === (string)$c->id ? 'selected' : '' }}>{{ $c->name }}</option>@endforeach
                                </select>
                                <select name="c_status" class="px-3 py-2 rounded-xl border border-line bg-surface text-xs">
                                    <option value="">Status</option>
                                    <option value="open" {{ ($filters['c_status'] ?? '') === 'open' ? 'selected' : '' }}>Terbuka</option>
                                    <option value="partially_fulfilled" {{ ($filters['c_status'] ?? '') === 'partially_fulfilled' ? 'selected' : '' }}>Sebagian</option>
                                    <option value="fulfilled" {{ ($filters['c_status'] ?? '') === 'fulfilled' ? 'selected' : '' }}>Terpenuhi</option>
                                    <option value="expired" {{ ($filters['c_status'] ?? '') === 'expired' ? 'selected' : '' }}>Berakhir</option>
                                </select>
                                <div class="flex items-center gap-2">
                                    <button type="submit" class="flex-1 px-4 py-2 rounded-xl bg-brand text-white font-bold text-xs cursor-pointer">Filter</button>
                                    @if(!empty($filters['cq']) || !empty($filters['c_commodity']) || !empty($filters['c_status']))
                                        <a href="{{ route('farmbridge.index', ['tab' => 'collective']) }}" class="px-3 py-2 rounded-xl bg-surface text-ink font-bold text-xs">Reset</a>
                                    @endif
                                </div>
                            </form>

                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                                @forelse($demands as $demand)
                                    @php
                                        $percent = $demand->required_quantity > 0 ? min(100, round(($demand->fulfilled_quantity / $demand->required_quantity) * 100)) : 0;
                                        $daysToDeadline = $demand->deadline_at ? (int) now()->diffInDays($demand->deadline_at, false) : null;
                                        $shortStatus = match($demand->status) { 'open' => 'Terbuka', 'partially_fulfilled' => 'Sebagian', 'fulfilled' => 'Terpenuhi', 'expired' => 'Berakhir', default => ucfirst($demand->status) };
                                        $statusPill = match($demand->status) { 'fulfilled' => 'bg-brand-soft text-brand', 'expired' => 'bg-ground text-ink-muted', default => 'bg-amber-soft text-amber' };
                                    @endphp
                                    <div class="rounded-2xl border border-line/80 p-4 flex flex-col justify-between gap-3 hover:border-brand/40 transition-colors">
                                        <div class="space-y-2">
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="text-[11px] font-bold text-wallet">{{ $demand->commodity->name }}</span>
                                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $statusPill }}">{{ $shortStatus }}</span>
                                            </div>
                                            <div class="font-display font-bold text-sm text-ink">{{ number_format($demand->required_quantity, 0, ',', '.') }} {{ $demand->commodity->unit }}</div>
                                            <div class="flex items-center justify-between text-xs text-ink-muted">
                                                <span class="truncate">{{ $demand->delivery_location }}</span>
                                                @if($daysToDeadline !== null)
                                                    <span class="shrink-0 font-semibold">{{ $daysToDeadline < 0 ? 'Berakhir' : ($daysToDeadline === 0 ? 'Hari ini' : $daysToDeadline . ' hari') }}</span>
                                                @endif
                                            </div>
                                        </div>

                                        <div class="space-y-2.5 pt-2 border-t border-line/70">
                                            <div class="flex items-center justify-between text-xs">
                                                <span class="font-display font-extrabold text-brand tabular-nums">Rp {{ number_format($demand->buyer_price, 0, ',', '.') }}/{{ $demand->commodity->unit }}</span>
                                                <span class="text-[11px] font-bold text-ink tabular-nums">{{ $percent }}%</span>
                                            </div>
                                            <div class="w-full h-1.5 bg-ground rounded-full overflow-hidden">
                                                <div class="h-full bg-brand rounded-full" style="width: {{ $percent }}%"></div>
                                            </div>
                                            <button type="button" @click="selectedDemandView = {{ $demand->id }}"
                                                    class="w-full py-2 rounded-full text-xs font-bold bg-ground hover:bg-brand-soft text-ink hover:text-brand transition-colors cursor-pointer">
                                                Detail
                                            </button>
                                        </div>
                                    </div>
                                @empty
                                    <div class="md:col-span-2 lg:col-span-3 py-10 text-center text-xs text-ink-muted">Belum ada permintaan kolektif.</div>
                                @endforelse
                            </div>
                        </div>

                        <!-- DETAIL VIEW -->
                        @foreach($demands as $demand)
                            @php
                                $percent = $demand->required_quantity > 0 ? min(100, round(($demand->fulfilled_quantity / $demand->required_quantity) * 100)) : 0;
                                $remaining = max(0, $demand->required_quantity - $demand->fulfilled_quantity);
                                $isDemandOwner = $currentUser && ($demand->buyer_id === $currentUser->id);
                                $allItems = $demand->collectiveBatch ? $demand->collectiveBatch->items : collect();
                            @endphp
                            <div x-show="selectedDemandView === {{ $demand->id }}" x-cloak
                                 x-transition:enter="transition ease-out duration-250"
                                 x-transition:enter-start="opacity-0 translate-y-2"
                                 x-transition:enter-end="opacity-100 translate-y-0"
                                 class="space-y-4">
                                <button type="button" @click="selectedDemandView = null" class="text-xs font-bold text-brand hover:underline cursor-pointer">&larr; Kembali</button>

                                <div class="rounded-2xl border border-line/80 p-4 sm:p-5 space-y-5">
                                    <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-5">
                                        <div class="flex-1 space-y-3">
                                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                                <span class="px-2.5 py-0.5 rounded-full font-bold bg-wallet-soft text-wallet">{{ $demand->commodity->name }}</span>
                                                @if($demand->payment)
                                                    <span class="px-2.5 py-0.5 rounded-full font-bold bg-brand-soft text-brand">Escrow Lunas</span>
                                                @else
                                                    <span class="px-2.5 py-0.5 rounded-full font-bold bg-coral-soft text-coral">Belum Dibayar</span>
                                                @endif
                                            </div>
                                            <h3 class="font-display font-extrabold text-lg text-ink">{{ number_format($demand->required_quantity, 0, ',', '.') }} {{ $demand->commodity->unit }} {{ $demand->commodity->name }}</h3>
                                            <div class="text-xs text-ink-muted">{{ $demand->delivery_location }} · {{ \Carbon\Carbon::parse($demand->needed_date)->format('d M Y') }}</div>
                                            <div>
                                                <div class="flex justify-between text-xs mb-1 tabular-nums">
                                                    <span class="font-bold text-ink">{{ $percent }}%</span>
                                                    <span class="text-ink-muted">Sisa {{ number_format($remaining, 0, ',', '.') }} {{ $demand->commodity->unit }}</span>
                                                </div>
                                                <div class="w-full h-2 bg-ground rounded-full overflow-hidden"><div class="h-full bg-brand rounded-full" style="width: {{ $percent }}%"></div></div>
                                            </div>
                                        </div>

                                        <div class="w-full lg:w-64 bg-ground rounded-2xl p-4 space-y-3 shrink-0">
                                            <div class="font-display font-extrabold text-xl text-brand tabular-nums">Rp {{ number_format($demand->buyer_price, 0, ',', '.') }}<span class="text-xs font-normal text-ink-muted">/{{ $demand->commodity->unit }}</span></div>
                                            @if($demand->payment && $demand->payment->refunds->count() > 0)
                                                <div class="text-xs font-bold text-wallet">Refund: Rp {{ number_format($demand->payment->refunds->sum('amount'), 0, ',', '.') }}</div>
                                            @endif
                                            @if($isDemandOwner)
                                                <div class="space-y-2">
                                                    @if(in_array($demand->status, ['open', 'partially_fulfilled']) && $remaining > 0)
                                                        <form action="{{ route('farmbridge.generate-matches') }}" method="POST">
                                                            @csrf<input type="hidden" name="demand_id" value="{{ $demand->id }}">
                                                            <button type="submit" class="w-full py-2 rounded-full font-bold text-xs bg-violet-soft text-violet cursor-pointer">Cari Petani</button>
                                                        </form>
                                                    @endif
                                                    @if((!$demand->payment || $demand->payment->status === 'pending') && in_array($demand->status, ['open', 'partially_fulfilled']))
                                                        @if($demand->payment && $demand->payment->status === 'pending')
                                                            <a href="{{ route('farmbridge.payments.show', $demand->payment) }}"
                                                               class="w-full py-2 rounded-full font-bold text-xs bg-amber text-white text-center block hover:opacity-90">
                                                                Selesaikan Pembayaran ({{ $demand->payment->payment_method_label }})
                                                            </a>
                                                        @else
                                                            <form action="{{ route('farmbridge.pay-demand') }}" method="POST" class="space-y-2" x-data="{ loading: false }" @submit="loading = true">
                                                                @csrf<input type="hidden" name="demand_id" value="{{ $demand->id }}">
                                                                <select name="payment_method" class="w-full px-3 py-1.5 rounded-xl border border-line bg-surface text-xs font-semibold text-ink">
                                                                    @foreach(($paymentMethods ?? []) as $mk => $ml)
                                                                        <option value="{{ $mk }}">{{ $ml }}</option>
                                                                    @endforeach
                                                                </select>
                                                                <button type="submit" :disabled="loading" class="w-full py-2 rounded-full font-bold text-xs bg-brand text-white cursor-pointer disabled:opacity-60">
                                                                    <span x-text="loading ? '...' : 'Bayar Escrow'"></span>
                                                                </button>
                                                            </form>
                                                        @endif
                                                    @elseif($demand->payment && in_array($demand->status, ['open', 'partially_fulfilled']))
                                                        <form x-show="showDemoTools" x-cloak action="{{ route('farmbridge.simulate-deadline') }}" method="POST">
                                                            @csrf<input type="hidden" name="demand_id" value="{{ $demand->id }}">
                                                            <button type="submit" class="w-full py-1.5 rounded-full font-semibold text-[11px] bg-surface border border-dashed border-slate-300 cursor-pointer">Simulasi Deadline</button>
                                                        </form>
                                                    @endif
                                                </div>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="pt-4 border-t border-line/70 space-y-2.5">
                                        @forelse($allItems as $item)
                                            @php
                                                $isCancelled = in_array($item->status, ['cancelled', 'auto_cancelled']);
                                                $cStep = match($item->status) { 'accepted', 'packing' => 1, 'shipped' => 2, 'completed' => 4, default => 1 };
                                                $cBadgeLabel = match($item->status) { 'accepted', 'packing' => 'Dikemas', 'shipped' => 'Dikirim', 'completed' => 'Selesai', 'auto_cancelled' => 'BATAL OTOMATIS', 'cancelled' => 'Dibatalkan', default => ucfirst($item->status) };
                                            @endphp
                                            <div class="p-3.5 rounded-2xl bg-ground space-y-2.5 text-xs">
                                                <div class="flex flex-wrap items-center justify-between gap-2">
                                                    <div>
                                                        <strong class="text-ink">{{ $item->harvestPlan->farmer->name ?? 'Petani' }}</strong>
                                                        <span class="text-ink-muted"> · {{ number_format($item->contributed_quantity, 0, ',', '.') }} {{ $demand->commodity->unit }} · {{ $cBadgeLabel }}</span>
                                                    </div>
                                                    @if($item->status === 'shipped' && $isDemandOwner)
                                                        <form action="{{ route('farmbridge.confirm-receipt') }}" method="POST" x-data="{ loading: false }" @submit="loading = true">
                                                            @csrf<input type="hidden" name="item_id" value="{{ $item->id }}">
                                                            <button type="submit" :disabled="loading" class="px-4 py-1.5 rounded-full text-xs font-bold text-white bg-brand cursor-pointer disabled:opacity-60">
                                                                <span x-text="loading ? '...' : 'Sudah Diterima'"></span>
                                                            </button>
                                                        </form>
                                                    @endif
                                                </div>
                                                @if(!$isCancelled)
                                                    <div class="grid grid-cols-4 gap-1.5 text-[10px] font-bold pt-2.5 border-t border-line/60 text-center">
                                                        @foreach(['Dikemas', 'Dikirim', 'Diterima', 'Selesai'] as $idx => $label)
                                                            @php $done = $cStep >= ($idx + 1); @endphp
                                                            <div class="flex flex-col items-center gap-1">
                                                                <span class="w-7 h-7 rounded-full {{ $done ? 'bg-brand text-white shadow-2xs' : 'bg-surface border border-line text-ink-muted' }} flex items-center justify-center transition-colors">
                                                                    @if($idx === 0)
                                                                        <!-- Kardus -->
                                                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 7.5l-9-5.25L3 7.5m18 0l-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9" />
                                                                        </svg>
                                                                    @elseif($idx === 1)
                                                                        <!-- Truk -->
                                                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 00-10.026 0 1.106 1.106 0 00-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12" />
                                                                        </svg>
                                                                    @elseif($idx === 2)
                                                                        <!-- Tangan menadah kardus -->
                                                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l4 2.2v4.3L12 11.7 8 9.5V5.2L12 3zM8 5.2l4 2.2 4-2.2M12 7.4v4.3" />
                                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.5 15.5h3v5h-3v-5zm3 .7h4.5a1.4 1.4 0 011.4 1.4c0 .5-.3.9-.8 1.1M5.5 19.6l8.3.7a2.5 2.5 0 001.9-.6l3.8-3.4a1.3 1.3 0 00-1.8-1.9l-2.9 2.3H11" />
                                                                        </svg>
                                                                    @else
                                                                        <!-- Ceklis Selesai -->
                                                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                                                        </svg>
                                                                    @endif
                                                                </span>
                                                                <span class="{{ $done ? 'text-ink' : 'text-ink-muted' }}">{{ $label }}</span>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                @endif
                                            </div>
                                        @empty
                                            <p class="text-xs text-ink-muted py-4 text-center">Belum ada pasokan.</p>
                                        @endforelse
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>

                <!-- ========================================== -->
                <!-- TAB 3: MATCH (SMART MATCHING)              -->
                <!-- ========================================== -->
                <section x-show="activeTab === 'smart_matching'" x-cloak
                         x-transition:enter="transition ease-out duration-250"
                         x-transition:enter-start="opacity-0 translate-y-2"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         class="space-y-5">
                    <div class="bg-surface rounded-3xl border border-line/80 p-4 sm:p-6 shadow-[0_2px_10px_rgba(15,23,42,0.03)] space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h2 class="font-display font-extrabold text-lg sm:text-xl text-ink">Smart Matching</h2>
                                <p class="text-xs text-ink-muted mt-0.5">Cocokkan permintaan kolektif Anda dengan rencana panen petani &amp; stok marketplace siap kirim.</p>
                            </div>
                            <button type="button" @click="newDemandModal = true" class="px-4 py-1.5 rounded-full bg-brand hover:bg-brand-hover text-white text-xs font-bold cursor-pointer">
                                + Buat Permintaan
                            </button>
                        </div>

                        @if(isset($openBuyerDemands) && $openBuyerDemands->count() > 0)
                            <div class="p-3.5 rounded-2xl bg-ground/70 border border-line/70 space-y-2.5">
                                <div class="text-[11px] font-bold uppercase tracking-wider text-ink-muted">Permintaan Aktif Anda</div>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5">
                                    @foreach($openBuyerDemands as $od)
                                        @php $odRem = max(0, (float) $od->required_quantity - (float) $od->fulfilled_quantity); @endphp
                                        <div class="p-3 rounded-xl bg-surface border border-line/80 flex items-center justify-between gap-2 text-xs">
                                            <div class="min-w-0">
                                                <div class="font-bold text-ink truncate">{{ $od->commodity?->name ?? 'Komoditas' }}</div>
                                                <div class="text-[11px] text-ink-muted">Sisa {{ number_format($odRem, 0, ',', '.') }} {{ $od->commodity?->unit ?? 'kg' }} · Target {{ \Carbon\Carbon::parse($od->needed_date)->format('d M Y') }}</div>
                                            </div>
                                            <form action="{{ route('farmbridge.generate-matches') }}" method="POST" class="shrink-0">
                                                @csrf
                                                <input type="hidden" name="demand_id" value="{{ $od->id }}">
                                                <input type="hidden" name="_tab" value="smart_matching">
                                                <button type="submit" class="px-3.5 py-1.5 rounded-full bg-violet hover:opacity-90 text-white font-bold text-[11px] cursor-pointer">
                                                    Cari Petani
                                                </button>
                                            </form>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        @forelse($smartMatches as $rec)
                            @php $md = $rec->buyerDemand; $unit = $md?->commodity?->unit ?? 'kg'; $rem = $md ? max(0, (float) $md->required_quantity - (float) $md->fulfilled_quantity) : 0; @endphp
                            <div class="p-4 rounded-2xl border border-line/80 space-y-3">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="text-xs min-w-0">
                                        <span class="px-2.5 py-0.5 rounded-full font-bold bg-violet-soft text-violet">{{ number_format($rec->match_score, 0) }}%</span>
                                        <strong class="ml-2 text-sm text-ink break-words">{{ $md?->commodity?->name ?? 'Komoditas' }} (butuh {{ number_format($rem, 0, ',', '.') }} {{ $unit }})</strong>
                                    </div>
                                    @if($md && $currentUser && $md->buyer_id === $currentUser->id && in_array($md->status, ['open', 'partially_fulfilled']) && $rem > 0)
                                        <form action="{{ route('farmbridge.generate-matches') }}" method="POST">
                                            @csrf<input type="hidden" name="demand_id" value="{{ $md->id }}"><input type="hidden" name="_tab" value="smart_matching">
                                            <button type="submit" class="px-3.5 py-1.5 rounded-full text-xs font-bold bg-ground hover:bg-violet-soft text-ink cursor-pointer">Hitung Ulang</button>
                                        </form>
                                    @endif
                                </div>
                                <div class="space-y-2">
                                    @foreach($rec->items as $mi)
                                        @php $hp = $mi->harvestPlan; $farmerUser = $hp?->farmer; $linkedProd = $hp?->productListing; @endphp
                                        <div class="px-3.5 py-2.5 rounded-xl bg-ground flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 text-xs">
                                            <div class="min-w-0">
                                                <div class="font-bold text-ink truncate">
                                                    {{ $farmerUser?->farmerProfile?->farm_name ?: ($farmerUser?->name ?? 'Petani') }}
                                                    @if($farmerUser?->farmerProfile?->city)
                                                        <span class="font-normal text-ink-muted">· {{ $farmerUser->farmerProfile->city }}</span>
                                                    @endif
                                                </div>
                                                <div class="text-[11px] text-ink-muted">
                                                    Panen {{ optional($hp?->estimated_harvest_date)->format('d M Y') }} · Dapat memasok <strong class="text-brand">{{ number_format($mi->matched_quantity, 0, ',', '.') }} {{ $unit }}</strong> ({{ number_format($mi->match_score, 0) }}%)
                                                </div>
                                            </div>
                                            <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto sm:justify-end">
                                                @if($linkedProd && $linkedProd->status === 'active' && (float) $linkedProd->available_quantity > 0)
                                                    <button type="button" @click="openBuyProduct({{ $linkedProd->id }})" class="min-h-[34px] px-3 py-1 rounded-full bg-brand text-white font-bold text-[11px] cursor-pointer">
                                                        Beli Stok Siap
                                                    </button>
                                                @endif
                                                @if($farmerUser)
                                                    <button type="button" @click="openChatWith({{ $farmerUser->id }})" class="min-h-[34px] px-3 py-1 rounded-full bg-surface border border-line hover:border-brand text-ink font-bold text-[11px] cursor-pointer">
                                                        Chat Petani
                                                    </button>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @empty
                            <p class="py-6 text-center text-xs text-ink-muted">Belum ada rekomendasi rencana panen. Buat permintaan di atas atau klik "Cari Petani".</p>
                        @endforelse
                    </div>

                    @if(isset($marketplaceMatchSuggestions) && $marketplaceMatchSuggestions->count() > 0)
                        <div class="bg-surface rounded-3xl border border-line/80 p-4 sm:p-6 shadow-[0_2px_10px_rgba(15,23,42,0.03)] space-y-3">
                            <h3 class="font-display font-extrabold text-base text-ink">Stok Marketplace Siap Kirim yang Cocok</h3>
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                                @foreach($marketplaceMatchSuggestions as $ms)
                                    <div class="p-3.5 rounded-2xl border border-line/80 bg-ground/40 space-y-2 text-xs">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="px-2 py-0.5 rounded-full bg-brand-soft text-brand font-bold text-[10px]">{{ $ms->commodity->name }}</span>
                                            <span class="font-bold text-ink-muted tabular-nums">{{ number_format($ms->available_quantity, 0, ',', '.') }} {{ $ms->commodity->unit }}</span>
                                        </div>
                                        <div class="font-bold text-ink truncate">{{ $ms->title }}</div>
                                        <div class="text-brand font-extrabold">Rp {{ number_format($ms->price_per_unit, 0, ',', '.') }}/{{ $ms->commodity->unit }}</div>
                                        <div class="grid grid-cols-2 gap-1.5 pt-1">
                                            <button type="button" @click="openBuyProduct({{ $ms->id }})" class="py-1.5 rounded-full bg-brand text-white font-bold text-[11px] cursor-pointer">Beli</button>
                                            <button type="button" @click="openChatWith({{ $ms->farmer_id }})" class="py-1.5 rounded-full bg-surface border border-line text-ink font-bold text-[11px] cursor-pointer">Chat</button>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </section>

                <!-- ========================================== -->
                <!-- TAB 4: HARGA PASAR                         -->
                <!-- ========================================== -->
                <section x-show="activeTab === 'prices'" x-cloak
                         x-transition:enter="transition ease-out duration-250"
                         x-transition:enter-start="opacity-0 translate-y-2"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         class="bg-surface rounded-3xl border border-line/80 p-4 sm:p-6 shadow-[0_2px_10px_rgba(15,23,42,0.03)] space-y-4">
                    <h2 class="font-display font-extrabold text-lg sm:text-xl text-ink">Harga Pasar</h2>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs text-ink-muted">
                            <thead class="border-b border-line text-ink font-bold">
                                <tr><th class="py-3 px-3 sm:px-4 whitespace-nowrap">Komoditas</th><th class="py-3 px-3 sm:px-4 whitespace-nowrap">Harga</th><th class="py-3 px-3 sm:px-4 whitespace-nowrap">Pasar</th><th class="py-3 px-3 sm:px-4 whitespace-nowrap">Sumber</th><th class="py-3 px-3 sm:px-4 whitespace-nowrap">Tanggal</th></tr>
                            </thead>
                            <tbody class="divide-y divide-line/70">
                                @foreach($priceReferences as $ref)
                                    <tr>
                                        <td class="py-3 px-3 sm:px-4 font-bold text-ink whitespace-nowrap">{{ $ref->commodity->name }} ({{ $ref->commodity->unit }})</td>
                                        <td class="py-3 px-3 sm:px-4 font-display font-extrabold text-brand tabular-nums whitespace-nowrap">Rp {{ number_format($ref->price, 0, ',', '.') }}</td>
                                        <td class="py-3 px-3 sm:px-4 whitespace-nowrap">{{ $ref->market_location }}</td>
                                        <td class="py-3 px-3 sm:px-4 whitespace-nowrap text-[11px] {{ str_contains(strtolower($ref->source), 'bank indonesia') ? 'font-semibold text-brand' : '' }}">{{ $ref->source }}</td>
                                        <td class="py-3 px-3 sm:px-4 font-mono whitespace-nowrap">{{ $ref->recorded_at }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>

                <!-- ========================================== -->
                <!-- TAB 4B: CHAT ANTAR PETANI & PEMBELI        -->
                <!-- ========================================== -->
                <section x-show="activeTab === 'chat'" x-cloak
                         x-transition:enter="transition ease-out duration-250"
                         x-transition:enter-start="opacity-0 translate-y-2"
                         x-transition:enter-end="opacity-100 translate-y-0">
                    @include('partials.chat-panel')
                </section>

                <!-- ========================================== -->
                <!-- TAB 5: RIWAYAT (+ KARTU ESCROW, REFUND, PESANAN) -->
                <!-- ========================================== -->
                <section x-show="activeTab === 'my_activity'" x-cloak
                         x-transition:enter="transition ease-out duration-250"
                         x-transition:enter-start="opacity-0 translate-y-2"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         class="space-y-4 sm:space-y-5">

                    <!-- 3 Kartu Ringkasan Transaksi (Khusus di Halaman Riwayat) -->
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5 sm:gap-4">
                        <div class="bg-surface rounded-2xl sm:rounded-3xl border border-line/80 p-3.5 sm:p-5 shadow-[0_2px_10px_rgba(15,23,42,0.03)] min-w-0">
                            <span class="text-[11px] sm:text-xs font-semibold text-ink-muted block">Escrow</span>
                            <div class="font-display font-extrabold text-base sm:text-xl text-ink tabular-nums mt-1 truncate">Rp {{ number_format($totalPayments, 0, ',', '.') }}</div>
                            <span class="text-[11px] text-ink-muted mt-0.5 block">{{ isset($myPayments) ? $myPayments->count() : 0 }} transaksi</span>
                        </div>

                        <div class="bg-surface rounded-2xl sm:rounded-3xl border border-line/80 p-3.5 sm:p-5 shadow-[0_2px_10px_rgba(15,23,42,0.03)] min-w-0">
                            <span class="text-[11px] sm:text-xs font-semibold text-ink-muted block">Refund</span>
                            <div class="font-display font-extrabold text-base sm:text-xl text-wallet tabular-nums mt-1 truncate">Rp {{ number_format($totalRefunds, 0, ',', '.') }}</div>
                            <span class="text-[11px] text-ink-muted mt-0.5 block">{{ isset($myRefunds) ? $myRefunds->count() : 0 }} refund</span>
                        </div>

                        @if($shippedDirectItem && $shippedDirectOrder)
                            <div class="col-span-2 sm:col-span-1 bg-surface rounded-2xl sm:rounded-3xl border border-brand/40 p-3.5 sm:p-5 shadow-[0_2px_10px_rgba(15,23,42,0.03)] flex flex-col justify-between gap-2 min-w-0">
                                <div>
                                    <span class="text-[11px] sm:text-xs font-semibold text-brand block">Pesanan Dikirim</span>
                                    <div class="text-xs font-bold text-ink truncate mt-1">{{ $shippedDirectItem->productListing->title ?? 'Panen' }}</div>
                                </div>
                                <form action="{{ route('farmbridge.confirm-order-receipt') }}" method="POST" x-data="{ loading: false }" @submit="loading = true">
                                    @csrf<input type="hidden" name="order_item_id" value="{{ $shippedDirectItem->id }}"><input type="hidden" name="_tab" value="my_activity">
                                    <button type="submit" :disabled="loading" class="w-full min-h-[38px] py-1.5 rounded-full bg-brand hover:bg-brand-hover text-white text-xs font-bold cursor-pointer disabled:opacity-60">
                                        <span x-text="loading ? '...' : 'Sudah Diterima'"></span>
                                    </button>
                                </form>
                            </div>
                        @elseif($shippedCollectiveItem && $shippedCollectiveDemand)
                            <div class="col-span-2 sm:col-span-1 bg-surface rounded-2xl sm:rounded-3xl border border-brand/40 p-3.5 sm:p-5 shadow-[0_2px_10px_rgba(15,23,42,0.03)] flex flex-col justify-between gap-2 min-w-0">
                                <div>
                                    <span class="text-[11px] sm:text-xs font-semibold text-brand block">Kolektif Dikirim</span>
                                    <div class="text-xs font-bold text-ink truncate mt-1">{{ $shippedCollectiveDemand->commodity->name ?? 'Komoditas' }}</div>
                                </div>
                                <form action="{{ route('farmbridge.confirm-receipt') }}" method="POST" x-data="{ loading: false }" @submit="loading = true">
                                    @csrf<input type="hidden" name="item_id" value="{{ $shippedCollectiveItem->id }}">
                                    <button type="submit" :disabled="loading" class="w-full min-h-[38px] py-1.5 rounded-full bg-brand hover:bg-brand-hover text-white text-xs font-bold cursor-pointer disabled:opacity-60">
                                        <span x-text="loading ? '...' : 'Sudah Diterima'"></span>
                                    </button>
                                </form>
                            </div>
                        @else
                            <div class="col-span-2 sm:col-span-1 bg-surface rounded-2xl sm:rounded-3xl border border-line/80 p-3.5 sm:p-5 shadow-[0_2px_10px_rgba(15,23,42,0.03)] flex sm:block items-center justify-between gap-2 min-w-0">
                                <div>
                                    <span class="text-[11px] sm:text-xs font-semibold text-ink-muted block">Pesanan</span>
                                    <span class="text-[11px] text-ink-muted mt-0.5 block sm:hidden">{{ $packingDirectItem ? 'Pesanan dikemas' : 'Total pesanan' }}</span>
                                </div>
                                <div class="text-right sm:text-left">
                                    <div class="font-display font-extrabold text-lg sm:text-xl text-ink tabular-nums sm:mt-1">{{ isset($myOrders) ? $myOrders->count() : 0 }}</div>
                                    <span class="hidden sm:block text-[11px] text-ink-muted mt-0.5">{{ $packingDirectItem ? 'Pesanan dikemas' : 'Total pesanan' }}</span>
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="bg-surface rounded-2xl sm:rounded-3xl border border-line/80 p-3.5 sm:p-6 shadow-[0_2px_10px_rgba(15,23,42,0.03)] space-y-3.5 sm:space-y-4">
                        <h2 class="font-display font-extrabold text-base sm:text-lg text-ink">Pembelian Langsung</h2>
                        @if($myOrders->count() > 0)
                            <div class="space-y-3">
                                @foreach($myOrders as $ord)
                                    @foreach($ord->items as $it)
                                        @php
                                            $step = match($it->status) { 'packing' => 1, 'shipped' => 2, 'completed' => 4, default => 1 };
                                            $sellerId = $it->productListing?->farmer_id;
                                        @endphp
                                        <div class="p-3.5 sm:p-4 rounded-2xl bg-ground border border-line/50 space-y-3 text-xs overflow-hidden">
                                            <div class="flex flex-col md:flex-row md:items-start justify-between gap-3">
                                                <div class="space-y-1 min-w-0 flex-1">
                                                    <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
                                                        <strong class="text-[13px] sm:text-sm text-ink leading-snug break-words">{{ $it->quantity }} {{ $it->productListing->commodity->unit ?? 'kg' }} {{ $it->productListing->title ?? 'Produk' }}</strong>
                                                        @if($it->status === 'pending')
                                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-soft text-amber shrink-0">Menunggu Pembayaran</span>
                                                        @elseif($it->status === 'cancelled')
                                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-coral-soft text-coral shrink-0">Dibatalkan</span>
                                                        @endif
                                                    </div>
                                                    <div class="text-[11px] sm:text-xs text-ink-muted leading-relaxed break-words">
                                                        <span class="font-mono text-ink font-semibold">{{ $ord->order_code }}</span>
                                                        · <strong class="text-brand tabular-nums">Rp {{ number_format($it->subtotal, 0, ',', '.') }}</strong>@if($ord->payment) · {{ $ord->payment->payment_method_label }}@endif
                                                        · {{ $ord->delivery_address }}
                                                    </div>
                                                    @if($ord->delivery_notes)
                                                        <span class="text-[11px] text-ink block bg-surface px-2.5 py-1.5 rounded-lg border border-line/70 break-words">
                                                            <strong>Catatan:</strong> {{ $ord->delivery_notes }}
                                                        </span>
                                                    @endif
                                                    @if($it->status === 'cancelled' && $it->cancellation_reason)
                                                        <span class="text-[11px] text-coral block break-words">Alasan: {{ $it->cancellation_reason }}</span>
                                                    @endif
                                                </div>
                                                <div class="flex flex-wrap items-center gap-2 w-full md:w-auto md:justify-end pt-1 md:pt-0">
                                                    @if($ord->payment && $ord->payment->status === 'pending' && $it->status === 'pending')
                                                        <a href="{{ route('farmbridge.payments.show', $ord->payment) }}"
                                                           class="inline-flex items-center justify-center min-h-[36px] px-3.5 py-1.5 rounded-full text-[11px] sm:text-xs font-bold bg-brand text-white hover:bg-brand-hover transition-colors whitespace-nowrap">
                                                            Bayar Sekarang
                                                        </a>
                                                    @elseif($ord->payment && $ord->payment->requiresPaymentPage())
                                                        <a href="{{ route('farmbridge.payments.show', $ord->payment) }}"
                                                           class="inline-flex items-center justify-center min-h-[36px] px-3 py-1.5 rounded-full text-[11px] sm:text-xs font-bold bg-surface border border-line hover:border-brand text-ink transition-colors whitespace-nowrap">
                                                            {{ $ord->payment->proof_image_path ? 'Lihat Bukti' : 'Kode Bayar' }}
                                                        </a>
                                                    @endif
                                                    @if($sellerId)
                                                        <button type="button" @click="openChatWith({{ $sellerId }})"
                                                                class="inline-flex items-center justify-center min-h-[36px] px-3 py-1.5 rounded-full text-[11px] sm:text-xs font-bold bg-surface border border-line hover:border-brand text-ink cursor-pointer transition-colors whitespace-nowrap">
                                                            Chat Penjual
                                                        </button>
                                                    @endif
                                                    @if(in_array($it->status, ['pending', 'packing'], true))
                                                        <button type="button"
                                                                @click="openCancelOrderConfirm(@js([
                                                                    'id' => $it->id,
                                                                    'order_code' => $ord->order_code,
                                                                    'title' => ($it->quantity . ' ' . ($it->productListing->commodity->unit ?? 'kg') . ' ' . ($it->productListing->title ?? 'Produk')),
                                                                    'subtotal' => (float) $it->subtotal,
                                                                ]))"
                                                                class="inline-flex items-center justify-center min-h-[36px] px-3.5 py-1.5 rounded-full text-[11px] sm:text-xs font-bold text-coral bg-coral-soft hover:bg-coral hover:text-white transition-colors cursor-pointer whitespace-nowrap">
                                                            Batalkan Pesanan
                                                        </button>
                                                    @elseif($it->status === 'shipped')
                                                        <form action="{{ route('farmbridge.confirm-order-receipt') }}" method="POST" x-data="{ loading: false }" @submit="loading = true">
                                                            @csrf<input type="hidden" name="order_item_id" value="{{ $it->id }}"><input type="hidden" name="_tab" value="my_activity">
                                                            <button type="submit" :disabled="loading" class="inline-flex items-center justify-center min-h-[36px] px-4 py-1.5 rounded-full text-[11px] sm:text-xs font-bold text-white bg-brand hover:bg-brand-hover cursor-pointer disabled:opacity-60 whitespace-nowrap">
                                                                <span x-text="loading ? '...' : 'Sudah Diterima'"></span>
                                                            </button>
                                                        </form>
                                                    @elseif($it->status === 'completed')
                                                        <span class="text-brand font-bold px-2 py-1">Selesai</span>
                                                    @endif
                                                </div>
                                            </div>
                                            @if(!in_array($it->status, ['pending', 'cancelled'], true))
                                                <div class="grid grid-cols-4 gap-1.5 text-[10px] font-bold pt-2.5 border-t border-line/60 text-center">
                                                    @foreach(['Dikemas', 'Dikirim', 'Diterima', 'Selesai'] as $idx => $label)
                                                        @php $done = $step >= ($idx + 1); @endphp
                                                        <div class="flex flex-col items-center gap-1">
                                                            <span class="w-8 h-8 rounded-full {{ $done ? 'bg-brand text-white shadow-2xs' : 'bg-surface border border-line text-ink-muted' }} flex items-center justify-center transition-colors">
                                                                @if($idx === 0)
                                                                    <!-- Icon Kardus (Dikemas) -->
                                                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 7.5l-9-5.25L3 7.5m18 0l-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9" />
                                                                    </svg>
                                                                @elseif($idx === 1)
                                                                    <!-- Icon Truk (Dikirim) -->
                                                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 00-10.026 0 1.106 1.106 0 00-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12" />
                                                                    </svg>
                                                                @elseif($idx === 2)
                                                                    <!-- Icon Tangan Menadah Kardus (Diterima) -->
                                                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l4 2.2v4.3L12 11.7 8 9.5V5.2L12 3zM8 5.2l4 2.2 4-2.2M12 7.4v4.3" />
                                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.5 15.5h3v5h-3v-5zm3 .7h4.5a1.4 1.4 0 011.4 1.4c0 .5-.3.9-.8 1.1M5.5 19.6l8.3.7a2.5 2.5 0 001.9-.6l3.8-3.4a1.3 1.3 0 00-1.8-1.9l-2.9 2.3H11" />
                                                                    </svg>
                                                                @else
                                                                    <!-- Icon Ceklis (Selesai) -->
                                                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                                                    </svg>
                                                                @endif
                                                            </span>
                                                            <span class="{{ $done ? 'text-ink' : 'text-ink-muted' }}">{{ $label }}</span>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                @endforeach
                            </div>
                        @else
                            <p class="py-6 text-center text-xs text-ink-muted">Belum ada pembelian.</p>
                        @endif
                    </div>

                    <div id="buyer-refund-section" class="bg-surface rounded-2xl sm:rounded-3xl border border-line/80 p-3.5 sm:p-6 shadow-[0_2px_10px_rgba(15,23,42,0.03)] space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="font-display font-bold text-[15px] sm:text-base text-ink">Pembayaran &amp; Refund Otomatis</h3>
                            <span class="text-xs font-bold text-wallet tabular-nums">Refund: Rp {{ number_format($totalRefunds, 0, ',', '.') }}</span>
                        </div>
                        @foreach($myRefunds ?? [] as $ref)
                            <div class="px-3.5 py-2.5 rounded-xl bg-wallet-soft/60 flex items-center justify-between gap-2 text-xs">
                                <span class="text-wallet font-bold truncate">{{ $ref->refund_reference }}</span>
                                <strong class="text-wallet tabular-nums shrink-0">+ Rp {{ number_format($ref->amount, 0, ',', '.') }}</strong>
                            </div>
                        @endforeach
                        @foreach($myPayments ?? [] as $pay)
                            <div class="py-3 flex flex-col sm:flex-row sm:items-center justify-between text-xs border-t border-line/60 gap-2">
                                <div class="min-w-0 space-y-0.5">
                                    <div class="font-mono text-ink break-all sm:truncate text-[11px] sm:text-xs font-semibold">
                                        {{ $pay->payment_reference }}
                                    </div>
                                    <div class="text-[11px] text-ink-muted">
                                        {{ $pay->payment_method_label }} · <span class="font-bold {{ $pay->status === 'paid' ? 'text-brand' : 'text-amber' }}">{{ strtoupper($pay->status) }}</span>
                                    </div>
                                    @if($pay->proof_note)
                                        <div class="text-[11px] text-ink-muted truncate">{{ $pay->proof_note }}</div>
                                    @endif
                                </div>
                                <div class="flex items-center justify-between sm:justify-end gap-2.5 w-full sm:w-auto pt-0.5 sm:pt-0">
                                    <strong class="text-sm sm:text-xs font-extrabold text-ink tabular-nums">Rp {{ number_format($pay->amount, 0, ',', '.') }}</strong>
                                    @if($pay->status === 'pending')
                                        <a href="{{ route('farmbridge.payments.show', $pay) }}" class="inline-flex items-center justify-center min-h-[34px] px-3.5 py-1 rounded-full bg-brand hover:bg-brand-hover text-white text-[11px] font-bold transition-colors">Bayar</a>
                                    @elseif($pay->proof_image_path)
                                        <a href="{{ route('farmbridge.payments.show', $pay) }}" class="inline-flex items-center justify-center min-h-[34px] px-3 py-1 rounded-full bg-brand-soft text-brand text-[11px] font-bold">Bukti Tersimpan</a>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div id="buyer-agreements-section" class="bg-surface rounded-2xl sm:rounded-3xl border border-line/80 p-3.5 sm:p-6 shadow-[0_2px_10px_rgba(15,23,42,0.03)] space-y-3">
                        <h3 class="font-display font-bold text-[15px] sm:text-base text-ink">Kesepakatan</h3>
                        @forelse($myAgreements ?? [] as $agr)
                            @php $cbi = $agr->collectiveBatchItem; $dem = $cbi?->collectiveBatch?->buyerDemand; @endphp
                            <div class="py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs border-t border-line/60">
                                <span class="min-w-0">#AGR-{{ str_pad($agr->id, 4, '0', STR_PAD_LEFT) }} · {{ $dem?->commodity?->name ?? 'Komoditas' }} ({{ number_format($cbi?->accepted_quantity ?? 0, 0, ',', '.') }} {{ $dem?->commodity?->unit ?? 'kg' }})</span>
                                <strong class="tabular-nums shrink-0 text-brand">Rp {{ number_format(($cbi?->accepted_quantity ?? 0) * ($cbi?->unit_price ?? 0), 0, ',', '.') }}</strong>
                            </div>
                        @empty
                            <p class="py-4 text-center text-xs text-ink-muted">Belum ada kesepakatan.</p>
                        @endforelse
                    </div>
                </section>

                <footer class="flex items-center justify-between text-[11px] text-ink-muted pt-2 pb-4 px-1">
                    <span>&copy; {{ date('Y') }} SegaRia</span>
                    <button type="button" @click="showDemoTools = !showDemoTools" class="hover:text-ink cursor-pointer" x-text="showDemoTools ? 'Simulasi: Aktif' : 'Simulasi'"></button>
                </footer>
            </main>
        </div>
    </div>

    <datalist id="commodity_suggestions">
        @foreach($commodities as $c)<option value="{{ $c->name }}">Satuan: {{ $c->unit }}</option>@endforeach
    </datalist>

    <!-- MODAL 1: DETAIL PRODUK -->
    <div x-show="detailModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4" role="dialog" aria-modal="true">
        <div @click="detailModal = false" class="fixed inset-0 bg-ink/45 backdrop-blur-xs"></div>
        <div x-show="detailModal" x-transition
             class="relative bg-surface rounded-3xl border border-line shadow-2xl w-full max-w-lg max-h-[90vh] flex flex-col overflow-hidden">
            <div class="shrink-0 px-5 py-4 border-b border-line/80 flex items-center justify-between gap-3 bg-surface">
                <h3 class="font-display font-extrabold text-base text-ink truncate">Detail Produk</h3>
                <button type="button" @click="detailModal = false"
                        class="w-8 h-8 rounded-full hover:bg-ground text-ink-muted hover:text-ink flex items-center justify-center font-bold text-xl cursor-pointer shrink-0"
                        aria-label="Tutup detail produk">&times;</button>
            </div>

            <template x-if="detailProduct">
                <div class="flex flex-col flex-1 min-h-0 overflow-hidden">
                    <div class="flex-1 min-h-0 overflow-y-auto px-5 py-4 space-y-4">
                        <div class="relative w-full aspect-[4/3] rounded-2xl bg-ground overflow-hidden border border-line/60">
                            <template x-if="detailProduct.image_url">
                                <img :src="detailProduct.image_url" :alt="detailProduct.title" class="w-full h-full object-cover">
                            </template>
                            <template x-if="!detailProduct.image_url">
                                <div class="w-full h-full bg-gradient-to-br from-brand-soft via-emerald-50 to-wallet-soft flex flex-col items-center justify-center text-brand">
                                    <svg class="w-12 h-12" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" />
                                    </svg>
                                    <span class="text-xs font-bold mt-1.5" x-show="detailProduct.commodity_name" x-text="detailProduct.commodity_name"></span>
                                </div>
                            </template>
                        </div>

                        <div class="space-y-2.5">
                            <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                                <span x-show="detailProduct.commodity_name" x-text="detailProduct.commodity_name"
                                      class="px-2.5 py-0.5 rounded-full bg-brand-soft text-brand font-bold"></span>
                                <span x-show="detailProduct.seller_city"
                                      class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-ground text-ink-muted font-semibold">
                                    <svg class="w-3 h-3 text-brand shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                                    </svg>
                                    <span x-text="detailProduct.seller_city"></span>
                                </span>
                            </div>

                            <h4 class="font-display font-extrabold text-lg text-ink leading-snug" x-text="detailProduct.title"></h4>

                            <div class="flex flex-wrap items-baseline justify-between gap-2 pt-1">
                                <div class="font-display font-extrabold text-xl text-brand tabular-nums">
                                    <span x-text="'Rp ' + Number(detailProduct.price_per_unit || 0).toLocaleString('id-ID')"></span>
                                    <span class="text-xs font-normal text-ink-muted" x-text="'/' + (detailProduct.unit || 'kg')"></span>
                                </div>
                                <span class="text-xs font-bold tabular-nums"
                                      :class="detailProduct.available_quantity <= 0 ? 'text-coral' : 'text-ink-muted'"
                                      x-text="'Stok: ' + Number(detailProduct.available_quantity || 0).toLocaleString('id-ID') + ' ' + (detailProduct.unit || 'kg')"></span>
                            </div>
                        </div>

                        <div x-show="detailProduct.seller_name" class="p-3 rounded-2xl bg-ground border border-line/70 flex items-center justify-between gap-2.5 text-xs">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <div class="w-8 h-8 rounded-full bg-brand-soft text-brand flex items-center justify-center shrink-0">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 21v-7.5a.75.75 0 01.75-.75h3a.75.75 0 01.75.75V21m-4.5 0H2.36m11.14 0H18m0 0h3.64m-1.39 0V9.349m-16.5 11.65V9.35" />
                                    </svg>
                                </div>
                                <div class="min-w-0">
                                    <div class="text-[10px] font-bold uppercase tracking-wider text-ink-muted">Penjual</div>
                                    <div class="font-bold text-ink truncate" x-text="detailProduct.seller_name"></div>
                                </div>
                            </div>
                            <button type="button" x-show="detailProduct.seller_id" @click="openChatWith(detailProduct.seller_id)"
                                    class="px-3 py-1.5 rounded-full bg-surface border border-line hover:border-brand text-xs font-bold text-ink shrink-0 cursor-pointer">
                                Chat Penjual
                            </button>
                        </div>

                        <div x-show="detailProduct.description" class="space-y-1">
                            <div class="text-[11px] font-bold uppercase tracking-wider text-ink-muted">Deskripsi</div>
                            <p class="text-xs text-ink-muted leading-relaxed whitespace-pre-line" x-text="detailProduct.description"></p>
                        </div>

                        <div x-show="detailProduct.available_quantity > 0" class="p-3.5 rounded-2xl bg-ground border border-line/70 space-y-3">
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-xs font-bold text-ink">Jumlah (<span x-text="detailProduct.unit || 'kg'"></span>)</span>
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button"
                                            @click="detailQty = Math.max(1, Number(detailQty || 1) - 1)"
                                            class="w-8 h-8 rounded-full bg-surface border border-line text-ink font-bold text-sm hover:bg-brand-soft hover:text-brand cursor-pointer">-</button>
                                    <input type="number"
                                           x-model.number="detailQty"
                                           @change="detailQty = Math.min(Math.max(1, Number(detailQty || 1)), Math.max(1, Number(detailProduct.available_quantity || 1)))"
                                           min="1"
                                           :max="detailProduct.available_quantity"
                                           class="w-16 px-2 py-1.5 rounded-xl border border-line bg-surface text-center text-xs font-bold tabular-nums">
                                    <button type="button"
                                            @click="detailQty = Math.min(Math.max(1, Number(detailProduct.available_quantity || 1)), Number(detailQty || 1) + 1)"
                                            class="w-8 h-8 rounded-full bg-surface border border-line text-ink font-bold text-sm hover:bg-brand-soft hover:text-brand cursor-pointer">+</button>
                                </div>
                            </div>
                            <div class="flex items-center justify-between pt-2.5 border-t border-line/70 text-xs">
                                <span class="font-semibold text-ink-muted">Subtotal</span>
                                <span class="font-display font-extrabold text-base text-brand tabular-nums"
                                      x-text="'Rp ' + (Number(detailQty || 0) * Number(detailProduct.price_per_unit || 0)).toLocaleString('id-ID')"></span>
                            </div>
                        </div>
                    </div>

                    <div class="shrink-0 px-5 py-3.5 border-t border-line/80 bg-surface flex items-center gap-2.5">
                        <template x-if="detailProduct.available_quantity <= 0">
                            <button type="button" disabled class="w-full py-2.5 rounded-full text-xs font-bold bg-ground text-ink-muted cursor-not-allowed">Habis</button>
                        </template>
                        <template x-if="detailProduct.available_quantity > 0">
                            <div class="grid grid-cols-2 gap-2.5 w-full">
                                <button type="button"
                                        @click="addToCart(detailProduct.id, detailQty)"
                                        class="w-full py-2.5 px-4 rounded-full text-xs font-bold bg-ground hover:bg-brand-soft text-ink hover:text-brand border border-line transition-colors cursor-pointer">
                                    + Keranjang
                                </button>
                                <button type="button"
                                        @click="openBuyProduct(detailProduct.id, detailQty)"
                                        class="w-full py-2.5 px-4 rounded-full text-xs font-bold bg-brand hover:bg-brand-hover text-white transition-colors cursor-pointer">
                                    Beli Langsung
                                </button>
                            </div>
                        </template>
                    </div>
                </div>
            </template>
        </div>
    </div>

    <!-- MODAL 2: BELI LANGSUNG -->
    <div x-show="buyModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4" role="dialog" aria-modal="true">
        <div @click="buyModal = false" class="fixed inset-0 bg-ink/45 backdrop-blur-xs"></div>
        <div x-show="buyModal" x-transition
             class="relative bg-surface rounded-3xl border border-line shadow-2xl w-full max-w-md max-h-[90vh] flex flex-col overflow-hidden">
            <div class="shrink-0 px-5 py-4 border-b border-line/80 flex items-center justify-between gap-3 bg-surface">
                <h3 class="font-display font-extrabold text-base text-ink">Beli Produk</h3>
                <button type="button" @click="buyModal = false"
                        class="w-8 h-8 rounded-full hover:bg-ground text-ink-muted hover:text-ink flex items-center justify-center font-bold text-xl cursor-pointer shrink-0"
                        aria-label="Tutup">&times;</button>
            </div>
            <template x-if="selectedProduct">
                <form action="{{ route('farmbridge.buy') }}" method="POST"
                      class="flex flex-col flex-1 min-h-0 overflow-hidden"
                      x-data="{ loading: false }" @submit="loading = true">
                    @csrf
                    <input type="hidden" name="product_id" :value="selectedProduct.id">

                    <div class="flex-1 min-h-0 overflow-y-auto px-5 py-4 space-y-3.5">
                        <div class="bg-ground p-3.5 rounded-2xl text-xs space-y-1">
                            <div class="font-bold text-sm text-ink" x-text="selectedProduct.title"></div>
                            <div class="text-brand font-bold" x-text="'Rp ' + Number(selectedProduct.price_per_unit).toLocaleString('id-ID') + '/' + selectedProduct.commodity.unit"></div>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-ground/70 border border-line/80 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <label class="block text-[11px] font-bold text-ink-muted uppercase">Jumlah (<span x-text="selectedProduct.commodity.unit"></span>)</label>
                                <span class="text-[11px] text-ink-muted">Stok: <strong class="text-ink tabular-nums" x-text="Number(selectedProduct.available_quantity || 0).toLocaleString('id-ID') + ' ' + selectedProduct.commodity.unit"></strong></span>
                            </div>
                            <div class="inline-flex items-center rounded-xl border border-line bg-surface overflow-hidden shrink-0 shadow-2xs">
                                <button type="button"
                                        @click="buyQty = Math.max(1, Number(buyQty || 1) - 1)"
                                        :disabled="Number(buyQty || 1) <= 1"
                                        aria-label="Kurangi jumlah"
                                        class="w-10 h-10 bg-ground/60 border-r border-line text-ink flex items-center justify-center hover:bg-brand-soft hover:text-brand disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer transition-colors">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14" />
                                    </svg>
                                </button>
                                <input type="number"
                                       name="quantity"
                                       x-model.number="buyQty"
                                       @change="buyQty = Math.min(Math.max(1, Math.floor(Number(buyQty || 1))), Math.max(1, Math.floor(Number(selectedProduct.available_quantity || 1))))"
                                       min="1"
                                       :max="selectedProduct.available_quantity"
                                       class="no-spinner w-16 h-10 px-2 border-0 bg-surface text-center text-sm font-bold text-ink tabular-nums focus:ring-0 focus:outline-none"
                                       required>
                                <button type="button"
                                        @click="buyQty = Math.min(Math.max(1, Math.floor(Number(selectedProduct.available_quantity || 1))), Number(buyQty || 1) + 1)"
                                        :disabled="Number(buyQty || 1) >= Math.max(1, Math.floor(Number(selectedProduct.available_quantity || 1)))"
                                        aria-label="Tambah jumlah"
                                        class="w-10 h-10 bg-ground/60 border-l border-line text-ink flex items-center justify-center hover:bg-brand-soft hover:text-brand disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer transition-colors">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-ink-muted uppercase mb-1">Alamat Pengiriman</label>
                            <textarea name="delivery_address" x-model="deliveryAddress" rows="2" class="w-full px-4 py-2 rounded-xl border border-line text-xs" required></textarea>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-ink-muted uppercase mb-1">Catatan Pengiriman (Opsional)</label>
                            <textarea name="delivery_notes" x-model="deliveryNotes" rows="2" placeholder="Patokan rumah, warna pagar, pesan untuk penerima..." class="w-full px-4 py-2 rounded-xl border border-line text-xs"></textarea>
                        </div>
                        @include('partials.payment-methods')
                        <div class="rounded-2xl border border-line bg-ground/70 p-3.5 space-y-2 text-xs">
                            <div class="font-bold text-ink text-[11px] uppercase tracking-wider">Rincian Pembayaran</div>
                            <div class="flex justify-between text-ink-muted">
                                <span>Subtotal Pesanan</span>
                                <span class="tabular-nums font-semibold text-ink" x-text="'Rp ' + (Number(buyQty || 0) * Number(selectedProduct.price_per_unit)).toLocaleString('id-ID')"></span>
                            </div>
                            <div class="flex justify-between text-ink-muted">
                                <span>Subtotal Pengiriman</span>
                                <span class="tabular-nums font-semibold text-brand">Rp 0</span>
                            </div>
                            <div class="flex justify-between text-ink-muted">
                                <span>Biaya Layanan</span>
                                <span class="tabular-nums font-semibold text-ink">Rp 0</span>
                            </div>
                            <div class="pt-2 border-t border-line flex justify-between items-center font-bold text-ink">
                                <span>Total Pembayaran</span>
                                <span class="text-base font-extrabold text-brand tabular-nums" x-text="'Rp ' + (Number(buyQty || 0) * Number(selectedProduct.price_per_unit)).toLocaleString('id-ID')"></span>
                            </div>
                        </div>
                    </div>

                    <div class="shrink-0 px-5 py-3.5 border-t border-line/80 bg-surface flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="text-[11px] text-ink-muted font-semibold">Total Pembayaran</div>
                            <div class="font-display font-extrabold text-base text-brand tabular-nums" x-text="'Rp ' + (Number(buyQty || 0) * Number(selectedProduct.price_per_unit)).toLocaleString('id-ID')"></div>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <button type="button" @click="buyModal = false" class="px-4 py-2 rounded-full text-xs font-bold bg-ground hover:bg-slate-200/70 text-ink cursor-pointer">Batal</button>
                            <button type="submit" :disabled="loading" class="px-5 py-2.5 rounded-full text-xs font-bold text-white bg-brand hover:bg-brand-hover cursor-pointer disabled:opacity-60">
                                <span x-text="loading ? 'Memproses...' : 'Buat Pesanan'"></span>
                            </button>
                        </div>
                    </div>
                </form>
            </template>
        </div>
    </div>

    <!-- MODAL 3: KERANJANG BELANJA (localStorage) -->
    <div x-show="cartModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4" role="dialog" aria-modal="true">
        <div @click="cartModal = false" class="fixed inset-0 bg-ink/45 backdrop-blur-xs"></div>
        <div x-show="cartModal" x-transition
             class="relative bg-surface rounded-3xl border border-line shadow-2xl w-full max-w-2xl max-h-[90vh] flex flex-col overflow-hidden">
            <div class="shrink-0 px-5 py-4 border-b border-line/80 flex items-center justify-between gap-3 bg-surface">
                <div class="flex items-center gap-2 min-w-0">
                    <h3 class="font-display font-extrabold text-base text-ink truncate">Keranjang Belanja Saya</h3>
                    <span x-show="cartTypeCount > 0" x-text="cartTypeCount + ' item'"
                          class="px-2 py-0.5 rounded-full bg-brand-soft text-brand text-[11px] font-bold shrink-0"></span>
                </div>
                <button type="button" @click="cartModal = false"
                        class="w-8 h-8 rounded-full hover:bg-ground text-ink-muted hover:text-ink flex items-center justify-center font-bold text-xl cursor-pointer shrink-0"
                        aria-label="Tutup keranjang">&times;</button>
            </div>

            <div class="flex-1 min-h-0 overflow-y-auto px-4 sm:px-5 py-4 space-y-4">
                <template x-if="cartItems.length === 0">
                    <div class="py-12 text-center space-y-3">
                        <div class="w-14 h-14 rounded-2xl bg-brand-soft text-brand mx-auto flex items-center justify-center">
                            <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272M6 20.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm12.75 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0z" />
                            </svg>
                        </div>
                        <div>
                            <p class="text-sm font-bold text-ink">Keranjang Anda masih kosong</p>
                            <p class="text-xs text-ink-muted mt-1">Jelajahi hasil panen segar di katalog lalu tambahkan produk ke keranjang.</p>
                        </div>
                        <button type="button" @click="cartModal = false; switchTab('marketplace')"
                                class="px-5 py-2 rounded-full bg-brand hover:bg-brand-hover text-white text-xs font-bold cursor-pointer">
                            Lihat Katalog
                        </button>
                    </div>
                </template>

                <template x-if="cartItems.length > 0">
                    <div class="space-y-3.5">
                        <!-- Select All Bar -->
                        <div class="px-3.5 py-2.5 rounded-2xl bg-ground border border-line/70 flex items-center justify-between gap-2 text-xs">
                            <label class="inline-flex items-center gap-2.5 font-bold text-ink cursor-pointer select-none">
                                <input type="checkbox"
                                       :checked="allCartChecked"
                                       @change="toggleAllCart($event.target.checked)"
                                       class="w-4 h-4 rounded border-line text-brand focus:ring-brand cursor-pointer">
                                <span>Pilih Semua (<span x-text="cartItems.length"></span>)</span>
                            </label>
                            <span class="text-[11px] font-semibold text-ink-muted" x-text="checkedCartItems.length + ' terpilih'"></span>
                        </div>

                        <!-- Grouped by Seller -->
                        <template x-for="group in cartGroups" :key="group.seller_id">
                            <div class="rounded-2xl border border-line/80 bg-surface overflow-hidden">
                                <div class="px-3.5 py-2.5 bg-ground/70 border-b border-line/70 flex items-center justify-between gap-2">
                                    <label class="inline-flex items-center gap-2.5 min-w-0 cursor-pointer select-none">
                                        <input type="checkbox"
                                               :checked="group.items.every(i => i.checked)"
                                               @change="toggleCartSeller(group.seller_id, $event.target.checked)"
                                               class="w-4 h-4 rounded border-line text-brand focus:ring-brand cursor-pointer shrink-0">
                                        <svg class="w-4 h-4 text-brand shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 21v-7.5a.75.75 0 01.75-.75h3a.75.75 0 01.75.75V21m-4.5 0H2.36m11.14 0H18m0 0h3.64m-1.39 0V9.349m-16.5 11.65V9.35" />
                                        </svg>
                                        <span class="font-display font-bold text-xs text-ink truncate" x-text="group.seller_name"></span>
                                    </label>
                                    <span x-show="group.seller_city" x-text="group.seller_city" class="text-[11px] text-ink-muted shrink-0 truncate max-w-[110px]"></span>
                                </div>

                                <div class="divide-y divide-line/60">
                                    <template x-for="item in group.items" :key="item.id">
                                        <div class="p-3 sm:p-3.5 flex items-start gap-2.5 sm:gap-3">
                                            <input type="checkbox"
                                                   :checked="item.checked"
                                                   @change="toggleCartItem(item.id, $event.target.checked)"
                                                   class="mt-1 w-4 h-4 rounded border-line text-brand focus:ring-brand cursor-pointer shrink-0">

                                            <div class="w-16 h-12 rounded-xl bg-ground overflow-hidden border border-line/60 shrink-0">
                                                <template x-if="item.image_url">
                                                    <img :src="item.image_url" :alt="item.title" class="w-full h-full object-cover">
                                                </template>
                                                <template x-if="!item.image_url">
                                                    <div class="w-full h-full bg-brand-soft text-brand flex items-center justify-center">
                                                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909" />
                                                        </svg>
                                                    </div>
                                                </template>
                                            </div>

                                            <div class="flex-1 min-w-0 space-y-1.5">
                                                <div class="flex items-start justify-between gap-2">
                                                    <div class="min-w-0">
                                                        <div class="font-bold text-xs text-ink line-clamp-1" x-text="item.title"></div>
                                                        <div class="text-[11px] text-ink-muted">
                                                            <span x-text="'Rp ' + Number(item.price || 0).toLocaleString('id-ID') + '/' + (item.unit || 'kg')"></span>
                                                        </div>
                                                    </div>
                                                    <button type="button" @click="removeCartItem(item.id)"
                                                            class="text-[11px] font-bold text-coral hover:underline cursor-pointer shrink-0">
                                                        Hapus
                                                    </button>
                                                </div>

                                                <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                                                    <div class="inline-flex items-center gap-1">
                                                        <button type="button"
                                                                @click="updateCartQty(item.id, Number(item.qty || 1) - 1)"
                                                                class="w-7 h-7 rounded-full bg-ground border border-line text-ink font-bold text-xs hover:bg-brand-soft hover:text-brand cursor-pointer">-</button>
                                                        <input type="number"
                                                               :value="item.qty"
                                                               @change="updateCartQty(item.id, $event.target.value); $event.target.value = Math.min(Math.max(1, Number(item.stock || 1)), Math.max(1, Number($event.target.value || 1)))"
                                                               min="1"
                                                               :max="Math.max(1, Number(item.stock || 1))"
                                                               class="w-12 px-1.5 py-1 rounded-lg border border-line text-center text-xs font-bold tabular-nums">
                                                        <button type="button"
                                                                @click="updateCartQty(item.id, Number(item.qty || 1) + 1)"
                                                                class="w-7 h-7 rounded-full bg-ground border border-line text-ink font-bold text-xs hover:bg-brand-soft hover:text-brand cursor-pointer">+</button>
                                                        <span class="text-[11px] text-ink-muted ml-1" x-text="item.unit || 'kg'"></span>
                                                    </div>

                                                    <div class="font-display font-extrabold text-xs sm:text-sm text-brand tabular-nums">
                                                        <span x-text="'Rp ' + (Number(item.price || 0) * Number(item.qty || 0)).toLocaleString('id-ID')"></span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>
                </template>
            </div>

            <div class="shrink-0 px-4 sm:px-5 py-3.5 border-t border-line/80 bg-surface flex flex-wrap items-center justify-between gap-3">
                <div class="min-w-0">
                    <div class="text-[11px] font-semibold text-ink-muted">
                        Total Terpilih (<span x-text="checkedCartItems.length"></span>)
                    </div>
                    <div class="font-display font-extrabold text-base sm:text-lg text-brand tabular-nums"
                         x-text="'Rp ' + Number(checkedCartTotal || 0).toLocaleString('id-ID')"></div>
                </div>
                <div class="flex items-center gap-2 ml-auto">
                    <button type="button" @click="cartModal = false" class="px-4 py-2 rounded-full text-xs font-bold bg-ground hover:bg-slate-200/70 text-ink cursor-pointer">Tutup</button>
                    <button type="button"
                            @click="openCheckoutSummary()"
                            :disabled="checkedCartItems.length === 0"
                            class="px-5 py-2 rounded-full text-xs font-bold text-white bg-brand hover:bg-brand-hover cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                        Checkout (<span x-text="checkedCartItems.length"></span>)
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL 4: RINGKASAN CHECKOUT & PEMBAYARAN -->
    <div x-show="checkoutSummaryModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4" role="dialog" aria-modal="true">
        <div @click="checkoutSummaryModal = false" class="fixed inset-0 bg-ink/45 backdrop-blur-xs"></div>
        <div x-show="checkoutSummaryModal" x-transition
             class="relative bg-surface rounded-3xl border border-line shadow-2xl w-full max-w-lg max-h-[90vh] flex flex-col overflow-hidden">
            <div class="shrink-0 px-5 py-4 border-b border-line/80 flex items-center justify-between gap-3 bg-surface">
                <h3 class="font-display font-extrabold text-base text-ink">Ringkasan Checkout</h3>
                <button type="button" @click="checkoutSummaryModal = false"
                        class="w-8 h-8 rounded-full hover:bg-ground text-ink-muted hover:text-ink flex items-center justify-center font-bold text-xl cursor-pointer shrink-0"
                        aria-label="Tutup ringkasan checkout">&times;</button>
            </div>

            <form action="{{ route('farmbridge.cart.checkout') }}" method="POST"
                  class="flex flex-col flex-1 min-h-0 overflow-hidden"
                  x-data="{ loading: false }" @submit="loading = true">
                @csrf
                <input type="hidden" name="_tab" value="my_activity">
                <template x-for="(item, idx) in checkedCartItems" :key="'chk_in_' + item.id">
                    <div>
                        <input type="hidden" :name="`items[${idx}][product_id]`" :value="item.id">
                        <input type="hidden" :name="`items[${idx}][quantity]`" :value="item.qty">
                    </div>
                </template>

                <div class="flex-1 min-h-0 overflow-y-auto px-5 py-4 space-y-4">
                    <div class="space-y-3">
                        <template x-for="group in checkedCartGroups" :key="'sum_' + group.seller_id">
                            <div class="rounded-2xl border border-line/80 p-3.5 space-y-2.5 bg-ground/50">
                                <div class="text-xs font-display font-bold text-ink flex items-center justify-between gap-2">
                                    <span x-text="group.seller_name" class="truncate"></span>
                                    <span x-show="group.seller_city" x-text="group.seller_city" class="text-[11px] font-normal text-ink-muted shrink-0"></span>
                                </div>
                                <div class="divide-y divide-line/60">
                                    <template x-for="item in group.items" :key="'sum_item_' + item.id">
                                        <div class="py-2 flex items-center justify-between gap-2 text-xs">
                                            <div class="min-w-0">
                                                <div class="font-bold text-ink truncate" x-text="item.title"></div>
                                                <div class="text-[11px] text-ink-muted" x-text="item.qty + ' ' + (item.unit || 'kg') + ' × Rp ' + Number(item.price || 0).toLocaleString('id-ID')"></div>
                                            </div>
                                            <strong class="text-ink tabular-nums shrink-0" x-text="'Rp ' + (Number(item.price || 0) * Number(item.qty || 0)).toLocaleString('id-ID')"></strong>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold text-ink-muted uppercase mb-1">Alamat Pengiriman</label>
                        <textarea name="delivery_address" x-model="deliveryAddress" rows="2" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required></textarea>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-ink-muted uppercase mb-1">Catatan Pengiriman (Opsional)</label>
                        <textarea name="delivery_notes" x-model="deliveryNotes" rows="2" placeholder="Patokan rumah, warna pagar, pesan untuk penerima..." class="w-full px-3.5 py-2 rounded-xl border border-line text-xs"></textarea>
                    </div>

                    @include('partials.payment-methods')

                    <div class="rounded-2xl border border-line bg-ground/70 p-3.5 space-y-2 text-xs">
                        <div class="font-bold text-ink text-[11px] uppercase tracking-wider">Rincian Pembayaran</div>
                        <div class="flex justify-between text-ink-muted">
                            <span>Subtotal Pesanan (<span x-text="checkedCartItems.length"></span> item)</span>
                            <span class="tabular-nums font-semibold text-ink" x-text="'Rp ' + Number(checkedCartTotal || 0).toLocaleString('id-ID')"></span>
                        </div>
                        <div class="flex justify-between text-ink-muted">
                            <span>Subtotal Pengiriman</span>
                            <span class="tabular-nums font-semibold text-brand">Rp 0</span>
                        </div>
                        <div class="flex justify-between text-ink-muted">
                            <span>Biaya Layanan</span>
                            <span class="tabular-nums font-semibold text-ink">Rp 0</span>
                        </div>
                        <div class="pt-2 border-t border-line flex justify-between items-center font-bold text-ink">
                            <span>Total Pembayaran</span>
                            <span class="text-base font-extrabold text-brand tabular-nums" x-text="'Rp ' + Number(checkedCartTotal || 0).toLocaleString('id-ID')"></span>
                        </div>
                    </div>
                </div>

                <div class="shrink-0 px-5 py-3.5 border-t border-line/80 bg-surface flex items-center justify-between gap-2">
                    <button type="button" @click="checkoutSummaryModal = false; cartModal = true"
                            class="px-4 py-2 rounded-full text-xs font-bold bg-ground hover:bg-slate-200/70 text-ink cursor-pointer">
                        &larr; Keranjang
                    </button>
                    <button type="submit" :disabled="loading || checkedCartItems.length === 0"
                            class="px-5 py-2.5 rounded-full text-xs font-bold text-white bg-brand hover:bg-brand-hover cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                        <span x-text="loading ? 'Memproses...' : 'Buat Pesanan'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 5: BUAT PERMINTAAN KOLEKTIF -->
    <div x-show="newDemandModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4" role="dialog" aria-modal="true"
         x-data="{
            demandCommodity: 'Cabai Merah Keriting',
            demandUnit: 'kg',
            demandQty: 10,
            demandLoc: @js($currentUser?->buyerProfile?->address ?? 'Gudang Sentral Dapur Sunda, Bandung'),
            priceMap: @js(collect($latestCommodityPrices ?? [])->mapWithKeys(fn($v) => [strtolower($v['name']) => $v['price']])),
            get marketPrice() { return this.priceMap[(this.demandCommodity || '').trim().toLowerCase()] ?? 15000; },
            get shippingCost() {
                const loc = (this.demandLoc || '').toLowerCase();
                let ship = (loc.includes('bandung') || loc.includes('cimahi') || loc.includes('lembang')) ? 1500 : ((loc.includes('jakarta') || loc.includes('bogor')) ? 2000 : 2500);
                if (Number(this.demandQty || 0) >= 1000) ship = Math.max(1200, ship - 300);
                return ship;
            },
            get systemPrice() { return Number(this.marketPrice) + Number(this.shippingCost); }
         }">
        <div @click="newDemandModal = false" class="fixed inset-0 bg-ink/45 backdrop-blur-xs"></div>
        <div x-show="newDemandModal" x-transition
             class="relative bg-surface rounded-3xl border border-line shadow-2xl w-full max-w-md max-h-[90vh] flex flex-col overflow-hidden">
            <div class="shrink-0 px-5 py-4 border-b border-line/80 flex items-center justify-between gap-3 bg-surface">
                <h3 class="font-display font-extrabold text-base text-ink">Buat Permintaan Kolektif</h3>
                <button type="button" @click="newDemandModal = false"
                        class="w-8 h-8 rounded-full hover:bg-ground text-ink-muted hover:text-ink flex items-center justify-center font-bold text-xl cursor-pointer shrink-0"
                        aria-label="Tutup">&times;</button>
            </div>
            <form action="{{ route('farmbridge.create-demand') }}" method="POST"
                  class="flex flex-col flex-1 min-h-0 overflow-hidden"
                  x-data="{ loading: false }" @submit="loading = true">
                @csrf
                <div class="flex-1 min-h-0 overflow-y-auto px-5 py-4 space-y-3">
                    <div class="grid grid-cols-3 gap-2">
                        <div class="col-span-2">
                            <label class="block text-[11px] font-bold text-ink-muted uppercase mb-1">Komoditas</label>
                            <input type="text" name="commodity_name" x-model="demandCommodity" list="commodity_suggestions" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-ink-muted uppercase mb-1">Satuan</label>
                            <input type="text" name="commodity_unit" x-model="demandUnit" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs">
                        </div>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-ground/70 border border-line/80 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <label class="block text-[11px] font-bold text-ink-muted uppercase">Jumlah (<span x-text="demandUnit || 'kg'"></span>)</label>
                            <span class="text-[11px] text-ink-muted">Minimal 10 <span x-text="demandUnit || 'kg'"></span></span>
                        </div>
                        <div class="inline-flex items-center rounded-xl border border-line bg-surface overflow-hidden shrink-0 shadow-2xs">
                            <button type="button"
                                    @click="demandQty = Math.max(10, Number(demandQty || 10) - 1)"
                                    :disabled="Number(demandQty || 10) <= 10"
                                    aria-label="Kurangi jumlah kolektif"
                                    class="w-10 h-10 bg-ground/60 border-r border-line text-ink flex items-center justify-center hover:bg-brand-soft hover:text-brand disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer transition-colors">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14" />
                                </svg>
                            </button>
                            <input type="number"
                                   name="required_quantity"
                                   x-model.number="demandQty"
                                   @change="demandQty = Math.max(10, Math.floor(Number(demandQty || 10)))"
                                   min="10"
                                   class="no-spinner w-16 h-10 px-2 border-0 bg-surface text-center text-sm font-bold text-ink tabular-nums focus:ring-0 focus:outline-none"
                                   required>
                            <button type="button"
                                    @click="demandQty = Math.max(10, Number(demandQty || 10)) + 1"
                                    aria-label="Tambah jumlah kolektif"
                                    class="w-10 h-10 bg-ground/60 border-l border-line text-ink flex items-center justify-center hover:bg-brand-soft hover:text-brand cursor-pointer transition-colors">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14" />
                                </svg>
                            </button>
                        </div>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-ink-muted uppercase mb-1">Tanggal Dibutuhkan</label>
                        <input type="date" name="needed_date" value="{{ now()->addDays(7)->toDateString() }}" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-ink-muted uppercase mb-1">Alamat Tujuan</label>
                        <textarea name="delivery_location" x-model="demandLoc" rows="2" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required></textarea>
                    </div>
                    @include('partials.payment-methods')
                    <div class="p-3 rounded-2xl bg-brand-soft text-brand text-xs flex justify-between font-bold">
                        <span>Estimasi Dana Escrow</span>
                        <span x-text="'Rp ' + (Number(systemPrice) * Number(demandQty || 0)).toLocaleString('id-ID')"></span>
                    </div>
                </div>
                <div class="shrink-0 px-5 py-3.5 border-t border-line/80 bg-surface flex justify-end gap-2">
                    <button type="button" @click="newDemandModal = false" class="px-4 py-2 rounded-full text-xs font-bold bg-ground hover:bg-slate-200/70 text-ink cursor-pointer">Batal</button>
                    <button type="submit" :disabled="loading" class="px-5 py-2 rounded-full text-xs font-bold text-white bg-brand hover:bg-brand-hover cursor-pointer disabled:opacity-60">
                        <span x-text="loading ? 'Memproses...' : 'Simpan'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 6: KONFIRMASI BATALKAN PESANAN (IYA / TIDAK) -->
    <div x-show="cancelOrderModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4" role="dialog" aria-modal="true">
        <div @click="cancelOrderModal = false" class="fixed inset-0 bg-ink/45 backdrop-blur-xs"></div>
        <div x-show="cancelOrderModal" x-transition
             class="relative bg-surface rounded-3xl border border-line shadow-2xl w-full max-w-sm max-h-[90vh] flex flex-col overflow-hidden">
            <div class="shrink-0 px-5 py-4 border-b border-line/80 flex items-center justify-between gap-3 bg-surface">
                <h3 class="font-display font-extrabold text-base text-ink">Konfirmasi Pembatalan</h3>
                <button type="button" @click="cancelOrderModal = false"
                        class="w-8 h-8 rounded-full hover:bg-ground text-ink-muted hover:text-ink flex items-center justify-center font-bold text-xl cursor-pointer shrink-0"
                        aria-label="Tutup">&times;</button>
            </div>
            <template x-if="cancelOrderTarget">
                <form action="{{ route('farmbridge.cancel-order-item') }}" method="POST"
                      class="flex flex-col flex-1 min-h-0 overflow-hidden"
                      x-data="{ loading: false }" @submit="loading = true">
                    @csrf
                    <input type="hidden" name="order_item_id" :value="cancelOrderTarget.id">
                    <input type="hidden" name="_tab" value="my_activity">

                    <div class="flex-1 min-h-0 overflow-y-auto px-5 py-4 space-y-3 text-xs">
                        <div class="w-11 h-11 rounded-2xl bg-coral-soft text-coral flex items-center justify-center mx-auto">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                            </svg>
                        </div>
                        <p class="text-center font-bold text-sm text-ink">
                            Apakah Anda yakin ingin membatalkan pesanan ini?
                        </p>
                        <div class="rounded-2xl bg-ground p-3.5 space-y-1 border border-line/70">
                            <div class="font-bold text-ink" x-text="cancelOrderTarget.title"></div>
                            <div class="text-ink-muted" x-text="cancelOrderTarget.order_code + ' · Rp ' + Number(cancelOrderTarget.subtotal || 0).toLocaleString('id-ID')"></div>
                        </div>
                    </div>

                    <div class="shrink-0 px-5 py-3.5 border-t border-line/80 bg-surface grid grid-cols-2 gap-2.5">
                        <button type="button"
                                @click="cancelOrderModal = false"
                                class="w-full py-2.5 px-4 rounded-full text-xs font-bold bg-ground hover:bg-slate-200/70 text-ink border border-line cursor-pointer">
                            Tidak
                        </button>
                        <button type="submit"
                                :disabled="loading"
                                class="w-full py-2.5 px-4 rounded-full text-xs font-bold text-white bg-coral hover:bg-red-700 cursor-pointer disabled:opacity-60">
                            <span x-text="loading ? 'Memproses...' : 'Iya'"></span>
                        </button>
                    </div>
                </form>
            </template>
        </div>
    </div>
</body>
</html>
