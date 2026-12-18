@php
    $farmName = $currentUser?->farmerProfile?->farm_name ?: ($currentUser?->name ?? 'Petani');
    $farmCity = $currentUser?->farmerProfile?->city;
    $initials = collect(explode(' ', trim($farmName)))
        ->filter()
        ->take(2)
        ->map(fn($w) => strtoupper(mb_substr($w, 0, 1)))
        ->implode('') ?: 'PT';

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
        return null;
    };

    $packingOrdersCount = isset($incomingOrders) ? $incomingOrders->where('status', 'packing')->count() : 0;
    $shippedOrdersCount = isset($incomingOrders) ? $incomingOrders->where('status', 'shipped')->count() : 0;
    $completedOrdersCount = isset($incomingOrders) ? $incomingOrders->where('status', 'completed')->count() : 0;
    $cancelledOrdersCount = isset($incomingOrders) ? $incomingOrders->where('status', 'cancelled')->count() : 0;
    $cancelledAlertCount = isset($cancelledOrderAlerts) ? $cancelledOrderAlerts->count() : 0;
    $packingContribCount = isset($myContributions) ? $myContributions->whereIn('status', ['accepted', 'packing'])->count() : 0;
    $needToShipTotal = $packingOrdersCount + $packingContribCount;

    $paidPayoutTotal = isset($myPayouts) ? $myPayouts->where('status', 'paid')->sum('net_amount') : 0;
    $totalProductsCount = isset($products) ? $products->count() : 0;
    $activeProductsCount = isset($products) ? $products->where('status', 'active')->count() : 0;
    $lowStockCount = isset($products) ? $products->filter(fn($p) => (float) $p->available_quantity > 0 && (float) $p->available_quantity <= 10)->count() : 0;
    $outOfStockCount = isset($products) ? $products->filter(fn($p) => (float) $p->available_quantity <= 0)->count() : 0;

    $openDemandsCount = isset($demands) ? $demands->filter(fn($d) => in_array($d->status, ['open', 'partially_fulfilled']) && !($d->deadline_at && $d->deadline_at->isPast()))->count() : 0;
    $smartMatchesCount = isset($smartMatches) ? $smartMatches->count() : 0;

    $pihpsPriceMap = collect($latestCommodityPrices ?? [])->mapWithKeys(fn($v) => [strtolower($v['name'] ?? '') => $v['price'] ?? null]);
    if ($pihpsPriceMap->isEmpty() && isset($priceReferences)) {
        $pihpsPriceMap = $priceReferences->mapWithKeys(fn($r) => [strtolower($r->commodity->name ?? '') => $r->price]);
    }

    $slaWarningCount = isset($slaWarningItems) ? $slaWarningItems->count() : 0;
    $incompleteProfile = $currentUser && !$currentUser->hasCompleteProfile();
    $hasActiveMarketFilters = !empty($filters['q']) || !empty($filters['commodity']) || (($filters['sort'] ?? 'latest') !== 'latest');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SegaRia | Petani</title>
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
    </style>
