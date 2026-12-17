@php
    $adminName = $currentUser?->name ?? 'Admin SegaRia';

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
    $cartCount = isset($cartItems) ? $cartItems->count() : 0;
    $smartMatchesCount = isset($smartMatches) ? $smartMatches->count() : 0;
    $openDemandsCount = isset($demands) ? $demands->filter(fn($d) => in_array($d->status, ['open', 'partially_fulfilled']) && !($d->deadline_at && $d->deadline_at->isPast()))->count() : 0;
    $hasActiveMarketFilters = !empty($filters['q']) || !empty($filters['commodity']) || (($filters['sort'] ?? 'latest') !== 'latest');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SegaRia | Ruang Kerja Admin</title>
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
<body class="bg-ground text-ink font-body antialiased min-h-screen overflow-x-hidden"
      x-data="{
          activeTab: '{{ $initialTab ?? session('active_tab', 'marketplace') }}',
          adminSection: 'overview',
          orderStatusFilter: 'all',
          selectedDemandView: null,
          mobileSidebarOpen: false,
          avatarMenuOpen: false,
          showFilterBar: {{ (($filters['sort'] ?? 'latest') !== 'latest') ? 'true' : 'false' }},
          showDemoTools: false,
          buyModal: false,
          cartModal: false,
          selectedProduct: null,
          buyQty: 10,
          deliveryAddress: @js($currentUser?->buyerProfile?->address ?? 'Jl. Merdeka No. 10, Bandung'),
          deliveryNotes: '',
          contributeModal: false,
          selectedDemand: null,
          contributeQty: 50,
          newListingModal: false,
          editListingModal: false,
          selectedListing: null,
          editCommodityModal: false,
          selectedCommodity: null,
          newDemandModal: false,
          newHarvestPlanModal: false,
          resetPasswordModal: false,
          selectedResetUser: null,
          confirmModal: false,
          confirmTitle: '',
          confirmDesc: '',
          confirmAction: '',
          confirmField: '',
          confirmId: '',
          confirmBtn: 'Ya, Lanjutkan',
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
          openConfirm(title, desc, action, field, id, btnLabel = 'Ya, Lanjutkan') {
              this.confirmTitle = title;
              this.confirmDesc = desc;
              this.confirmAction = action;
              this.confirmField = field;
              this.confirmId = id;
              this.confirmBtn = btnLabel;
              this.confirmModal = true;
          },
          get pageTitle() {
              const titles = {
                  marketplace: 'Marketplace & Produk',
                  incoming_orders: 'Pesanan Masuk',
                  collective: 'Kolektif',
                  smart_matching: 'Panen & Match',
                  prices: 'Harga PIHPS',
                  chat: 'Chat',
                  my_activity: 'Kelola Admin'
              };
              return titles[this.activeTab] || 'Marketplace & Produk';
          }
      }"
      @keydown.escape.window="mobileSidebarOpen = false; avatarMenuOpen = false; confirmModal = false; buyModal = false; cartModal = false; newListingModal = false; editListingModal = false; editCommodityModal = false; resetPasswordModal = false; newDemandModal = false; contributeModal = false; newHarvestPlanModal = false;">

    @include('partials.toast')

    <div class="min-h-screen flex">
        <!-- Mobile Drawer Backdrop -->
        <div x-show="mobileSidebarOpen" x-cloak @click="mobileSidebarOpen = false"
             class="fixed inset-0 bg-ink/40 backdrop-blur-xs z-40 lg:hidden"></div>

        <!-- Sidebar Kiri (Selaras 1:1 dengan Halaman Petani + Sliding Active Pill) -->
        <aside :class="mobileSidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
               class="fixed lg:sticky top-0 left-0 z-50 lg:z-30 h-screen supports-[height:100dvh]:h-[100dvh] w-64 max-w-[85vw] bg-surface border-r border-line/80 flex flex-col transition-transform duration-200 ease-out shrink-0">
            <!-- Brand Header -->
            <div class="h-16 px-5 border-b border-line/70 flex items-center justify-between gap-2 shrink-0">
                <a href="{{ route('farmbridge.index') }}" class="flex items-center gap-2.5 min-w-0">
                    @include('partials.brand-logo', ['boxClass' => 'w-9 h-9 rounded-xl', 'svgClass' => 'w-7 h-7'])
                    <div class="min-w-0">
                        <span class="font-display font-extrabold text-lg tracking-tight text-ink truncate block leading-none">Sega<span class="text-[#034433]">Ria</span></span>
                        <span class="text-[10px] font-bold text-violet uppercase tracking-wider mt-0.5 block">Admin Panel</span>
                    </div>
                </a>
                <button type="button" @click="mobileSidebarOpen = false"
                        class="lg:hidden w-9 h-9 rounded-xl text-ink-muted hover:text-ink hover:bg-ground flex items-center justify-center cursor-pointer"
                        aria-label="Tutup menu">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Menu Sidebar (Sliding Active Indicator #075C46) -->
            <nav aria-label="Menu Admin" class="relative flex-1 overflow-y-auto p-3.5 space-y-1.5">
                <div class="absolute left-3.5 right-3.5 rounded-2xl bg-brand shadow-xs pointer-events-none transition-all duration-300 ease-[cubic-bezier(0.22,1,0.36,1)]"
                     :style="`top: ${navPillTop}px; height: ${navPillHeight}px;`"></div>

                <button type="button" x-ref="nav_marketplace" @click="switchTab('marketplace')"
                        :class="activeTab === 'marketplace' ? 'text-white' : 'text-ink-muted hover:text-ink hover:bg-ground/80'"
                        class="relative z-10 w-full min-h-[42px] px-3.5 py-2.5 rounded-2xl text-xs font-bold flex items-center justify-between gap-2 transition-colors duration-200 cursor-pointer active:scale-[0.98]">
                    <span class="inline-flex items-center gap-3 min-w-0">
                        <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 21v-7.5a.75.75 0 01.75-.75h3a.75.75 0 01.75.75V21m-4.5 0H2.36m11.14 0H18m0 0h3.64m-1.39 0V9.349m-16.5 11.65V9.35m0 0a3.001 3.001 0 003.75-.615A2.993 2.993 0 009.75 9.75c.896 0 1.7-.393 2.25-1.016a2.993 2.993 0 002.25 1.016c.896 0 1.7-.393 2.25-1.016a3.001 3.001 0 003.75.614" />
                        </svg>
                        <span class="truncate">Produk &amp; Katalog</span>
                    </span>
                    <span :class="activeTab === 'marketplace' ? 'bg-white/20 text-white' : 'bg-ground text-ink-muted'"
                          class="px-2 py-0.5 rounded-full text-[10px] font-bold tabular-nums">{{ $products->count() }}</span>
                </button>

                <button type="button" x-ref="nav_incoming_orders" @click="switchTab('incoming_orders')"
                        :class="activeTab === 'incoming_orders' ? 'text-white' : 'text-ink-muted hover:text-ink hover:bg-ground/80'"
                        class="relative z-10 w-full min-h-[42px] px-3.5 py-2.5 rounded-2xl text-xs font-bold flex items-center justify-between gap-2 transition-colors duration-200 cursor-pointer active:scale-[0.98]">
                    <span class="inline-flex items-center gap-3 min-w-0">
                        <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z" />
                        </svg>
                        <span class="truncate">Pesanan</span>
                    </span>
                    @if($packingOrdersCount > 0)
                        <span :class="activeTab === 'incoming_orders' ? 'bg-white/20 text-white' : 'bg-amber-soft text-amber'"
                              class="px-2 py-0.5 rounded-full text-[10px] font-bold tabular-nums">{{ $packingOrdersCount }}</span>
                    @endif
                </button>

                <button type="button" x-ref="nav_collective" @click="switchTab('collective')"
                        :class="activeTab === 'collective' ? 'text-white' : 'text-ink-muted hover:text-ink hover:bg-ground/80'"
                        class="relative z-10 w-full min-h-[42px] px-3.5 py-2.5 rounded-2xl text-xs font-bold flex items-center justify-between gap-2 transition-colors duration-200 cursor-pointer active:scale-[0.98]">
                    <span class="inline-flex items-center gap-3 min-w-0">
                        <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0zm6 3a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0zm-13.5 0a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z" />
                        </svg>
                        <span class="truncate">Kolektif</span>
                    </span>
                    @if($openDemandsCount > 0)
                        <span :class="activeTab === 'collective' ? 'bg-white/20 text-white' : 'bg-brand-soft text-brand'"
                              class="px-2 py-0.5 rounded-full text-[10px] font-bold tabular-nums">{{ $openDemandsCount }}</span>
                    @endif
                </button>

                <button type="button" x-ref="nav_smart_matching" @click="switchTab('smart_matching')"
                        :class="activeTab === 'smart_matching' ? 'text-white' : 'text-ink-muted hover:text-ink hover:bg-ground/80'"
                        class="relative z-10 w-full min-h-[42px] px-3.5 py-2.5 rounded-2xl text-xs font-bold flex items-center justify-between gap-2 transition-colors duration-200 cursor-pointer active:scale-[0.98]">
                    <span class="inline-flex items-center gap-3 min-w-0">
                        <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09z" />
                        </svg>
                        <span class="truncate">Panen &amp; Match</span>
                    </span>
                    @if($smartMatchesCount > 0)
                        <span :class="activeTab === 'smart_matching' ? 'bg-white/20 text-white' : 'bg-violet-soft text-violet'"
                              class="px-2 py-0.5 rounded-full text-[10px] font-bold tabular-nums">{{ $smartMatchesCount }}</span>
                    @endif
                </button>

                <button type="button" x-ref="nav_prices" @click="switchTab('prices')"
                        :class="activeTab === 'prices' ? 'text-white' : 'text-ink-muted hover:text-ink hover:bg-ground/80'"
                        class="relative z-10 w-full min-h-[42px] px-3.5 py-2.5 rounded-2xl text-xs font-bold flex items-center justify-between gap-2 transition-colors duration-200 cursor-pointer active:scale-[0.98]">
                    <span class="inline-flex items-center gap-3 min-w-0">
                        <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
                        </svg>
                        <span class="truncate">Harga PIHPS</span>
                    </span>
                </button>

                <button type="button" x-ref="nav_chat" @click="switchTab('chat')"
                        :class="activeTab === 'chat' ? 'text-white' : 'text-ink-muted hover:text-ink hover:bg-ground/80'"
                        class="relative z-10 w-full min-h-[42px] px-3.5 py-2.5 rounded-2xl text-xs font-bold flex items-center justify-between gap-2 transition-colors duration-200 cursor-pointer active:scale-[0.98]">
                    <span class="inline-flex items-center gap-3 min-w-0">
                        <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 9.75a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 01-2.555-.337A5.972 5.972 0 015.41 20.97a5.969 5.969 0 01-.474-.065 4.48 4.48 0 00.978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25z" />
                        </svg>
                        <span class="truncate">Chat</span>
                    </span>
                    @if(($unreadChatCount ?? 0) > 0)
                        <span :class="activeTab === 'chat' ? 'bg-white/20 text-white' : 'bg-brand text-white'"
                              class="px-2 py-0.5 rounded-full text-[10px] font-bold tabular-nums">{{ $unreadChatCount }}</span>
                    @endif
                </button>

                <button type="button" x-ref="nav_my_activity" @click="switchTab('my_activity')"
                        :class="activeTab === 'my_activity' ? 'text-white' : 'text-ink-muted hover:text-ink hover:bg-ground/80'"
                        class="relative z-10 w-full min-h-[42px] px-3.5 py-2.5 rounded-2xl text-xs font-bold flex items-center justify-between gap-2 transition-colors duration-200 cursor-pointer active:scale-[0.98]">
                    <span class="inline-flex items-center gap-3 min-w-0">
                        <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                        </svg>
                        <span class="truncate">Kelola Admin</span>
                    </span>
                </button>
            </nav>
        </aside>

        <!-- Workspace Kanan (Selaras Halaman Petani) -->
        <div class="flex-1 min-w-0 flex flex-col">

            <!-- Top Bar: Kiri (Burger + Judul), Tengah (Search), Kanan (+ Kolektif, + Jual, Keranjang, Avatar) -->
            <header class="sticky top-0 z-20 bg-surface/95 backdrop-blur-md border-b border-line/80 px-3 sm:px-6 py-2.5 sm:py-3">
                <div class="max-w-7xl mx-auto flex flex-wrap lg:flex-nowrap items-center justify-between gap-2.5 sm:gap-3">
                    <!-- Kiri: Tombol Menu Mobile + Judul -->
                    <div class="flex items-center gap-2.5 sm:gap-3 shrink-0 min-w-0">
                        <button type="button" @click="mobileSidebarOpen = true"
                                class="lg:hidden w-10 h-10 rounded-xl bg-ground border border-line text-ink flex items-center justify-center cursor-pointer shrink-0"
                                aria-label="Buka menu">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                            </svg>
                        </button>
                        <h1 class="font-display font-extrabold text-base sm:text-xl text-ink tracking-tight truncate" x-text="pageTitle"></h1>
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
                               placeholder="Cari produk, petani, atau kota..."
                               class="w-full min-h-[40px] pl-10 pr-4 py-2 rounded-full bg-ground border border-line/80 text-xs text-ink placeholder:text-ink-muted focus:bg-surface focus:ring-2 focus:ring-brand/25 focus:border-brand transition-all">
                    </form>

                    <!-- Kanan: + Kolektif, + Jual, Keranjang, Avatar Dropdown -->
                    <div class="flex items-center gap-1.5 sm:gap-2 shrink-0 ml-auto lg:ml-0">
                        <button type="button" @click="newDemandModal = true"
                                class="inline-flex items-center justify-center gap-1 min-h-[40px] px-3 py-2 rounded-full bg-ground hover:bg-brand-soft text-xs font-bold text-ink hover:text-brand border border-line/80 transition-colors cursor-pointer">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                            </svg>
                            <span class="hidden sm:inline">Kolektif</span>
                        </button>

                        <button type="button" @click="newListingModal = true"
                                class="inline-flex items-center justify-center gap-1 min-h-[40px] px-3.5 py-2 rounded-full bg-brand hover:bg-brand-hover text-white text-xs font-bold shadow-xs transition-colors cursor-pointer">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                            </svg>
                            <span>Jual</span>
                        </button>

                        <button type="button" @click="cartModal = true"
                                class="inline-flex items-center justify-center gap-1.5 min-h-[40px] px-3 py-2 rounded-full bg-brand-soft text-brand border border-brand/20 text-xs font-bold cursor-pointer"
                                aria-label="Keranjang">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84" />
                            </svg>
                            <span class="px-1.5 py-0.5 rounded-full text-[10px] bg-brand text-white font-bold tabular-nums">{{ $cartCount }}</span>
                        </button>

                        <!-- Avatar Dropdown (Ikon Orang) -->
                        <div class="relative" @click.outside="avatarMenuOpen = false">
                            <button type="button" @click="avatarMenuOpen = !avatarMenuOpen"
                                    class="w-10 h-10 rounded-full bg-violet-soft border border-violet/20 text-violet flex items-center justify-center hover:bg-violet hover:text-white transition-colors cursor-pointer"
                                    aria-label="Menu akun" :aria-expanded="avatarMenuOpen">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                                </svg>
                            </button>

                            <div x-show="avatarMenuOpen" x-cloak x-transition
                                 class="absolute right-0 mt-2 w-56 bg-surface rounded-2xl border border-line shadow-xl py-2 z-50">
                                <div class="px-4 py-2.5 border-b border-line/70">
                                    <div class="font-display font-bold text-xs text-ink truncate">{{ $adminName }}</div>
                                    <div class="text-[11px] text-ink-muted truncate">{{ $currentUser->email }}</div>
                                </div>
                                <a href="{{ route('profile.edit') }}"
                                   class="px-4 py-2.5 text-xs font-semibold text-ink hover:bg-ground flex items-center gap-2.5 transition-colors">
                                    <svg class="w-4 h-4 text-ink-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                                    </svg>
                                    <span>Profil Akun</span>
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

            <main class="flex-1 max-w-7xl w-full mx-auto px-3 sm:px-6 py-4 sm:py-5 space-y-5">

                @if(isset($slaWarningItems) && $slaWarningItems->count() > 0)
                    <div class="px-4 py-3 rounded-2xl bg-amber-soft text-amber text-xs font-semibold flex flex-wrap items-center justify-between gap-2.5">
                        <span><strong>Peringatan SLA:</strong> {{ $slaWarningItems->count() }} pasokan kolektif mendekati batas kirim H+14.</span>
                        <button type="button" @click="switchTab('collective')" class="px-3.5 py-1.5 rounded-full bg-amber text-white font-bold cursor-pointer">Lihat</button>
                    </div>
                @endif

                <!-- Ringkasan 4 Kartu KPI Admin (Sederhana & Sejajar Gaya Petani) -->
                <section class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                    <div class="bg-surface rounded-2xl sm:rounded-3xl border border-line/80 p-3.5 sm:p-5 shadow-[0_2px_10px_rgba(15,23,42,0.03)]">
                        <span class="text-[11px] sm:text-xs font-semibold text-ink-muted block">Total Pengguna</span>
                        <div class="font-display font-extrabold text-lg sm:text-2xl text-ink tabular-nums mt-1">{{ $adminStats['total_users'] ?? 0 }}</div>
                        <span class="text-[11px] text-ink-muted mt-0.5 block truncate">{{ $adminStats['total_farmers'] ?? 0 }} Petani · {{ $adminStats['total_buyers'] ?? 0 }} Pembeli</span>
                    </div>
                    <div class="bg-surface rounded-2xl sm:rounded-3xl border border-line/80 p-3.5 sm:p-5 shadow-[0_2px_10px_rgba(15,23,42,0.03)]">
                        <span class="text-[11px] sm:text-xs font-semibold text-ink-muted block">Komoditas &amp; Produk</span>
                        <div class="font-display font-extrabold text-lg sm:text-2xl text-ink tabular-nums mt-1">{{ $adminStats['total_commodities'] ?? 0 }} / {{ $adminStats['total_listings'] ?? 0 }}</div>
                        <span class="text-[11px] text-ink-muted mt-0.5 block truncate">{{ $adminStats['total_demands'] ?? 0 }} Kolektif</span>
                    </div>
                    <div class="bg-surface rounded-2xl sm:rounded-3xl border border-line/80 p-3.5 sm:p-5 shadow-[0_2px_10px_rgba(15,23,42,0.03)]">
                        <span class="text-[11px] sm:text-xs font-semibold text-ink-muted block">Nilai Pesanan</span>
                        <div class="font-display font-extrabold text-base sm:text-2xl text-brand tabular-nums mt-1 truncate">Rp {{ number_format($adminStats['total_orders_value'] ?? 0, 0, ',', '.') }}</div>
                        <span class="text-[11px] text-ink-muted mt-0.5 block">{{ $adminStats['total_orders'] ?? 0 }} Transaksi</span>
                    </div>
                    <div class="bg-gradient-to-br from-wallet to-sky-900 text-white rounded-2xl sm:rounded-3xl p-3.5 sm:p-5 shadow-sm">
                        <span class="text-[11px] sm:text-xs font-semibold text-sky-100 block">Cair ke Petani</span>
                        <div class="font-display font-extrabold text-base sm:text-2xl tabular-nums mt-1 truncate">Rp {{ number_format($adminStats['total_payouts_value'] ?? 0, 0, ',', '.') }}</div>
                        <span class="text-[11px] text-sky-100/90 mt-0.5 block">{{ $adminStats['total_payouts_count'] ?? 0 }} Pencairan</span>
                    </div>
                </section>

                <!-- ========================================== -->
                <!-- TAB 1: PRODUK & KATALOG (GAYA PETANI)      -->
                <!-- ========================================== -->
                <section x-show="activeTab === 'marketplace'"
                         x-transition:enter="transition ease-out duration-250"
                         x-transition:enter-start="opacity-0 translate-y-2"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         class="bg-surface rounded-3xl border border-line/80 p-4 sm:p-6 shadow-[0_2px_10px_rgba(15,23,42,0.03)] space-y-4">
                    <div class="space-y-3">
                        <div class="flex items-center justify-between gap-3">
                            <h2 class="font-display font-extrabold text-lg sm:text-xl text-ink">Katalog &amp; Moderasi Produk</h2>
                            <button type="button" @click="newListingModal = true"
                                    class="min-h-[38px] px-4 py-1.5 rounded-full bg-brand hover:bg-brand-hover text-white text-xs font-bold cursor-pointer">
                                + Tambah
                            </button>
                        </div>

                        <!-- Category Chips aligned with Filter Button -->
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

                    <!-- Grid Produk (4:3, Konsisten dengan Petani) -->
                    <div class="grid grid-cols-1 min-[480px]:grid-cols-2 lg:grid-cols-3 gap-3.5 sm:gap-4">
                        @forelse($products as $prod)
                            @php
                                $qty = (float) $prod->available_quantity;
                                $isOut = $qty <= 0;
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
                                    </div>
                                    <div class="p-4 pb-2 space-y-1">
                                        <div class="flex items-center justify-between text-[11px] text-ink-muted gap-2">
                                            <span class="truncate">{{ $prod->commodity->name }} · {{ $prod->farmer->name ?? 'Petani' }}</span>
                                            <span class="font-bold tabular-nums shrink-0">{{ number_format($qty, 0, ',', '.') }} {{ $prod->commodity->unit }}</span>
                                        </div>
                                        <h3 class="font-display font-bold text-sm text-ink line-clamp-1">{{ $prod->title }}</h3>
                                    </div>
                                </div>

                                <div class="p-4 pt-2 border-t border-line/70 space-y-2.5">
                                    <div class="font-display font-extrabold text-base text-brand tabular-nums">
                                        Rp {{ number_format($prod->price_per_unit, 0, ',', '.') }}<span class="text-xs font-normal text-ink-muted">/{{ $prod->commodity->unit }}</span>
                                    </div>

                                    <form action="{{ route('farmbridge.admin.listings.toggle') }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="listing_id" value="{{ $prod->id }}">
                                        <button type="submit" class="w-full py-1.5 px-3 rounded-full font-bold text-xs transition cursor-pointer {{ $prod->status === 'active' ? 'bg-ground hover:bg-slate-200/70 text-ink' : 'bg-brand hover:bg-brand-hover text-white' }}">
                                            {{ $prod->status === 'active' ? 'Nonaktifkan Produk' : 'Aktifkan Produk' }}
                                        </button>
                                    </form>

                                    @if($prod->status === 'active' && !$isOut)
                                        <div class="grid grid-cols-2 gap-2">
                                            <form action="{{ route('farmbridge.cart.add') }}" method="POST">
                                                @csrf
                                                <input type="hidden" name="product_id" value="{{ $prod->id }}">
                                                <input type="hidden" name="quantity" value="1">
                                                <button type="submit" class="w-full py-1.5 px-2 rounded-full font-bold text-xs bg-white hover:bg-brand-soft text-brand border border-brand/30 cursor-pointer transition-colors">+ Keranjang</button>
                                            </form>
                                            <button type="button" @click="selectedProduct = {{ $prod }}; buyQty = Math.min(10, {{ (int) $prod->available_quantity }}); buyModal = true"
                                                    class="py-1.5 px-2 rounded-full font-bold text-xs bg-brand hover:bg-brand-hover text-white cursor-pointer transition-colors">
                                                Beli Langsung
                                            </button>
                                        </div>
                                    @endif

                                    @if($currentUser && $prod->farmer_id === $currentUser->id)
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
                                    @endif
                                </div>
                            </article>
                        @empty
                            <div class="min-[480px]:col-span-2 lg:col-span-3 py-12 text-center text-xs text-ink-muted">Belum ada daftar produk.</div>
                        @endforelse
                    </div>
                </section>

                <!-- ========================================== -->
                <!-- TAB 2: PESANAN PEMBELIAN (GAYA PETANI)     -->
                <!-- ========================================== -->
                <section x-show="activeTab === 'incoming_orders'" x-cloak
                         x-transition:enter="transition ease-out duration-250"
                         x-transition:enter-start="opacity-0 translate-y-2"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         class="space-y-5">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4">
                        <div class="bg-surface rounded-2xl sm:rounded-3xl border border-line/80 p-4 sm:p-5 shadow-[0_2px_10px_rgba(15,23,42,0.03)]">
                            <span class="text-xs font-semibold text-ink-muted block">Perlu Dikirim</span>
                            <div class="font-display font-extrabold text-xl text-amber tabular-nums mt-1.5">{{ $packingOrdersCount }}</div>
                        </div>
                        <div class="bg-surface rounded-2xl sm:rounded-3xl border border-line/80 p-4 sm:p-5 shadow-[0_2px_10px_rgba(15,23,42,0.03)]">
                            <span class="text-xs font-semibold text-ink-muted block">Dalam Pengiriman</span>
                            <div class="font-display font-extrabold text-xl text-wallet tabular-nums mt-1.5">{{ $shippedOrdersCount }}</div>
                        </div>
                        <div class="bg-surface rounded-2xl sm:rounded-3xl border border-line/80 p-4 sm:p-5 shadow-[0_2px_10px_rgba(15,23,42,0.03)]">
                            <span class="text-xs font-semibold text-ink-muted block">Selesai</span>
                            <div class="font-display font-extrabold text-xl text-brand tabular-nums mt-1.5">{{ $completedOrdersCount }}</div>
                        </div>
                    </div>

                    <div class="bg-surface rounded-3xl border border-line/80 p-4 sm:p-6 shadow-[0_2px_10px_rgba(15,23,42,0.03)] space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <h2 class="font-display font-extrabold text-lg sm:text-xl text-ink">Pesanan Pembelian Masuk</h2>
                            <div class="inline-flex flex-wrap items-center p-1 rounded-full bg-ground">
                                <button type="button" @click="orderStatusFilter = 'all'" :class="orderStatusFilter === 'all' ? 'bg-surface text-ink shadow-xs' : 'text-ink-muted'" class="px-3 py-1 rounded-full text-xs font-bold cursor-pointer">Semua</button>
                                <button type="button" @click="orderStatusFilter = 'packing'" :class="orderStatusFilter === 'packing' ? 'bg-surface text-ink shadow-xs' : 'text-ink-muted'" class="px-3 py-1 rounded-full text-xs font-bold cursor-pointer">Dikemas ({{ $packingOrdersCount }})</button>
                                <button type="button" @click="orderStatusFilter = 'shipped'" :class="orderStatusFilter === 'shipped' ? 'bg-surface text-ink shadow-xs' : 'text-ink-muted'" class="px-3 py-1 rounded-full text-xs font-bold cursor-pointer">Dikirim ({{ $shippedOrdersCount }})</button>
                                <button type="button" @click="orderStatusFilter = 'completed'" :class="orderStatusFilter === 'completed' ? 'bg-surface text-ink shadow-xs' : 'text-ink-muted'" class="px-3 py-1 rounded-full text-xs font-bold cursor-pointer">Selesai ({{ $completedOrdersCount }})</button>
                            </div>
                        </div>

                        @if(isset($incomingOrders) && $incomingOrders->count() > 0)
                            <div class="divide-y divide-line/70">
                                @foreach($incomingOrders as $ordItem)
                                    @php
                                        $ordBadge = match($ordItem->status) { 'packing' => 'bg-amber-soft text-amber', 'shipped' => 'bg-wallet-soft text-wallet', 'completed' => 'bg-brand-soft text-brand', 'cancelled' => 'bg-coral-soft text-coral', default => 'bg-ground text-ink-muted' };
                                        $ordLabel = match($ordItem->status) { 'packing' => 'Dikemas', 'shipped' => 'Dikirim', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan', default => ucfirst($ordItem->status) };
                                    @endphp
                                    <div x-show="orderStatusFilter === 'all' || orderStatusFilter === '{{ $ordItem->status }}'"
                                         class="py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                        <div class="space-y-1 text-xs min-w-0">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="font-mono font-bold text-ink">{{ $ordItem->order->order_code ?? ('ORD-' . $ordItem->order_id) }}</span>
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $ordBadge }}">{{ $ordLabel }}</span>
                                            </div>
                                            <div class="font-bold text-sm text-ink">{{ $ordItem->productListing->title ?? 'Produk Panen' }}</div>
                                            <div class="text-ink-muted">
                                                Pembeli: <strong>{{ $ordItem->order->buyer->name ?? 'Pembeli' }}</strong> ·
                                                {{ number_format($ordItem->quantity, 0, ',', '.') }} {{ $ordItem->productListing->commodity->unit ?? 'kg' }} ·
                                                <strong class="text-brand">Rp {{ number_format($ordItem->subtotal, 0, ',', '.') }}</strong>
                                            </div>
                                        </div>
                                        @if($ordItem->status === 'packing')
                                            <form action="{{ route('farmbridge.ship-order-item') }}" method="POST" class="shrink-0">
                                                @csrf
                                                <input type="hidden" name="order_item_id" value="{{ $ordItem->id }}">
                                                <input type="hidden" name="_tab" value="incoming_orders">
                                                <button type="submit" class="px-4 py-1.5 rounded-full text-xs font-bold text-white bg-brand hover:bg-brand-hover cursor-pointer">Ubah ke Dikirim</button>
                                            </form>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="py-10 text-center text-xs text-ink-muted">Belum ada pesanan pembelian.</p>
                        @endif
                    </div>
                </section>

                <!-- ========================================== -->
                <!-- TAB 3: KOLEKTIF (GAYA PETANI)              -->
                <!-- ========================================== -->
                <section x-show="activeTab === 'collective'" x-cloak
                         x-transition:enter="transition ease-out duration-250"
                         x-transition:enter-start="opacity-0 translate-y-2"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         class="bg-surface rounded-3xl border border-line/80 p-4 sm:p-6 shadow-[0_2px_10px_rgba(15,23,42,0.03)] space-y-5">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h2 class="font-display font-extrabold text-lg sm:text-xl text-ink">Permintaan Kolektif</h2>
                        <button type="button" @click="newDemandModal = true" class="px-4 py-1.5 rounded-full bg-brand hover:bg-brand-hover text-white font-bold text-xs cursor-pointer">+ Buat Permintaan</button>
                    </div>

                    <div x-show="selectedDemandView === null" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        @forelse($demands as $demand)
                            @php
                                $percent = $demand->required_quantity > 0 ? min(100, round(($demand->fulfilled_quantity / $demand->required_quantity) * 100)) : 0;
                                $remaining = max(0, $demand->required_quantity - $demand->fulfilled_quantity);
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
                                        <span class="truncate">{{ $demand->buyer->name ?? 'Pembeli' }} · {{ $demand->delivery_location }}</span>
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
                                            class="w-full py-2 rounded-full text-xs font-bold bg-ground hover:bg-brand-soft text-ink hover:text-brand cursor-pointer transition-colors">
                                        Lihat Detail
                                    </button>
                                </div>
                            </div>
                        @empty
                            <div class="md:col-span-2 lg:col-span-3 py-10 text-center text-xs text-ink-muted">Belum ada permintaan kolektif.</div>
                        @endforelse
                    </div>

                    @foreach($demands as $demand)
                        @php
                            $percent = $demand->required_quantity > 0 ? min(100, round(($demand->fulfilled_quantity / $demand->required_quantity) * 100)) : 0;
                            $remaining = max(0, $demand->required_quantity - $demand->fulfilled_quantity);
                            $allItems = $demand->collectiveBatch ? $demand->collectiveBatch->items : collect();
                        @endphp
                        <div x-show="selectedDemandView === {{ $demand->id }}" x-cloak x-transition class="space-y-4">
                            <button type="button" @click="selectedDemandView = null" class="text-xs font-bold text-brand hover:underline cursor-pointer">&larr; Kembali ke Daftar</button>
                            <div class="rounded-2xl border border-line/80 p-4 sm:p-5 space-y-5">
                                <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-5">
                                    <div class="flex-1 space-y-3">
                                        <span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-bold bg-wallet-soft text-wallet">{{ $demand->commodity->name }}</span>
                                        <h3 class="font-display font-extrabold text-lg text-ink">{{ number_format($demand->required_quantity, 0, ',', '.') }} {{ $demand->commodity->unit }} {{ $demand->commodity->name }}</h3>
                                        <div class="text-xs text-ink-muted">{{ $demand->buyer->name ?? 'Pembeli' }} · {{ $demand->delivery_location }}</div>
                                        <div class="w-full h-2 bg-ground rounded-full overflow-hidden"><div class="h-full bg-brand rounded-full" style="width: {{ $percent }}%"></div></div>
                                    </div>
                                    <div class="w-full lg:w-64 bg-ground rounded-2xl p-4 space-y-3 shrink-0">
                                        <div class="font-display font-extrabold text-xl text-brand">Rp {{ number_format($demand->buyer_price, 0, ',', '.') }}<span class="text-xs font-normal text-ink-muted">/{{ $demand->commodity->unit }}</span></div>
                                        <div class="text-xs text-ink-muted">Sisa: <strong class="text-coral">{{ number_format($remaining, 0, ',', '.') }} {{ $demand->commodity->unit }}</strong></div>
                                        @if($remaining > 0 && $demand->status !== 'expired' && !($demand->deadline_at && $demand->deadline_at->isPast()))
                                            <button type="button" @click="selectedDemand = {{ $demand }}; contributeQty = Math.min(100, {{ $remaining }}); contributeModal = true" class="w-full py-2 rounded-full bg-brand text-white text-xs font-bold cursor-pointer">Ikut Pasok</button>
                                        @endif
                                    </div>
                                </div>

                                <div class="pt-4 border-t border-line/70 space-y-2.5">
                                    @forelse($allItems as $item)
                                        @php $cBadgeLabel = match($item->status) { 'accepted', 'packing' => 'Dikemas', 'shipped' => 'Dikirim', 'completed' => 'Selesai', 'auto_cancelled' => 'BATAL OTOMATIS', 'cancelled' => 'Dibatalkan', default => ucfirst($item->status) }; @endphp
                                        <div class="p-3.5 rounded-2xl bg-ground space-y-2 text-xs">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <div><strong>{{ $item->harvestPlan->farmer->name ?? 'Petani' }}</strong> · {{ number_format($item->contributed_quantity, 0, ',', '.') }} {{ $demand->commodity->unit }} · <span class="font-bold">{{ $cBadgeLabel }}</span></div>
                                                <div class="flex flex-wrap items-center gap-2">
                                                    @if(in_array($item->status, ['accepted', 'packing']) && $currentUser && ($item->harvestPlan?->farmer_id === $currentUser->id))
                                                        <form action="{{ route('farmbridge.ship-contribution') }}" method="POST">@csrf<input type="hidden" name="item_id" value="{{ $item->id }}"><button type="submit" class="px-3 py-1.5 rounded-full bg-brand text-white font-bold cursor-pointer">Ubah ke Dikirim</button></form>
                                                    @elseif($item->status === 'shipped' && $currentUser && ($demand->buyer_id === $currentUser->id))
                                                        <form action="{{ route('farmbridge.confirm-receipt') }}" method="POST">@csrf<input type="hidden" name="item_id" value="{{ $item->id }}"><button type="submit" class="px-3 py-1.5 rounded-full bg-brand text-white font-bold cursor-pointer">Sudah Diterima</button></form>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    @empty
                                        <p class="text-xs text-ink-muted py-4 text-center">Belum ada pasokan petani.</p>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                    @endforeach
                </section>

                <!-- ========================================== -->
                <!-- TAB 4: RENCANA PANEN & SMART MATCHING      -->
                <!-- ========================================== -->
                <section x-show="activeTab === 'smart_matching'" x-cloak
                         x-transition:enter="transition ease-out duration-250"
                         x-transition:enter-start="opacity-0 translate-y-2"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         class="bg-surface rounded-3xl border border-line/80 p-4 sm:p-6 shadow-[0_2px_10px_rgba(15,23,42,0.03)] space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h2 class="font-display font-extrabold text-lg sm:text-xl text-ink">Rencana Panen &amp; Smart Matching</h2>
                        <button type="button" @click="newHarvestPlanModal = true" class="px-4 py-1.5 rounded-full bg-brand text-white text-xs font-bold cursor-pointer">+ Tambah Rencana Panen</button>
                    </div>

                    @if(isset($smartMatches) && $smartMatches->count() > 0)
                        <div class="space-y-3">
                            @foreach($smartMatches as $rec)
                                @php $md = $rec->buyerDemand; @endphp
                                <div class="rounded-2xl border border-line/80 p-4 space-y-2.5">
                                    <div>
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-violet-soft text-violet">Skor {{ number_format($rec->match_score, 1) }}/100</span>
                                        <h3 class="font-bold text-sm text-ink mt-1">{{ $md?->commodity?->name ?? 'Komoditas' }} ({{ $md?->buyer?->name ?? 'Pembeli' }})</h3>
                                    </div>
                                    <div class="space-y-2">
                                        @foreach($rec->items as $mi)
                                            <div class="p-3 rounded-xl bg-ground text-xs flex justify-between gap-2">
                                                <span>{{ $mi->harvestPlan?->farmer?->name ?? 'Petani' }} · {{ number_format($mi->matched_quantity, 0, ',', '.') }} {{ $md?->commodity?->unit ?? 'kg' }}</span>
                                                <span class="font-bold text-brand">{{ number_format($mi->match_score, 1) }}/100</span>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="py-10 text-center text-xs text-ink-muted">Belum ada hasil Smart Matching.</p>
                    @endif
                </section>

