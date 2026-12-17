@php
    $buyerBusinessName = $currentUser?->buyerProfile?->business_name ?: ($currentUser?->name ?? 'Buyer');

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

    $productsMap = collect($products ?? [])->mapWithKeys(function ($prod) {
        return [
            $prod->id => [
                'id' => $prod->id,
                'title' => $prod->title,
                'description' => $prod->description,
                'price_per_unit' => (float) $prod->price_per_unit,
                'available_quantity' => (float) $prod->available_quantity,
                'image_url' => $prod->image_path ? asset($prod->image_path) : '',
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
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FarmBridge — Buyer</title>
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
          activeTab: '{{ $initialTab ?? session('active_tab', 'marketplace') }}',
          mobileSidebarOpen: false,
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
          selectedProduct: null,
          buyQty: 10,
          cartItems: [],
          deliveryAddress: @js($currentUser?->buyerProfile?->address ?? 'Jl. Merdeka No. 10, Bandung'),
          deliveryNotes: '',
          navPillTop: 14,
          navPillHeight: 40,
          init() {
              if (window.FarmBridgeCartStorage) {
                  const checkedOutIds = @js(session('checked_out_product_ids', []));
                  if (Array.isArray(checkedOutIds) && checkedOutIds.length > 0) {
                      window.FarmBridgeCartStorage.removeItems(checkedOutIds);
                  }
                  this.cartItems = window.FarmBridgeCartStorage.syncWithCatalog(window.__FB_PRODUCTS || {});
              }
              this.$nextTick(() => {
                  this.updateNavPill(this.activeTab);
                  if (document.fonts && document.fonts.ready) {
                      document.fonts.ready.then(() => this.updateNavPill(this.activeTab));
                  }
              });
              window.addEventListener('resize', () => this.updateNavPill(this.activeTab), { passive: true });
          },
          updateNavPill(tab) {
              const el = this.$refs['nav_' + tab];
              if (el) {
                  this.navPillTop = el.offsetTop;
                  this.navPillHeight = el.offsetHeight;
              }
          },
          switchTab(tab) {
              if (tab === 'collective') {
                  this.selectedDemandView = null;
              }
              this.activeTab = tab;
              this.mobileSidebarOpen = false;
              this.$nextTick(() => this.updateNavPill(tab));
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
              const initialQty = qty !== undefined ? Number(qty) : Math.min(10, maxStock);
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
                  window.dispatchEvent(new CustomEvent('fb-toast', { detail: { type: 'error', message: p.title + ' is out of stock.' } }));
              } else if (res.status === 'max_reached') {
                  window.dispatchEvent(new CustomEvent('fb-toast', { detail: { type: 'warning', message: 'Maximum available stock reached for ' + p.title + '.' } }));
              } else if (res.status === 'updated') {
                  window.dispatchEvent(new CustomEvent('fb-toast', { detail: { type: 'success', message: 'Updated quantity in cart: ' + p.title + ' (' + res.qty + ' ' + p.unit + ').' } }));
              } else {
                  window.dispatchEvent(new CustomEvent('fb-toast', { detail: { type: 'success', message: 'Added to cart: ' + p.title + '.' } }));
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
                          seller_name: item.seller_name || 'Partner Farmer',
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
                          seller_name: item.seller_name || 'Partner Farmer',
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
          closeAllModals() {
              this.detailModal = false;
              this.buyModal = false;
              this.cartModal = false;
              this.checkoutSummaryModal = false;
              this.newDemandModal = false;
          },
          get pageTitle() {
              const titles = {
                  marketplace: 'Marketplace',
                  collective: 'Collective',
                  smart_matching: 'Match',
                  prices: 'Prices',
                  chat: 'Chat',
                  my_activity: 'History'
              };
              return titles[this.activeTab] || 'Marketplace';
          }
      }"
      @keydown.escape.window="closeAllModals(); avatarMenuOpen = false; mobileSidebarOpen = false">

    @include('partials.toast')

    <div class="min-h-screen flex">
        <!-- Mobile Drawer Backdrop -->
        <div x-show="mobileSidebarOpen" x-cloak @click="mobileSidebarOpen = false"
             class="fixed inset-0 bg-ink/40 backdrop-blur-xs z-40 lg:hidden"></div>

        <!-- Sidebar Tunggal Berlabel Teks + Ikon Heroicons Konsisten -->
        <aside :class="mobileSidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
               class="fixed lg:sticky top-0 left-0 z-50 lg:z-30 h-screen supports-[height:100dvh]:h-[100dvh] w-64 max-w-[85vw] bg-surface border-r border-line/80 flex flex-col transition-transform duration-200 ease-out shrink-0">
            <!-- Brand Header -->
            <div class="h-16 px-5 border-b border-line/70 flex items-center justify-between gap-2 shrink-0">
                <a href="{{ route('farmbridge.index') }}" class="flex items-center gap-2.5 min-w-0">
                    <div class="w-9 h-9 rounded-2xl bg-brand text-white flex items-center justify-center shadow-xs shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 21c-4.97 0-9-4.03-9-9 0-4.97 4.03-9 9-9 4.97 0 9 4.03 9 9 0 1.66-.45 3.22-1.24 4.56M12 21c0-4.5 3.5-8 8-8M12 21V9" />
                        </svg>
                    </div>
                    <span class="font-display font-extrabold text-lg tracking-tight text-ink truncate">Farm<span class="text-brand">Bridge</span></span>
                </a>
                <button type="button" @click="mobileSidebarOpen = false"
                        class="lg:hidden p-1.5 rounded-xl text-ink-muted hover:text-ink hover:bg-ground cursor-pointer"
                        aria-label="Close menu">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Menu Sidebar (1 Sumber Navigasi + Indikator Geser Smooth) -->
            <nav aria-label="Main Menu" class="relative flex-1 overflow-y-auto p-3.5 space-y-1.5">
                <!-- Sliding Active Indicator (#075C46) -->
                <div class="absolute left-3.5 right-3.5 rounded-2xl bg-brand shadow-xs pointer-events-none transition-all duration-300 ease-[cubic-bezier(0.22,1,0.36,1)]"
                     :style="`top: ${navPillTop}px; height: ${navPillHeight}px;`"></div>

                <button type="button" x-ref="nav_marketplace" @click="switchTab('marketplace')"
                        :class="activeTab === 'marketplace' ? 'text-white' : 'text-ink-muted hover:text-ink hover:bg-ground/80'"
                        class="relative z-10 w-full px-3.5 py-2.5 rounded-2xl text-xs font-bold flex items-center justify-between gap-2 transition-colors duration-200 cursor-pointer active:scale-[0.98]">
                    <span class="inline-flex items-center gap-3 min-w-0">
                        <svg class="w-5 h-5 shrink-0 transition-transform duration-200" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 21v-7.5a.75.75 0 01.75-.75h3a.75.75 0 01.75.75V21m-4.5 0H2.36m11.14 0H18m0 0h3.64m-1.39 0V9.349m-16.5 11.65V9.35m0 0a3.001 3.001 0 003.75-.615A2.993 2.993 0 009.75 9.75c.896 0 1.7-.393 2.25-1.016a2.993 2.993 0 002.25 1.016c.896 0 1.7-.393 2.25-1.016a3.001 3.001 0 003.75.614" />
                        </svg>
                        <span class="truncate">Marketplace</span>
                    </span>
                </button>

                <button type="button" x-ref="nav_collective" @click="switchTab('collective')"
                        :class="activeTab === 'collective' ? 'text-white' : 'text-ink-muted hover:text-ink hover:bg-ground/80'"
                        class="relative z-10 w-full px-3.5 py-2.5 rounded-2xl text-xs font-bold flex items-center justify-between gap-2 transition-colors duration-200 cursor-pointer active:scale-[0.98]">
                    <span class="inline-flex items-center gap-3 min-w-0">
                        <svg class="w-5 h-5 shrink-0 transition-transform duration-200" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0zm6 3a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0zm-13.5 0a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z" />
                        </svg>
                        <span class="truncate">Collective</span>
                    </span>
                    @if($openDemandsCount > 0)
                        <span :class="activeTab === 'collective' ? 'bg-white/20 text-white' : 'bg-brand-soft text-brand'"
                              class="px-2 py-0.5 rounded-full text-[10px] font-bold tabular-nums transition-colors duration-200">{{ $openDemandsCount }}</span>
                    @endif
                </button>

                <button type="button" x-ref="nav_smart_matching" @click="switchTab('smart_matching')"
                        :class="activeTab === 'smart_matching' ? 'text-white' : 'text-ink-muted hover:text-ink hover:bg-ground/80'"
                        class="relative z-10 w-full px-3.5 py-2.5 rounded-2xl text-xs font-bold flex items-center justify-between gap-2 transition-colors duration-200 cursor-pointer active:scale-[0.98]">
                    <span class="inline-flex items-center gap-3 min-w-0">
                        <svg class="w-5 h-5 shrink-0 transition-transform duration-200" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09z" />
                        </svg>
                        <span class="truncate">Match</span>
                    </span>
                    @if($smartMatchesCount > 0)
                        <span :class="activeTab === 'smart_matching' ? 'bg-white/20 text-white' : 'bg-violet-soft text-violet'"
                              class="px-2 py-0.5 rounded-full text-[10px] font-bold tabular-nums transition-colors duration-200">{{ $smartMatchesCount }}</span>
                    @endif
                </button>

                <button type="button" x-ref="nav_prices" @click="switchTab('prices')"
                        :class="activeTab === 'prices' ? 'text-white' : 'text-ink-muted hover:text-ink hover:bg-ground/80'"
                        class="relative z-10 w-full px-3.5 py-2.5 rounded-2xl text-xs font-bold flex items-center justify-between gap-2 transition-colors duration-200 cursor-pointer active:scale-[0.98]">
                    <span class="inline-flex items-center gap-3 min-w-0">
                        <svg class="w-5 h-5 shrink-0 transition-transform duration-200" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
                        </svg>
                        <span class="truncate">Prices</span>
                    </span>
                </button>

                <button type="button" x-ref="nav_chat" @click="switchTab('chat')"
                        :class="activeTab === 'chat' ? 'text-white' : 'text-ink-muted hover:text-ink hover:bg-ground/80'"
                        class="relative z-10 w-full px-3.5 py-2.5 rounded-2xl text-xs font-bold flex items-center justify-between gap-2 transition-colors duration-200 cursor-pointer active:scale-[0.98]">
                    <span class="inline-flex items-center gap-3 min-w-0">
                        <svg class="w-5 h-5 shrink-0 transition-transform duration-200" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 9.75a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 01-2.555-.337A5.972 5.972 0 015.41 20.97a5.969 5.969 0 01-.474-.065 4.48 4.48 0 00.978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25z" />
                        </svg>
                        <span class="truncate">Chat</span>
                    </span>
                    @if(($unreadChatCount ?? 0) > 0)
                        <span :class="activeTab === 'chat' ? 'bg-white/20 text-white' : 'bg-brand text-white'"
                              class="px-2 py-0.5 rounded-full text-[10px] font-bold tabular-nums transition-colors duration-200">{{ $unreadChatCount }}</span>
                    @endif
                </button>

                <button type="button" x-ref="nav_my_activity" @click="switchTab('my_activity')"
                        :class="activeTab === 'my_activity' ? 'text-white' : 'text-ink-muted hover:text-ink hover:bg-ground/80'"
                        class="relative z-10 w-full px-3.5 py-2.5 rounded-2xl text-xs font-bold flex items-center justify-between gap-2 transition-colors duration-200 cursor-pointer active:scale-[0.98]">
                    <span class="inline-flex items-center gap-3 min-w-0">
                        <svg class="w-5 h-5 shrink-0 transition-transform duration-200" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span class="truncate">History</span>
                    </span>
                </button>
            </nav>

            <!-- Sidebar Bottom: Today's Prices Card & Profile -->
            <div class="shrink-0 p-3.5 pt-2.5 border-t border-line/70 space-y-2.5 bg-surface">
                <!-- Today's Prices Card -->
                <button type="button" @click="switchTab('prices')"
                        class="w-full text-left p-3 rounded-2xl bg-ground/80 hover:bg-brand-soft/60 border border-line/80 hover:border-brand/30 transition-colors cursor-pointer group">
                    <div class="flex items-center justify-between gap-2 mb-2">
                        <span class="text-[11px] font-extrabold text-ink uppercase tracking-wide">Today's Prices</span>
                        <span class="text-[10px] font-bold text-brand group-hover:underline">Prices &rarr;</span>
                    </div>

                    @if($sidebarPrices->count() > 0)
                        <div class="space-y-1.5">
                            @foreach($sidebarPrices as $sp)
                                <div class="flex items-center justify-between gap-2 text-[11px]">
                                    <span class="text-ink-muted font-medium truncate">{{ $sp->name }}</span>
                                    <span class="inline-flex items-center gap-1 font-bold text-ink tabular-nums shrink-0">
                                        <span>Rp {{ number_format($sp->price, 0, ',', '.') }}/{{ $sp->unit }}</span>
                                        @if($sp->trend === 'up')
                                            <svg class="w-3 h-3 text-brand shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-label="Price up">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 15.75l7.5-7.5 7.5 7.5" />
                                            </svg>
                                        @elseif($sp->trend === 'down')
                                            <svg class="w-3 h-3 text-coral shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-label="Price down">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                                            </svg>
                                        @endif
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-[11px] text-ink-muted">No price data yet</p>
                    @endif
                </button>

                <!-- Profile Footer -->
                <div class="relative" @click.outside="avatarMenuOpen = false">
                    <div x-show="avatarMenuOpen" x-cloak x-transition
                         class="absolute bottom-full left-0 right-0 mb-2 bg-surface rounded-2xl border border-line shadow-xl py-1.5 z-30">
                        @if(Route::has('profile.edit'))
                            <a href="{{ route('profile.edit') }}"
                               class="px-3.5 py-2 text-xs font-semibold text-ink hover:bg-ground flex items-center gap-2.5 transition-colors">
                                <svg class="w-4 h-4 text-ink-muted shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                                </svg>
                                <span>Business Profile</span>
                            </a>
                        @endif
                        @if(Route::has('logout'))
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit"
                                        class="w-full px-3.5 py-2 text-xs font-bold text-coral hover:bg-coral-soft flex items-center gap-2.5 text-left transition-colors cursor-pointer">
                                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" />
                                    </svg>
                                    <span>Log Out</span>
                                </button>
                            </form>
                        @endif
                    </div>

                    <button type="button" @click="avatarMenuOpen = !avatarMenuOpen"
                            class="w-full p-2.5 rounded-2xl bg-ground/60 hover:bg-ground border border-line/70 flex items-center justify-between gap-2.5 text-left transition-colors cursor-pointer"
                            aria-label="Account menu" :aria-expanded="avatarMenuOpen">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-9 h-9 rounded-full bg-brand-soft border border-brand/20 text-brand flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <div class="font-display font-bold text-xs text-ink truncate">{{ $buyerBusinessName }}</div>
                                <div class="text-[11px] font-semibold text-ink-muted truncate">{{ ucfirst($currentUser?->role ?? 'buyer') }}</div>
                            </div>
                        </div>
                        <svg class="w-4 h-4 text-ink-muted shrink-0 transition-transform duration-200" :class="avatarMenuOpen ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 15.75l7.5-7.5 7.5 7.5" />
                        </svg>
                    </button>
                </div>
            </div>
        </aside>

        <!-- Right Workspace -->
        <div class="flex-1 min-w-0 flex flex-col">

            <!-- Top Bar: Left (Dynamic Title), Center (Search + Filter Icon), Right (Cart + Collective) -->
            <header class="sticky top-0 z-20 bg-surface/95 backdrop-blur-md border-b border-line/80 px-3 sm:px-6 py-3">
                <div class="max-w-7xl mx-auto flex flex-wrap lg:flex-nowrap items-center justify-between gap-2.5 sm:gap-3">
                    <!-- Left: Mobile Menu Button + Active Page Title -->
                    <div class="flex items-center gap-2.5 sm:gap-3 shrink-0 min-w-0">
                        <button type="button" @click="mobileSidebarOpen = true"
                                class="lg:hidden w-9 h-9 rounded-xl bg-ground border border-line text-ink flex items-center justify-center cursor-pointer shrink-0"
                                aria-label="Open menu">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                            </svg>
                        </button>
                        <h1 class="font-display font-extrabold text-base sm:text-xl text-ink tracking-tight truncate" x-text="pageTitle"></h1>
                    </div>

                    <!-- Center: Search Bar + Filter Icon Button -->
                    <div class="order-last lg:order-none w-full lg:w-auto lg:flex-1 lg:max-w-md flex items-center gap-2 min-w-0">
                        <form action="{{ route('farmbridge.index') }}" method="GET" class="flex-1 min-w-0 relative">
                            <input type="hidden" name="tab" value="marketplace">
                            @if(!empty($filters['commodity']))
                                <input type="hidden" name="commodity" value="{{ $filters['commodity'] }}">
                            @endif
                            @if(!empty($filters['sort']) && $filters['sort'] !== 'latest')
                                <input type="hidden" name="sort" value="{{ $filters['sort'] }}">
                            @endif
                            <svg class="w-4 h-4 text-ink-muted absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                            </svg>
                            <input type="text" name="q" value="{{ $filters['q'] ?? '' }}"
                                   placeholder="Search commodities or regions..."
                                   class="w-full pl-10 pr-4 py-2 rounded-full bg-ground border border-line/80 text-xs text-ink placeholder:text-ink-muted focus:bg-surface focus:ring-2 focus:ring-brand/25 focus:border-brand transition-all">
                        </form>
                        <button type="button" @click="openFilterBar()"
                                :class="showFilterBar ? 'bg-brand text-white border-brand' : 'bg-ground hover:bg-brand-soft text-ink hover:text-brand border-line/80'"
                                class="w-9 h-9 rounded-full border flex items-center justify-center shrink-0 transition-colors cursor-pointer"
                                aria-label="Toggle filters" title="Filter">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-9.75 0h9.75" />
                            </svg>
                        </button>
                    </div>

                    <!-- Right: Cart & + Collective -->
                    <div class="flex items-center gap-2 shrink-0 ml-auto lg:ml-0">
                        <button type="button" @click="cartModal = true"
                                class="inline-flex items-center gap-1.5 px-3 sm:px-3.5 py-2 rounded-full bg-ground hover:bg-brand-soft text-xs font-bold text-ink hover:text-brand border border-line/80 transition-colors cursor-pointer"
                                aria-label="Cart">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272M6 20.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm12.75 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0z" />
                            </svg>
                            <span class="hidden sm:inline">Cart</span>
                            <span x-show="cartTypeCount > 0" x-cloak x-text="cartTypeCount"
                                  class="px-1.5 py-0.5 rounded-full text-[10px] bg-brand text-white font-bold tabular-nums"></span>
                        </button>

                        <button type="button" @click="newDemandModal = true"
                                class="inline-flex items-center justify-center gap-1 w-9 h-9 min-[400px]:w-auto min-[400px]:h-auto min-[400px]:px-4 min-[400px]:py-2 rounded-full bg-brand hover:bg-brand-hover text-white text-xs font-bold shadow-xs transition-colors cursor-pointer shrink-0"
                                aria-label="Create Collective Demand">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                            </svg>
                            <span class="hide-under-400">Collective</span>
                        </button>
                    </div>
                </div>
            </header>

            <main class="flex-1 max-w-7xl w-full mx-auto px-3 sm:px-6 py-4 sm:py-5 space-y-5">

                @if($currentUser && !$currentUser->hasCompleteProfile())
                    <div class="px-4 py-3 rounded-2xl bg-surface border border-line flex items-center justify-between gap-3 text-xs">
                        <span class="font-semibold text-ink-muted">Delivery address is incomplete.</span>
                        <a href="{{ route('profile.edit') }}" class="px-3 py-1 rounded-full bg-brand text-white font-bold">Complete Profile</a>
                    </div>
                @endif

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
                            <h2 class="font-display font-extrabold text-lg sm:text-xl text-ink">Catalog</h2>
                            @if($hasActiveMarketFilters)
                                <a href="{{ route('farmbridge.index', ['tab' => 'marketplace']) }}"
                                   class="px-3 py-1 rounded-full bg-brand-soft text-brand text-xs font-bold whitespace-nowrap">Reset</a>
                            @endif
                        </div>

                        <!-- Commodity Category Chips (hidden scrollbar, horizontally scrollable) -->
                        <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-0.5">
                            <a href="{{ route('farmbridge.index', array_filter(['tab' => 'marketplace', 'q' => $filters['q'] ?? null, 'sort' => ($filters['sort'] ?? 'latest') !== 'latest' ? $filters['sort'] : null])) }}"
                               class="px-3.5 py-1.5 rounded-full text-xs font-bold whitespace-nowrap border transition-colors shrink-0 {{ empty($filters['commodity']) ? 'bg-brand text-white border-brand shadow-xs' : 'bg-ground text-ink border-line/80 hover:bg-brand-soft hover:text-brand' }}">
                                All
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
                            <option value="">All Commodities</option>
                            @foreach($commodities as $c)
                                <option value="{{ $c->id }}" {{ (string)($filters['commodity'] ?? '') === (string)$c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                            @endforeach
                        </select>
                        <select name="sort" class="px-3 py-2 rounded-xl border border-line bg-surface text-xs text-ink">
                            <option value="latest" {{ ($filters['sort'] ?? 'latest') === 'latest' ? 'selected' : '' }}>Latest</option>
                            <option value="price_asc" {{ ($filters['sort'] ?? '') === 'price_asc' ? 'selected' : '' }}>Lowest Price</option>
                            <option value="price_desc" {{ ($filters['sort'] ?? '') === 'price_desc' ? 'selected' : '' }}>Highest Price</option>
                        </select>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-brand hover:bg-brand-hover text-white font-bold text-xs cursor-pointer transition-colors">Apply</button>
                    </form>

                    <!-- Product Catalog Grid (4:3 Image Ratio) -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        @forelse($products as $prod)
                            <article class="group min-w-0 rounded-2xl border border-line/80 bg-surface overflow-hidden flex flex-col hover:border-brand/40 hover:shadow-sm transition-all">
                                <button type="button"
                                        @click="openProductDetail({{ $prod->id }})"
                                        class="relative w-full aspect-[4/3] bg-ground overflow-hidden block text-left cursor-pointer focus:outline-none">
                                    @if($prod->image_path)
                                        <img src="{{ asset($prod->image_path) }}" alt="{{ $prod->title }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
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
                                            <button type="button" disabled @click.stop class="w-full py-2 rounded-full text-xs font-bold bg-ground text-ink-muted cursor-not-allowed">Sold Out</button>
                                        @else
                                            <div class="grid grid-cols-2 gap-2">
                                                <button type="button"
                                                        @click.stop="addToCart({{ $prod->id }}, 1)"
                                                        class="w-full py-2 px-2 rounded-full text-xs font-bold bg-ground hover:bg-brand-soft text-ink hover:text-brand transition-colors cursor-pointer active:scale-[0.98]">
                                                    + Cart
                                                </button>
                                                <button type="button"
                                                        @click.stop="openBuyProduct({{ $prod->id }})"
                                                        class="w-full py-2 px-2 rounded-full text-xs font-bold bg-brand hover:bg-brand-hover text-white transition-colors cursor-pointer active:scale-[0.98]">
                                                    Buy Now
                                                </button>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </article>
                        @empty
                            <div class="sm:col-span-2 lg:col-span-3 py-12 text-center space-y-2">
                                <p class="text-xs font-semibold text-ink-muted">No matching products found.</p>
                                @if($hasActiveMarketFilters)
                                    <a href="{{ route('farmbridge.index', ['tab' => 'marketplace']) }}" class="inline-block px-4 py-1.5 rounded-full bg-brand text-white text-xs font-bold">Reset Filters</a>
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
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-brand-soft text-brand shrink-0">Collective Progress</span>
                                    <h3 class="font-display font-bold text-sm sm:text-base text-ink truncate">
                                        {{ $highlightDemand->commodity->name ?? 'Commodity' }}
                                    </h3>
                                </div>
                                <button type="button" @click="selectedDemandView = {{ $highlightDemand->id }}"
                                        class="text-xs font-bold text-brand hover:underline cursor-pointer shrink-0">
                                    View Details &rarr;
                                </button>
                            </div>

                            <div class="w-full h-2.5 bg-ground rounded-full overflow-hidden">
                                <div class="h-full bg-brand rounded-full transition-all" style="width: {{ $highlightPercent }}%"></div>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-ink-muted tabular-nums">
                                <span>
                                    Collected <strong class="text-ink">{{ number_format($highlightDemand->fulfilled_quantity, 0, ',', '.') }}</strong>
                                    of target <strong class="text-ink">{{ number_format($highlightDemand->required_quantity, 0, ',', '.') }} {{ $highlightDemand->commodity->unit ?? 'kg' }}</strong>
                                    (<strong class="text-brand">{{ $highlightPercent }}%</strong>)
                                </span>
                                @if($highlightDaysLeft !== null)
                                    <span class="font-semibold {{ $highlightDaysLeft < 0 ? 'text-coral' : ($highlightDaysLeft <= 2 ? 'text-amber' : 'text-ink-muted') }}">
                                        {{ $highlightDaysLeft < 0 ? 'Deadline ended' : ($highlightDaysLeft === 0 ? 'Time left: Today' : 'Time left: ' . $highlightDaysLeft . ' days left') }}
                                    </span>
                                @endif
                            </div>
                        </div>
                    @endif

                    <div class="bg-surface rounded-3xl border border-line/80 p-4 sm:p-6 shadow-[0_2px_10px_rgba(15,23,42,0.03)] space-y-5">
                        <div class="flex items-center justify-between gap-3">
                            <h2 class="font-display font-extrabold text-lg sm:text-xl text-ink">Collective Demands</h2>
                            <button type="button" @click="newDemandModal = true"
                                    class="px-4 py-1.5 rounded-full bg-brand hover:bg-brand-hover text-white font-bold text-xs cursor-pointer">
                                + Create
                            </button>
                        </div>

                        <!-- MASTER LIST -->
                        <div x-show="selectedDemandView === null" class="space-y-4">
                            <form action="{{ route('farmbridge.index') }}" method="GET" class="p-3 rounded-2xl bg-ground grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2 items-center">
                                <input type="hidden" name="tab" value="collective">
                                <input type="text" name="cq" value="{{ $filters['cq'] ?? '' }}" placeholder="Search commodity or city..." class="lg:col-span-2 px-3.5 py-2 rounded-xl border border-line bg-surface text-xs">
                                <select name="c_commodity" class="px-3 py-2 rounded-xl border border-line bg-surface text-xs">
                                    <option value="">Commodity</option>
                                    @foreach($commodities as $c)<option value="{{ $c->id }}" {{ (string)($filters['c_commodity'] ?? '') === (string)$c->id ? 'selected' : '' }}>{{ $c->name }}</option>@endforeach
                                </select>
                                <select name="c_status" class="px-3 py-2 rounded-xl border border-line bg-surface text-xs">
                                    <option value="">Status</option>
                                    <option value="open" {{ ($filters['c_status'] ?? '') === 'open' ? 'selected' : '' }}>Open</option>
                                    <option value="partially_fulfilled" {{ ($filters['c_status'] ?? '') === 'partially_fulfilled' ? 'selected' : '' }}>Partial</option>
                                    <option value="fulfilled" {{ ($filters['c_status'] ?? '') === 'fulfilled' ? 'selected' : '' }}>Fulfilled</option>
                                    <option value="expired" {{ ($filters['c_status'] ?? '') === 'expired' ? 'selected' : '' }}>Expired</option>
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
                                        $shortStatus = match($demand->status) { 'open' => 'Open', 'partially_fulfilled' => 'Partial', 'fulfilled' => 'Fulfilled', 'expired' => 'Expired', default => ucfirst($demand->status) };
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
                                                    <span class="shrink-0 font-semibold">{{ $daysToDeadline < 0 ? 'Ended' : ($daysToDeadline === 0 ? 'Today' : $daysToDeadline . ' days') }}</span>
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
                                    <div class="md:col-span-2 lg:col-span-3 py-10 text-center text-xs text-ink-muted">No demands yet.</div>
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
                                <button type="button" @click="selectedDemandView = null" class="text-xs font-bold text-brand hover:underline cursor-pointer">&larr; Back</button>

                                <div class="rounded-2xl border border-line/80 p-4 sm:p-5 space-y-5">
                                    <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-5">
                                        <div class="flex-1 space-y-3">
                                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                                <span class="px-2.5 py-0.5 rounded-full font-bold bg-wallet-soft text-wallet">{{ $demand->commodity->name }}</span>
                                                @if($demand->payment)
                                                    <span class="px-2.5 py-0.5 rounded-full font-bold bg-brand-soft text-brand">Escrow Paid</span>
                                                @else
                                                    <span class="px-2.5 py-0.5 rounded-full font-bold bg-coral-soft text-coral">Unpaid</span>
                                                @endif
                                            </div>
                                            <h3 class="font-display font-extrabold text-lg text-ink">{{ number_format($demand->required_quantity, 0, ',', '.') }} {{ $demand->commodity->unit }} {{ $demand->commodity->name }}</h3>
                                            <div class="text-xs text-ink-muted">{{ $demand->delivery_location }} · {{ \Carbon\Carbon::parse($demand->needed_date)->format('d M Y') }}</div>
                                            <div>
                                                <div class="flex justify-between text-xs mb-1 tabular-nums">
                                                    <span class="font-bold text-ink">{{ $percent }}%</span>
                                                    <span class="text-ink-muted">Remaining {{ number_format($remaining, 0, ',', '.') }} {{ $demand->commodity->unit }}</span>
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
                                                            <button type="submit" class="w-full py-2 rounded-full font-bold text-xs bg-violet-soft text-violet cursor-pointer">Find Farmers</button>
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
                                                            <button type="submit" class="w-full py-1.5 rounded-full font-semibold text-[11px] bg-surface border border-dashed border-slate-300 cursor-pointer">Simulate Deadline</button>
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
                                                $cBadgeLabel = match($item->status) { 'accepted', 'packing' => 'Packing', 'shipped' => 'Shipped', 'completed' => 'Completed', 'auto_cancelled' => 'AUTO-CANCELLED', 'cancelled' => 'Cancelled', default => ucfirst($item->status) };
                                            @endphp
                                            <div class="p-3.5 rounded-2xl bg-ground space-y-2.5 text-xs">
                                                <div class="flex flex-wrap items-center justify-between gap-2">
                                                    <div>
                                                        <strong class="text-ink">{{ $item->harvestPlan->farmer->name ?? 'Farmer' }}</strong>
                                                        <span class="text-ink-muted"> · {{ number_format($item->contributed_quantity, 0, ',', '.') }} {{ $demand->commodity->unit }} · {{ $cBadgeLabel }}</span>
                                                    </div>
                                                    @if($item->status === 'shipped' && $isDemandOwner)
                                                        <form action="{{ route('farmbridge.confirm-receipt') }}" method="POST" x-data="{ loading: false }" @submit="loading = true">
                                                            @csrf<input type="hidden" name="item_id" value="{{ $item->id }}">
                                                            <button type="submit" :disabled="loading" class="px-4 py-1.5 rounded-full text-xs font-bold text-white bg-brand cursor-pointer disabled:opacity-60">
                                                                <span x-text="loading ? '...' : 'Confirm Received'"></span>
                                                            </button>
                                                        </form>
                                                    @endif
                                                </div>
                                                @if(!$isCancelled)
                                                    <div class="grid grid-cols-4 gap-1 text-[10px] font-bold pt-2 border-t border-line/60 text-center">
                                                        @foreach(['Packing', 'Shipped', 'Received', 'Released'] as $idx => $label)
                                                            @php $done = $cStep >= ($idx + 1); @endphp
                                                            <div class="flex flex-col items-center gap-1">
                                                                <span class="w-4 h-4 rounded-full {{ $done ? 'bg-brand text-white' : 'bg-line text-ink-muted' }} flex items-center justify-center text-[9px]">{{ $idx + 1 }}</span>
                                                                <span class="{{ $done ? 'text-ink' : 'text-ink-muted' }}">{{ $label }}</span>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                @endif
                                            </div>
                                        @empty
                                            <p class="text-xs text-ink-muted py-4 text-center">No supplies yet.</p>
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
                                <p class="text-xs text-ink-muted mt-0.5">Match your open collective demands with farmer harvest plans &amp; ready marketplace stock.</p>
                            </div>
                            <button type="button" @click="newDemandModal = true" class="px-4 py-1.5 rounded-full bg-brand hover:bg-brand-hover text-white text-xs font-bold cursor-pointer">
                                + Create Demand
                            </button>
                        </div>

                        @if(isset($openBuyerDemands) && $openBuyerDemands->count() > 0)
                            <div class="p-3.5 rounded-2xl bg-ground/70 border border-line/70 space-y-2.5">
                                <div class="text-[11px] font-bold uppercase tracking-wider text-ink-muted">Your Open Demands</div>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5">
                                    @foreach($openBuyerDemands as $od)
                                        @php $odRem = max(0, (float) $od->required_quantity - (float) $od->fulfilled_quantity); @endphp
                                        <div class="p-3 rounded-xl bg-surface border border-line/80 flex items-center justify-between gap-2 text-xs">
                                            <div class="min-w-0">
                                                <div class="font-bold text-ink truncate">{{ $od->commodity?->name ?? 'Commodity' }}</div>
                                                <div class="text-[11px] text-ink-muted">Remaining {{ number_format($odRem, 0, ',', '.') }} {{ $od->commodity?->unit ?? 'kg' }} · Target {{ \Carbon\Carbon::parse($od->needed_date)->format('d M Y') }}</div>
                                            </div>
                                            <form action="{{ route('farmbridge.generate-matches') }}" method="POST" class="shrink-0">
                                                @csrf
                                                <input type="hidden" name="demand_id" value="{{ $od->id }}">
                                                <input type="hidden" name="_tab" value="smart_matching">
                                                <button type="submit" class="px-3.5 py-1.5 rounded-full bg-violet hover:opacity-90 text-white font-bold text-[11px] cursor-pointer">
                                                    Find Farmers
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
                                        <strong class="ml-2 text-sm text-ink break-words">{{ $md?->commodity?->name ?? 'Commodity' }} ({{ number_format($rem, 0, ',', '.') }} {{ $unit }} needed)</strong>
                                    </div>
                                    @if($md && $currentUser && $md->buyer_id === $currentUser->id && in_array($md->status, ['open', 'partially_fulfilled']) && $rem > 0)
                                        <form action="{{ route('farmbridge.generate-matches') }}" method="POST">
                                            @csrf<input type="hidden" name="demand_id" value="{{ $md->id }}"><input type="hidden" name="_tab" value="smart_matching">
                                            <button type="submit" class="px-3.5 py-1.5 rounded-full text-xs font-bold bg-ground hover:bg-violet-soft text-ink cursor-pointer">Recalculate</button>
                                        </form>
                                    @endif
                                </div>
                                <div class="space-y-2">
                                    @foreach($rec->items as $mi)
                                        @php $hp = $mi->harvestPlan; $farmerUser = $hp?->farmer; $linkedProd = $hp?->productListing; @endphp
                                        <div class="px-3.5 py-2.5 rounded-xl bg-ground flex flex-wrap items-center justify-between gap-2 text-xs">
                                            <div class="min-w-0">
                                                <div class="font-bold text-ink truncate">
                                                    {{ $farmerUser?->farmerProfile?->farm_name ?: ($farmerUser?->name ?? 'Farmer') }}
                                                    @if($farmerUser?->farmerProfile?->city)
                                                        <span class="font-normal text-ink-muted">· {{ $farmerUser->farmerProfile->city }}</span>
                                                    @endif
                                                </div>
                                                <div class="text-[11px] text-ink-muted">
                                                    Harvest {{ optional($hp?->estimated_harvest_date)->format('d M Y') }} · Can supply <strong class="text-brand">{{ number_format($mi->matched_quantity, 0, ',', '.') }} {{ $unit }}</strong> ({{ number_format($mi->match_score, 0) }}%)
                                                </div>
                                            </div>
                                            <div class="flex items-center gap-2 shrink-0">
                                                @if($linkedProd && $linkedProd->status === 'active' && (float) $linkedProd->available_quantity > 0)
                                                    <button type="button" @click="openBuyProduct({{ $linkedProd->id }})" class="px-3 py-1 rounded-full bg-brand text-white font-bold text-[11px] cursor-pointer">
                                                        Buy Ready Stock
                                                    </button>
                                                @endif
                                                @if($farmerUser)
                                                    <button type="button" @click="openChatWith({{ $farmerUser->id }})" class="px-3 py-1 rounded-full bg-surface border border-line hover:border-brand text-ink font-bold text-[11px] cursor-pointer">
                                                        Chat Farmer
                                                    </button>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @empty
                            <p class="py-6 text-center text-xs text-ink-muted">No harvest plan matches found yet. Create a demand above or click "Find Farmers".</p>
                        @endforelse
                    </div>

                    @if(isset($marketplaceMatchSuggestions) && $marketplaceMatchSuggestions->count() > 0)
                        <div class="bg-surface rounded-3xl border border-line/80 p-4 sm:p-6 shadow-[0_2px_10px_rgba(15,23,42,0.03)] space-y-3">
                            <h3 class="font-display font-extrabold text-base text-ink">Ready Marketplace Stock Matching Your Demands</h3>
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
                                            <button type="button" @click="openBuyProduct({{ $ms->id }})" class="py-1.5 rounded-full bg-brand text-white font-bold text-[11px] cursor-pointer">Buy Now</button>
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
                    <h2 class="font-display font-extrabold text-lg sm:text-xl text-ink">Market Prices</h2>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs text-ink-muted">
                            <thead class="border-b border-line text-ink font-bold">
                                <tr><th class="py-3 px-3 sm:px-4 whitespace-nowrap">Commodity</th><th class="py-3 px-3 sm:px-4 whitespace-nowrap">Price</th><th class="py-3 px-3 sm:px-4 whitespace-nowrap">Market</th><th class="py-3 px-3 sm:px-4 whitespace-nowrap">Date</th></tr>
                            </thead>
                            <tbody class="divide-y divide-line/70">
                                @foreach($priceReferences as $ref)
                                    <tr>
                                        <td class="py-3 px-3 sm:px-4 font-bold text-ink whitespace-nowrap">{{ $ref->commodity->name }} ({{ $ref->commodity->unit }})</td>
                                        <td class="py-3 px-3 sm:px-4 font-display font-extrabold text-brand tabular-nums whitespace-nowrap">Rp {{ number_format($ref->price, 0, ',', '.') }}</td>
                                        <td class="py-3 px-3 sm:px-4 whitespace-nowrap">{{ $ref->market_location }}</td>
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
                         class="space-y-5">

                    <!-- 3 Kartu Ringkasan Transaksi (Khusus di Halaman Riwayat) -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="bg-surface rounded-3xl border border-line/80 p-5 shadow-[0_2px_10px_rgba(15,23,42,0.03)]">
                            <span class="text-xs font-semibold text-ink-muted block">Escrow</span>
                            <div class="font-display font-extrabold text-lg sm:text-xl text-ink tabular-nums mt-1.5">Rp {{ number_format($totalPayments, 0, ',', '.') }}</div>
                            <span class="text-[11px] text-ink-muted mt-1 block">{{ isset($myPayments) ? $myPayments->count() : 0 }} transactions</span>
                        </div>

                        <div class="bg-surface rounded-3xl border border-line/80 p-5 shadow-[0_2px_10px_rgba(15,23,42,0.03)]">
                            <span class="text-xs font-semibold text-ink-muted block">Refund</span>
                            <div class="font-display font-extrabold text-lg sm:text-xl text-wallet tabular-nums mt-1.5">Rp {{ number_format($totalRefunds, 0, ',', '.') }}</div>
                            <span class="text-[11px] text-ink-muted mt-1 block">{{ isset($myRefunds) ? $myRefunds->count() : 0 }} refunds</span>
                        </div>

                        @if($shippedDirectItem && $shippedDirectOrder)
                            <div class="bg-surface rounded-3xl border border-brand/40 p-5 shadow-[0_2px_10px_rgba(15,23,42,0.03)] flex flex-col justify-between gap-2">
                                <div>
                                    <span class="text-xs font-semibold text-brand block">Order Shipped</span>
                                    <div class="text-xs font-bold text-ink truncate mt-1">{{ $shippedDirectItem->productListing->title ?? 'Harvest' }}</div>
                                </div>
                                <form action="{{ route('farmbridge.confirm-order-receipt') }}" method="POST" x-data="{ loading: false }" @submit="loading = true">
                                    @csrf<input type="hidden" name="order_item_id" value="{{ $shippedDirectItem->id }}"><input type="hidden" name="_tab" value="my_activity">
                                    <button type="submit" :disabled="loading" class="w-full py-1.5 rounded-full bg-brand hover:bg-brand-hover text-white text-xs font-bold cursor-pointer disabled:opacity-60">
                                        <span x-text="loading ? '...' : 'Confirm Received'"></span>
                                    </button>
                                </form>
                            </div>
                        @elseif($shippedCollectiveItem && $shippedCollectiveDemand)
                            <div class="bg-surface rounded-3xl border border-brand/40 p-5 shadow-[0_2px_10px_rgba(15,23,42,0.03)] flex flex-col justify-between gap-2">
                                <div>
                                    <span class="text-xs font-semibold text-brand block">Collective Shipped</span>
                                    <div class="text-xs font-bold text-ink truncate mt-1">{{ $shippedCollectiveDemand->commodity->name ?? 'Commodity' }}</div>
                                </div>
                                <form action="{{ route('farmbridge.confirm-receipt') }}" method="POST" x-data="{ loading: false }" @submit="loading = true">
                                    @csrf<input type="hidden" name="item_id" value="{{ $shippedCollectiveItem->id }}">
                                    <button type="submit" :disabled="loading" class="w-full py-1.5 rounded-full bg-brand hover:bg-brand-hover text-white text-xs font-bold cursor-pointer disabled:opacity-60">
                                        <span x-text="loading ? '...' : 'Confirm Received'"></span>
                                    </button>
                                </form>
                            </div>
                        @else
                            <div class="bg-surface rounded-3xl border border-line/80 p-5 shadow-[0_2px_10px_rgba(15,23,42,0.03)]">
                                <span class="text-xs font-semibold text-ink-muted block">Orders</span>
                                <div class="font-display font-extrabold text-lg sm:text-xl text-ink tabular-nums mt-1.5">{{ isset($myOrders) ? $myOrders->count() : 0 }}</div>
                                <span class="text-[11px] text-ink-muted mt-1 block">{{ $packingDirectItem ? 'Orders packing' : 'Total orders' }}</span>
                            </div>
                        @endif
                    </div>

                    <div class="bg-surface rounded-3xl border border-line/80 p-5 sm:p-6 shadow-[0_2px_10px_rgba(15,23,42,0.03)] space-y-4">
                        <h2 class="font-display font-extrabold text-lg text-ink">Direct Purchases</h2>
                        @if($myOrders->count() > 0)
                            <div class="space-y-3">
                                @foreach($myOrders as $ord)
                                    @foreach($ord->items as $it)
                                        @php
                                            $step = match($it->status) { 'packing' => 1, 'shipped' => 2, 'completed' => 4, default => 1 };
                                            $sellerId = $it->productListing?->farmer_id;
                                        @endphp
                                        <div class="p-4 rounded-2xl bg-ground space-y-3 text-xs">
                                            <div class="flex flex-wrap items-start justify-between gap-2">
                                                <div class="space-y-1 min-w-0">
                                                    <div class="flex flex-wrap items-center gap-2">
                                                        <strong class="text-sm text-ink">{{ $it->quantity }} {{ $it->productListing->commodity->unit ?? 'kg' }} {{ $it->productListing->title ?? 'Product' }}</strong>
                                                        @if($it->status === 'pending')
                                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-soft text-amber">Menunggu Pembayaran</span>
                                                        @elseif($it->status === 'cancelled')
                                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-coral-soft text-coral">Cancelled</span>
                                                        @endif
                                                    </div>
                                                    <span class="text-ink-muted block">{{ $ord->order_code }} · Rp {{ number_format($it->subtotal, 0, ',', '.') }}@if($ord->payment) · {{ $ord->payment->payment_method_label }}@endif · {{ $ord->delivery_address }}</span>
                                                    @if($ord->delivery_notes)
                                                        <span class="text-[11px] text-ink block bg-surface px-2.5 py-1 rounded-lg border border-line/70">
                                                            <strong>Delivery Note:</strong> {{ $ord->delivery_notes }}
                                                        </span>
                                                    @endif
                                                    @if($it->status === 'cancelled' && $it->cancellation_reason)
                                                        <span class="text-[11px] text-coral block">Reason: {{ $it->cancellation_reason }}</span>
                                                    @endif
                                                </div>
                                                <div class="flex flex-wrap items-center gap-2 shrink-0">
                                                    @if($ord->payment && $ord->payment->status === 'pending' && $it->status === 'pending')
                                                        <a href="{{ route('farmbridge.payments.show', $ord->payment) }}"
                                                           class="px-3.5 py-1.5 rounded-full text-xs font-bold bg-brand text-white hover:bg-brand-hover">
                                                            Bayar Sekarang
                                                        </a>
                                                    @elseif($ord->payment && $ord->payment->requiresPaymentPage())
                                                        <a href="{{ route('farmbridge.payments.show', $ord->payment) }}"
                                                           class="px-3 py-1.5 rounded-full text-xs font-bold bg-surface border border-line hover:border-brand text-ink">
                                                            {{ $ord->payment->proof_image_path ? 'Lihat Bukti' : 'Kode Bayar' }}
                                                        </a>
                                                    @endif
                                                    @if($sellerId)
                                                        <button type="button" @click="openChatWith({{ $sellerId }})" class="px-3 py-1.5 rounded-full text-xs font-bold bg-surface border border-line hover:border-brand text-ink cursor-pointer">
                                                            Chat Seller
                                                        </button>
                                                    @endif
                                                    @if(in_array($it->status, ['pending', 'packing'], true))
                                                        <form action="{{ route('farmbridge.cancel-order-item') }}" method="POST" x-data="{ loading: false }" @submit="loading = true">
                                                            @csrf
                                                            <input type="hidden" name="order_item_id" value="{{ $it->id }}">
                                                            <input type="hidden" name="_tab" value="my_activity">
                                                            <button type="submit" :disabled="loading" class="px-3.5 py-1.5 rounded-full text-xs font-bold text-coral bg-coral-soft hover:bg-coral hover:text-white transition-colors cursor-pointer disabled:opacity-60">
                                                                <span x-text="loading ? '...' : 'Cancel Order'"></span>
                                                            </button>
                                                        </form>
                                                    @elseif($it->status === 'shipped')
                                                        <form action="{{ route('farmbridge.confirm-order-receipt') }}" method="POST" x-data="{ loading: false }" @submit="loading = true">
                                                            @csrf<input type="hidden" name="order_item_id" value="{{ $it->id }}"><input type="hidden" name="_tab" value="my_activity">
                                                            <button type="submit" :disabled="loading" class="px-4 py-1.5 rounded-full text-xs font-bold text-white bg-brand cursor-pointer disabled:opacity-60">
                                                                <span x-text="loading ? '...' : 'Confirm Received'"></span>
                                                            </button>
                                                        </form>
                                                    @elseif($it->status === 'completed')
                                                        <span class="text-brand font-bold">Completed</span>
                                                    @endif
                                                </div>
                                            </div>
                                            @if(!in_array($it->status, ['pending', 'cancelled'], true))
                                                <div class="grid grid-cols-4 gap-1 text-[10px] font-bold pt-2 border-t border-line/60 text-center">
                                                    @foreach(['Packing', 'Shipped', 'Received', 'Released'] as $idx => $label)
                                                        @php $done = $step >= ($idx + 1); @endphp
                                                        <div class="flex flex-col items-center gap-1">
                                                            <span class="w-4 h-4 rounded-full {{ $done ? 'bg-brand text-white' : 'bg-line text-ink-muted' }} flex items-center justify-center text-[9px]">{{ $idx + 1 }}</span>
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
                            <p class="py-6 text-center text-xs text-ink-muted">No purchases yet.</p>
                        @endif
                    </div>

                    <div id="buyer-refund-section" class="bg-surface rounded-3xl border border-line/80 p-4 sm:p-6 shadow-[0_2px_10px_rgba(15,23,42,0.03)] space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="font-display font-bold text-base text-ink">Payments &amp; Automatic Refunds</h3>
                            <span class="text-xs font-bold text-wallet tabular-nums">Refund: Rp {{ number_format($totalRefunds, 0, ',', '.') }}</span>
                        </div>
                        @foreach($myRefunds ?? [] as $ref)
                            <div class="px-3.5 py-2.5 rounded-xl bg-wallet-soft/60 flex items-center justify-between gap-2 text-xs">
                                <span class="text-wallet font-bold truncate">{{ $ref->refund_reference }}</span>
                                <strong class="text-wallet tabular-nums shrink-0">+ Rp {{ number_format($ref->amount, 0, ',', '.') }}</strong>
                            </div>
                        @endforeach
                        @foreach($myPayments ?? [] as $pay)
                            <div class="py-2.5 flex flex-wrap items-center justify-between text-xs border-t border-line/60 gap-2">
                                <div class="min-w-0">
                                    <span class="font-mono text-ink truncate">
                                        {{ $pay->payment_reference }}
                                        <span class="font-sans text-ink-muted">· {{ $pay->payment_method_label }} ({{ strtoupper($pay->status) }})</span>
                                    </span>
                                    @if($pay->proof_note)
                                        <div class="text-[11px] text-ink-muted truncate">{{ $pay->proof_note }}</div>
                                    @endif
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    @if($pay->status === 'pending')
                                        <a href="{{ route('farmbridge.payments.show', $pay) }}" class="px-2.5 py-1 rounded-full bg-brand text-white text-[11px] font-bold">Bayar</a>
                                    @elseif($pay->proof_image_path)
                                        <a href="{{ route('farmbridge.payments.show', $pay) }}" class="px-2.5 py-1 rounded-full bg-brand-soft text-brand text-[11px] font-bold">Bukti Tersimpan</a>
                                    @endif
                                    <strong class="tabular-nums">Rp {{ number_format($pay->amount, 0, ',', '.') }}</strong>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div id="buyer-agreements-section" class="bg-surface rounded-3xl border border-line/80 p-4 sm:p-6 shadow-[0_2px_10px_rgba(15,23,42,0.03)] space-y-3">
                        <h3 class="font-display font-bold text-base text-ink">Agreements</h3>
                        @forelse($myAgreements ?? [] as $agr)
                            @php $cbi = $agr->collectiveBatchItem; $dem = $cbi?->collectiveBatch?->buyerDemand; @endphp
                            <div class="py-2 flex flex-wrap items-center justify-between gap-2 text-xs border-t border-line/60">
                                <span class="min-w-0">#AGR-{{ str_pad($agr->id, 4, '0', STR_PAD_LEFT) }} · {{ $dem?->commodity?->name ?? 'Commodity' }} ({{ number_format($cbi?->accepted_quantity ?? 0, 0, ',', '.') }} {{ $dem?->commodity?->unit ?? 'kg' }})</span>
                                <strong class="tabular-nums shrink-0">Rp {{ number_format(($cbi?->accepted_quantity ?? 0) * ($cbi?->unit_price ?? 0), 0, ',', '.') }}</strong>
                            </div>
                        @empty
                            <p class="py-4 text-center text-xs text-ink-muted">No agreements yet.</p>
                        @endforelse
                    </div>
                </section>

                <footer class="flex items-center justify-between text-[11px] text-ink-muted pt-2 pb-4 px-1">
                    <span>&copy; {{ date('Y') }} FarmBridge</span>
                    <button type="button" @click="showDemoTools = !showDemoTools" class="hover:text-ink cursor-pointer" x-text="showDemoTools ? 'Simulation: On' : 'Simulation'"></button>
                </footer>
            </main>
        </div>
    </div>

    <datalist id="commodity_suggestions">
        @foreach($commodities as $c)<option value="{{ $c->name }}">Unit: {{ $c->unit }}</option>@endforeach
    </datalist>

    <!-- MODAL 1: PRODUCT DETAIL -->
    <div x-show="detailModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4" role="dialog" aria-modal="true">
        <div @click="detailModal = false" class="fixed inset-0 bg-ink/45 backdrop-blur-xs"></div>
        <div x-show="detailModal" x-transition
             class="relative bg-surface rounded-3xl border border-line shadow-2xl w-full max-w-lg max-h-[90vh] flex flex-col overflow-hidden">
            <div class="shrink-0 px-5 py-4 border-b border-line/80 flex items-center justify-between gap-3 bg-surface">
                <h3 class="font-display font-extrabold text-base text-ink truncate">Product Details</h3>
                <button type="button" @click="detailModal = false"
                        class="w-8 h-8 rounded-full hover:bg-ground text-ink-muted hover:text-ink flex items-center justify-center font-bold text-xl cursor-pointer shrink-0"
                        aria-label="Close product details">&times;</button>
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
                                      x-text="'Stock: ' + Number(detailProduct.available_quantity || 0).toLocaleString('id-ID') + ' ' + (detailProduct.unit || 'kg')"></span>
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
                                    <div class="text-[10px] font-bold uppercase tracking-wider text-ink-muted">Seller</div>
                                    <div class="font-bold text-ink truncate" x-text="detailProduct.seller_name"></div>
                                </div>
                            </div>
                            <button type="button" x-show="detailProduct.seller_id" @click="openChatWith(detailProduct.seller_id)"
                                    class="px-3 py-1.5 rounded-full bg-surface border border-line hover:border-brand text-xs font-bold text-ink shrink-0 cursor-pointer">
                                Chat Seller
                            </button>
                        </div>

                        <div x-show="detailProduct.description" class="space-y-1">
                            <div class="text-[11px] font-bold uppercase tracking-wider text-ink-muted">Description</div>
                            <p class="text-xs text-ink-muted leading-relaxed whitespace-pre-line" x-text="detailProduct.description"></p>
                        </div>

                        <div x-show="detailProduct.available_quantity > 0" class="p-3.5 rounded-2xl bg-ground border border-line/70 space-y-3">
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-xs font-bold text-ink">Quantity (<span x-text="detailProduct.unit || 'kg'"></span>)</span>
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
                            <button type="button" disabled class="w-full py-2.5 rounded-full text-xs font-bold bg-ground text-ink-muted cursor-not-allowed">Sold Out</button>
                        </template>
                        <template x-if="detailProduct.available_quantity > 0">
                            <div class="grid grid-cols-2 gap-2.5 w-full">
                                <button type="button"
                                        @click="addToCart(detailProduct.id, detailQty)"
                                        class="w-full py-2.5 px-4 rounded-full text-xs font-bold bg-ground hover:bg-brand-soft text-ink hover:text-brand border border-line transition-colors cursor-pointer">
                                    + Cart
                                </button>
                                <button type="button"
                                        @click="openBuyProduct(detailProduct.id, detailQty)"
                                        class="w-full py-2.5 px-4 rounded-full text-xs font-bold bg-brand hover:bg-brand-hover text-white transition-colors cursor-pointer">
                                    Buy Now
                                </button>
                            </div>
                        </template>
                    </div>
                </div>
            </template>
        </div>
    </div>

    <!-- MODAL 2: DIRECT BUY -->
    <div x-show="buyModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4" role="dialog" aria-modal="true">
        <div @click="buyModal = false" class="fixed inset-0 bg-ink/45 backdrop-blur-xs"></div>
        <div x-show="buyModal" x-transition
             class="relative bg-surface rounded-3xl border border-line shadow-2xl w-full max-w-md max-h-[90vh] flex flex-col overflow-hidden">
            <div class="shrink-0 px-5 py-4 border-b border-line/80 flex items-center justify-between gap-3 bg-surface">
                <h3 class="font-display font-extrabold text-base text-ink">Buy Product</h3>
                <button type="button" @click="buyModal = false"
                        class="w-8 h-8 rounded-full hover:bg-ground text-ink-muted hover:text-ink flex items-center justify-center font-bold text-xl cursor-pointer shrink-0"
                        aria-label="Close">&times;</button>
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
                        <div>
                            <label class="block text-[11px] font-bold text-ink-muted uppercase mb-1">Quantity (<span x-text="selectedProduct.commodity.unit"></span>)</label>
                            <input type="number" name="quantity" x-model="buyQty" min="1" :max="selectedProduct.available_quantity" class="w-full px-4 py-2 rounded-xl border border-line text-sm font-bold" required>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-ink-muted uppercase mb-1">Address</label>
                            <textarea name="delivery_address" x-model="deliveryAddress" rows="2" class="w-full px-4 py-2 rounded-xl border border-line text-xs" required></textarea>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-ink-muted uppercase mb-1">Delivery Note (Optional)</label>
                            <textarea name="delivery_notes" x-model="deliveryNotes" rows="2" placeholder="House landmarks, gate color, recipient instructions..." class="w-full px-4 py-2 rounded-xl border border-line text-xs"></textarea>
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

    <!-- MODAL 3: SHOPEE-STYLE CART (localStorage) -->
    <div x-show="cartModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4" role="dialog" aria-modal="true">
        <div @click="cartModal = false" class="fixed inset-0 bg-ink/45 backdrop-blur-xs"></div>
        <div x-show="cartModal" x-transition
             class="relative bg-surface rounded-3xl border border-line shadow-2xl w-full max-w-2xl max-h-[90vh] flex flex-col overflow-hidden">
            <div class="shrink-0 px-5 py-4 border-b border-line/80 flex items-center justify-between gap-3 bg-surface">
                <div class="flex items-center gap-2 min-w-0">
                    <h3 class="font-display font-extrabold text-base text-ink truncate">My Shopping Cart</h3>
                    <span x-show="cartTypeCount > 0" x-text="cartTypeCount + ' items'"
                          class="px-2 py-0.5 rounded-full bg-brand-soft text-brand text-[11px] font-bold shrink-0"></span>
                </div>
                <button type="button" @click="cartModal = false"
                        class="w-8 h-8 rounded-full hover:bg-ground text-ink-muted hover:text-ink flex items-center justify-center font-bold text-xl cursor-pointer shrink-0"
                        aria-label="Close cart">&times;</button>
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
                            <p class="text-sm font-bold text-ink">Your cart is empty</p>
                            <p class="text-xs text-ink-muted mt-1">Browse fresh harvests in the catalog and add products to your cart.</p>
                        </div>
                        <button type="button" @click="cartModal = false; switchTab('marketplace')"
                                class="px-5 py-2 rounded-full bg-brand hover:bg-brand-hover text-white text-xs font-bold cursor-pointer">
                            Browse Catalog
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
                                <span>Select All (<span x-text="cartItems.length"></span>)</span>
                            </label>
                            <span class="text-[11px] font-semibold text-ink-muted" x-text="checkedCartItems.length + ' selected'"></span>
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
                                                        Remove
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
                        Selected Total (<span x-text="checkedCartItems.length"></span>)
                    </div>
                    <div class="font-display font-extrabold text-base sm:text-lg text-brand tabular-nums"
                         x-text="'Rp ' + Number(checkedCartTotal || 0).toLocaleString('id-ID')"></div>
                </div>
                <div class="flex items-center gap-2 ml-auto">
                    <button type="button" @click="cartModal = false" class="px-4 py-2 rounded-full text-xs font-bold bg-ground hover:bg-slate-200/70 text-ink cursor-pointer">Close</button>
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

    <!-- MODAL 4: CHECKOUT SUMMARY & PAYMENT (Selected Items Only) -->
    <div x-show="checkoutSummaryModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4" role="dialog" aria-modal="true">
        <div @click="checkoutSummaryModal = false" class="fixed inset-0 bg-ink/45 backdrop-blur-xs"></div>
        <div x-show="checkoutSummaryModal" x-transition
             class="relative bg-surface rounded-3xl border border-line shadow-2xl w-full max-w-lg max-h-[90vh] flex flex-col overflow-hidden">
            <div class="shrink-0 px-5 py-4 border-b border-line/80 flex items-center justify-between gap-3 bg-surface">
                <h3 class="font-display font-extrabold text-base text-ink">Checkout Summary</h3>
                <button type="button" @click="checkoutSummaryModal = false"
                        class="w-8 h-8 rounded-full hover:bg-ground text-ink-muted hover:text-ink flex items-center justify-center font-bold text-xl cursor-pointer shrink-0"
                        aria-label="Close checkout summary">&times;</button>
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
                        <label class="block text-[11px] font-bold text-ink-muted uppercase mb-1">Delivery Address</label>
                        <textarea name="delivery_address" x-model="deliveryAddress" rows="2" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required></textarea>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-ink-muted uppercase mb-1">Delivery Note (Optional)</label>
                        <textarea name="delivery_notes" x-model="deliveryNotes" rows="2" placeholder="House landmarks, gate color, recipient instructions..." class="w-full px-3.5 py-2 rounded-xl border border-line text-xs"></textarea>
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

    <!-- MODAL 5: CREATE COLLECTIVE DEMAND -->
    <div x-show="newDemandModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4" role="dialog" aria-modal="true"
         x-data="{
            demandCommodity: 'Cabai Merah Keriting',
            demandQty: 1000,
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
                <h3 class="font-display font-extrabold text-base text-ink">Create Demand</h3>
                <button type="button" @click="newDemandModal = false"
                        class="w-8 h-8 rounded-full hover:bg-ground text-ink-muted hover:text-ink flex items-center justify-center font-bold text-xl cursor-pointer shrink-0"
                        aria-label="Close">&times;</button>
            </div>
            <form action="{{ route('farmbridge.create-demand') }}" method="POST"
                  class="flex flex-col flex-1 min-h-0 overflow-hidden"
                  x-data="{ loading: false }" @submit="loading = true">
                @csrf
                <div class="flex-1 min-h-0 overflow-y-auto px-5 py-4 space-y-3">
                    <div class="grid grid-cols-3 gap-2">
                        <div class="col-span-2">
                            <label class="block text-[11px] font-bold text-ink-muted uppercase mb-1">Commodity</label>
                            <input type="text" name="commodity_name" x-model="demandCommodity" list="commodity_suggestions" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-ink-muted uppercase mb-1">Unit</label>
                            <input type="text" name="commodity_unit" value="kg" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs">
                        </div>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-ink-muted uppercase mb-1">Quantity (<span x-text="demandCommodity"></span>)</label>
                        <input type="number" name="required_quantity" x-model="demandQty" min="10" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-ink-muted uppercase mb-1">Target Date</label>
                        <input type="date" name="needed_date" value="{{ now()->addDays(7)->toDateString() }}" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-ink-muted uppercase mb-1">Address</label>
                        <textarea name="delivery_location" x-model="demandLoc" rows="2" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required></textarea>
                    </div>
                    @include('partials.payment-methods')
                    <div class="p-3 rounded-2xl bg-brand-soft text-brand text-xs flex justify-between font-bold">
                        <span>Estimated Escrow</span>
                        <span x-text="'Rp ' + (Number(systemPrice) * Number(demandQty || 0)).toLocaleString('id-ID')"></span>
                    </div>
                </div>
                <div class="shrink-0 px-5 py-3.5 border-t border-line/80 bg-surface flex justify-end gap-2">
                    <button type="button" @click="newDemandModal = false" class="px-4 py-2 rounded-full text-xs font-bold bg-ground hover:bg-slate-200/70 text-ink cursor-pointer">Cancel</button>
                    <button type="submit" :disabled="loading" class="px-5 py-2 rounded-full text-xs font-bold text-white bg-brand hover:bg-brand-hover cursor-pointer disabled:opacity-60">
                        <span x-text="loading ? '...' : 'Save'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