</head>
<body class="bg-ground text-ink font-body antialiased min-h-screen"
      x-data="{
          activeTab: '{{ $initialTab ?? session('active_tab', 'marketplace') }}',
          mobileSidebarOpen: false,
          avatarMenuOpen: false,
          orderStatusFilter: 'all',
          showFilterBar: {{ (($filters['sort'] ?? 'latest') !== 'latest') ? 'true' : 'false' }},
          selectedDemandView: null,
          showDemoTools: false,
          contributeModal: false,
          selectedDemand: null,
          contributeQty: 50,
          newListingModal: false,
          editListingModal: false,
          selectedListing: null,
          newHarvestPlanModal: false,
          editHarvestPlanModal: false,
          selectedHarvestPlan: null,
          confirmModal: false,
          confirmTitle: '',
          confirmMessage: '',
          confirmAction: '',
          confirmInputName: '',
          confirmInputValue: '',
          confirmBtnLabel: 'Ya, Hapus',
          openConfirm(title, message, action, inputName, inputValue, btnLabel = 'Ya, Hapus') {
              this.confirmTitle = title;
              this.confirmMessage = message;
              this.confirmAction = action;
              this.confirmInputName = inputName;
              this.confirmInputValue = inputValue;
              this.confirmBtnLabel = btnLabel;
              this.confirmModal = true;
          },
          navPillTop: 14,
          navPillHeight: 40,
          init() {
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
              this.switchTab('chat');
              window.dispatchEvent(new CustomEvent('fb-open-chat', { detail: { partnerId: Number(partnerId) } }));
          },
          get pageTitle() {
              const titles = {
                  marketplace: 'Produk Saya',
                  incoming_orders: 'Pesanan Masuk',
                  collective: 'Kolektif',
                  smart_matching: 'Panen & Match',
                  prices: 'Harga',
                  chat: 'Chat',
                  my_activity: 'Dana & Kesepakatan'
              };
              return titles[this.activeTab] || 'Produk Saya';
          }
      }">

    @include('partials.toast')

    <div class="min-h-screen flex">
        <!-- Mobile Drawer Backdrop -->
        <div x-show="mobileSidebarOpen" x-cloak @click="mobileSidebarOpen = false"
             class="fixed inset-0 bg-ink/40 backdrop-blur-xs z-40 lg:hidden"></div>

        <!-- Sidebar Tunggal Berlabel Teks + Ikon Heroicons Konsisten + Sliding Active Pill -->
        <aside :class="mobileSidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
               class="fixed lg:sticky top-0 left-0 z-50 lg:z-30 h-screen w-64 bg-surface border-r border-line/80 flex flex-col transition-transform duration-200 ease-out shrink-0">
            <!-- Brand Header -->
            <div class="h-16 px-5 border-b border-line/70 flex items-center justify-between gap-2 shrink-0">
                <a href="{{ route('farmbridge.index') }}" class="flex items-center gap-2.5 min-w-0">
                    @include('partials.brand-logo', ['boxClass' => 'w-9 h-9 rounded-xl', 'svgClass' => 'w-7 h-7'])
                    <span class="font-display font-extrabold text-lg tracking-tight text-ink truncate">Sega<span class="text-[#034433]">Ria</span></span>
                </a>
                <button type="button" @click="mobileSidebarOpen = false"
                        class="lg:hidden p-1.5 rounded-xl text-ink-muted hover:text-ink hover:bg-ground cursor-pointer"
                        aria-label="Tutup menu">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Menu Sidebar (1 Sumber Navigasi + Indikator Geser Smooth) -->
            <nav aria-label="Menu Utama" class="relative flex-1 overflow-y-auto p-3.5 space-y-1.5">
                <!-- Sliding Active Indicator (#075C46) -->
                <div class="absolute left-3.5 right-3.5 rounded-2xl bg-brand shadow-xs pointer-events-none transition-all duration-300 ease-[cubic-bezier(0.22,1,0.36,1)]"
                     :style="`top: ${navPillTop}px; height: ${navPillHeight}px;`"></div>

                <button type="button" x-ref="nav_marketplace" @click="switchTab('marketplace')"
                        :class="activeTab === 'marketplace' ? 'text-white' : 'text-ink-muted hover:text-ink hover:bg-ground/80'"
                        class="relative z-10 w-full px-3.5 py-2.5 rounded-2xl text-xs font-bold flex items-center justify-between gap-2 transition-colors duration-200 cursor-pointer active:scale-[0.98]">
                    <span class="inline-flex items-center gap-3 min-w-0">
                        <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 21v-7.5a.75.75 0 01.75-.75h3a.75.75 0 01.75.75V21m-4.5 0H2.36m11.14 0H18m0 0h3.64m-1.39 0V9.349m-16.5 11.65V9.35m0 0a3.001 3.001 0 003.75-.615A2.993 2.993 0 009.75 9.75c.896 0 1.7-.393 2.25-1.016a2.993 2.993 0 002.25 1.016c.896 0 1.7-.393 2.25-1.016a3.001 3.001 0 003.75.614" />
                        </svg>
                        <span class="truncate">Produk Saya</span>
                    </span>
                </button>

                <button type="button" x-ref="nav_incoming_orders" @click="switchTab('incoming_orders')"
                        :class="activeTab === 'incoming_orders' ? 'text-white' : 'text-ink-muted hover:text-ink hover:bg-ground/80'"
                        class="relative z-10 w-full px-3.5 py-2.5 rounded-2xl text-xs font-bold flex items-center justify-between gap-2 transition-colors duration-200 cursor-pointer active:scale-[0.98]">
                    <span class="inline-flex items-center gap-3 min-w-0">
                        <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z" />
                        </svg>
                        <span class="truncate">Pesanan</span>
                    </span>
                    @if($packingOrdersCount > 0)
                        <span :class="activeTab === 'incoming_orders' ? 'bg-white/20 text-white' : 'bg-amber-soft text-amber'"
                              class="px-2 py-0.5 rounded-full text-[10px] font-bold tabular-nums transition-colors duration-200">{{ $packingOrdersCount }}</span>
                    @endif
                </button>

                <button type="button" x-ref="nav_collective" @click="switchTab('collective')"
                        :class="activeTab === 'collective' ? 'text-white' : 'text-ink-muted hover:text-ink hover:bg-ground/80'"
                        class="relative z-10 w-full px-3.5 py-2.5 rounded-2xl text-xs font-bold flex items-center justify-between gap-2 transition-colors duration-200 cursor-pointer active:scale-[0.98]">
                    <span class="inline-flex items-center gap-3 min-w-0">
                        <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0zm6 3a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0zm-13.5 0a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z" />
                        </svg>
                        <span class="truncate">Kolektif</span>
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
                        <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09z" />
                        </svg>
                        <span class="truncate">Panen &amp; Match</span>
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
                        <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
                        </svg>
                        <span class="truncate">Harga</span>
                    </span>
                </button>

                <button type="button" x-ref="nav_chat" @click="switchTab('chat')"
                        :class="activeTab === 'chat' ? 'text-white' : 'text-ink-muted hover:text-ink hover:bg-ground/80'"
                        class="relative z-10 w-full px-3.5 py-2.5 rounded-2xl text-xs font-bold flex items-center justify-between gap-2 transition-colors duration-200 cursor-pointer active:scale-[0.98]">
                    <span class="inline-flex items-center gap-3 min-w-0">
                        <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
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
                        <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span class="truncate">Dana &amp; Kesepakatan</span>
                    </span>
                </button>
            </nav>
        </aside>

        <!-- Workspace Kanan -->
        <div class="flex-1 min-w-0 flex flex-col">

            <!-- Top Bar: Kiri (Judul Dinamis), Tengah (Search Bar), Kanan (+ Panen, + Jual, Avatar Dropdown) -->
            <header class="sticky top-0 z-20 bg-surface/95 backdrop-blur-md border-b border-line/80 px-4 sm:px-6 py-3">
                <div class="max-w-7xl mx-auto flex flex-wrap lg:flex-nowrap items-center justify-between gap-3">
                    <!-- Kiri: Tombol Menu Mobile + Judul Halaman Aktif -->
                    <div class="flex items-center gap-3 shrink-0">
                        <button type="button" @click="mobileSidebarOpen = true"
                                class="lg:hidden w-9 h-9 rounded-xl bg-ground border border-line text-ink flex items-center justify-center cursor-pointer"
                                aria-label="Buka menu">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                            </svg>
                        </button>
                        <h1 class="font-display font-extrabold text-lg sm:text-xl text-ink tracking-tight" x-text="pageTitle"></h1>
                    </div>

                    <!-- Tengah: Search Bar -->
                    <form action="{{ route('farmbridge.index') }}" method="GET"
                          class="order-last lg:order-none w-full lg:w-auto lg:flex-1 lg:max-w-md relative">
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
                               placeholder="Cari produk atau komoditas..."
                               class="w-full pl-10 pr-4 py-2 rounded-full bg-ground border border-line/80 text-xs text-ink placeholder:text-ink-muted focus:bg-surface focus:ring-2 focus:ring-brand/25 focus:border-brand transition-all">
                    </form>

                    <!-- Kanan: + Panen, + Jual, Avatar Dropdown (Profil & Keluar) -->
                    <div class="flex items-center gap-2 shrink-0 ml-auto lg:ml-0">
                        <button type="button" @click="newHarvestPlanModal = true"
                                class="inline-flex items-center gap-1 px-3.5 py-2 rounded-full bg-ground hover:bg-brand-soft text-xs font-bold text-ink hover:text-brand border border-line/80 transition-colors cursor-pointer">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                            </svg>
                            <span>Panen</span>
                        </button>

                        <button type="button" @click="newListingModal = true"
                                class="inline-flex items-center gap-1 px-4 py-2 rounded-full bg-brand hover:bg-brand-hover text-white text-xs font-bold shadow-xs transition-colors cursor-pointer">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                            </svg>
                            <span>Jual</span>
                        </button>

                        <!-- Avatar Dropdown (Profil Kebun & Keluar) -->
                        <div class="relative" @click.outside="avatarMenuOpen = false">
                            <button type="button" @click="avatarMenuOpen = !avatarMenuOpen"
                                    class="w-9 h-9 rounded-full bg-brand-soft border border-brand/20 text-brand flex items-center justify-center hover:bg-brand hover:text-white transition-colors cursor-pointer"
                                    aria-label="Menu akun" :aria-expanded="avatarMenuOpen">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                                </svg>
                            </button>

                            <div x-show="avatarMenuOpen" x-cloak x-transition
                                 class="absolute right-0 mt-2 w-56 bg-surface rounded-2xl border border-line shadow-xl py-2 z-50">
                                <div class="px-4 py-2.5 border-b border-line/70">
                                    <div class="font-display font-bold text-xs text-ink truncate">{{ $farmName }}</div>
                                    <div class="text-[11px] text-ink-muted truncate">{{ $farmCity ?: $currentUser->email }}</div>
                                </div>
                                <a href="{{ route('profile.edit') }}"
                                   class="px-4 py-2.5 text-xs font-semibold text-ink hover:bg-ground flex items-center gap-2.5 transition-colors">
                                    <svg class="w-4 h-4 text-ink-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                                    </svg>
                                    <span>Profil Kebun</span>
                                </a>
                                <form action="{{ route('logout') }}" method="POST">
                                    @csrf
                                    <button type="submit"
                                            class="w-full px-4 py-2.5 text-xs font-bold text-coral hover:bg-coral-soft flex items-center gap-2.5 text-left transition-colors cursor-pointer">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" />
                                        </svg>
                                        <span>Keluar</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 py-5 space-y-5">

                <!-- Pengingat Aksi Persisten (SLA & Profil Kebun) -->
                @if($slaWarningCount > 0 || $incompleteProfile)
                    <div class="space-y-2">
                        @if($slaWarningCount > 0)
                            <div class="px-4 py-3 rounded-2xl bg-amber-soft text-amber text-xs font-semibold flex items-center justify-between gap-3">
                                <span><strong>Peringatan Batas Kirim SLA:</strong> {{ $slaWarningCount }} pasokan mendekati batas kirim H+14.</span>
                                <button type="button" @click="switchTab('collective')" class="px-3 py-1 rounded-full bg-amber text-white font-bold cursor-pointer">Lihat</button>
                            </div>
                        @endif
                        @if($incompleteProfile)
                            <div class="px-4 py-3 rounded-2xl bg-surface border border-line text-xs flex items-center justify-between gap-3">
                                <span class="font-semibold text-ink-muted">Profil kebun belum lengkap.</span>
                                <a href="{{ route('profile.edit') }}" class="px-3 py-1 rounded-full bg-brand text-white font-bold">Lengkapi Profil</a>
                            </div>
                        @endif
                    </div>
                @endif

                <!-- ========================================== -->
                <!-- TAB 1: BARANG JUALAN SAYA (LANGSUNG KATALOG) -->
                <!-- ========================================== -->
                <section x-show="activeTab === 'marketplace'"
                         x-transition:enter="transition ease-out duration-250"
                         x-transition:enter-start="opacity-0 translate-y-2"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         class="bg-surface rounded-3xl border border-line/80 p-5 sm:p-6 shadow-[0_2px_10px_rgba(15,23,42,0.03)] space-y-4">
                    <div class="space-y-3">
                        <div class="flex items-center justify-between gap-3">
                            <h2 class="font-display font-extrabold text-lg sm:text-xl text-ink">Produk Saya</h2>
                            <button type="button" @click="newListingModal = true"
                                    class="px-4 py-1.5 rounded-full bg-brand hover:bg-brand-hover text-white text-xs font-bold cursor-pointer">
                                + Tambah
                            </button>
                        </div>

                        <!-- Commodity Category Chips aligned with Filter Button -->
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="flex items-center gap-2 overflow-x-auto pb-1 sm:pb-0 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                                <a href="{{ route('farmbridge.index', array_filter(['tab' => 'marketplace', 'q' => $filters['q'] ?? null, 'sort' => ($filters['sort'] ?? 'latest') !== 'latest' ? $filters['sort'] : null])) }}"
                                   class="px-3.5 py-1.5 rounded-full text-xs font-bold whitespace-nowrap border transition-colors {{ empty($filters['commodity']) ? 'bg-brand text-white border-brand shadow-xs' : 'bg-ground text-ink border-line/80 hover:bg-brand-soft hover:text-brand' }}">
                                    Semua
                                </a>
                                @foreach($commodities as $c)
                                    @php $isSelectedComm = (string)($filters['commodity'] ?? '') === (string)$c->id; @endphp
                                    <a href="{{ route('farmbridge.index', array_filter(['tab' => 'marketplace', 'commodity' => $c->id, 'q' => $filters['q'] ?? null, 'sort' => ($filters['sort'] ?? 'latest') !== 'latest' ? $filters['sort'] : null])) }}"
                                       class="px-3.5 py-1.5 rounded-full text-xs font-bold whitespace-nowrap border transition-colors {{ $isSelectedComm ? 'bg-brand text-white border-brand shadow-xs' : 'bg-ground text-ink border-line/80 hover:bg-brand-soft hover:text-brand' }}">
                                        {{ $c->name }}
                                    </a>
                                @endforeach
                            </div>

                            <div class="flex items-center gap-2 shrink-0 self-start sm:self-auto">
                                @if($hasActiveMarketFilters)
                                    <a href="{{ route('farmbridge.index', ['tab' => 'marketplace']) }}"
                                       class="px-3.5 py-1.5 rounded-full bg-brand-soft text-brand text-xs font-bold whitespace-nowrap">Reset</a>
                                @endif
                                <button type="button" @click="showFilterBar = !showFilterBar"
                                        class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full bg-ground hover:bg-slate-200/70 text-xs font-bold text-ink transition-colors cursor-pointer whitespace-nowrap">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-9.75 0h9.75" />
                                    </svg>
                                    <span>Filter</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <form x-show="showFilterBar" x-cloak x-transition action="{{ route('farmbridge.index') }}" method="GET"
                          class="p-3 rounded-2xl bg-ground grid grid-cols-1 sm:grid-cols-3 gap-2 items-center">
                        <input type="hidden" name="tab" value="marketplace">
                        <input type="hidden" name="q" value="{{ $filters['q'] ?? '' }}">
                        <select name="commodity" class="px-3 py-2 rounded-xl border border-line bg-surface text-xs">
                            <option value="">Semua Komoditas</option>
                            @foreach($commodities as $c)<option value="{{ $c->id }}" {{ (string)($filters['commodity'] ?? '') === (string)$c->id ? 'selected' : '' }}>{{ $c->name }}</option>@endforeach
                        </select>
                        <select name="sort" class="px-3 py-2 rounded-xl border border-line bg-surface text-xs">
                            <option value="latest" {{ ($filters['sort'] ?? 'latest') === 'latest' ? 'selected' : '' }}>Terbaru</option>
                            <option value="price_asc" {{ ($filters['sort'] ?? '') === 'price_asc' ? 'selected' : '' }}>Harga Termurah</option>
                            <option value="price_desc" {{ ($filters['sort'] ?? '') === 'price_desc' ? 'selected' : '' }}>Harga Termahal</option>
                        </select>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-brand hover:bg-brand-hover text-white font-bold text-xs cursor-pointer transition-colors">Terapkan</button>
                    </form>

                    <!-- Grid Produk (Rasio Gambar 4:3 + Placeholder Berikon) -->
                    <div class="grid grid-cols-1 min-[480px]:grid-cols-2 lg:grid-cols-3 gap-3.5 sm:gap-4">
                        @forelse($products as $prod)
                            @php
                                $qty = (float) $prod->available_quantity;
                                $isOut = $qty <= 0;
                                $isLow = $qty > 0 && $qty <= 10;
                                $refPrice = $pihpsPriceMap->get(strtolower($prod->commodity->name ?? ''));
                                $prodImg = $resolveProductImg($prod);
                            @endphp
                            <article class="group rounded-2xl border border-line/80 bg-surface overflow-hidden flex flex-col justify-between hover:border-brand/40 hover:shadow-sm transition-all">
                                <div>
                                    <div class="relative w-full aspect-[4/3] bg-ground overflow-hidden">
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
                                        <span class="absolute top-2.5 right-2.5 text-[11px] font-bold px-2.5 py-0.5 rounded-full {{ $prod->status === 'active' ? 'bg-brand text-white' : 'bg-ink text-white' }}">
                                            {{ match($prod->status) { 'active' => 'Aktif', 'draft' => 'Draf', 'inactive' => 'Nonaktif', 'sold_out' => 'Habis', default => ucfirst($prod->status) } }}
                                        </span>
                                        @if($isOut)
                                            <span class="absolute bottom-2.5 left-2.5 bg-coral text-white text-[10px] font-bold px-2.5 py-0.5 rounded-full">Stok Habis</span>
                                        @elseif($isLow)
                                            <span class="absolute bottom-2.5 left-2.5 bg-amber text-white text-[10px] font-bold px-2.5 py-0.5 rounded-full">Stok Menipis</span>
                                        @endif
                                    </div>
                                    <div class="p-4 pb-2 space-y-1">
                                        <div class="flex items-center justify-between text-[11px] text-ink-muted">
                                            <span>{{ $prod->commodity->name }}</span>
                                            <span class="font-bold tabular-nums {{ $isOut ? 'text-coral' : ($isLow ? 'text-amber' : '') }}">{{ number_format($qty, 0, ',', '.') }} {{ $prod->commodity->unit }}</span>
                                        </div>
                                        <h3 class="font-display font-bold text-sm text-ink line-clamp-1">{{ $prod->title }}</h3>
                                    </div>
                                </div>

                                <div class="p-4 pt-2 border-t border-line/70 space-y-2.5">
                                    <div class="flex items-baseline justify-between gap-2">
                                        <div class="font-display font-extrabold text-base text-ink tabular-nums">
                                            Rp {{ number_format($prod->price_per_unit, 0, ',', '.') }}<span class="text-xs font-normal text-ink-muted">/{{ $prod->commodity->unit }}</span>
                                        </div>
                                        @if($refPrice)
                                            <span class="text-[10px] text-ink-muted tabular-nums">PIHPS Rp {{ number_format($refPrice, 0, ',', '.') }}</span>
                                        @endif
                                    </div>

                                    <div class="grid grid-cols-2 gap-2">
                                        <button type="button" @click="selectedListing = {{ $prod }}; editListingModal = true"
                                                class="py-1.5 rounded-full text-xs font-bold bg-ground hover:bg-slate-200/70 text-ink cursor-pointer">
                                            Edit
                                        </button>
                                        <button type="button"
                                                @click="openConfirm('Hapus Produk?', 'Produk yang dihapus tidak akan tampil lagi di marketplace.', '{{ route('farmbridge.delete-listing') }}', 'listing_id', {{ $prod->id }}, 'Ya, Hapus')"
                                                class="w-full py-1.5 rounded-full text-xs font-bold bg-white hover:bg-coral-soft text-coral border border-line cursor-pointer transition-colors">
                                            Hapus
                                        </button>
                                    </div>
                                </div>
                            </article>
                        @empty
                            <div class="sm:col-span-2 lg:col-span-3 py-12 text-center space-y-2">
                                <p class="text-xs font-semibold text-ink-muted">Belum ada daftar produk.</p>
                                @if($hasActiveMarketFilters)
                                    <a href="{{ route('farmbridge.index', ['tab' => 'marketplace']) }}" class="inline-block px-4 py-1.5 rounded-full bg-brand text-white text-xs font-bold">Reset Filter</a>
                                @endif
                            </div>
                        @endforelse
                    </div>
                </section>

                <!-- ========================================== -->
                <!-- TAB 2: PESANAN PEMBELIAN (+ KARTU RINGKAS) -->
                <!-- ========================================== -->
                <section x-show="activeTab === 'incoming_orders'" x-cloak
                         x-transition:enter="transition ease-out duration-250"
                         x-transition:enter-start="opacity-0 translate-y-2"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         class="space-y-5">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="bg-surface rounded-3xl border border-line/80 p-5 shadow-[0_2px_10px_rgba(15,23,42,0.03)]">
                            <span class="text-xs font-semibold text-ink-muted block">Perlu Dikirim</span>
                            <div class="font-display font-extrabold text-xl text-amber tabular-nums mt-1.5">{{ $packingOrdersCount }}</div>
                        </div>
                        <div class="bg-surface rounded-3xl border border-line/80 p-5 shadow-[0_2px_10px_rgba(15,23,42,0.03)]">
                            <span class="text-xs font-semibold text-ink-muted block">Dalam Pengiriman</span>
                            <div class="font-display font-extrabold text-xl text-wallet tabular-nums mt-1.5">{{ $shippedOrdersCount }}</div>
                        </div>
                        <div class="bg-surface rounded-3xl border border-line/80 p-5 shadow-[0_2px_10px_rgba(15,23,42,0.03)]">
                            <span class="text-xs font-semibold text-ink-muted block">Selesai</span>
                            <div class="font-display font-extrabold text-xl text-brand tabular-nums mt-1.5">{{ $completedOrdersCount }}</div>
                        </div>
                    </div>

                    <div class="bg-surface rounded-3xl border border-line/80 p-5 sm:p-6 shadow-[0_2px_10px_rgba(15,23,42,0.03)] space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <h2 class="font-display font-extrabold text-lg sm:text-xl text-ink">Pesanan Pembelian</h2>
                            <div class="inline-flex flex-wrap items-center p-1 rounded-full bg-ground">
                                <button type="button" @click="orderStatusFilter = 'all'" :class="orderStatusFilter === 'all' ? 'bg-surface text-ink shadow-xs' : 'text-ink-muted'" class="px-3 py-1 rounded-full text-xs font-bold cursor-pointer">Semua</button>
                                <button type="button" @click="orderStatusFilter = 'packing'" :class="orderStatusFilter === 'packing' ? 'bg-surface text-ink shadow-xs' : 'text-ink-muted'" class="px-3 py-1 rounded-full text-xs font-bold cursor-pointer">Dikemas ({{ $packingOrdersCount }})</button>
                                <button type="button" @click="orderStatusFilter = 'shipped'" :class="orderStatusFilter === 'shipped' ? 'bg-surface text-ink shadow-xs' : 'text-ink-muted'" class="px-3 py-1 rounded-full text-xs font-bold cursor-pointer">Dikirim ({{ $shippedOrdersCount }})</button>
                                <button type="button" @click="orderStatusFilter = 'completed'" :class="orderStatusFilter === 'completed' ? 'bg-surface text-ink shadow-xs' : 'text-ink-muted'" class="px-3 py-1 rounded-full text-xs font-bold cursor-pointer">Selesai ({{ $completedOrdersCount }})</button>
                                <button type="button" @click="orderStatusFilter = 'cancelled'" :class="orderStatusFilter === 'cancelled' ? 'bg-surface text-ink shadow-xs' : 'text-ink-muted'" class="px-3 py-1 rounded-full text-xs font-bold cursor-pointer">Dibatalkan ({{ $cancelledOrdersCount }})</button>
                            </div>
                        </div>

                        @if(isset($incomingOrders) && $incomingOrders->count() > 0)
                            <div class="divide-y divide-line/70">
                                @foreach($incomingOrders as $ordItem)
                                    @php
                                        $ordBadge = match($ordItem->status) { 'packing' => 'bg-amber-soft text-amber', 'shipped' => 'bg-wallet-soft text-wallet', 'completed' => 'bg-brand-soft text-brand', 'cancelled' => 'bg-coral-soft text-coral', default => 'bg-ground text-ink-muted' };
                                        $ordLabel = match($ordItem->status) { 'packing' => 'Dikemas', 'shipped' => 'Dikirim', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan Pembeli', default => ucfirst($ordItem->status) };
                                    @endphp
                                    <div x-show="orderStatusFilter === 'all' || orderStatusFilter === '{{ $ordItem->status }}'"
                                         x-transition:enter="transition ease-out duration-200"
                                         x-transition:enter-start="opacity-0 translate-y-1"
                                         x-transition:enter-end="opacity-100 translate-y-0"
                                         class="py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                        <div class="space-y-1 text-xs min-w-0">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="font-mono font-bold text-ink">{{ $ordItem->order->order_code ?? ('ORD-' . $ordItem->order_id) }}</span>
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $ordBadge }}">{{ $ordLabel }}</span>
                                            </div>
                                            <div class="font-bold text-sm text-ink">{{ $ordItem->productListing->title ?? 'Produk' }}</div>
                                            <div class="text-ink-muted">
                                                {{ $ordItem->order->buyer->name ?? 'Pembeli' }} · {{ number_format($ordItem->quantity, 0, ',', '.') }} {{ $ordItem->productListing->commodity->unit ?? 'kg' }} · <strong class="text-brand">Rp {{ number_format($ordItem->subtotal, 0, ',', '.') }}</strong>
                                            </div>
                                            @if($ordItem->order?->delivery_address)
                                                <div class="text-[11px] text-ink-muted">Alamat: {{ $ordItem->order->delivery_address }}</div>
                                            @endif
                                            @if($ordItem->order?->delivery_notes)
                                                <div class="text-[11px] text-ink bg-ground px-2.5 py-1 rounded-lg inline-block"><strong>Catatan:</strong> {{ $ordItem->order->delivery_notes }}</div>
                                            @endif
                                            @if($ordItem->status === 'cancelled' && $ordItem->cancellation_reason)
                                                <div class="text-[11px] text-coral">Alasan: {{ $ordItem->cancellation_reason }}</div>
                                            @endif
                                        </div>
                                        <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                                            @if($ordItem->order?->payment && $ordItem->order->payment->status === 'paid')
                                                <a href="{{ route('farmbridge.payments.show', $ordItem->order->payment) }}" class="px-3 py-1.5 rounded-full text-xs font-bold bg-brand-soft text-brand">
                                                    {{ $ordItem->order->payment->payment_method_label }} · Bukti
                                                </a>
                                            @endif
                                            @if($ordItem->order?->buyer_id)
                                                <button type="button" @click="openChatWith({{ $ordItem->order->buyer_id }})" class="px-3.5 py-1.5 rounded-full text-xs font-bold bg-ground hover:bg-brand-soft text-ink hover:text-brand border border-line cursor-pointer">
                                                    Chat Pembeli
                                                </button>
                                            @endif
                                            @if($ordItem->status === 'packing')
                                                <form action="{{ route('farmbridge.ship-order-item') }}" method="POST" x-data="{ loading: false }" @submit="loading = true" class="shrink-0">
                                                    @csrf<input type="hidden" name="order_item_id" value="{{ $ordItem->id }}"><input type="hidden" name="_tab" value="incoming_orders">
                                                    <button type="submit" :disabled="loading" class="px-4 py-1.5 rounded-full text-xs font-bold text-white bg-brand hover:bg-brand-hover cursor-pointer disabled:opacity-60">
                                                        <span x-text="loading ? '...' : 'Ubah ke Dikirim'"></span>
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="py-10 text-center text-xs text-ink-muted">Belum ada pesanan.</p>
                        @endif
                    </div>
                </section>

                <!-- ========================================== -->
                <!-- TAB 3: KOLEKTIF (+ RINGKASAN KOLEKTIF)     -->
                <!-- ========================================== -->
                <section x-show="activeTab === 'collective'" x-cloak
                         x-transition:enter="transition ease-out duration-250"
                         x-transition:enter-start="opacity-0 translate-y-2"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         class="space-y-5">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="bg-surface rounded-3xl border border-line/80 p-5 shadow-[0_2px_10px_rgba(15,23,42,0.03)]">
                            <span class="text-xs font-semibold text-ink-muted block">Permintaan Terbuka</span>
                            <div class="font-display font-extrabold text-xl text-brand tabular-nums mt-1.5">{{ $openDemandsCount }}</div>
                        </div>
                        <div class="bg-surface rounded-3xl border border-line/80 p-5 shadow-[0_2px_10px_rgba(15,23,42,0.03)]">
                            <span class="text-xs font-semibold text-ink-muted block">Pasokan Perlu Dikirim</span>
                            <div class="font-display font-extrabold text-xl text-amber tabular-nums mt-1.5">{{ $packingContribCount }}</div>
                        </div>
                    </div>

                    <div class="bg-surface rounded-3xl border border-line/80 p-5 sm:p-6 shadow-[0_2px_10px_rgba(15,23,42,0.03)] space-y-5">
                        <h2 class="font-display font-extrabold text-lg sm:text-xl text-ink">Kolektif</h2>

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
                                        <a href="{{ route('farmbridge.index', ['tab' => 'collective']) }}" class="px-3 py-2 rounded-xl bg-surface text-xs font-bold">Reset</a>
                                    @endif
                                </div>
                            </form>

                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                                @forelse($demands as $demand)
                                    @php
                                        $percent = $demand->required_quantity > 0 ? min(100, round(($demand->fulfilled_quantity / $demand->required_quantity) * 100)) : 0;
                                        $remaining = max(0, $demand->required_quantity - $demand->fulfilled_quantity);
                                        $daysToDeadline = $demand->deadline_at ? (int) now()->diffInDays($demand->deadline_at, false) : null;
                                        $shortStatus = match($demand->status) { 'open' => 'Terbuka', 'partially_fulfilled' => 'Sebagian', 'fulfilled' => 'Terpenuhi', 'expired' => 'Berakhir', default => ucfirst($demand->status) };
                                        $statusPill = match($demand->status) { 'fulfilled' => 'bg-brand-soft text-brand', 'expired' => 'bg-ground text-ink-muted', default => 'bg-amber-soft text-amber' };
                                        $canContribute = $remaining > 0 && $demand->status !== 'expired' && !($demand->deadline_at && $demand->deadline_at->isPast());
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
                                            <div class="grid {{ $canContribute ? 'grid-cols-2' : 'grid-cols-1' }} gap-2">
                                                <button type="button" @click="selectedDemandView = {{ $demand->id }}"
                                                        class="py-2 rounded-full text-xs font-bold bg-ground hover:bg-slate-200/70 text-ink cursor-pointer">
                                                    Detail
                                                </button>
                                                @if($canContribute)
                                                    <button type="button" @click="selectedDemand = {{ $demand }}; contributeQty = Math.min(100, {{ $remaining }}); contributeModal = true"
                                                            class="py-2 rounded-full text-xs font-bold bg-brand hover:bg-brand-hover text-white cursor-pointer">
                                                        Ikut Pasok
                                                    </button>
                                                @endif
                                            </div>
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
                                $allItems = $demand->collectiveBatch ? $demand->collectiveBatch->items : collect();
                                $visibleItems = $currentUser ? $allItems->filter(fn($it) => $it->harvestPlan && $it->harvestPlan->farmer_id === $currentUser->id) : collect();
                                $canContribute = $remaining > 0 && $demand->status !== 'expired' && !($demand->deadline_at && $demand->deadline_at->isPast());
                            @endphp
                            <div x-show="selectedDemandView === {{ $demand->id }}" x-cloak
                                 x-transition:enter="transition ease-out duration-250"
                                 x-transition:enter-start="opacity-0 translate-y-2"
                                 x-transition:enter-end="opacity-100 translate-y-0"
                                 class="space-y-4">
                                <button type="button" @click="selectedDemandView = null" class="text-xs font-bold text-brand hover:underline cursor-pointer">&larr; Kembali</button>

                                <div class="rounded-2xl border border-line/80 p-5 space-y-5">
                                    <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-5">
                                        <div class="flex-1 space-y-3">
                                            <div class="flex items-center gap-2 text-xs">
                                                <span class="px-2.5 py-0.5 rounded-full font-bold bg-wallet-soft text-wallet">{{ $demand->commodity->name }}</span>
                                                @if($demand->buyer_id)
                                                    <button type="button" @click="openChatWith({{ $demand->buyer_id }})" class="px-2.5 py-0.5 rounded-full font-bold bg-ground hover:bg-brand-soft text-ink hover:text-brand cursor-pointer">Chat Pembeli</button>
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

                                        <div class="lg:w-64 bg-ground rounded-2xl p-4 space-y-3 shrink-0">
                                            <div class="font-display font-extrabold text-xl text-brand tabular-nums">Rp {{ number_format($demand->buyer_price, 0, ',', '.') }}<span class="text-xs font-normal text-ink-muted">/{{ $demand->commodity->unit }}</span></div>
                                            @if($canContribute)
                                                <button type="button" @click="selectedDemand = {{ $demand }}; contributeQty = Math.min(100, {{ $remaining }}); contributeModal = true"
                                                        class="w-full py-2 rounded-full font-bold text-xs bg-brand hover:bg-brand-hover text-white cursor-pointer">
                                                    Ikut Pasok
                                                </button>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="pt-4 border-t border-line/70 space-y-2.5">
                                        @forelse($visibleItems as $item)
                                            @php
                                                $isCancelled = in_array($item->status, ['cancelled', 'auto_cancelled']);
                                                $cStep = match($item->status) { 'accepted', 'packing' => 1, 'shipped' => 2, 'completed' => 4, default => 1 };
                                                $cBadgeLabel = match($item->status) { 'accepted', 'packing' => 'Dikemas', 'shipped' => 'Dikirim', 'completed' => 'Selesai', 'auto_cancelled' => 'BATAL OTOMATIS', 'cancelled' => 'Dibatalkan', default => ucfirst($item->status) };
                                            @endphp
                                            <div class="p-3.5 rounded-2xl bg-ground space-y-2.5 text-xs">
                                                <div class="flex flex-wrap items-center justify-between gap-2">
                                                    <div>
                                                        <strong class="text-ink">{{ number_format($item->contributed_quantity, 0, ',', '.') }} {{ $demand->commodity->unit }}</strong>
                                                        <span class="text-ink-muted"> · Rp {{ number_format($item->contributed_quantity * $item->unit_price, 0, ',', '.') }} · {{ $cBadgeLabel }}</span>
                                                    </div>
                                                    @if(in_array($item->status, ['accepted', 'packing']))
                                                        <div class="flex items-center gap-2">
                                                            <form action="{{ route('farmbridge.ship-contribution') }}" method="POST" x-data="{ loading: false }" @submit="loading = true">
                                                                @csrf<input type="hidden" name="item_id" value="{{ $item->id }}">
                                                                <button type="submit" :disabled="loading" class="px-3.5 py-1.5 rounded-full text-xs font-bold text-white bg-brand cursor-pointer disabled:opacity-60">
                                                                    <span x-text="loading ? '...' : 'Ubah ke Dikirim'"></span>
                                                                </button>
                                                            </form>
                                                            <button type="button"
                                                                    @click="openConfirm('Batalkan Pasokan?', 'Pasokan kolektif ini akan dibatalkan dan kuota panen Anda dikembalikan.', '{{ route('farmbridge.cancel-contribution') }}', 'item_id', {{ $item->id }}, 'Ya, Batalkan')"
                                                                    class="px-3 py-1.5 rounded-full text-xs font-bold bg-surface hover:bg-coral-soft text-coral border border-line cursor-pointer transition-colors">
                                                                Batalkan
                                                            </button>
                                                        </div>
                                                    @endif
                                                </div>
                                                @if($item->isWarningPeriod())
                                                    <div class="px-3 py-2 rounded-xl bg-amber-soft text-amber text-[11px] font-bold">
                                                        PERINGATAN H+{{ $item->days_passed }}: Batas pengiriman dalam {{ max(0, 14 - $item->days_passed) }} hari
                                                    </div>
                                                @endif
                                                @if(!$isCancelled)
                                                    <div class="grid grid-cols-4 gap-1 text-[10px] font-bold pt-2 border-t border-line/60 text-center">
                                                        @foreach(['Dikemas', 'Dikirim', 'Diterima', 'Cair'] as $idx => $label)
                                                            @php $done = $cStep >= ($idx + 1); @endphp
                                                            <div class="flex flex-col items-center gap-1">
                                                                <span class="w-4 h-4 rounded-full {{ $done ? 'bg-brand text-white' : 'bg-line text-ink-muted' }} flex items-center justify-center text-[9px]">{{ $idx + 1 }}</span>
                                                                <span class="{{ $done ? 'text-ink' : 'text-ink-muted' }}">{{ $label }}</span>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                @endif
                                                @if(in_array($item->status, ['accepted', 'packing']))
                                                    <div x-show="showDemoTools" x-cloak class="pt-2 border-t border-line/60 flex items-center justify-between text-[11px] text-ink-muted">
                                                        <span>Simulasi (H+{{ $item->days_passed }})</span>
                                                        <div class="flex gap-1.5">
                                                            <form action="{{ route('farmbridge.simulate-sla') }}" method="POST">@csrf<input type="hidden" name="item_id" value="{{ $item->id }}"><input type="hidden" name="days" value="11"><button type="submit" class="px-2.5 py-0.5 rounded-full bg-surface border border-dashed border-slate-300 font-semibold cursor-pointer">H+11</button></form>
                                                            <form action="{{ route('farmbridge.simulate-sla') }}" method="POST">@csrf<input type="hidden" name="item_id" value="{{ $item->id }}"><input type="hidden" name="days" value="14"><button type="submit" class="px-2.5 py-0.5 rounded-full bg-surface border border-dashed border-slate-300 font-semibold cursor-pointer">H+14</button></form>
                                                        </div>
                                                    </div>
                                                @endif
                                            </div>
                                        @empty
                                            <p class="text-xs text-ink-muted py-4 text-center">Belum ikut memasok.</p>
                                        @endforelse
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>

                <!-- ========================================== -->
                <!-- TAB 4: RENCANA PANEN & SMART MATCHING      -->
                <!-- ========================================== -->
                <section x-show="activeTab === 'smart_matching'" x-cloak
                         x-transition:enter="transition ease-out duration-250"
                         x-transition:enter-start="opacity-0 translate-y-2"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         class="space-y-5">
                    <div class="bg-surface rounded-3xl border border-line/80 p-5 sm:p-6 shadow-[0_2px_10px_rgba(15,23,42,0.03)] space-y-4">
                        <div class="flex items-center justify-between gap-3">
                            <h2 class="font-display font-extrabold text-lg text-ink">Rencana Panen</h2>
                            <button type="button" @click="newHarvestPlanModal = true" class="px-4 py-1.5 rounded-full bg-brand hover:bg-brand-hover text-white font-bold text-xs cursor-pointer">+ Tambah</button>
                        </div>
                        @if(isset($myHarvestPlans) && $myHarvestPlans->count() > 0)
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                @foreach($myHarvestPlans as $plan)
                                    @php
                                        $planStatusMeta = match($plan->status) {
                                            'published' => ['label' => 'Aktif', 'pill' => 'bg-brand-soft text-brand'],
                                            'partially_allocated' => ['label' => 'Terpakai Sebagian', 'pill' => 'bg-wallet-soft text-wallet'],
                                            'fully_allocated' => ['label' => 'Stok Habis', 'pill' => 'bg-amber-soft text-amber'],
                                            'harvested' => ['label' => 'Sudah Panen', 'pill' => 'bg-emerald-100 text-brand'],
                                            'draft' => ['label' => 'Draf', 'pill' => 'bg-ground text-ink-muted'],
                                            'cancelled' => ['label' => 'Dibatalkan', 'pill' => 'bg-coral-soft text-coral'],
                                            default => ['label' => ucfirst((string) $plan->status), 'pill' => 'bg-ground text-ink-muted'],
                                        };
                                    @endphp
                                    <div class="rounded-2xl border border-line/80 p-4 flex flex-col justify-between gap-3">
                                        <div class="space-y-1">
                                            <div class="flex items-center justify-between gap-2 text-[11px]">
                                                <span class="font-bold text-brand truncate">{{ $plan->commodity->name ?? 'Komoditas' }}</span>
                                                <span class="px-2.5 py-0.5 rounded-full font-bold shrink-0 {{ $planStatusMeta['pill'] }}">{{ $planStatusMeta['label'] }}</span>
                                            </div>
                                            <div class="font-display font-extrabold text-base text-ink tabular-nums">
                                                {{ number_format($plan->available_quantity, 0, ',', '.') }} / {{ number_format($plan->estimated_quantity, 0, ',', '.') }} {{ $plan->commodity->unit ?? 'kg' }}
                                            </div>
                                            <div class="text-xs text-ink-muted">Panen {{ optional($plan->estimated_harvest_date)->format('d M Y') }}@if($plan->target_price) · Target Rp {{ number_format($plan->target_price, 0, ',', '.') }}@endif</div>
                                        </div>
                                        <div class="space-y-2 pt-2 border-t border-line/70">
                                            <div class="grid grid-cols-2 gap-2">
                                                <button type="button" @click="selectedHarvestPlan = {{ $plan->toJson() }}; editHarvestPlanModal = true" class="py-1.5 rounded-full text-xs font-bold bg-ground cursor-pointer">Edit</button>
                                                <button type="button"
                                                        @click="openConfirm('Hapus Rencana Panen?', 'Rencana panen ini akan dihapus dari daftar Anda.', '{{ route('farmbridge.harvest-plans.delete') }}', 'harvest_plan_id', {{ $plan->id }}, 'Ya, Hapus')"
                                                        class="w-full py-1.5 rounded-full text-xs font-bold border border-line hover:bg-coral-soft text-coral cursor-pointer transition-colors">
                                                    Hapus
                                                </button>
                                            </div>
                                            @if(!in_array($plan->status, ['harvested', 'cancelled'], true) && (float) $plan->available_quantity > 0 && !$plan->productListing)
                                                <form action="{{ route('farmbridge.simulate-harvest-due') }}" method="POST">
                                                    @csrf
                                                    <input type="hidden" name="harvest_plan_id" value="{{ $plan->id }}">
                                                    <input type="hidden" name="_tab" value="marketplace">
                                                    <button type="submit" class="w-full py-1.5 rounded-full text-xs font-bold bg-brand-soft hover:bg-brand text-brand hover:text-white border border-brand/25 cursor-pointer transition-colors">
                                                        Panen Sekarang &rarr; Masuk Produk
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="py-6 text-center text-xs text-ink-muted">Belum ada rencana panen.</p>
                        @endif
                    </div>

                    <div class="bg-surface rounded-3xl border border-line/80 p-5 sm:p-6 shadow-[0_2px_10px_rgba(15,23,42,0.03)] space-y-4">
                        <h2 class="font-display font-extrabold text-lg text-ink">Rekomendasi Smart Matching</h2>
                        @forelse($smartMatches ?? [] as $rec)
                            @php $md = $rec->buyerDemand; $unit = $md?->commodity?->unit ?? 'kg'; $rem = $md ? max(0, (float) $md->required_quantity - (float) $md->fulfilled_quantity) : 0; @endphp
                            <div class="p-4 rounded-2xl border border-line/80 space-y-2.5">
                                <div class="text-xs">
                                    <span class="px-2.5 py-0.5 rounded-full font-bold bg-violet-soft text-violet">{{ number_format($rec->match_score, 0) }}%</span>
                                    <strong class="ml-2 text-sm text-ink">{{ $md?->commodity?->name ?? 'Komoditas' }} · Rp {{ number_format($md?->buyer_price ?? 0, 0, ',', '.') }}/{{ $unit }}</strong>
                                </div>
                                @foreach($rec->items as $mi)
                                    @php
                                        $hp = $mi->harvestPlan;
                                        $canTakeMatch = $currentUser && ($hp?->farmer_id === $currentUser->id) && $md && $rem > 0 && in_array($md->status, ['open', 'partially_fulfilled']) && !($md->deadline_at && $md->deadline_at->isPast()) && (float) ($hp?->available_quantity ?? 0) > 0;
                                        $takeQty = min((float) $mi->matched_quantity, $rem, (float) ($hp?->available_quantity ?? 0));
                                    @endphp
                                    <div class="px-3.5 py-2.5 rounded-xl bg-ground flex flex-wrap items-center justify-between gap-2 text-xs">
                                        <span>{{ number_format($mi->matched_quantity, 0, ',', '.') }} {{ $unit }} ({{ optional($hp?->estimated_harvest_date)->format('d M Y') }})</span>
                                        <div class="flex items-center gap-2 shrink-0">
                                            @if($md?->buyer_id)
                                                <button type="button" @click="openChatWith({{ $md->buyer_id }})" class="px-3 py-1 rounded-full bg-surface border border-line text-ink font-bold cursor-pointer">Chat Pembeli</button>
                                            @endif
                                            @if($canTakeMatch && $takeQty >= 1)
                                                <form action="{{ route('farmbridge.contribute') }}" method="POST" x-data="{ loading: false }" @submit="loading = true">
                                                    @csrf
                                                    <input type="hidden" name="_tab" value="smart_matching">
                                                    <input type="hidden" name="demand_id" value="{{ $md->id }}">
                                                    <input type="hidden" name="harvest_plan_id" value="{{ $hp->id }}">
                                                    <input type="hidden" name="match_recommendation_id" value="{{ $rec->id }}">
                                                    <input type="hidden" name="contributed_quantity" value="{{ $takeQty }}">
                                                    <button type="submit" :disabled="loading" class="px-3.5 py-1 rounded-full bg-brand text-white font-bold cursor-pointer disabled:opacity-60">
                                                        <span x-text="loading ? '...' : 'Pasok {{ number_format($takeQty, 0, ',', '.') }} {{ $unit }}'"></span>
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @empty
                            <p class="py-6 text-center text-xs text-ink-muted">Belum ada rekomendasi.</p>
                        @endforelse
                    </div>
                </section>

                <!-- ========================================== -->
                <!-- TAB 5: HARGA PASAR                         -->
                <!-- ========================================== -->
                <section x-show="activeTab === 'prices'" x-cloak
                         x-transition:enter="transition ease-out duration-250"
                         x-transition:enter-start="opacity-0 translate-y-2"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         class="bg-surface rounded-3xl border border-line/80 p-5 sm:p-6 shadow-[0_2px_10px_rgba(15,23,42,0.03)] space-y-4">
                    <h2 class="font-display font-extrabold text-lg sm:text-xl text-ink">Harga Pasar</h2>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs text-ink-muted">
                            <thead class="border-b border-line text-ink font-bold">
                                <tr><th class="py-3 px-4">Komoditas</th><th class="py-3 px-4">Harga Pasar</th><th class="py-3 px-4">Batas Petani (±10%)</th><th class="py-3 px-4">Pasar / Sumber</th><th class="py-3 px-4">Tanggal</th></tr>
                            </thead>
                            <tbody class="divide-y divide-line/70">
                                @foreach($priceReferences as $ref)
                                    @php
                                        $minAllowed = (int) round((float) $ref->price * 0.90);
                                        $maxAllowed = (int) round((float) $ref->price * 1.10);
                                    @endphp
                                    <tr>
                                        <td class="py-3 px-4 font-bold text-ink">{{ $ref->commodity->name }} ({{ $ref->commodity->unit }})</td>
                                        <td class="py-3 px-4 font-display font-extrabold text-brand tabular-nums">Rp {{ number_format($ref->price, 0, ',', '.') }}</td>
                                        <td class="py-3 px-4 font-semibold text-ink tabular-nums">Rp {{ number_format($minAllowed, 0, ',', '.') }} – Rp {{ number_format($maxAllowed, 0, ',', '.') }}</td>
                                        <td class="py-3 px-4">
                                            <div>{{ $ref->market_location }}</div>
                                            <div class="text-[10px] font-semibold {{ str_contains(strtolower($ref->source), 'bank indonesia') ? 'text-brand' : 'text-ink-muted' }}">{{ $ref->source }}</div>
                                        </td>
                                        <td class="py-3 px-4 font-mono">{{ $ref->recorded_at }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>

                <!-- ========================================== -->
                <!-- TAB 5B: CHAT ANTAR PETANI & PEMBELI        -->
                <!-- ========================================== -->
                <section x-show="activeTab === 'chat'" x-cloak
                         x-transition:enter="transition ease-out duration-250"
                         x-transition:enter-start="opacity-0 translate-y-2"
                         x-transition:enter-end="opacity-100 translate-y-0">
                    @include('partials.chat-panel')
                </section>

                <!-- ========================================== -->
                <!-- TAB 6: DANA & KESEPAKATAN (+ KARTU RINGKAS) -->
                <!-- ========================================== -->
                <section x-show="activeTab === 'my_activity'" x-cloak
                         x-transition:enter="transition ease-out duration-250"
                         x-transition:enter-start="opacity-0 translate-y-2"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         class="space-y-5">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="bg-surface rounded-3xl border border-line/80 p-5 shadow-[0_2px_10px_rgba(15,23,42,0.03)]">
                            <span class="text-xs font-semibold text-ink-muted block">Pendapatan Cair</span>
                            <div class="font-display font-extrabold text-lg sm:text-xl text-brand tabular-nums mt-1.5">Rp {{ number_format($paidPayoutTotal, 0, ',', '.') }}</div>
                        </div>
                        <div class="bg-surface rounded-3xl border border-line/80 p-5 shadow-[0_2px_10px_rgba(15,23,42,0.03)]">
                            <span class="text-xs font-semibold text-ink-muted block">Produk Aktif</span>
                            <div class="font-display font-extrabold text-lg sm:text-xl text-ink tabular-nums mt-1.5">{{ $activeProductsCount }}<span class="text-xs font-semibold text-ink-muted">/{{ $totalProductsCount }}</span></div>
                        </div>
                        <div class="bg-surface rounded-3xl border border-line/80 p-5 shadow-[0_2px_10px_rgba(15,23,42,0.03)]">
                            <span class="text-xs font-semibold text-ink-muted block">Pencairan</span>
                            <div class="font-display font-extrabold text-lg sm:text-xl text-ink tabular-nums mt-1.5">{{ $myPayouts->count() }}</div>
                        </div>
                    </div>

                    <div class="bg-surface rounded-3xl border border-line/80 p-5 sm:p-6 shadow-[0_2px_10px_rgba(15,23,42,0.03)] space-y-4">
                        <div class="flex items-center justify-between">
                            <h2 class="font-display font-extrabold text-lg text-ink">Riwayat Pencairan Dana</h2>
                            <span class="font-display font-extrabold text-xl text-brand tabular-nums">Rp {{ number_format($myPayouts->sum('net_amount'), 0, ',', '.') }}</span>
                        </div>
                        <div class="divide-y divide-line/70">
                            @forelse($myPayouts as $payout)
                                <div class="py-3 flex items-center justify-between text-xs">
                                    <span><strong class="text-ink">{{ $payout->order_item_id ? 'Marketplace' : 'Kolektif' }}</strong> · <span class="text-ink-muted">{{ \Carbon\Carbon::parse($payout->paid_at)->format('d M Y') }}</span></span>
                                    <strong class="text-brand tabular-nums">+ Rp {{ number_format($payout->net_amount, 0, ',', '.') }}</strong>
                                </div>
                            @empty
                                <p class="py-6 text-center text-xs text-ink-muted">Belum ada pencairan dana.</p>
                            @endforelse
                        </div>
                    </div>

                    <div class="bg-surface rounded-3xl border border-line/80 p-5 sm:p-6 shadow-[0_2px_10px_rgba(15,23,42,0.03)] space-y-3">
                        <h3 class="font-display font-bold text-base text-ink">Kesepakatan</h3>
                        @forelse($myAgreements ?? [] as $agr)
                            @php $cbi = $agr->collectiveBatchItem; $dem = $cbi?->collectiveBatch?->buyerDemand; @endphp
                            <div class="py-2.5 flex items-center justify-between text-xs border-t border-line/60">
                                <span>#AGR-{{ str_pad($agr->id, 4, '0', STR_PAD_LEFT) }} · {{ $dem?->commodity?->name ?? 'Komoditas' }} ({{ number_format($cbi?->accepted_quantity ?? 0, 0, ',', '.') }} {{ $dem?->commodity?->unit ?? 'kg' }})</span>
                                <strong class="text-brand tabular-nums">Rp {{ number_format(($cbi?->accepted_quantity ?? 0) * ($cbi?->unit_price ?? 0), 0, ',', '.') }}</strong>
                            </div>
                        @empty
                            <p class="py-4 text-center text-xs text-ink-muted">Belum ada kesepakatan.</p>
                        @endforelse
                    </div>

                    @if($cancelledAlertCount > 0 || $cancelledOrdersCount > 0)
                        <div class="bg-surface rounded-3xl border border-coral/25 p-5 sm:p-6 shadow-[0_2px_10px_rgba(15,23,42,0.03)] space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h3 class="font-display font-bold text-base text-coral">Pemberitahuan Pembatalan Pesanan ({{ $cancelledAlertCount > 0 ? $cancelledAlertCount : $cancelledOrdersCount }})</h3>
                                @if($cancelledAlertCount > 0)
                                    <form action="{{ route('farmbridge.farmer.dismiss-cancelled-alert') }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="_tab" value="my_activity">
                                        <button type="submit" class="px-3 py-1 rounded-full bg-coral text-white font-bold text-[11px] cursor-pointer">Tandai Semua Dibaca</button>
                                    </form>
                                @endif
                            </div>
                            <div class="space-y-2 text-xs">
                                @if($cancelledAlertCount > 0)
                                    @foreach($cancelledOrderAlerts as $cal)
                                        <div class="px-3.5 py-2.5 rounded-2xl bg-coral-soft/60 border border-coral/15 text-ink flex flex-wrap items-center justify-between gap-2">
                                            <span class="min-w-0">
                                                <strong>{{ $cal->order->order_code ?? ('ORD-' . $cal->order_id) }}</strong> ·
                                                {{ $cal->productListing->title ?? 'Produk' }} ({{ number_format($cal->quantity, 0, ',', '.') }} {{ $cal->productListing->commodity->unit ?? 'kg' }})
                                                dibatalkan oleh <strong>{{ $cal->order->buyer->name ?? 'Pembeli' }}</strong>
                                                @if($cal->cancellation_reason): <em>{{ $cal->cancellation_reason }}</em>@endif
                                            </span>
                                            <div class="flex items-center gap-1.5 shrink-0">
                                                @if($cal->order?->buyer_id)
                                                    <button type="button" @click="openChatWith({{ $cal->order->buyer_id }})" class="px-2.5 py-1 rounded-full bg-surface border border-line text-[11px] font-bold text-ink cursor-pointer">Chat Pembeli</button>
                                                @endif
                                                <form action="{{ route('farmbridge.farmer.dismiss-cancelled-alert') }}" method="POST">
                                                    @csrf
                                                    <input type="hidden" name="order_item_id" value="{{ $cal->id }}">
                                                    <input type="hidden" name="_tab" value="my_activity">
                                                    <button type="submit" class="px-2.5 py-1 rounded-full bg-surface text-coral border border-coral/25 text-[11px] font-bold cursor-pointer">Tutup</button>
                                                </form>
                                            </div>
                                        </div>
                                    @endforeach
                                @else
                                    @foreach($incomingOrders->where('status', 'cancelled') as $co)
                                        <div class="px-3.5 py-2.5 rounded-2xl bg-ground border border-line/70 text-ink flex flex-wrap items-center justify-between gap-2">
                                            <span class="min-w-0">
                                                <strong>{{ $co->order->order_code ?? ('ORD-' . $co->order_id) }}</strong> ·
                                                {{ $co->productListing->title ?? 'Produk' }} ({{ number_format($co->quantity, 0, ',', '.') }} {{ $co->productListing->commodity->unit ?? 'kg' }})
                                                dibatalkan oleh <strong>{{ $co->order->buyer->name ?? 'Pembeli' }}</strong>
                                                @if($co->cancellation_reason): <em>{{ $co->cancellation_reason }}</em>@endif
                                            </span>
                                            @if($co->order?->buyer_id)
                                                <button type="button" @click="openChatWith({{ $co->order->buyer_id }})" class="px-2.5 py-1 rounded-full bg-surface border border-line text-[11px] font-bold text-ink cursor-pointer shrink-0">Chat Pembeli</button>
                                            @endif
                                        </div>
                                    @endforeach
                                @endif
                            </div>
                        </div>
                    @endif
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

    <!-- MODAL 1: PASOK KOLEKTIF -->
    <div x-show="contributeModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto"><div class="flex items-center justify-center min-h-screen px-4"><div @click="contributeModal = false" class="fixed inset-0 bg-ink/40 backdrop-blur-xs"></div><div x-show="contributeModal" x-transition class="relative bg-surface rounded-3xl border border-line shadow-2xl max-w-md w-full p-6"><div class="flex items-center justify-between mb-4"><h3 class="font-display font-extrabold text-base text-ink">Pasok Permintaan</h3><button type="button" @click="contributeModal = false" class="text-xl font-bold">&times;</button></div><template x-if="selectedDemand"><form action="{{ route('farmbridge.contribute') }}" method="POST" class="space-y-3.5" x-data="{ loading: false }" @submit="loading = true">@csrf<input type="hidden" name="demand_id" :value="selectedDemand.id"><div class="bg-ground p-3.5 rounded-2xl text-xs space-y-1"><div class="font-bold text-sm text-ink" x-text="selectedDemand.commodity.name"></div><div class="text-brand font-bold" x-text="'Rp ' + Number(selectedDemand.buyer_price).toLocaleString('id-ID') + '/' + selectedDemand.commodity.unit"></div></div>@if(isset($myHarvestPlans) && $myHarvestPlans->count() > 0)<div><label class="block text-[11px] font-bold text-ink-muted uppercase mb-1">Rencana Panen</label><select name="harvest_plan_id" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs bg-white"><option value="">Otomatis</option>@foreach($myHarvestPlans as $hp)@if((float) $hp->available_quantity > 0)<option value="{{ $hp->id }}">{{ $hp->commodity->name ?? 'Komoditas' }} ({{ number_format($hp->available_quantity, 0, ',', '.') }} {{ $hp->commodity->unit ?? 'kg' }})</option>@endif @endforeach</select></div>@endif<div><label class="block text-[11px] font-bold text-ink-muted uppercase mb-1">Jumlah (<span x-text="selectedDemand.commodity.unit"></span>)</label><input type="number" name="contributed_quantity" x-model="contributeQty" min="1" :max="selectedDemand.required_quantity - selectedDemand.fulfilled_quantity" class="w-full px-4 py-2 rounded-xl border border-line font-bold text-sm" required></div><div class="p-3 bg-brand-soft rounded-2xl flex justify-between text-xs font-bold text-brand"><span>Estimasi Pendapatan</span><span x-text="'Rp ' + (Number(contributeQty || 0) * Number(selectedDemand.buyer_price)).toLocaleString('id-ID')"></span></div><div class="flex justify-end gap-2"><button type="button" @click="contributeModal = false" class="px-4 py-2 rounded-full text-xs font-bold bg-ground">Batal</button><button type="submit" :disabled="loading" class="px-5 py-2 rounded-full text-xs font-bold text-white bg-brand disabled:opacity-60"><span x-text="loading ? '...' : 'Kirim'"></span></button></div></form></template></div></div></div>

    @include('partials.price-bounds-script')

    <!-- MODAL 2: TAMBAH PRODUK -->
    <div x-show="newListingModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto"><div class="flex items-center justify-center min-h-screen px-4"><div @click="newListingModal = false" class="fixed inset-0 bg-ink/40 backdrop-blur-xs"></div><div x-show="newListingModal" x-transition class="relative bg-surface rounded-3xl border border-line shadow-2xl max-w-md w-full p-6"><div class="flex items-center justify-between mb-4"><h3 class="font-display font-extrabold text-base text-ink">Tambah Produk</h3><button type="button" @click="newListingModal = false" class="text-xl font-bold">&times;</button></div><form action="{{ route('farmbridge.create-listing') }}" method="POST" enctype="multipart/form-data" class="space-y-3" x-data="{ loading: false, commName: '', priceVal: '', get bounds() { return window.segaRiaGetPriceBounds(this.commName); }, get outOfRange() { return this.bounds && this.priceVal !== '' && (Number(this.priceVal) < this.bounds.min || Number(this.priceVal) > this.bounds.max); } }" @submit="loading = true">@csrf<div class="grid grid-cols-3 gap-2"><div class="col-span-2"><label class="block text-[11px] font-bold text-ink-muted uppercase mb-1">Komoditas</label><input type="text" name="commodity_name" x-model="commName" list="commodity_suggestions" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required></div><div><label class="block text-[11px] font-bold text-ink-muted uppercase mb-1">Satuan</label><input type="text" name="commodity_unit" value="kg" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs"></div></div><div><label class="block text-[11px] font-bold text-ink-muted uppercase mb-1">Nama Produk</label><input type="text" name="title" placeholder="Cabai Merah Segar" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required></div><div class="grid grid-cols-2 gap-2"><div><label class="block text-[11px] font-bold text-ink-muted uppercase mb-1">Harga</label><input type="number" name="price_per_unit" x-model="priceVal" :min="bounds ? bounds.min : 500" :max="bounds ? bounds.max : null" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required></div><div><label class="block text-[11px] font-bold text-ink-muted uppercase mb-1">Stok</label><input type="number" name="initial_quantity" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required></div></div><template x-if="bounds"><div class="p-2.5 rounded-xl text-[11px] border" :class="outOfRange ? 'bg-coral-soft/60 border-coral/30 text-coral font-bold' : 'bg-brand-soft/60 border-brand/20 text-brand font-semibold'"><span x-text="'Harga Pasar: ' + window.segaRiaFormatRp(bounds.price) + '/' + bounds.unit + ' · Batas ±10%: ' + window.segaRiaFormatRp(bounds.min) + ' – ' + window.segaRiaFormatRp(bounds.max)"></span><span x-show="outOfRange" class="block mt-0.5">Harga di luar batas ±10% dari harga pasar!</span></div></template><textarea name="description" rows="2" placeholder="Catatan produk" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs"></textarea><input type="file" name="image" accept="image/png,image/jpeg,image/webp" class="w-full text-xs"><div class="flex justify-end gap-2"><button type="button" @click="newListingModal = false" class="px-4 py-2 rounded-full text-xs font-bold bg-ground">Batal</button><button type="submit" :disabled="loading" class="px-5 py-2 rounded-full text-xs font-bold text-white bg-brand disabled:opacity-60"><span x-text="loading ? '...' : 'Simpan'"></span></button></div></form></div></div></div>

    <!-- MODAL 3: EDIT PRODUK -->
    <div x-show="editListingModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto"><div class="flex items-center justify-center min-h-screen px-4"><div @click="editListingModal = false" class="fixed inset-0 bg-ink/40 backdrop-blur-xs"></div><div x-show="editListingModal" x-transition class="relative bg-surface rounded-3xl border border-line shadow-2xl max-w-md w-full p-6"><div class="flex items-center justify-between mb-4"><h3 class="font-display font-extrabold text-base text-ink">Edit Produk</h3><button type="button" @click="editListingModal = false" class="text-xl font-bold">&times;</button></div><template x-if="selectedListing" :key="selectedListing.id"><form action="{{ route('farmbridge.update-listing') }}" method="POST" enctype="multipart/form-data" class="space-y-3" x-data="{ loading: false, commName: selectedListing.commodity ? selectedListing.commodity.name : '', priceVal: selectedListing.price_per_unit, get bounds() { return window.segaRiaGetPriceBounds(this.commName); }, get outOfRange() { return this.bounds && this.priceVal !== '' && (Number(this.priceVal) < this.bounds.min || Number(this.priceVal) > this.bounds.max); } }" @submit="loading = true">@csrf<input type="hidden" name="listing_id" :value="selectedListing.id"><div class="grid grid-cols-3 gap-2"><div class="col-span-2"><input type="text" name="commodity_name" x-model="commName" list="commodity_suggestions" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required></div><div><input type="text" name="commodity_unit" :value="selectedListing.commodity ? selectedListing.commodity.unit : 'kg'" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs"></div></div><input type="text" name="title" :value="selectedListing.title" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required><div class="grid grid-cols-2 gap-2"><input type="number" name="price_per_unit" x-model="priceVal" :min="bounds ? bounds.min : 500" :max="bounds ? bounds.max : null" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required><input type="number" name="available_quantity" :value="selectedListing.available_quantity" min="0" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required></div><template x-if="bounds"><div class="p-2.5 rounded-xl text-[11px] border" :class="outOfRange ? 'bg-coral-soft/60 border-coral/30 text-coral font-bold' : 'bg-brand-soft/60 border-brand/20 text-brand font-semibold'"><span x-text="'Harga Pasar: ' + window.segaRiaFormatRp(bounds.price) + '/' + bounds.unit + ' · Batas ±10%: ' + window.segaRiaFormatRp(bounds.min) + ' – ' + window.segaRiaFormatRp(bounds.max)"></span><span x-show="outOfRange" class="block mt-0.5">Harga di luar batas ±10% dari harga pasar!</span></div></template><select name="status" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs bg-white"><option value="active" :selected="selectedListing.status === 'active'">Aktif</option><option value="draft" :selected="selectedListing.status === 'draft'">Draf</option><option value="inactive" :selected="selectedListing.status === 'inactive'">Nonaktif</option><option value="sold_out" :selected="selectedListing.status === 'sold_out'">Habis</option></select><textarea name="description" rows="2" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" :value="selectedListing.description || ''"></textarea><input type="file" name="image" accept="image/png,image/jpeg,image/webp" class="w-full text-xs"><div class="flex justify-end gap-2"><button type="button" @click="editListingModal = false" class="px-4 py-2 rounded-full text-xs font-bold bg-ground">Batal</button><button type="submit" :disabled="loading" class="px-5 py-2 rounded-full text-xs font-bold text-white bg-brand disabled:opacity-60"><span x-text="loading ? '...' : 'Simpan'"></span></button></div></form></template></div></div></div>

    <!-- MODAL 4: TAMBAH RENCANA PANEN -->
    <div x-show="newHarvestPlanModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto"><div class="flex items-center justify-center min-h-screen px-4"><div @click="newHarvestPlanModal = false" class="fixed inset-0 bg-ink/40 backdrop-blur-xs"></div><div x-show="newHarvestPlanModal" x-transition class="relative bg-surface rounded-3xl border border-line shadow-2xl max-w-md w-full p-6"><div class="flex items-center justify-between mb-4"><h3 class="font-display font-extrabold text-base text-ink">Tambah Rencana Panen</h3><button type="button" @click="newHarvestPlanModal = false" class="text-xl font-bold">&times;</button></div><form action="{{ route('farmbridge.harvest-plans.store') }}" method="POST" class="space-y-3" x-data="{ loading: false, commName: '', priceVal: '', get bounds() { return window.segaRiaGetPriceBounds(this.commName); }, get outOfRange() { return this.bounds && this.priceVal !== '' && (Number(this.priceVal) < this.bounds.min || Number(this.priceVal) > this.bounds.max); } }" @submit="loading = true">@csrf<div class="grid grid-cols-3 gap-2"><div class="col-span-2"><label class="block text-[11px] font-bold text-ink-muted uppercase mb-1">Komoditas</label><input type="text" name="commodity_name" x-model="commName" list="commodity_suggestions" placeholder="Cabai Merah Keriting" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required></div><div><label class="block text-[11px] font-bold text-ink-muted uppercase mb-1">Satuan</label><input type="text" name="commodity_unit" value="kg" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs"></div></div><div class="grid grid-cols-2 gap-2"><div><label class="block text-[11px] font-bold text-ink-muted uppercase mb-1">Perkiraan Total</label><input type="number" name="estimated_quantity" min="1" placeholder="100" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required></div><div><label class="block text-[11px] font-bold text-ink-muted uppercase mb-1">Tanggal Panen</label><input type="date" name="estimated_harvest_date" value="{{ now()->addDays(5)->toDateString() }}" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required></div></div><div><label class="block text-[11px] font-bold text-ink-muted uppercase mb-1">Target Harga Jual (Opsional)</label><input type="number" name="target_price" x-model="priceVal" :min="bounds ? bounds.min : 500" :max="bounds ? bounds.max : null" placeholder="Rp per satuan" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs"></div><template x-if="bounds"><div class="p-2.5 rounded-xl text-[11px] border" :class="outOfRange ? 'bg-coral-soft/60 border-coral/30 text-coral font-bold' : 'bg-brand-soft/60 border-brand/20 text-brand font-semibold'"><span x-text="'Harga Pasar: ' + window.segaRiaFormatRp(bounds.price) + '/' + bounds.unit + ' · Batas ±10%: ' + window.segaRiaFormatRp(bounds.min) + ' – ' + window.segaRiaFormatRp(bounds.max)"></span><span x-show="outOfRange" class="block mt-0.5">Target harga di luar batas ±10% dari harga pasar!</span></div></template><div><label class="block text-[11px] font-bold text-ink-muted uppercase mb-1">Catatan (Opsional)</label><textarea name="notes" rows="2" placeholder="Keterangan lokasi kebun atau kualitas panen..." class="w-full px-3.5 py-2 rounded-xl border border-line text-xs"></textarea></div><div class="flex justify-end gap-2"><button type="button" @click="newHarvestPlanModal = false" class="px-4 py-2 rounded-full text-xs font-bold bg-ground">Batal</button><button type="submit" :disabled="loading" class="px-5 py-2 rounded-full text-xs font-bold text-white bg-brand disabled:opacity-60"><span x-text="loading ? '...' : 'Simpan'"></span></button></div></form></div></div></div>

    <!-- MODAL 5: EDIT RENCANA PANEN -->
    <div x-show="editHarvestPlanModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto"><div class="flex items-center justify-center min-h-screen px-4"><div @click="editHarvestPlanModal = false" class="fixed inset-0 bg-ink/40 backdrop-blur-xs"></div><div x-show="editHarvestPlanModal" x-transition class="relative bg-surface rounded-3xl border border-line shadow-2xl max-w-md w-full p-6"><div class="flex items-center justify-between mb-4"><h3 class="font-display font-extrabold text-base text-ink">Edit Rencana Panen</h3><button type="button" @click="editHarvestPlanModal = false" class="text-xl font-bold">&times;</button></div><template x-if="selectedHarvestPlan" :key="selectedHarvestPlan.id"><form action="{{ route('farmbridge.harvest-plans.update') }}" method="POST" class="space-y-3" x-data="{ loading: false, commName: selectedHarvestPlan.commodity ? selectedHarvestPlan.commodity.name : '', priceVal: selectedHarvestPlan.target_price || '', get bounds() { return window.segaRiaGetPriceBounds(this.commName); }, get outOfRange() { return this.bounds && this.priceVal !== '' && (Number(this.priceVal) < this.bounds.min || Number(this.priceVal) > this.bounds.max); } }" @submit="loading = true">@csrf<input type="hidden" name="harvest_plan_id" :value="selectedHarvestPlan.id"><div class="grid grid-cols-3 gap-2"><div class="col-span-2"><label class="block text-[11px] font-bold text-ink-muted uppercase mb-1">Komoditas</label><input type="text" name="commodity_name" x-model="commName" list="commodity_suggestions" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required></div><div><label class="block text-[11px] font-bold text-ink-muted uppercase mb-1">Satuan</label><input type="text" name="commodity_unit" :value="selectedHarvestPlan.commodity ? selectedHarvestPlan.commodity.unit : 'kg'" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs"></div></div><div class="grid grid-cols-2 gap-2"><div><label class="block text-[11px] font-bold text-ink-muted uppercase mb-1">Perkiraan Total</label><input type="number" name="estimated_quantity" :value="selectedHarvestPlan.estimated_quantity" min="1" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required></div><div><label class="block text-[11px] font-bold text-ink-muted uppercase mb-1">Sisa Tersedia</label><input type="number" name="available_quantity" :value="selectedHarvestPlan.available_quantity" min="0" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required></div></div><div class="grid grid-cols-2 gap-2"><div><label class="block text-[11px] font-bold text-ink-muted uppercase mb-1">Tanggal Panen</label><input type="date" name="estimated_harvest_date" :value="(selectedHarvestPlan.estimated_harvest_date || '').slice(0, 10)" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required></div><div><label class="block text-[11px] font-bold text-ink-muted uppercase mb-1">Status</label><select name="status" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs bg-white"><option value="published" :selected="['published', 'partially_allocated', 'fully_allocated', 'harvested'].includes(selectedHarvestPlan.status)">Aktif (Siap Ditawarkan)</option><option value="draft" :selected="selectedHarvestPlan.status === 'draft'">Draf (Disembunyikan)</option><option value="cancelled" :selected="selectedHarvestPlan.status === 'cancelled'">Dibatalkan</option></select></div></div><div><label class="block text-[11px] font-bold text-ink-muted uppercase mb-1">Target Harga Jual (Opsional)</label><input type="number" name="target_price" x-model="priceVal" :min="bounds ? bounds.min : 500" :max="bounds ? bounds.max : null" placeholder="Rp per satuan" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs"></div><template x-if="bounds"><div class="p-2.5 rounded-xl text-[11px] border" :class="outOfRange ? 'bg-coral-soft/60 border-coral/30 text-coral font-bold' : 'bg-brand-soft/60 border-brand/20 text-brand font-semibold'"><span x-text="'Harga Pasar: ' + window.segaRiaFormatRp(bounds.price) + '/' + bounds.unit + ' · Batas ±10%: ' + window.segaRiaFormatRp(bounds.min) + ' – ' + window.segaRiaFormatRp(bounds.max)"></span><span x-show="outOfRange" class="block mt-0.5">Target harga di luar batas ±10% dari harga pasar!</span></div></template><div><label class="block text-[11px] font-bold text-ink-muted uppercase mb-1">Catatan</label><textarea name="notes" rows="2" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" :value="selectedHarvestPlan.notes || ''"></textarea></div><div class="flex justify-end gap-2"><button type="button" @click="editHarvestPlanModal = false" class="px-4 py-2 rounded-full text-xs font-bold bg-ground">Batal</button><button type="submit" :disabled="loading" class="px-5 py-2 rounded-full text-xs font-bold text-white bg-brand disabled:opacity-60"><span x-text="loading ? '...' : 'Simpan'"></span></button></div></form></template></div></div></div>

    <!-- MODAL 6: KONFIRMASI HAPUS / BATAL -->
    <div x-show="confirmModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen px-4">
            <div @click="confirmModal = false" class="fixed inset-0 bg-ink/40 backdrop-blur-xs"></div>
            <div x-show="confirmModal" x-transition class="relative bg-surface rounded-3xl border border-line shadow-2xl max-w-sm w-full p-6 space-y-4">
                <div class="space-y-1.5">
                    <h3 class="font-display font-extrabold text-base text-ink" x-text="confirmTitle"></h3>
                    <p class="text-xs text-ink-muted leading-relaxed" x-text="confirmMessage"></p>
                </div>
                <form :action="confirmAction" method="POST" x-data="{ loading: false }" @submit="loading = true" class="flex justify-end gap-2 pt-1">
                    @csrf
                    <input type="hidden" :name="confirmInputName" :value="confirmInputValue">
                    <button type="button" @click="confirmModal = false" class="px-4 py-2 rounded-full text-xs font-bold bg-ground hover:bg-slate-200/70 text-ink cursor-pointer">Batal</button>
                    <button type="submit" :disabled="loading" class="px-5 py-2 rounded-full text-xs font-bold text-white bg-coral hover:opacity-90 cursor-pointer disabled:opacity-60">
                        <span x-text="loading ? '...' : confirmBtnLabel"></span>
                    </button>
                </form>
            </div>
        </div>
    </div>

</body>
</html>