<<<<<<< HEAD
                <!-- ========================================== -->
                <!-- TAB 5: HARGA PIHPS (GAYA PETANI + INPUT)   -->
                <!-- ========================================== -->
                <section x-show="activeTab === 'prices'" x-cloak
                         x-transition:enter="transition ease-out duration-250"
                         x-transition:enter-start="opacity-0 translate-y-2"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         class="space-y-5">
                    <div class="bg-surface rounded-3xl border border-line/80 p-4 sm:p-6 shadow-[0_2px_10px_rgba(15,23,42,0.03)] space-y-4">
                        <h2 class="font-display font-extrabold text-lg sm:text-xl text-ink">Catat Harga Acuan Pasar (PIHPS)</h2>
                        <form action="{{ route('farmbridge.admin.prices.store') }}" method="POST" class="p-4 rounded-2xl bg-violet-soft/50 border border-violet/20 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
=======
                <!-- TAB 5: HARGA ACUAN PIHPS (INPUT ADMIN + SINKRON BI) -->
                <div x-show="activeTab === 'prices'" x-cloak x-transition class="space-y-5">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <h2 class="font-display font-extrabold text-xl text-ink">Harga Acuan Pasar Pangan (PIHPS)</h2>
                        <form action="{{ route('farmbridge.pihps.sync') }}" method="POST" x-data="{ syncing: false }" @submit="syncing = true">
                            @csrf
                            <input type="hidden" name="_tab" value="prices">
                            <button type="submit" :disabled="syncing" class="px-4 py-2 rounded-full bg-brand hover:bg-brand-hover text-white font-bold text-xs cursor-pointer disabled:opacity-60">
                                <span x-text="syncing ? 'Menyinkronkan...' : 'Sinkronkan dari PIHPS Bank Indonesia'"></span>
                            </button>
                        </form>
                    </div>

                    <div class="bg-violet-soft/60 border border-violet/20 rounded-3xl p-5">
                        <h3 class="text-sm font-bold text-violet mb-3">Admin: Catat Harga Acuan Pasar Terbaru</h3>
                        <form action="{{ route('farmbridge.admin.prices.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
>>>>>>> 45fc491fcbcb21b2ae65702a5c173ecb2f62e653
                            @csrf
                            <input type="hidden" name="_tab" value="prices">
                            <div>
                                <label class="block text-[10px] font-bold text-violet uppercase mb-1">Komoditas</label>
                                <select name="commodity_id" class="w-full px-3 py-2 rounded-xl border border-line bg-white text-xs text-ink" required>
                                    @foreach($allCommodities as $c)
                                        <option value="{{ $c->id }}">{{ $c->name }} ({{ $c->unit }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-violet uppercase mb-1">Harga (Rp)</label>
                                <input type="number" name="price" placeholder="36000" min="100" class="w-full px-3 py-2 rounded-xl border border-line bg-white text-xs text-ink" required>
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-violet uppercase mb-1">Lokasi Pasar</label>
                                <input type="text" name="market_location" value="Pasar Induk Caringin Bandung" class="w-full px-3 py-2 rounded-xl border border-line bg-white text-xs text-ink" required>
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-violet uppercase mb-1">Sumber Data</label>
                                <input type="text" name="source" value="PIHPS / Admin SegaRia" class="w-full px-3 py-2 rounded-xl border border-line bg-white text-xs text-ink" required>
                            </div>
                            <button type="submit" class="px-4 py-2 rounded-full bg-violet hover:opacity-90 text-white font-bold text-xs cursor-pointer">+ Simpan Harga</button>
                        </form>

                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs text-ink-muted">
                                <thead class="border-b border-line text-ink font-bold">
                                    <tr>
                                        <th class="py-3 px-4 whitespace-nowrap">Komoditas</th><th class="py-3 px-4 whitespace-nowrap">Harga</th><th class="py-3 px-4 whitespace-nowrap">Lokasi</th><th class="py-3 px-4 whitespace-nowrap">Sumber</th><th class="py-3 px-4 whitespace-nowrap">Tanggal</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-line/70">
                                    @foreach($priceReferences as $ref)
                                        <tr>
                                            <td class="py-3 px-4 font-bold text-ink whitespace-nowrap">{{ $ref->commodity->name }} ({{ $ref->commodity->unit }})</td>
                                            <td class="py-3 px-4 font-display font-extrabold text-brand tabular-nums whitespace-nowrap">Rp {{ number_format($ref->price, 0, ',', '.') }}</td>
                                            <td class="py-3 px-4 whitespace-nowrap">{{ $ref->market_location }}</td>
                                            <td class="py-3 px-4 whitespace-nowrap">{{ $ref->source }}</td>
                                            <td class="py-3 px-4 font-mono whitespace-nowrap">{{ $ref->recorded_at }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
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
                <!-- TAB 6: KELOLA ADMIN (SUB-TABS RAPI)        -->
                <!-- ========================================== -->
                <section x-show="activeTab === 'my_activity'" x-cloak
                         x-transition:enter="transition ease-out duration-250"
                         x-transition:enter-start="opacity-0 translate-y-2"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         class="space-y-5">
                    <div class="flex flex-wrap items-center gap-2 bg-surface p-2 rounded-2xl border border-line/80 shadow-2xs">
                        <button type="button" @click="adminSection = 'overview'" :class="adminSection === 'overview' ? 'bg-brand text-white' : 'text-ink-muted hover:bg-ground'" class="px-3.5 py-2 rounded-xl text-xs font-bold cursor-pointer">Komoditas</button>
                        <button type="button" @click="adminSection = 'orders'" :class="adminSection === 'orders' ? 'bg-brand text-white' : 'text-ink-muted hover:bg-ground'" class="px-3.5 py-2 rounded-xl text-xs font-bold cursor-pointer">Pesanan &amp; Produk ({{ isset($adminStats['all_orders']) ? $adminStats['all_orders']->count() : 0 }})</button>
                        <button type="button" @click="adminSection = 'collective'" :class="adminSection === 'collective' ? 'bg-brand text-white' : 'text-ink-muted hover:bg-ground'" class="px-3.5 py-2 rounded-xl text-xs font-bold cursor-pointer">Semua Kolektif ({{ isset($adminStats['all_demands']) ? $adminStats['all_demands']->count() : 0 }})</button>
                        <button type="button" @click="adminSection = 'payments'" :class="adminSection === 'payments' ? 'bg-brand text-white' : 'text-ink-muted hover:bg-ground'" class="px-3.5 py-2 rounded-xl text-xs font-bold cursor-pointer">Pembayaran &amp; Refund ({{ isset($adminStats['all_payments']) ? $adminStats['all_payments']->count() : 0 }})</button>
                        <button type="button" @click="adminSection = 'users'" :class="adminSection === 'users' ? 'bg-brand text-white' : 'text-ink-muted hover:bg-ground'" class="px-3.5 py-2 rounded-xl text-xs font-bold cursor-pointer">Pengguna ({{ isset($adminStats['all_users']) ? $adminStats['all_users']->count() : 0 }})</button>
                    </div>

                    <div x-show="adminSection === 'overview'" class="bg-surface rounded-3xl border border-line/80 p-4 sm:p-6 shadow-[0_2px_10px_rgba(15,23,42,0.03)] space-y-4">
                        <h3 class="font-display font-bold text-base text-ink">Kelola Komoditas Pertanian</h3>
                        <form action="{{ route('farmbridge.admin.commodities.store') }}" method="POST" class="p-4 rounded-2xl bg-ground grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                            @csrf
                            <input type="hidden" name="_tab" value="my_activity">
                            <div>
                                <label class="block text-[10px] font-bold text-ink-muted uppercase mb-1">Nama Komoditas</label>
                                <input type="text" name="name" placeholder="Wortel Brastagi" class="w-full px-3 py-2 rounded-xl border border-line bg-white text-xs text-ink" required>
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-ink-muted uppercase mb-1">Satuan</label>
                                <input type="text" name="unit" value="kg" class="w-full px-3 py-2 rounded-xl border border-line bg-white text-xs text-ink" required>
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-ink-muted uppercase mb-1">Harga Acuan</label>
                                <input type="number" name="initial_price" placeholder="14000" min="100" class="w-full px-3 py-2 rounded-xl border border-line bg-white text-xs text-ink">
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-ink-muted uppercase mb-1">Deskripsi</label>
                                <input type="text" name="description" placeholder="Catatan..." class="w-full px-3 py-2 rounded-xl border border-line bg-white text-xs text-ink">
                            </div>
                            <button type="submit" class="px-4 py-2 rounded-full bg-brand text-white font-bold text-xs cursor-pointer">+ Tambah</button>
                        </form>

                        <div class="divide-y divide-line/70 text-xs">
                            @foreach($allCommodities as $comm)
                                <div class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <strong class="text-sm text-ink">{{ $comm->name }}</strong>
                                            <span class="px-2 py-0.5 rounded bg-ground text-ink font-mono">{{ $comm->unit }}</span>
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $comm->is_active ? 'bg-brand-soft text-brand' : 'bg-ground text-ink-muted' }}">{{ $comm->is_active ? 'AKTIF' : 'NONAKTIF' }}</span>
                                        </div>
                                        <p class="text-ink-muted mt-0.5">{{ $comm->description ?? '-' }} · ({{ $comm->product_listings_count }} produk, {{ $comm->buyer_demands_count }} kolektif)</p>
                                    </div>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <button type="button" @click="selectedCommodity = {{ $comm }}; editCommodityModal = true" class="px-3.5 py-1.5 rounded-full bg-ground hover:bg-slate-200/70 text-ink font-bold text-xs cursor-pointer">Edit</button>
                                        <form action="{{ route('farmbridge.admin.commodities.toggle') }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="_tab" value="my_activity">
                                            <input type="hidden" name="commodity_id" value="{{ $comm->id }}">
                                            <button type="submit" class="px-3.5 py-1.5 rounded-full font-bold text-xs cursor-pointer {{ $comm->is_active ? 'bg-white border border-line text-ink' : 'bg-brand text-white' }}">
                                                {{ $comm->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div x-show="adminSection === 'orders'" class="space-y-5">
                        <div class="bg-surface rounded-3xl border border-line/80 p-4 sm:p-6 shadow-[0_2px_10px_rgba(15,23,42,0.03)] overflow-x-auto">
                            <h3 class="font-display font-bold text-base text-ink mb-3">Semua Pesanan Marketplace</h3>
                            <table class="w-full text-left text-xs text-ink-muted">
                                <thead class="border-b border-line text-ink font-bold">
                                    <tr><th class="py-3 px-3">Kode</th><th class="py-3 px-3">Pembeli</th><th class="py-3 px-3">Total</th><th class="py-3 px-3">Pembayaran</th><th class="py-3 px-3">Status</th></tr>
                                </thead>
                                <tbody class="divide-y divide-line/70">
                                    @forelse($adminStats['all_orders'] ?? [] as $ao)
                                        <tr>
                                            <td class="py-3 px-3 font-mono font-bold text-brand whitespace-nowrap">{{ $ao->order_code }}</td>
                                            <td class="py-3 px-3 whitespace-nowrap">{{ $ao->buyer->name ?? 'Pembeli' }}</td>
                                            <td class="py-3 px-3 font-bold text-ink whitespace-nowrap">Rp {{ number_format($ao->total_amount, 0, ',', '.') }}</td>
                                            <td class="py-3 px-3 whitespace-nowrap">{{ $ao->payment ? strtoupper($ao->payment->status) : 'BELUM ADA' }}</td>
                                            <td class="py-3 px-3 whitespace-nowrap"><span class="px-2 py-0.5 rounded-full bg-ground font-bold uppercase">{{ $ao->status }}</span></td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="5" class="py-6 text-center">Belum ada pesanan marketplace.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="bg-surface rounded-3xl border border-line/80 p-4 sm:p-6 shadow-[0_2px_10px_rgba(15,23,42,0.03)] overflow-x-auto">
                            <h3 class="font-display font-bold text-base text-ink mb-3">Semua Daftar Produk Petani</h3>
                            <table class="w-full text-left text-xs text-ink-muted">
                                <thead class="border-b border-line text-ink font-bold">
                                    <tr><th class="py-3 px-3">Nama Produk</th><th class="py-3 px-3">Komoditas</th><th class="py-3 px-3">Petani</th><th class="py-3 px-3">Harga</th><th class="py-3 px-3">Stok</th><th class="py-3 px-3">Status</th></tr>
                                </thead>
                                <tbody class="divide-y divide-line/70">
                                    @forelse($adminStats['all_listings'] ?? [] as $al)
                                        <tr>
                                            <td class="py-3 px-3 font-bold text-ink whitespace-nowrap">{{ $al->title }}</td>
                                            <td class="py-3 px-3 whitespace-nowrap">{{ $al->commodity->name ?? '-' }}</td>
                                            <td class="py-3 px-3 whitespace-nowrap">{{ $al->farmer->name ?? '-' }}</td>
                                            <td class="py-3 px-3 font-bold text-brand whitespace-nowrap">Rp {{ number_format($al->price_per_unit, 0, ',', '.') }}</td>
                                            <td class="py-3 px-3 whitespace-nowrap">{{ number_format($al->available_quantity, 0, ',', '.') }} {{ $al->commodity->unit ?? 'kg' }}</td>
                                            <td class="py-3 px-3 whitespace-nowrap"><span class="px-2 py-0.5 rounded-full bg-ground font-bold uppercase">{{ $al->status }}</span></td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="6" class="py-6 text-center">Belum ada daftar produk.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div x-show="adminSection === 'collective'" class="bg-surface rounded-3xl border border-line/80 p-4 sm:p-6 shadow-[0_2px_10px_rgba(15,23,42,0.03)] overflow-x-auto">
                        <h3 class="font-display font-bold text-base text-ink mb-3">Semua Permintaan Kolektif</h3>
                        <table class="w-full text-left text-xs text-ink-muted">
                            <thead class="border-b border-line text-ink font-bold">
                                <tr><th class="py-3 px-3">Komoditas</th><th class="py-3 px-3">Pembeli</th><th class="py-3 px-3">Terpenuhi / Target</th><th class="py-3 px-3">Harga</th><th class="py-3 px-3">Status</th></tr>
                            </thead>
                            <tbody class="divide-y divide-line/70">
                                @forelse($adminStats['all_demands'] ?? [] as $ad)
                                    <tr>
                                        <td class="py-3 px-3 font-bold text-ink whitespace-nowrap">{{ $ad->commodity->name ?? '-' }}</td>
                                        <td class="py-3 px-3 whitespace-nowrap">{{ $ad->buyer->name ?? 'Pembeli' }}</td>
                                        <td class="py-3 px-3 font-mono whitespace-nowrap">{{ number_format($ad->fulfilled_quantity, 0, ',', '.') }} / {{ number_format($ad->required_quantity, 0, ',', '.') }}</td>
                                        <td class="py-3 px-3 font-bold text-brand whitespace-nowrap">Rp {{ number_format($ad->buyer_price, 0, ',', '.') }}</td>
                                        <td class="py-3 px-3 whitespace-nowrap"><span class="px-2 py-0.5 rounded-full bg-ground font-bold uppercase">{{ $ad->status }}</span></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="py-6 text-center">Belum ada permintaan kolektif.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div x-show="adminSection === 'payments'" class="bg-surface rounded-3xl border border-line/80 p-4 sm:p-6 shadow-[0_2px_10px_rgba(15,23,42,0.03)] overflow-x-auto">
                        <h3 class="font-display font-bold text-base text-ink mb-3">Semua Pembayaran &amp; Refund</h3>
                        <table class="w-full text-left text-xs text-ink-muted">
                            <thead class="border-b border-line text-ink font-bold">
                                <tr><th class="py-3 px-3">Referensi</th><th class="py-3 px-3">Metode</th><th class="py-3 px-3">Jumlah</th><th class="py-3 px-3">Status</th><th class="py-3 px-3">Bukti</th></tr>
                            </thead>
                            <tbody class="divide-y divide-line/70">
                                @forelse($adminStats['all_payments'] ?? [] as $ap)
                                    <tr>
                                        <td class="py-3 px-3 font-mono font-bold text-ink whitespace-nowrap">{{ $ap->payment_reference }}</td>
                                        <td class="py-3 px-3 uppercase font-bold whitespace-nowrap">{{ $ap->payment_method_label }}</td>
                                        <td class="py-3 px-3 font-bold text-ink whitespace-nowrap">Rp {{ number_format($ap->amount, 0, ',', '.') }}</td>
                                        <td class="py-3 px-3 whitespace-nowrap"><span class="px-2 py-0.5 rounded-full font-bold uppercase {{ $ap->status === 'paid' ? 'bg-brand-soft text-brand' : 'bg-amber-soft text-amber' }}">{{ $ap->status }}</span></td>
                                        <td class="py-3 px-3 whitespace-nowrap">
                                            <a href="{{ route('farmbridge.payments.show', $ap) }}" class="px-3 py-1 rounded-full bg-ground hover:bg-brand-soft text-brand font-bold">
                                                {{ $ap->proof_image_path ? 'Lihat Bukti' : 'Detail' }}
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="py-6 text-center">Belum ada data pembayaran.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div x-show="adminSection === 'users'" class="bg-surface rounded-3xl border border-line/80 p-4 sm:p-6 shadow-[0_2px_10px_rgba(15,23,42,0.03)] overflow-x-auto">
                        <h3 class="font-display font-bold text-base text-ink mb-3">Pengguna Platform</h3>
                        <table class="w-full text-left text-xs text-ink-muted">
                            <thead class="border-b border-line text-ink font-bold">
                                <tr><th class="py-3 px-3">Nama</th><th class="py-3 px-3">Email</th><th class="py-3 px-3">Peran</th><th class="py-3 px-3">Aksi</th></tr>
                            </thead>
                            <tbody class="divide-y divide-line/70">
                                @foreach($adminStats['all_users'] ?? [] as $au)
                                    <tr>
                                        <td class="py-3 px-3 font-bold text-ink whitespace-nowrap">{{ $au->name }}</td>
                                        <td class="py-3 px-3 whitespace-nowrap">{{ $au->email }}</td>
                                        <td class="py-3 px-3 uppercase font-bold whitespace-nowrap">{{ $au->role }}</td>
                                        <td class="py-3 px-3 whitespace-nowrap">
                                            <button type="button" @click="selectedResetUser = {{ $au }}; resetPasswordModal = true" class="px-3 py-1.5 rounded-full bg-violet text-white font-bold text-xs cursor-pointer">Reset Kata Sandi</button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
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

    <!-- MODALS (MAX 90VH, SCROLLABLE, KONSISTEN GAYA PETANI) -->
    <div x-show="confirmModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4"><div @click="confirmModal = false" class="fixed inset-0 bg-ink/40 backdrop-blur-xs"></div><div x-show="confirmModal" x-transition class="relative bg-surface rounded-3xl border border-line shadow-2xl max-w-sm w-full p-6 space-y-4"><h3 class="font-display font-extrabold text-base text-ink" x-text="confirmTitle"></h3><p class="text-xs text-ink-muted leading-relaxed" x-text="confirmDesc"></p><form :action="confirmAction" method="POST" class="flex justify-end gap-2 pt-2" x-data="{ loading: false }" @submit="loading = true">@csrf<input type="hidden" :name="confirmField" :value="confirmId"><button type="button" @click="confirmModal = false" class="px-4 py-2 rounded-full text-xs font-bold bg-ground cursor-pointer">Batal</button><button type="submit" :disabled="loading" class="px-5 py-2 rounded-full text-xs font-bold text-white bg-coral hover:opacity-90 cursor-pointer disabled:opacity-60"><span x-text="loading ? '...' : confirmBtn"></span></button></form></div></div>

<<<<<<< HEAD
    <div x-show="buyModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4"><div @click="buyModal = false" class="fixed inset-0 bg-ink/45 backdrop-blur-xs"></div><div x-show="buyModal" x-transition class="relative bg-surface rounded-3xl border border-line shadow-2xl max-w-lg w-full max-h-[90vh] flex flex-col overflow-hidden"><div class="shrink-0 px-5 py-4 border-b border-line/80 flex items-center justify-between"><h3 class="font-display font-extrabold text-base text-ink">Beli Produk Panen Langsung</h3><button type="button" @click="buyModal = false" class="text-xl font-bold cursor-pointer">&times;</button></div><template x-if="selectedProduct"><form action="{{ route('farmbridge.buy') }}" method="POST" class="flex flex-col flex-1 min-h-0 overflow-hidden">@csrf<input type="hidden" name="product_id" :value="selectedProduct.id"><div class="flex-1 min-h-0 overflow-y-auto px-5 py-4 space-y-3.5"><div><label class="block text-xs font-bold uppercase mb-1">Jumlah</label><input type="number" name="quantity" x-model="buyQty" min="1" :max="selectedProduct.available_quantity" class="w-full px-3 py-2 rounded-xl border border-line text-xs" required></div><div><label class="block text-xs font-bold uppercase mb-1">Alamat Pengiriman</label><textarea name="delivery_address" x-model="deliveryAddress" rows="2" class="w-full px-3 py-2 rounded-xl border border-line text-xs" required></textarea></div><div><label class="block text-xs font-bold uppercase mb-1">Catatan Pengiriman (Opsional)</label><textarea name="delivery_notes" x-model="deliveryNotes" rows="2" placeholder="Patokan rumah, warna pagar, pesan untuk penerima..." class="w-full px-3 py-2 rounded-xl border border-line text-xs"></textarea></div>@include('partials.payment-methods')</div><div class="shrink-0 px-5 py-3.5 border-t border-line/80 flex justify-end gap-2"><button type="button" @click="buyModal = false" class="px-4 py-2 rounded-full bg-ground text-xs font-bold cursor-pointer">Batal</button><button type="submit" class="px-5 py-2 rounded-full bg-brand text-white text-xs font-bold cursor-pointer">Konfirmasi &amp; Bayar</button></div></form></template></div></div>

    <div x-show="newListingModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4"><div @click="newListingModal = false" class="fixed inset-0 bg-ink/45 backdrop-blur-xs"></div><div x-show="newListingModal" x-transition class="relative bg-surface rounded-3xl border border-line shadow-2xl max-w-md w-full p-6 max-h-[90vh] overflow-y-auto"><div class="flex items-center justify-between mb-4"><h3 class="font-display font-extrabold text-base text-ink">Tambah Produk</h3><button type="button" @click="newListingModal = false" class="text-xl font-bold cursor-pointer">&times;</button></div><form action="{{ route('farmbridge.create-listing') }}" method="POST" enctype="multipart/form-data" class="space-y-3">@csrf<input type="text" name="commodity_name" list="commodity_suggestions" placeholder="Komoditas" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required><input type="hidden" name="commodity_unit" value="kg"><input type="text" name="title" placeholder="Judul Produk" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required><div class="grid grid-cols-2 gap-2"><input type="number" name="price_per_unit" placeholder="Harga" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required><input type="number" name="initial_quantity" placeholder="Stok" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required></div><textarea name="description" rows="2" placeholder="Deskripsi" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs"></textarea><input type="file" name="image" accept="image/png,image/jpeg,image/webp" class="w-full text-xs"><div class="flex justify-end gap-2"><button type="button" @click="newListingModal = false" class="px-4 py-2 rounded-full bg-ground text-xs font-bold cursor-pointer">Batal</button><button type="submit" class="px-5 py-2 rounded-full bg-brand text-white text-xs font-bold cursor-pointer">Terbitkan</button></div></form></div></div>
=======
    @include('partials.price-bounds-script')

    <div x-show="newListingModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto"><div class="flex items-center justify-center min-h-screen px-4"><div @click="newListingModal = false" class="fixed inset-0 bg-ink/50 backdrop-blur-sm"></div><div class="relative bg-surface rounded-3xl p-6 max-w-lg w-full shadow-2xl"><h3 class="font-bold text-lg text-ink mb-3">Tambah Daftar Produk Panen</h3><form action="{{ route('farmbridge.create-listing') }}" method="POST" enctype="multipart/form-data" class="space-y-3" x-data="{ commName: '', priceVal: '', get bounds() { return window.segaRiaGetPriceBounds(this.commName); }, get outOfRange() { return this.bounds && this.priceVal !== '' && (Number(this.priceVal) < this.bounds.min || Number(this.priceVal) > this.bounds.max); } }">@csrf<input type="text" name="commodity_name" x-model="commName" list="commodity_suggestions" placeholder="Komoditas" class="w-full px-3 py-2 rounded-xl border border-line text-xs" required><input type="hidden" name="commodity_unit" value="kg"><input type="text" name="title" placeholder="Judul Produk" class="w-full px-3 py-2 rounded-xl border border-line text-xs" required><div class="grid grid-cols-2 gap-2"><input type="number" name="price_per_unit" x-model="priceVal" :min="bounds ? bounds.min : 500" :max="bounds ? bounds.max : null" placeholder="Harga" class="w-full px-3 py-2 rounded-xl border border-line text-xs" required><input type="number" name="initial_quantity" placeholder="Stok" class="w-full px-3 py-2 rounded-xl border border-line text-xs" required></div><template x-if="bounds"><div class="p-2 rounded-xl text-[11px] border" :class="outOfRange ? 'bg-coral-soft/60 border-coral/30 text-coral font-bold' : 'bg-brand-soft/60 border-brand/20 text-brand font-semibold'"><span x-text="'Harga Pasar: ' + window.segaRiaFormatRp(bounds.price) + '/' + bounds.unit + ' · Batas ±10%: ' + window.segaRiaFormatRp(bounds.min) + ' – ' + window.segaRiaFormatRp(bounds.max)"></span></div></template><textarea name="description" rows="2" placeholder="Deskripsi" class="w-full px-3 py-2 rounded-xl border border-line text-xs"></textarea><input type="file" name="image" class="w-full text-xs"><div class="flex justify-end gap-2"><button type="button" @click="newListingModal = false" class="px-4 py-2 rounded-xl border border-line text-xs font-semibold">Batal</button><button type="submit" class="px-5 py-2 rounded-xl bg-brand text-white text-xs font-semibold">Terbitkan</button></div></form></div></div></div>

    <div x-show="editListingModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto"><div class="flex items-center justify-center min-h-screen px-4"><div @click="editListingModal = false" class="fixed inset-0 bg-ink/50 backdrop-blur-sm"></div><div class="relative bg-surface rounded-3xl p-6 max-w-lg w-full shadow-2xl"><h3 class="font-bold text-lg text-ink mb-3">Edit Daftar Produk</h3><template x-if="selectedListing" :key="selectedListing.id"><form action="{{ route('farmbridge.update-listing') }}" method="POST" enctype="multipart/form-data" class="space-y-3" x-data="{ commName: selectedListing.commodity ? selectedListing.commodity.name : '', priceVal: selectedListing.price_per_unit, get bounds() { return window.segaRiaGetPriceBounds(this.commName); }, get outOfRange() { return this.bounds && this.priceVal !== '' && (Number(this.priceVal) < this.bounds.min || Number(this.priceVal) > this.bounds.max); } }">@csrf<input type="hidden" name="listing_id" :value="selectedListing.id"><input type="text" name="commodity_name" x-model="commName" list="commodity_suggestions" class="w-full px-3 py-2 rounded-xl border border-line text-xs" required><input type="text" name="title" :value="selectedListing.title" class="w-full px-3 py-2 rounded-xl border border-line text-xs" required><div class="grid grid-cols-2 gap-2"><input type="number" name="price_per_unit" x-model="priceVal" :min="bounds ? bounds.min : 500" :max="bounds ? bounds.max : null" class="w-full px-3 py-2 rounded-xl border border-line text-xs" required><input type="number" name="available_quantity" :value="selectedListing.available_quantity" class="w-full px-3 py-2 rounded-xl border border-line text-xs" required></div><template x-if="bounds"><div class="p-2 rounded-xl text-[11px] border" :class="outOfRange ? 'bg-coral-soft/60 border-coral/30 text-coral font-bold' : 'bg-brand-soft/60 border-brand/20 text-brand font-semibold'"><span x-text="'Harga Pasar: ' + window.segaRiaFormatRp(bounds.price) + '/' + bounds.unit + ' · Batas ±10%: ' + window.segaRiaFormatRp(bounds.min) + ' – ' + window.segaRiaFormatRp(bounds.max)"></span></div></template><select name="status" class="w-full px-3 py-2 rounded-xl border border-line text-xs bg-white"><option value="active" :selected="selectedListing.status === 'active'">AKTIF</option><option value="draft" :selected="selectedListing.status === 'draft'">DRAF</option><option value="inactive" :selected="selectedListing.status === 'inactive'">NONAKTIF</option><option value="sold_out" :selected="selectedListing.status === 'sold_out'">HABIS</option></select><div class="flex justify-end gap-2"><button type="button" @click="editListingModal = false" class="px-4 py-2 rounded-xl border border-line text-xs font-semibold">Batal</button><button type="submit" class="px-5 py-2 rounded-xl bg-brand text-white text-xs font-semibold">Simpan</button></div></form></template></div></div></div>
>>>>>>> 45fc491fcbcb21b2ae65702a5c173ecb2f62e653

    <div x-show="editListingModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4"><div @click="editListingModal = false" class="fixed inset-0 bg-ink/45 backdrop-blur-xs"></div><div x-show="editListingModal" x-transition class="relative bg-surface rounded-3xl border border-line shadow-2xl max-w-md w-full p-6 max-h-[90vh] overflow-y-auto"><div class="flex items-center justify-between mb-4"><h3 class="font-display font-extrabold text-base text-ink">Edit Produk</h3><button type="button" @click="editListingModal = false" class="text-xl font-bold cursor-pointer">&times;</button></div><template x-if="selectedListing" :key="selectedListing.id"><form action="{{ route('farmbridge.update-listing') }}" method="POST" enctype="multipart/form-data" class="space-y-3">@csrf<input type="hidden" name="listing_id" :value="selectedListing.id"><input type="text" name="commodity_name" :value="selectedListing.commodity ? selectedListing.commodity.name : ''" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required><input type="text" name="title" :value="selectedListing.title" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required><div class="grid grid-cols-2 gap-2"><input type="number" name="price_per_unit" :value="selectedListing.price_per_unit" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required><input type="number" name="available_quantity" :value="selectedListing.available_quantity" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required></div><select name="status" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs bg-white"><option value="active" :selected="selectedListing.status === 'active'">AKTIF</option><option value="draft" :selected="selectedListing.status === 'draft'">DRAF</option><option value="inactive" :selected="selectedListing.status === 'inactive'">NONAKTIF</option><option value="sold_out" :selected="selectedListing.status === 'sold_out'">HABIS</option></select><div class="flex justify-end gap-2"><button type="button" @click="editListingModal = false" class="px-4 py-2 rounded-full bg-ground text-xs font-bold cursor-pointer">Batal</button><button type="submit" class="px-5 py-2 rounded-full bg-brand text-white text-xs font-bold cursor-pointer">Simpan</button></div></form></template></div></div>

    <div x-show="editCommodityModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4"><div @click="editCommodityModal = false" class="fixed inset-0 bg-ink/45 backdrop-blur-xs"></div><div x-show="editCommodityModal" x-transition class="relative bg-surface rounded-3xl border border-line shadow-2xl max-w-md w-full p-6"><div class="flex items-center justify-between mb-4"><h3 class="font-display font-extrabold text-base text-ink">Edit Data Komoditas</h3><button type="button" @click="editCommodityModal = false" class="text-xl font-bold cursor-pointer">&times;</button></div><template x-if="selectedCommodity" :key="selectedCommodity.id"><form action="{{ route('farmbridge.admin.commodities.update') }}" method="POST" class="space-y-3">@csrf<input type="hidden" name="_tab" value="my_activity"><input type="hidden" name="commodity_id" :value="selectedCommodity.id"><input type="text" name="name" :value="selectedCommodity.name" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required><input type="text" name="unit" :value="selectedCommodity.unit" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required><textarea name="description" rows="2" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" :value="selectedCommodity.description || ''"></textarea><div class="flex justify-end gap-2"><button type="button" @click="editCommodityModal = false" class="px-4 py-2 rounded-full bg-ground text-xs font-bold cursor-pointer">Batal</button><button type="submit" class="px-5 py-2 rounded-full bg-brand text-white text-xs font-bold cursor-pointer">Simpan</button></div></form></template></div></div>

    <div x-show="resetPasswordModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4"><div @click="resetPasswordModal = false" class="fixed inset-0 bg-ink/45 backdrop-blur-xs"></div><div x-show="resetPasswordModal" x-transition class="relative bg-surface rounded-3xl border border-line shadow-2xl max-w-md w-full p-6"><div class="flex items-center justify-between mb-4"><h3 class="font-display font-extrabold text-base text-ink">Reset Kata Sandi Akun</h3><button type="button" @click="resetPasswordModal = false" class="text-xl font-bold cursor-pointer">&times;</button></div><template x-if="selectedResetUser"><form action="{{ route('farmbridge.admin.users.reset-password') }}" method="POST" class="space-y-3">@csrf<input type="hidden" name="user_id" :value="selectedResetUser.id"><div class="p-3 rounded-xl bg-violet-soft text-xs text-violet font-bold" x-text="selectedResetUser.name + ' (' + selectedResetUser.email + ')'"></div><input type="text" name="new_password" value="password123" minlength="6" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required><div class="flex justify-end gap-2"><button type="button" @click="resetPasswordModal = false" class="px-4 py-2 rounded-full bg-ground text-xs font-bold cursor-pointer">Batal</button><button type="submit" class="px-5 py-2 rounded-full bg-violet text-white text-xs font-bold cursor-pointer">Simpan</button></div></form></template></div></div>

    <div x-show="newDemandModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4"><div @click="newDemandModal = false" class="fixed inset-0 bg-ink/45 backdrop-blur-xs"></div><div x-show="newDemandModal" x-transition class="relative bg-surface rounded-3xl border border-line shadow-2xl max-w-lg w-full max-h-[90vh] flex flex-col overflow-hidden"><div class="shrink-0 px-5 py-4 border-b border-line/80 flex items-center justify-between"><h3 class="font-display font-extrabold text-base text-ink">Buka Permintaan Kolektif</h3><button type="button" @click="newDemandModal = false" class="text-xl font-bold cursor-pointer">&times;</button></div><form action="{{ route('farmbridge.create-demand') }}" method="POST" class="flex flex-col flex-1 min-h-0 overflow-hidden">@csrf<div class="flex-1 min-h-0 overflow-y-auto px-5 py-4 space-y-3"><input type="text" name="commodity_name" list="commodity_suggestions" value="Cabai Merah Keriting" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required><input type="hidden" name="commodity_unit" value="kg"><input type="number" name="required_quantity" value="1000" min="10" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required><input type="date" name="needed_date" value="{{ now()->addDays(7)->toDateString() }}" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required><textarea name="delivery_location" rows="2" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required>Gudang Sentral Bandung</textarea>@include('partials.payment-methods')</div><div class="shrink-0 px-5 py-3.5 border-t border-line/80 flex justify-end gap-2"><button type="button" @click="newDemandModal = false" class="px-4 py-2 rounded-full bg-ground text-xs font-bold cursor-pointer">Batal</button><button type="submit" class="px-5 py-2 rounded-full bg-brand text-white text-xs font-bold cursor-pointer">Terbitkan</button></div></form></div></div>

    <div x-show="contributeModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4"><div @click="contributeModal = false" class="fixed inset-0 bg-ink/45 backdrop-blur-xs"></div><div x-show="contributeModal" x-transition class="relative bg-surface rounded-3xl border border-line shadow-2xl max-w-md w-full p-6"><div class="flex items-center justify-between mb-4"><h3 class="font-display font-extrabold text-base text-ink">Pasok Permintaan Kolektif</h3><button type="button" @click="contributeModal = false" class="text-xl font-bold cursor-pointer">&times;</button></div><template x-if="selectedDemand"><form action="{{ route('farmbridge.contribute') }}" method="POST" class="space-y-3">@csrf<input type="hidden" name="demand_id" :value="selectedDemand.id"><input type="number" name="contributed_quantity" x-model="contributeQty" min="1" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required><div class="flex justify-end gap-2"><button type="button" @click="contributeModal = false" class="px-4 py-2 rounded-full bg-ground text-xs font-bold cursor-pointer">Batal</button><button type="submit" class="px-5 py-2 rounded-full bg-brand text-white text-xs font-bold cursor-pointer">Kirim Pasokan</button></div></form></template></div></div>

<<<<<<< HEAD
    <div x-show="cartModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4"><div @click="cartModal = false" class="fixed inset-0 bg-ink/45 backdrop-blur-xs"></div><div x-show="cartModal" x-transition class="relative bg-surface rounded-3xl border border-line shadow-2xl max-w-xl w-full max-h-[90vh] flex flex-col overflow-hidden"><div class="shrink-0 px-5 py-4 border-b border-line/80 flex items-center justify-between"><h3 class="font-display font-extrabold text-base text-ink">Keranjang Belanja Saya</h3><button type="button" @click="cartModal = false" class="text-xl font-bold cursor-pointer">&times;</button></div><div class="flex-1 min-h-0 overflow-y-auto px-5 py-4">@if($cartCount > 0)<div class="space-y-2 mb-4">@foreach($cartItems as $ci)<div class="flex items-center justify-between text-xs py-2 border-b border-line"><span>{{ $ci->product->title }} ({{ $ci->quantity }})</span><form action="{{ route('farmbridge.cart.remove') }}" method="POST">@csrf<input type="hidden" name="product_id" value="{{ $ci->product->id }}"><button type="submit" class="text-coral font-bold cursor-pointer">Hapus</button></form></div>@endforeach</div><form action="{{ route('farmbridge.cart.checkout') }}" method="POST" class="space-y-3">@csrf<textarea name="delivery_address" x-model="deliveryAddress" rows="2" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required></textarea><textarea name="delivery_notes" x-model="deliveryNotes" rows="2" placeholder="Catatan pengiriman (opsional): patokan rumah, warna pagar..." class="w-full px-3.5 py-2 rounded-xl border border-line text-xs"></textarea>@include('partials.payment-methods')<div class="flex justify-end gap-2 pt-2"><button type="button" @click="cartModal = false" class="px-4 py-2 rounded-full bg-ground text-xs font-bold cursor-pointer">Tutup</button><button type="submit" class="px-5 py-2 rounded-full bg-brand text-white text-xs font-bold cursor-pointer">Checkout</button></div></form>@else<p class="text-xs text-ink-muted py-6 text-center">Keranjang Anda masih kosong.</p>@endif</div></div></div>

    <div x-show="newHarvestPlanModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4"><div @click="newHarvestPlanModal = false" class="fixed inset-0 bg-ink/45 backdrop-blur-xs"></div><div x-show="newHarvestPlanModal" x-transition class="relative bg-surface rounded-3xl border border-line shadow-2xl max-w-md w-full p-6 max-h-[90vh] overflow-y-auto"><div class="flex items-center justify-between mb-4"><h3 class="font-display font-extrabold text-base text-ink">Tambah Rencana Panen</h3><button type="button" @click="newHarvestPlanModal = false" class="text-xl font-bold cursor-pointer">&times;</button></div><form action="{{ route('farmbridge.harvest-plans.store') }}" method="POST" class="space-y-3">@csrf<input type="text" name="commodity_name" list="commodity_suggestions" placeholder="Komoditas" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required><input type="hidden" name="commodity_unit" value="kg"><input type="number" name="estimated_quantity" placeholder="Estimasi Jumlah" min="1" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required><input type="date" name="estimated_harvest_date" value="{{ now()->addDays(5)->toDateString() }}" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required><input type="number" name="target_price" min="500" placeholder="Target Harga Jual (Opsional, Rp/satuan)" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs"><div class="flex justify-end gap-2"><button type="button" @click="newHarvestPlanModal = false" class="px-4 py-2 rounded-full bg-ground text-xs font-bold cursor-pointer">Batal</button><button type="submit" class="px-5 py-2 rounded-full bg-brand text-white text-xs font-bold cursor-pointer">Terbitkan</button></div></form></div></div>
=======
    <div x-show="newHarvestPlanModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto"><div class="flex items-center justify-center min-h-screen px-4"><div @click="newHarvestPlanModal = false" class="fixed inset-0 bg-ink/50 backdrop-blur-sm"></div><div class="relative bg-surface rounded-3xl p-6 max-w-lg w-full shadow-2xl"><h3 class="font-bold text-lg text-ink mb-3">Tambah Rencana Panen</h3><form action="{{ route('farmbridge.harvest-plans.store') }}" method="POST" class="space-y-3" x-data="{ commName: '', priceVal: '', get bounds() { return window.segaRiaGetPriceBounds(this.commName); }, get outOfRange() { return this.bounds && this.priceVal !== '' && (Number(this.priceVal) < this.bounds.min || Number(this.priceVal) > this.bounds.max); } }">@csrf<input type="text" name="commodity_name" x-model="commName" list="commodity_suggestions" placeholder="Komoditas" class="w-full px-3 py-2 rounded-xl border border-line text-xs" required><input type="hidden" name="commodity_unit" value="kg"><input type="number" name="estimated_quantity" placeholder="Estimasi Jumlah" min="1" class="w-full px-3 py-2 rounded-xl border border-line text-xs" required><input type="date" name="estimated_harvest_date" value="{{ now()->addDays(5)->toDateString() }}" class="w-full px-3 py-2 rounded-xl border border-line text-xs" required><input type="number" name="target_price" x-model="priceVal" :min="bounds ? bounds.min : 500" :max="bounds ? bounds.max : null" placeholder="Target Harga Jual (Opsional, Rp/satuan)" class="w-full px-3 py-2 rounded-xl border border-line text-xs"><template x-if="bounds"><div class="p-2 rounded-xl text-[11px] border" :class="outOfRange ? 'bg-coral-soft/60 border-coral/30 text-coral font-bold' : 'bg-brand-soft/60 border-brand/20 text-brand font-semibold'"><span x-text="'Harga Pasar: ' + window.segaRiaFormatRp(bounds.price) + '/' + bounds.unit + ' · Batas ±10%: ' + window.segaRiaFormatRp(bounds.min) + ' – ' + window.segaRiaFormatRp(bounds.max)"></span></div></template><div class="flex justify-end gap-2"><button type="button" @click="newHarvestPlanModal = false" class="px-4 py-2 rounded-xl border border-line text-xs font-semibold">Batal</button><button type="submit" class="px-5 py-2 rounded-xl bg-brand text-white text-xs font-semibold">Terbitkan</button></div></form></div></div></div>
>>>>>>> 45fc491fcbcb21b2ae65702a5c173ecb2f62e653
</body>
</html>
