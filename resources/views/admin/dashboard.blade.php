@php
    $adminName = $currentUser?->name ?? 'Admin SegaRia';
    $initials = collect(explode(' ', trim($adminName)))
        ->filter()
        ->take(2)
        ->map(fn($w) => strtoupper(mb_substr($w, 0, 1)))
        ->implode('');
    if ($initials === '') {
        $initials = 'AD';
    }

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
    $cartCount = isset($cartItems) ? $cartItems->count() : 0;
    $smartMatchesCount = isset($smartMatches) ? $smartMatches->count() : 0;
    $hasActiveMarketFilters = !empty($filters['q']) || !empty($filters['commodity']) || (($filters['sort'] ?? 'latest') !== 'latest');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SegaRia — Ruang Kerja Admin</title>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        ground: '#F2F6F4',
                        surface: '#FFFFFF',
                        brand: '#047857',
                        'brand-hover': '#065F46',
                        'brand-bright': '#10B981',
                        'brand-soft': '#D1FAE5',
                        wallet: '#075985',
                        'wallet-soft': '#E0F2FE',
                        coral: '#B91C1C',
                        'coral-soft': '#FEE2E2',
                        amber: '#B45309',
                        'amber-soft': '#FEF3C7',
                        violet: '#5B21B6',
                        'violet-soft': '#EDE9FE',
                        ink: '#0F172A',
                        'ink-muted': '#475569',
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
          adminSection: 'overview',
          selectedDemandView: null,
          mobileSidebarOpen: false,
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
          editHarvestPlanModal: false,
          selectedHarvestPlan: null,
          resetPasswordModal: false,
          selectedResetUser: null
      }">

    <div class="min-h-screen flex">
        <!-- Mobile Backdrop -->
        <div x-show="mobileSidebarOpen" x-cloak @click="mobileSidebarOpen = false"
             class="fixed inset-0 bg-ink/50 backdrop-blur-sm z-40 lg:hidden"></div>

        <!-- Sidebar Kiri Admin Workspace -->
        <aside :class="mobileSidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
               class="fixed lg:sticky top-0 left-0 z-50 lg:z-30 h-screen w-72 bg-surface border-r border-line flex flex-col justify-between transition-transform duration-200 ease-out shrink-0">
            <div class="flex flex-col flex-1 overflow-y-auto">
                <div class="p-5 border-b border-line flex items-center justify-between gap-2">
                    <a href="{{ route('farmbridge.index') }}" class="flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-full bg-brand text-white flex items-center justify-center shadow-sm shrink-0">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <div class="font-display font-extrabold text-lg leading-none text-ink tracking-tight">SegaRia</div>
                            <div class="text-[11px] font-bold text-violet mt-1 truncate">Ruang Kerja Admin</div>
                        </div>
                    </a>
                    <button type="button" @click="mobileSidebarOpen = false" class="lg:hidden text-ink-muted hover:text-ink p-1">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Ringkasan Akun -->
                <div class="px-5 py-4 border-b border-line bg-ground/50">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-full bg-violet-soft text-violet font-extrabold text-xs flex items-center justify-center shrink-0">
                            {{ $initials }}
                        </div>
                        <div class="min-w-0">
                            <div class="font-display font-bold text-xs text-ink truncate">{{ $adminName }}</div>
                            <div class="text-[11px] text-ink-muted truncate">{{ $currentUser->email }}</div>
                        </div>
                    </div>
                </div>

                <!-- Menu Operasional & Pemantauan -->
                <nav class="p-3 space-y-1 flex-1">
                    <div class="px-3 py-1.5 text-[10px] font-bold uppercase tracking-wider text-ink-muted">Menu Operasional</div>

                    <button type="button" @click="activeTab = 'marketplace'; mobileSidebarOpen = false"
                            :class="activeTab === 'marketplace' ? 'bg-brand text-white shadow-xs' : 'text-ink-muted hover:bg-ground hover:text-ink'"
                            class="w-full px-3.5 py-2.5 rounded-xl text-xs font-bold flex items-center justify-between gap-2 transition-colors cursor-pointer">
                        <span class="inline-flex items-center gap-2.5 truncate">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 21v-7.5a.75.75 0 01.75-.75h3a.75.75 0 01.75.75V21m-4.5 0H2.36m11.14 0H18m0 0h3.64m-1.39 0V9.349m-16.5 11.65V9.35" />
                            </svg>
                            <span class="truncate">Marketplace &amp; Produk</span>
                        </span>
                        <span :class="activeTab === 'marketplace' ? 'bg-white/20 text-white' : 'bg-ground text-ink-muted'" class="px-2 py-0.5 rounded-full text-[10px] font-mono">{{ $products->count() }}</span>
                    </button>

                    <button type="button" @click="activeTab = 'incoming_orders'; mobileSidebarOpen = false"
                            :class="activeTab === 'incoming_orders' ? 'bg-brand text-white shadow-xs' : 'text-ink-muted hover:bg-ground hover:text-ink'"
                            class="w-full px-3.5 py-2.5 rounded-xl text-xs font-bold flex items-center justify-between gap-2 transition-colors cursor-pointer">
                        <span class="inline-flex items-center gap-2.5 truncate">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4" />
                            </svg>
                            <span class="truncate">Pesanan Pembelian</span>
                        </span>
                        <span :class="activeTab === 'incoming_orders' ? 'bg-white/20 text-white' : ($packingOrdersCount > 0 ? 'bg-amber text-white' : 'bg-ground text-ink-muted')" class="px-2 py-0.5 rounded-full text-[10px] font-mono">{{ isset($incomingOrders) ? $incomingOrders->count() : 0 }}</span>
                    </button>

                    <button type="button" @click="activeTab = 'collective'; selectedDemandView = null; mobileSidebarOpen = false"
                            :class="activeTab === 'collective' ? 'bg-brand text-white shadow-xs' : 'text-ink-muted hover:bg-ground hover:text-ink'"
                            class="w-full px-3.5 py-2.5 rounded-xl text-xs font-bold flex items-center justify-between gap-2 transition-colors cursor-pointer">
                        <span class="inline-flex items-center gap-2.5 truncate">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584" />
                            </svg>
                            <span class="truncate">Pesanan Kolektif</span>
                        </span>
                        <span :class="activeTab === 'collective' ? 'bg-white/20 text-white' : 'bg-ground text-ink-muted'" class="px-2 py-0.5 rounded-full text-[10px] font-mono">{{ $demands->count() }}</span>
                    </button>

                    <button type="button" @click="activeTab = 'smart_matching'; mobileSidebarOpen = false"
                            :class="activeTab === 'smart_matching' ? 'bg-brand text-white shadow-xs' : 'text-ink-muted hover:bg-ground hover:text-ink'"
                            class="w-full px-3.5 py-2.5 rounded-xl text-xs font-bold flex items-center justify-between gap-2 transition-colors cursor-pointer">
                        <span class="inline-flex items-center gap-2.5 truncate">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25" />
                            </svg>
                            <span class="truncate">Rencana Panen &amp; Smart Match</span>
                        </span>
                        <span :class="activeTab === 'smart_matching' ? 'bg-white/20 text-white' : 'bg-ground text-ink-muted'" class="px-2 py-0.5 rounded-full text-[10px] font-mono">{{ $smartMatchesCount }}</span>
                    </button>

                    <button type="button" @click="activeTab = 'prices'; mobileSidebarOpen = false"
                            :class="activeTab === 'prices' ? 'bg-brand text-white shadow-xs' : 'text-ink-muted hover:bg-ground hover:text-ink'"
                            class="w-full px-3.5 py-2.5 rounded-xl text-xs font-bold flex items-center justify-between gap-2 transition-colors cursor-pointer">
                        <span class="inline-flex items-center gap-2.5 truncate">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25" />
                            </svg>
                            <span class="truncate">Harga Acuan Pasar</span>
                        </span>
                    </button>

                    <button type="button" @click="activeTab = 'chat'; mobileSidebarOpen = false"
                            :class="activeTab === 'chat' ? 'bg-brand text-white shadow-xs' : 'text-ink-muted hover:bg-ground hover:text-ink'"
                            class="w-full px-3.5 py-2.5 rounded-xl text-xs font-bold flex items-center justify-between gap-2 transition-colors cursor-pointer">
                        <span class="inline-flex items-center gap-2.5 truncate">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 9.75a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 01-2.555-.337A5.972 5.972 0 015.41 20.97a5.969 5.969 0 01-.474-.065 4.48 4.48 0 00.978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25z" />
                            </svg>
                            <span class="truncate">Chat</span>
                        </span>
                        @if(($unreadChatCount ?? 0) > 0)
                            <span :class="activeTab === 'chat' ? 'bg-white/20 text-white' : 'bg-brand text-white'" class="px-2 py-0.5 rounded-full text-[10px] font-mono">{{ $unreadChatCount }}</span>
                        @endif
                    </button>

                    <button type="button" @click="activeTab = 'my_activity'; mobileSidebarOpen = false"
                            :class="activeTab === 'my_activity' ? 'bg-violet text-white shadow-xs' : 'text-ink-muted hover:bg-ground hover:text-ink'"
                            class="w-full px-3.5 py-2.5 rounded-xl text-xs font-bold flex items-center justify-between gap-2 transition-colors cursor-pointer">
                        <span class="inline-flex items-center gap-2.5 truncate">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623" />
                            </svg>
                            <span class="truncate">Manajemen &amp; Pemantauan Admin</span>
                        </span>
                    </button>
                </nav>
            </div>

            <!-- Tautan Bawah: Profil & Keluar -->
            <div class="p-3 border-t border-line space-y-1">
                <a href="{{ route('profile.edit') }}"
                   class="w-full px-3.5 py-2.5 rounded-xl text-xs font-semibold text-ink hover:bg-ground flex items-center gap-2.5 transition-colors">
                    <svg class="w-4 h-4 text-ink-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                    </svg>
                    <span>Profil Akun</span>
                </a>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit"
                            class="w-full px-3.5 py-2.5 rounded-xl text-xs font-bold text-coral hover:bg-coral-soft flex items-center gap-2.5 transition-colors cursor-pointer text-left">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" />
                        </svg>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </aside>

        <!-- Konten Kanan -->
        <div class="flex-1 min-w-0 flex flex-col">
            <!-- Top Workspace Bar -->
            <header class="bg-surface border-b border-line sticky top-0 z-20 px-4 sm:px-6 py-3">
                <div class="max-w-6xl mx-auto flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3 flex-1 min-w-0">
                        <button type="button" @click="mobileSidebarOpen = true"
                                class="lg:hidden w-10 h-10 rounded-xl bg-ground border border-line text-ink flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                            </svg>
                        </button>
                        <form action="{{ route('farmbridge.index') }}" method="GET" class="relative flex-1 max-w-md">
                            <input type="hidden" name="tab" value="marketplace">
                            <svg class="w-4 h-4 text-ink-muted absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" /></svg>
                            <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari produk, petani, kota..." class="w-full pl-10 pr-4 py-2 rounded-full bg-ground border border-line text-xs text-ink">
                        </form>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <button type="button" @click="newListingModal = true"
                                class="px-3.5 py-2 rounded-xl text-xs font-semibold text-white bg-brand hover:bg-brand-hover shadow-sm transition-all duration-150 cursor-pointer">
                            + Jual Hasil Panen
                        </button>
                        <button type="button" @click="newDemandModal = true"
                                class="px-3.5 py-2 rounded-xl text-xs font-semibold text-white bg-wallet hover:opacity-90 shadow-sm transition-all duration-150 cursor-pointer">
                            + Buat Permintaan Kolektif
                        </button>
                        <button type="button" @click="cartModal = true"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold text-brand bg-brand-soft border border-brand/20 cursor-pointer">
                            <span>Keranjang</span>
                            <span class="px-1.5 py-0.5 rounded-full text-[10px] bg-brand text-white font-mono">{{ $cartCount }}</span>
                        </button>
                    </div>
                </div>
            </header>

            @include('partials.toast')

            <!-- Peringatan SLA -->
            <div class="max-w-6xl w-full mx-auto px-4 sm:px-6 pt-4 space-y-3 empty:hidden">
                @if(isset($slaWarningItems) && $slaWarningItems->count() > 0)
                    <div class="p-3.5 rounded-2xl bg-amber-soft border border-amber/30 text-amber text-xs flex items-center justify-between gap-3">
                        <span><strong>Peringatan Pengiriman SLA:</strong> {{ $slaWarningItems->count() }} pasokan kolektif Anda mendekati batas kirim H+14.</span>
                        <button type="button" @click="activeTab = 'collective'; selectedDemandView = null" class="px-3.5 py-1.5 rounded-xl bg-amber text-white font-bold shrink-0 cursor-pointer">Lihat</button>
                    </div>
                @endif
            </div>

            <main class="max-w-6xl mx-auto px-4 sm:px-6 py-6 w-full flex-1 space-y-6">
                <!-- 4 Kartu Ringkasan KPI Admin -->
                <section class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="bg-surface p-5 rounded-3xl border border-line shadow-sm">
                        <span class="text-xs text-ink-muted font-bold uppercase">Total Pengguna</span>
                        <p class="font-display text-2xl font-extrabold text-ink mt-1 tabular-nums">{{ $adminStats['total_users'] ?? 0 }}</p>
                        <span class="text-[11px] text-ink-muted">{{ $adminStats['total_farmers'] ?? 0 }} Petani · {{ $adminStats['total_buyers'] ?? 0 }} Pembeli</span>
                    </div>
                    <div class="bg-surface p-5 rounded-3xl border border-line shadow-sm">
                        <span class="text-xs text-ink-muted font-bold uppercase">Komoditas &amp; Produk</span>
                        <p class="font-display text-2xl font-extrabold text-ink mt-1 tabular-nums">{{ $adminStats['total_commodities'] ?? 0 }} / {{ $adminStats['total_listings'] ?? 0 }}</p>
                        <span class="text-[11px] text-ink-muted">{{ $adminStats['total_demands'] ?? 0 }} Permintaan Kolektif</span>
                    </div>
                    <div class="bg-surface p-5 rounded-3xl border border-line shadow-sm">
                        <span class="text-xs text-ink-muted font-bold uppercase">Pesanan Marketplace</span>
                        <p class="font-display text-2xl font-extrabold text-brand mt-1 tabular-nums">Rp {{ number_format($adminStats['total_orders_value'] ?? 0, 0, ',', '.') }}</p>
                        <span class="text-[11px] text-ink-muted">{{ $adminStats['total_orders'] ?? 0 }} Transaksi Pesanan</span>
                    </div>
                    <div class="bg-gradient-to-br from-wallet to-sky-900 text-white p-5 rounded-3xl shadow-sm">
                        <span class="text-xs text-white/80 font-bold uppercase">Total Cair ke Petani</span>
                        <p class="font-display text-2xl font-extrabold mt-1 tabular-nums">Rp {{ number_format($adminStats['total_payouts_value'] ?? 0, 0, ',', '.') }}</p>
                        <span class="text-[11px] text-white/80">{{ $adminStats['total_payouts_count'] ?? 0 }} Pencairan Lunas</span>
                    </div>
                </section>

                <!-- TAB 1: MARKETPLACE & LISTINGS -->
                <div x-show="activeTab === 'marketplace'" x-transition class="space-y-5">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <h2 class="font-display font-extrabold text-xl text-ink">Katalog &amp; Moderasi Daftar Produk</h2>
                            <p class="text-xs text-ink-muted">Aktifkan, nonaktifkan, atau uji transaksi langsung pada daftar produk petani.</p>
                        </div>
                    </div>

                    <form action="{{ route('farmbridge.index') }}" method="GET" class="bg-surface p-4 rounded-3xl border border-line grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
                        <input type="hidden" name="tab" value="marketplace">
                        <div class="lg:col-span-2">
                            <label class="block text-[10px] font-bold text-ink-muted uppercase tracking-wider mb-1">Cari Produk / Petani / Kota</label>
                            <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Contoh: Cabai, Lembang, Petani..." class="w-full px-3.5 py-2 rounded-xl border border-line text-xs text-ink">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-ink-muted uppercase tracking-wider mb-1">Komoditas</label>
                            <select name="commodity" class="w-full px-3 py-2 rounded-xl border border-line text-xs text-ink">
                                <option value="">Semua Komoditas</option>
                                @foreach($commodities as $c)
                                    <option value="{{ $c->id }}" {{ (string)($filters['commodity'] ?? '') === (string)$c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-ink-muted uppercase tracking-wider mb-1">Urutkan</label>
                            <select name="sort" class="w-full px-3 py-2 rounded-xl border border-line text-xs text-ink">
                                <option value="latest" {{ ($filters['sort'] ?? 'latest') === 'latest' ? 'selected' : '' }}>Terbaru</option>
                                <option value="price_asc" {{ ($filters['sort'] ?? '') === 'price_asc' ? 'selected' : '' }}>Harga Termurah</option>
                                <option value="price_desc" {{ ($filters['sort'] ?? '') === 'price_desc' ? 'selected' : '' }}>Harga Termahal</option>
                            </select>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="submit" class="flex-1 px-4 py-2 rounded-xl bg-brand hover:bg-brand-hover text-white font-semibold text-xs cursor-pointer">Cari</button>
                            @if($hasActiveMarketFilters)
                                <a href="{{ route('farmbridge.index', ['tab' => 'marketplace']) }}" class="px-3 py-2 rounded-xl bg-white border border-line text-ink font-semibold text-xs">Reset</a>
                            @endif
                        </div>
                    </form>

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                        @forelse($products as $prod)
                            @php $prodImg = $resolveProductImg($prod); @endphp
                            <div class="bg-surface rounded-3xl border border-line overflow-hidden shadow-sm flex flex-col justify-between">
                                <div>
                                    @if($prodImg)
                                        <div class="h-40 w-full bg-ground overflow-hidden border-b border-line">
                                            <img src="{{ $prodImg }}" alt="{{ $prod->title }}" class="w-full h-full object-cover">
                                        </div>
                                    @else
                                        <div class="h-28 w-full bg-gradient-to-br from-brand-soft via-emerald-50 to-wallet-soft border-b border-line flex items-center justify-center text-brand font-bold text-xs">
                                            {{ $prod->commodity->name }}
                                        </div>
                                    @endif
                                    <div class="p-5 pb-3">
                                        <div class="flex items-center justify-between mb-2">
                                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase bg-brand-soft text-brand">{{ $prod->commodity->name }}</span>
                                        </div>
                                        <h3 class="font-bold text-ink text-base leading-snug line-clamp-2">{{ $prod->title }}</h3>
                                        <p class="text-xs text-ink-muted mt-1">{{ $prod->farmer->name ?? 'Petani' }} · {{ $prod->farmer->farmerProfile->city ?? 'Bandung Barat' }}</p>
                                    </div>
                                </div>

                                <div class="p-5 pt-3 border-t border-line space-y-2.5">
                                    <div class="flex items-baseline justify-between">
                                        <span class="font-display font-extrabold text-lg text-brand">Rp {{ number_format($prod->price_per_unit, 0, ',', '.') }}<span class="text-xs font-normal text-ink-muted">/{{ $prod->commodity->unit }}</span></span>
                                        <span class="text-xs font-bold text-ink">Stok {{ number_format($prod->available_quantity, 0, ',', '.') }} {{ $prod->commodity->unit }}</span>
                                    </div>

                                    <div class="w-full py-1 px-2.5 rounded-xl font-bold text-[10px] text-center {{ $prod->status === 'active' ? 'bg-brand-soft text-brand' : 'bg-ground text-ink-muted' }}">
                                        Status: {{ match($prod->status) { 'active' => 'AKTIF', 'draft' => 'DRAF', 'inactive' => 'NONAKTIF', 'sold_out' => 'HABIS', default => strtoupper($prod->status) } }}
                                    </div>

                                    <form action="{{ route('farmbridge.admin.listings.toggle') }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="listing_id" value="{{ $prod->id }}">
                                        <button type="submit" class="w-full py-2 px-3 rounded-xl font-semibold text-xs transition cursor-pointer {{ $prod->status === 'active' ? 'bg-white hover:bg-slate-50 text-ink border border-line' : 'bg-brand hover:bg-brand-hover text-white' }}">
                                            {{ $prod->status === 'active' ? 'Nonaktifkan Produk' : 'Aktifkan Produk' }}
                                        </button>
                                    </form>

                                    @if($prod->status === 'active' && $prod->available_quantity > 0)
                                        <div class="grid grid-cols-2 gap-2">
                                            <form action="{{ route('farmbridge.cart.add') }}" method="POST">
                                                @csrf
                                                <input type="hidden" name="product_id" value="{{ $prod->id }}">
                                                <input type="hidden" name="quantity" value="1">
                                                <button type="submit" class="w-full py-2 px-2 rounded-xl font-semibold text-xs bg-white hover:bg-brand-soft text-brand border border-brand/30 cursor-pointer">+ Keranjang</button>
                                            </form>
                                            <button type="button" @click="selectedProduct = {{ $prod }}; buyQty = Math.min(10, {{ (int) $prod->available_quantity }}); buyModal = true" class="py-2 px-2 rounded-xl font-semibold text-xs bg-brand hover:bg-brand-hover text-white cursor-pointer">Beli Langsung</button>
                                        </div>
                                    @endif

                                    @if($currentUser && $prod->farmer_id === $currentUser->id)
                                        <div class="grid grid-cols-2 gap-2">
                                            <button type="button" @click="selectedListing = {{ $prod }}; editListingModal = true" class="py-1.5 px-2 rounded-lg font-semibold text-xs bg-white hover:bg-slate-50 text-ink border border-line cursor-pointer">Edit</button>
                                            <div x-data="{ confirmDel: false }" class="w-full">
                                                <button type="button" x-show="!confirmDel" @click="confirmDel = true"
                                                        class="w-full py-1.5 px-2 rounded-lg font-semibold text-xs bg-white hover:bg-coral-soft text-coral border border-coral/30 cursor-pointer">
                                                    Hapus
                                                </button>
                                                <form x-show="confirmDel" x-cloak action="{{ route('farmbridge.delete-listing') }}" method="POST" class="grid grid-cols-2 gap-1">
                                                    @csrf
                                                    <input type="hidden" name="listing_id" value="{{ $prod->id }}">
                                                    <button type="button" @click="confirmDel = false" class="py-1.5 px-1 rounded-lg font-semibold text-[11px] bg-ground text-ink cursor-pointer">Batal</button>
                                                    <button type="submit" class="py-1.5 px-1 rounded-lg font-semibold text-[11px] bg-coral text-white cursor-pointer">Yakin</button>
                                                </form>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="col-span-3 p-12 text-center bg-surface rounded-3xl border border-line text-ink-muted">Belum ada daftar produk.</div>
                        @endforelse
                    </div>
                </div>

                <!-- TAB 2: PESANAN PEMBELIAN -->
                <div x-show="activeTab === 'incoming_orders'" x-cloak x-transition class="space-y-4">
                    <h2 class="font-display font-extrabold text-xl text-ink">Pesanan Pembelian Masuk (Pembelian Langsung)</h2>
                    @if(isset($incomingOrders) && $incomingOrders->count() > 0)
                        <div class="space-y-3">
                            @foreach($incomingOrders as $ordItem)
                                <div class="bg-surface rounded-3xl border border-line p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
                                    <div class="space-y-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-mono text-xs font-bold text-brand bg-brand-soft px-2.5 py-0.5 rounded-full">{{ $ordItem->order->order_code ?? ('ORD-' . $ordItem->order_id) }}</span>
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-ground text-ink">{{ strtoupper($ordItem->status) }}</span>
                                        </div>
                                        <h3 class="font-bold text-base text-ink">{{ $ordItem->productListing->title ?? 'Produk Panen' }}</h3>
                                        <div class="text-xs text-ink-muted">
                                            Pembeli: <strong>{{ $ordItem->order->buyer->name ?? 'Pembeli' }}</strong> ·
                                            {{ number_format($ordItem->quantity, 0, ',', '.') }} {{ $ordItem->productListing->commodity->unit ?? 'kg' }} ·
                                            <strong class="text-brand">Rp {{ number_format($ordItem->subtotal, 0, ',', '.') }}</strong>
                                        </div>
                                    </div>
                                    @if($ordItem->status === 'packing')
                                        <form action="{{ route('farmbridge.ship-order-item') }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="order_item_id" value="{{ $ordItem->id }}">
                                            <input type="hidden" name="_tab" value="incoming_orders">
                                            <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold text-white bg-brand hover:bg-brand-hover cursor-pointer">Ubah ke Dikirim</button>
                                        </form>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="p-10 text-center bg-surface rounded-3xl border border-line text-xs text-ink-muted">Belum ada pesanan pembelian.</div>
                    @endif
                </div>

                <!-- TAB 3: COLLECTIVE ORDER (MASTER-DETAIL) -->
                <div x-show="activeTab === 'collective'" x-cloak x-transition class="space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <h2 class="font-display font-extrabold text-xl text-ink">Permintaan Kolektif</h2>
                        <button type="button" @click="newDemandModal = true" class="px-4 py-2 rounded-xl bg-wallet text-white font-semibold text-xs cursor-pointer">+ Buat Permintaan</button>
                    </div>

                    <!-- MASTER VIEW: Summary List -->
                    <div x-show="selectedDemandView === null" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        @forelse($demands as $demand)
                            @php
                                $percent = $demand->required_quantity > 0 ? min(100, round(($demand->fulfilled_quantity / $demand->required_quantity) * 100)) : 0;
                                $remaining = max(0, $demand->required_quantity - $demand->fulfilled_quantity);
                                $daysToDeadline = $demand->deadline_at ? (int) now()->diffInDays($demand->deadline_at, false) : null;
                                $shortStatus = match($demand->status) { 'open' => 'Terbuka', 'partially_fulfilled' => 'Sebagian', 'fulfilled' => 'Terpenuhi', 'expired' => 'Berakhir', default => ucfirst($demand->status) };
                                $statusPill = match($demand->status) { 'fulfilled' => 'bg-brand-soft text-brand', 'expired' => 'bg-ground text-ink-muted', default => 'bg-amber-soft text-amber' };
                            @endphp
                            <div class="bg-surface rounded-3xl border border-line p-5 flex flex-col justify-between gap-4 hover:shadow-md transition-shadow">
                                <div class="space-y-2.5">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-wallet-soft text-wallet truncate">{{ $demand->commodity->name }}</span>
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold shrink-0 {{ $statusPill }}">{{ $shortStatus }}</span>
                                    </div>
                                    <div>
                                        <div class="font-display font-bold text-base text-ink">{{ number_format($demand->required_quantity, 0, ',', '.') }} {{ $demand->commodity->unit }} {{ $demand->commodity->name }}</div>
                                        <div class="text-xs text-ink-muted mt-0.5 truncate">{{ $demand->buyer->name ?? 'Pembeli' }} · {{ $demand->delivery_location }}</div>
                                    </div>
                                    <div class="flex items-center justify-between text-xs pt-1">
                                        <span class="font-display font-extrabold text-base text-brand tabular-nums">Rp {{ number_format($demand->buyer_price, 0, ',', '.') }}/{{ $demand->commodity->unit }}</span>
                                        @if($daysToDeadline !== null)
                                            <span class="font-semibold {{ $daysToDeadline < 0 ? 'text-coral' : ($daysToDeadline <= 2 ? 'text-amber' : 'text-ink-muted') }}">
                                                {{ $daysToDeadline < 0 ? 'Berakhir' : ($daysToDeadline === 0 ? 'Hari ini' : $daysToDeadline . ' hari lagi') }}
                                            </span>
                                        @endif
                                    </div>
                                </div>
                                <div class="space-y-3 pt-2 border-t border-line">
                                    <div>
                                        <div class="flex justify-between text-[11px] text-ink-muted mb-1 tabular-nums"><span class="font-bold text-ink">{{ $percent }}%</span><span>Sisa {{ number_format($remaining, 0, ',', '.') }} {{ $demand->commodity->unit }}</span></div>
                                        <div class="w-full h-2.5 bg-ground rounded-full overflow-hidden"><div class="h-full bg-gradient-to-r from-brand to-brand-bright rounded-full" style="width: {{ $percent }}%"></div></div>
                                    </div>
                                    <button type="button" @click="selectedDemandView = {{ $demand->id }}" class="w-full py-2 px-3 rounded-xl text-xs font-semibold bg-white hover:bg-ground text-ink border border-line cursor-pointer">Lihat Detail</button>
                                </div>
                            </div>
                        @empty
                            <div class="md:col-span-2 lg:col-span-3 p-10 text-center bg-surface rounded-3xl border border-line text-xs text-ink-muted">Belum ada permintaan kolektif.</div>
                        @endforelse
                    </div>

                    <!-- DETAIL VIEW -->
                    @foreach($demands as $demand)
                        @php
                            $percent = $demand->required_quantity > 0 ? min(100, round(($demand->fulfilled_quantity / $demand->required_quantity) * 100)) : 0;
                            $remaining = max(0, $demand->required_quantity - $demand->fulfilled_quantity);
                            $allItems = $demand->collectiveBatch ? $demand->collectiveBatch->items : collect();
                        @endphp
                        <div x-show="selectedDemandView === {{ $demand->id }}" x-cloak x-transition class="space-y-4">
                            <button type="button" @click="selectedDemandView = null" class="inline-flex items-center gap-1.5 text-xs font-bold text-brand hover:underline cursor-pointer">&larr; Kembali ke Daftar</button>
                            <div class="bg-surface rounded-3xl border border-line p-6 space-y-5 shadow-sm">
                                <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-6">
                                    <div class="flex-1 space-y-3">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="px-3 py-1 rounded-full text-xs font-bold bg-wallet-soft text-wallet">{{ $demand->commodity->name }}</span>
                                        </div>
                                        <h3 class="font-display font-extrabold text-xl text-ink">{{ number_format($demand->required_quantity, 0, ',', '.') }} {{ $demand->commodity->unit }} {{ $demand->commodity->name }}</h3>
                                        <div class="text-xs text-ink-muted">{{ $demand->buyer->name ?? 'Pembeli' }} · {{ $demand->delivery_location }}</div>
                                        <div class="w-full h-3 bg-ground rounded-full overflow-hidden"><div class="h-full bg-gradient-to-r from-brand to-brand-bright rounded-full" style="width: {{ $percent }}%"></div></div>
                                    </div>
                                    <div class="lg:w-72 bg-ground rounded-2xl p-4 border border-line space-y-3 shrink-0">
                                        <div class="font-display font-extrabold text-2xl text-brand">Rp {{ number_format($demand->buyer_price, 0, ',', '.') }}<span class="text-xs font-normal text-ink-muted">/{{ $demand->commodity->unit }}</span></div>
                                        <div class="text-xs text-ink-muted">Sisa kebutuhan: <strong class="text-coral">{{ number_format($remaining, 0, ',', '.') }} {{ $demand->commodity->unit }}</strong></div>
                                        @if($remaining > 0 && $demand->status !== 'expired' && !($demand->deadline_at && $demand->deadline_at->isPast()))
                                            <button type="button" @click="selectedDemand = {{ $demand }}; contributeQty = Math.min(100, {{ $remaining }}); contributeModal = true" class="w-full py-2 px-3 rounded-xl bg-brand text-white text-xs font-semibold cursor-pointer">Ikut Pasok</button>
                                        @endif
                                    </div>
                                </div>

                                <div class="pt-4 border-t border-line space-y-3">
                                    <h4 class="font-display font-bold text-sm text-ink">Pasokan Petani &amp; Lacak Pengiriman</h4>
                                    @forelse($allItems as $item)
                                        @php
                                            $isCancelled = in_array($item->status, ['cancelled', 'auto_cancelled']);
                                            $cStep = match($item->status) { 'accepted', 'packing' => 1, 'shipped' => 2, 'completed' => 4, default => 1 };
                                            $cBadgeLabel = match($item->status) { 'accepted', 'packing' => 'Dikemas', 'shipped' => 'Dikirim', 'completed' => 'Selesai', 'auto_cancelled' => 'BATAL OTOMATIS', 'cancelled' => 'Dibatalkan', default => ucfirst($item->status) };
                                        @endphp
                                        <div class="p-4 rounded-2xl bg-ground border border-line space-y-3 text-xs">
                                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                                <div><strong>{{ $item->harvestPlan->farmer->name ?? 'Petani' }}</strong> · {{ number_format($item->contributed_quantity, 0, ',', '.') }} {{ $demand->commodity->unit }} · <span class="font-bold">{{ $cBadgeLabel }}</span></div>
                                                <div class="flex flex-wrap items-center gap-2">
                                                    @if(in_array($item->status, ['accepted', 'packing']) && $currentUser && ($item->harvestPlan?->farmer_id === $currentUser->id))
                                                        <form action="{{ route('farmbridge.ship-contribution') }}" method="POST">@csrf<input type="hidden" name="item_id" value="{{ $item->id }}"><button type="submit" class="px-3 py-1.5 rounded-lg bg-brand text-white font-semibold">Ubah ke Dikirim</button></form>
                                                    @elseif($item->status === 'shipped' && $currentUser && ($demand->buyer_id === $currentUser->id))
                                                        <form action="{{ route('farmbridge.confirm-receipt') }}" method="POST">@csrf<input type="hidden" name="item_id" value="{{ $item->id }}"><button type="submit" class="px-3 py-1.5 rounded-lg bg-brand text-white font-semibold">Sudah Diterima</button></form>
                                                    @endif
                                                </div>
                                            </div>
                                            @if($item->isWarningPeriod())
                                                <div class="p-2.5 rounded-xl bg-amber-soft border border-amber/30 text-amber text-[11px] font-semibold">
                                                    PERINGATAN H+{{ $item->days_passed }}: Segera ubah ke Dikirim sebelum pembatalan otomatis pada H+14.
                                                </div>
                                            @endif
                                            @if(!$isCancelled)
                                                <div class="grid grid-cols-4 gap-1 items-center text-[10px] font-bold pt-2 border-t border-line/70">
                                                    @foreach(['Dikemas', 'Dikirim', 'Diterima', 'Dana Cair'] as $idx => $label)
                                                        @php $sNum = $idx + 1; $done = $cStep >= $sNum; @endphp
                                                        <div class="flex flex-col items-center text-center gap-1 relative">
                                                            @if($idx > 0)<div class="hidden sm:block absolute top-2.5 -left-1/2 w-full h-0.5 {{ $done ? 'bg-brand-bright' : 'bg-line' }}"></div>@endif
                                                            <span class="w-5 h-5 rounded-full {{ $done ? ($sNum === 1 ? 'bg-amber text-white' : ($sNum === 2 ? 'bg-wallet text-white' : 'bg-brand text-white')) : 'bg-line text-ink-muted' }} flex items-center justify-center relative z-10">{{ $sNum }}</span>
                                                            <span class="{{ $done ? 'text-ink' : 'text-ink-muted' }}">{{ $label }}</span>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    @empty
                                        <p class="text-xs text-ink-muted py-3 text-center bg-ground rounded-2xl">Belum ada pasokan petani.</p>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <!-- TAB 4: RENCANA PANEN & SMART MATCHING -->
                <div x-show="activeTab === 'smart_matching'" x-cloak x-transition class="space-y-6">
                    <div class="flex items-center justify-between">
                        <h2 class="font-display font-extrabold text-xl text-ink">Rencana Panen &amp; Smart Matching</h2>
                        <button type="button" @click="newHarvestPlanModal = true" class="px-4 py-2 rounded-xl bg-brand text-white text-xs font-semibold cursor-pointer">+ Tambah Rencana Panen</button>
                    </div>

                    @if(isset($smartMatches) && $smartMatches->count() > 0)
                        <div class="space-y-4">
                            @foreach($smartMatches as $rec)
                                @php $md = $rec->buyerDemand; @endphp
                                <div class="bg-surface rounded-3xl border border-line p-5 space-y-3">
                                    <div class="flex items-center justify-between">
                                        <div>
                                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-violet-soft text-violet">Skor {{ number_format($rec->match_score, 1) }}/100</span>
                                            <h3 class="font-bold text-base text-ink mt-1">{{ $md?->commodity?->name ?? 'Komoditas' }} — {{ $md?->buyer?->name ?? 'Pembeli' }}</h3>
                                        </div>
                                    </div>
                                    <div class="space-y-2">
                                        @foreach($rec->items as $mi)
                                            <div class="p-3 rounded-xl bg-ground border border-line text-xs flex justify-between">
                                                <span>{{ $mi->harvestPlan?->farmer?->name ?? 'Petani' }} · {{ number_format($mi->matched_quantity, 0, ',', '.') }} {{ $md?->commodity?->unit ?? 'kg' }}</span>
                                                <span class="font-bold text-brand">{{ number_format($mi->match_score, 1) }}/100</span>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="p-10 text-center bg-surface rounded-3xl border border-line text-xs text-ink-muted">Belum ada hasil Smart Matching.</div>
                    @endif
                </div>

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
                            <button type="submit" class="px-4 py-2 rounded-xl bg-violet hover:opacity-90 text-white font-semibold text-xs cursor-pointer">+ Simpan Harga</button>
                        </form>
                    </div>

                    <div class="bg-surface rounded-3xl border border-line overflow-hidden shadow-sm">
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-sm text-ink-muted">
                                <thead class="bg-ground text-ink font-bold border-b border-line text-xs uppercase">
                                    <tr>
                                        <th class="p-4 px-6">Komoditas</th><th class="p-4 px-6">Satuan</th><th class="p-4 px-6">Harga</th><th class="p-4 px-6">Lokasi</th><th class="p-4 px-6">Sumber</th><th class="p-4 px-6">Tanggal</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-line">
                                    @foreach($priceReferences as $ref)
                                        <tr>
                                            <td class="p-4 px-6 font-bold text-ink">{{ $ref->commodity->name }}</td>
                                            <td class="p-4 px-6">{{ $ref->commodity->unit }}</td>
                                            <td class="p-4 px-6 font-extrabold text-brand">Rp {{ number_format($ref->price, 0, ',', '.') }}</td>
                                            <td class="p-4 px-6">{{ $ref->market_location }}</td>
                                            <td class="p-4 px-6 text-xs">{{ $ref->source }}</td>
                                            <td class="p-4 px-6 text-xs font-mono">{{ $ref->recorded_at }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- TAB 5B: CHAT ANTAR PETANI & PEMBELI -->
                <div x-show="activeTab === 'chat'" x-cloak x-transition>
                    @include('partials.chat-panel')
                </div>

                <!-- TAB 6: PANEL MANAJEMEN & PEMANTAUAN ADMIN -->
                <div x-show="activeTab === 'my_activity'" x-cloak x-transition class="space-y-6">
                    <div class="flex flex-wrap items-center gap-2 bg-surface p-2 rounded-2xl border border-line">
                        <button type="button" @click="adminSection = 'overview'" :class="adminSection === 'overview' ? 'bg-violet text-white' : 'text-ink-muted hover:bg-ground'" class="px-4 py-2 rounded-xl text-xs font-bold cursor-pointer">Ringkasan &amp; Komoditas</button>
                        <button type="button" @click="adminSection = 'orders'" :class="adminSection === 'orders' ? 'bg-violet text-white' : 'text-ink-muted hover:bg-ground'" class="px-4 py-2 rounded-xl text-xs font-bold cursor-pointer">Semua Pesanan &amp; Produk ({{ isset($adminStats['all_orders']) ? $adminStats['all_orders']->count() : 0 }})</button>
                        <button type="button" @click="adminSection = 'collective'" :class="adminSection === 'collective' ? 'bg-violet text-white' : 'text-ink-muted hover:bg-ground'" class="px-4 py-2 rounded-xl text-xs font-bold cursor-pointer">Semua Kolektif ({{ isset($adminStats['all_demands']) ? $adminStats['all_demands']->count() : 0 }})</button>
                        <button type="button" @click="adminSection = 'payments'" :class="adminSection === 'payments' ? 'bg-violet text-white' : 'text-ink-muted hover:bg-ground'" class="px-4 py-2 rounded-xl text-xs font-bold cursor-pointer">Semua Pembayaran &amp; Refund ({{ isset($adminStats['all_payments']) ? $adminStats['all_payments']->count() : 0 }})</button>
                        <button type="button" @click="adminSection = 'users'" :class="adminSection === 'users' ? 'bg-violet text-white' : 'text-ink-muted hover:bg-ground'" class="px-4 py-2 rounded-xl text-xs font-bold cursor-pointer">Semua Pengguna ({{ isset($adminStats['all_users']) ? $adminStats['all_users']->count() : 0 }})</button>
                    </div>

                    <!-- Sub-Tab: Ringkasan & Komoditas -->
                    <div x-show="adminSection === 'overview'" class="space-y-6">
                        <div class="bg-surface rounded-3xl border border-line p-6 shadow-sm">
                            <h3 class="text-base font-bold text-ink mb-3">Kelola Komoditas Pertanian</h3>
                            <form action="{{ route('farmbridge.admin.commodities.store') }}" method="POST" class="p-4 rounded-2xl bg-violet-soft/50 border border-violet/20 mb-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                                @csrf
                                <input type="hidden" name="_tab" value="my_activity">
                                <div>
                                    <label class="block text-[10px] font-bold text-violet uppercase mb-1">Nama Komoditas</label>
                                    <input type="text" name="name" placeholder="Contoh: Wortel Brastagi" class="w-full px-3 py-2 rounded-xl border border-line bg-white text-xs text-ink" required>
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-violet uppercase mb-1">Satuan</label>
                                    <input type="text" name="unit" value="kg" class="w-full px-3 py-2 rounded-xl border border-line bg-white text-xs text-ink" required>
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-violet uppercase mb-1">Harga Acuan Awal</label>
                                    <input type="number" name="initial_price" placeholder="14000" min="100" class="w-full px-3 py-2 rounded-xl border border-line bg-white text-xs text-ink">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-violet uppercase mb-1">Deskripsi</label>
                                    <input type="text" name="description" placeholder="Catatan..." class="w-full px-3 py-2 rounded-xl border border-line bg-white text-xs text-ink">
                                </div>
                                <button type="submit" class="px-4 py-2 rounded-xl bg-violet text-white font-semibold text-xs cursor-pointer">+ Tambah Komoditas</button>
                            </form>

                            <div class="divide-y divide-line text-xs">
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
                                            <button type="button" @click="selectedCommodity = {{ $comm }}; editCommodityModal = true" class="px-3 py-1.5 rounded-lg bg-white hover:bg-slate-50 text-ink border border-line font-semibold text-xs cursor-pointer">Edit</button>
                                            <form action="{{ route('farmbridge.admin.commodities.toggle') }}" method="POST">
                                                @csrf
                                                <input type="hidden" name="_tab" value="my_activity">
                                                <input type="hidden" name="commodity_id" value="{{ $comm->id }}">
                                                <button type="submit" class="px-3 py-1.5 rounded-lg font-semibold text-xs cursor-pointer {{ $comm->is_active ? 'bg-white border border-line text-ink' : 'bg-brand text-white' }}">
                                                    {{ $comm->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <!-- Sub-Tab: Pesanan & Produk -->
                    <div x-show="adminSection === 'orders'" class="space-y-6">
                        <div class="bg-surface rounded-3xl border border-line p-6 shadow-sm overflow-x-auto">
                            <h3 class="text-base font-bold text-ink mb-3">Pemantauan Semua Pesanan Marketplace</h3>
                            <table class="w-full text-left text-xs text-ink-muted">
                                <thead class="bg-ground text-ink font-bold border-b border-line uppercase">
                                    <tr><th class="p-3">Kode</th><th class="p-3">Pembeli</th><th class="p-3">Total</th><th class="p-3">Pembayaran</th><th class="p-3">Status</th></tr>
                                </thead>
                                <tbody class="divide-y divide-line">
                                    @forelse($adminStats['all_orders'] ?? [] as $ao)
                                        <tr>
                                            <td class="p-3 font-mono font-bold text-brand">{{ $ao->order_code }}</td>
                                            <td class="p-3">{{ $ao->buyer->name ?? 'Pembeli' }}</td>
                                            <td class="p-3 font-bold text-ink">Rp {{ number_format($ao->total_amount, 0, ',', '.') }}</td>
                                            <td class="p-3">{{ $ao->payment ? strtoupper($ao->payment->status) : 'BELUM ADA' }}</td>
                                            <td class="p-3"><span class="px-2 py-0.5 rounded bg-ground font-bold uppercase">{{ $ao->status }}</span></td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="5" class="p-6 text-center">Belum ada pesanan marketplace.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="bg-surface rounded-3xl border border-line p-6 shadow-sm overflow-x-auto">
                            <h3 class="text-base font-bold text-ink mb-3">Pemantauan Semua Daftar Produk Petani</h3>
                            <table class="w-full text-left text-xs text-ink-muted">
                                <thead class="bg-ground text-ink font-bold border-b border-line uppercase">
                                    <tr><th class="p-3">Nama Produk</th><th class="p-3">Komoditas</th><th class="p-3">Petani</th><th class="p-3">Harga</th><th class="p-3">Stok</th><th class="p-3">Status</th></tr>
                                </thead>
                                <tbody class="divide-y divide-line">
                                    @forelse($adminStats['all_listings'] ?? [] as $al)
                                        <tr>
                                            <td class="p-3 font-bold text-ink">{{ $al->title }}</td>
                                            <td class="p-3">{{ $al->commodity->name ?? '-' }}</td>
                                            <td class="p-3">{{ $al->farmer->name ?? '-' }}</td>
                                            <td class="p-3 font-bold text-brand">Rp {{ number_format($al->price_per_unit, 0, ',', '.') }}</td>
                                            <td class="p-3">{{ number_format($al->available_quantity, 0, ',', '.') }} {{ $al->commodity->unit ?? 'kg' }}</td>
                                            <td class="p-3"><span class="px-2 py-0.5 rounded bg-ground font-bold uppercase">{{ $al->status }}</span></td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="6" class="p-6 text-center">Belum ada daftar produk.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Sub-Tab: Kolektif -->
                    <div x-show="adminSection === 'collective'" class="bg-surface rounded-3xl border border-line p-6 shadow-sm overflow-x-auto">
                        <h3 class="text-base font-bold text-ink mb-3">Pemantauan Semua Permintaan Kolektif</h3>
                        <table class="w-full text-left text-xs text-ink-muted">
                            <thead class="bg-ground text-ink font-bold border-b border-line uppercase">
                                <tr><th class="p-3">Komoditas</th><th class="p-3">Pembeli</th><th class="p-3">Terpenuhi / Target</th><th class="p-3">Harga</th><th class="p-3">Status</th></tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @forelse($adminStats['all_demands'] ?? [] as $ad)
                                    <tr>
                                        <td class="p-3 font-bold text-ink">{{ $ad->commodity->name ?? '-' }}</td>
                                        <td class="p-3">{{ $ad->buyer->name ?? 'Pembeli' }}</td>
                                        <td class="p-3 font-mono">{{ number_format($ad->fulfilled_quantity, 0, ',', '.') }} / {{ number_format($ad->required_quantity, 0, ',', '.') }}</td>
                                        <td class="p-3 font-bold text-brand">Rp {{ number_format($ad->buyer_price, 0, ',', '.') }}</td>
                                        <td class="p-3"><span class="px-2 py-0.5 rounded bg-ground font-bold uppercase">{{ $ad->status }}</span></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="p-6 text-center">Belum ada permintaan kolektif.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Sub-Tab: Pembayaran & Refund -->
                    <div x-show="adminSection === 'payments'" class="bg-surface rounded-3xl border border-line p-6 shadow-sm overflow-x-auto">
                        <h3 class="text-base font-bold text-ink mb-3">Semua Pembayaran &amp; Refund</h3>
                        <table class="w-full text-left text-xs text-ink-muted">
                            <thead class="bg-ground text-ink font-bold border-b border-line uppercase">
                                <tr><th class="p-3">Referensi</th><th class="p-3">Metode</th><th class="p-3">Jumlah</th><th class="p-3">Status</th><th class="p-3">Bukti</th></tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @forelse($adminStats['all_payments'] ?? [] as $ap)
                                    <tr>
                                        <td class="p-3 font-mono font-bold text-ink">{{ $ap->payment_reference }}</td>
                                        <td class="p-3 uppercase font-bold">{{ $ap->payment_method_label }}</td>
                                        <td class="p-3 font-bold text-ink">Rp {{ number_format($ap->amount, 0, ',', '.') }}</td>
                                        <td class="p-3"><span class="px-2 py-0.5 rounded font-bold uppercase {{ $ap->status === 'paid' ? 'bg-brand-soft text-brand' : 'bg-amber-soft text-amber' }}">{{ $ap->status }}</span></td>
                                        <td class="p-3">
                                            <a href="{{ route('farmbridge.payments.show', $ap) }}" class="px-2.5 py-1 rounded bg-ground hover:bg-brand-soft text-brand font-semibold">
                                                {{ $ap->proof_image_path ? 'Lihat Bukti' : 'Detail' }}
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="p-6 text-center">Belum ada data pembayaran.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Sub-Tab: Pengguna -->
                    <div x-show="adminSection === 'users'" class="bg-surface rounded-3xl border border-line p-6 shadow-sm overflow-x-auto">
                        <h3 class="text-base font-bold text-ink mb-3">Pemantauan Semua Pengguna Platform</h3>
                        <table class="w-full text-left text-xs text-ink-muted">
                            <thead class="bg-ground text-ink font-bold border-b border-line uppercase">
                                <tr><th class="p-3">Nama</th><th class="p-3">Email</th><th class="p-3">Peran</th><th class="p-3">Aksi</th></tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach($adminStats['all_users'] ?? [] as $au)
                                    <tr>
                                        <td class="p-3 font-bold text-ink">{{ $au->name }}</td>
                                        <td class="p-3">{{ $au->email }}</td>
                                        <td class="p-3 uppercase font-bold">{{ $au->role }}</td>
                                        <td class="p-3">
                                            <button type="button" @click="selectedResetUser = {{ $au }}; resetPasswordModal = true" class="px-3 py-1.5 rounded-lg bg-violet text-white font-semibold text-xs cursor-pointer">Reset Kata Sandi</button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </main>

            <footer class="bg-surface border-t border-line py-4 px-6 mt-auto">
                <div class="max-w-6xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-2 text-[11px] text-ink-muted">
                    <span>&copy; {{ date('Y') }} SegaRia · Ruang Kerja Admin Platform</span>
                    <button type="button" @click="showDemoTools = !showDemoTools"
                            :class="showDemoTools ? 'bg-amber-soft text-amber border-amber/30' : 'bg-ground text-ink-muted border-line'"
                            class="px-3 py-1 rounded-full border text-[11px] font-semibold cursor-pointer transition-colors">
                        <span x-text="showDemoTools ? 'Mode Simulasi Demo: Aktif' : 'Mode Simulasi Demo'"></span>
                    </button>
                </div>
            </footer>
        </div>
    </div>

    <datalist id="commodity_suggestions">
        @foreach($commodities as $c)
            <option value="{{ $c->name }}">Satuan: {{ $c->unit }}</option>
        @endforeach
    </datalist>

    <!-- MODALS -->
    <div x-show="buyModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto"><div class="flex items-center justify-center min-h-screen px-4"><div @click="buyModal = false" class="fixed inset-0 bg-ink/50 backdrop-blur-sm"></div><div class="relative bg-surface rounded-3xl p-6 max-w-lg w-full shadow-2xl"><h3 class="font-bold text-lg text-ink mb-3">Beli Produk Panen Langsung</h3><template x-if="selectedProduct"><form action="{{ route('farmbridge.buy') }}" method="POST" class="space-y-4">@csrf<input type="hidden" name="product_id" :value="selectedProduct.id"><div><label class="block text-xs font-bold uppercase mb-1">Jumlah</label><input type="number" name="quantity" x-model="buyQty" min="1" :max="selectedProduct.available_quantity" class="w-full px-3 py-2 rounded-xl border border-line" required></div><div><label class="block text-xs font-bold uppercase mb-1">Alamat Pengiriman</label><textarea name="delivery_address" x-model="deliveryAddress" rows="2" class="w-full px-3 py-2 rounded-xl border border-line" required></textarea></div><div><label class="block text-xs font-bold uppercase mb-1">Catatan Pengiriman (Opsional)</label><textarea name="delivery_notes" x-model="deliveryNotes" rows="2" placeholder="Patokan rumah, warna pagar, pesan untuk penerima..." class="w-full px-3 py-2 rounded-xl border border-line text-xs"></textarea></div>@include('partials.payment-methods')<div class="flex justify-end gap-2"><button type="button" @click="buyModal = false" class="px-4 py-2 rounded-xl border border-line text-xs font-semibold">Batal</button><button type="submit" class="px-5 py-2 rounded-xl bg-brand text-white text-xs font-semibold">Konfirmasi &amp; Bayar</button></div></form></template></div></div></div>

    @include('partials.price-bounds-script')

    <div x-show="newListingModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto"><div class="flex items-center justify-center min-h-screen px-4"><div @click="newListingModal = false" class="fixed inset-0 bg-ink/50 backdrop-blur-sm"></div><div class="relative bg-surface rounded-3xl p-6 max-w-lg w-full shadow-2xl"><h3 class="font-bold text-lg text-ink mb-3">Tambah Daftar Produk Panen</h3><form action="{{ route('farmbridge.create-listing') }}" method="POST" enctype="multipart/form-data" class="space-y-3" x-data="{ commName: '', priceVal: '', get bounds() { return window.segaRiaGetPriceBounds(this.commName); }, get outOfRange() { return this.bounds && this.priceVal !== '' && (Number(this.priceVal) < this.bounds.min || Number(this.priceVal) > this.bounds.max); } }">@csrf<input type="text" name="commodity_name" x-model="commName" list="commodity_suggestions" placeholder="Komoditas" class="w-full px-3 py-2 rounded-xl border border-line text-xs" required><input type="hidden" name="commodity_unit" value="kg"><input type="text" name="title" placeholder="Judul Produk" class="w-full px-3 py-2 rounded-xl border border-line text-xs" required><div class="grid grid-cols-2 gap-2"><input type="number" name="price_per_unit" x-model="priceVal" :min="bounds ? bounds.min : 500" :max="bounds ? bounds.max : null" placeholder="Harga" class="w-full px-3 py-2 rounded-xl border border-line text-xs" required><input type="number" name="initial_quantity" placeholder="Stok" class="w-full px-3 py-2 rounded-xl border border-line text-xs" required></div><template x-if="bounds"><div class="p-2 rounded-xl text-[11px] border" :class="outOfRange ? 'bg-coral-soft/60 border-coral/30 text-coral font-bold' : 'bg-brand-soft/60 border-brand/20 text-brand font-semibold'"><span x-text="'Harga Pasar: ' + window.segaRiaFormatRp(bounds.price) + '/' + bounds.unit + ' · Batas ±10%: ' + window.segaRiaFormatRp(bounds.min) + ' – ' + window.segaRiaFormatRp(bounds.max)"></span></div></template><textarea name="description" rows="2" placeholder="Deskripsi" class="w-full px-3 py-2 rounded-xl border border-line text-xs"></textarea><input type="file" name="image" class="w-full text-xs"><div class="flex justify-end gap-2"><button type="button" @click="newListingModal = false" class="px-4 py-2 rounded-xl border border-line text-xs font-semibold">Batal</button><button type="submit" class="px-5 py-2 rounded-xl bg-brand text-white text-xs font-semibold">Terbitkan</button></div></form></div></div></div>

    <div x-show="editListingModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto"><div class="flex items-center justify-center min-h-screen px-4"><div @click="editListingModal = false" class="fixed inset-0 bg-ink/50 backdrop-blur-sm"></div><div class="relative bg-surface rounded-3xl p-6 max-w-lg w-full shadow-2xl"><h3 class="font-bold text-lg text-ink mb-3">Edit Daftar Produk</h3><template x-if="selectedListing" :key="selectedListing.id"><form action="{{ route('farmbridge.update-listing') }}" method="POST" enctype="multipart/form-data" class="space-y-3" x-data="{ commName: selectedListing.commodity ? selectedListing.commodity.name : '', priceVal: selectedListing.price_per_unit, get bounds() { return window.segaRiaGetPriceBounds(this.commName); }, get outOfRange() { return this.bounds && this.priceVal !== '' && (Number(this.priceVal) < this.bounds.min || Number(this.priceVal) > this.bounds.max); } }">@csrf<input type="hidden" name="listing_id" :value="selectedListing.id"><input type="text" name="commodity_name" x-model="commName" list="commodity_suggestions" class="w-full px-3 py-2 rounded-xl border border-line text-xs" required><input type="text" name="title" :value="selectedListing.title" class="w-full px-3 py-2 rounded-xl border border-line text-xs" required><div class="grid grid-cols-2 gap-2"><input type="number" name="price_per_unit" x-model="priceVal" :min="bounds ? bounds.min : 500" :max="bounds ? bounds.max : null" class="w-full px-3 py-2 rounded-xl border border-line text-xs" required><input type="number" name="available_quantity" :value="selectedListing.available_quantity" class="w-full px-3 py-2 rounded-xl border border-line text-xs" required></div><template x-if="bounds"><div class="p-2 rounded-xl text-[11px] border" :class="outOfRange ? 'bg-coral-soft/60 border-coral/30 text-coral font-bold' : 'bg-brand-soft/60 border-brand/20 text-brand font-semibold'"><span x-text="'Harga Pasar: ' + window.segaRiaFormatRp(bounds.price) + '/' + bounds.unit + ' · Batas ±10%: ' + window.segaRiaFormatRp(bounds.min) + ' – ' + window.segaRiaFormatRp(bounds.max)"></span></div></template><select name="status" class="w-full px-3 py-2 rounded-xl border border-line text-xs bg-white"><option value="active" :selected="selectedListing.status === 'active'">AKTIF</option><option value="draft" :selected="selectedListing.status === 'draft'">DRAF</option><option value="inactive" :selected="selectedListing.status === 'inactive'">NONAKTIF</option><option value="sold_out" :selected="selectedListing.status === 'sold_out'">HABIS</option></select><div class="flex justify-end gap-2"><button type="button" @click="editListingModal = false" class="px-4 py-2 rounded-xl border border-line text-xs font-semibold">Batal</button><button type="submit" class="px-5 py-2 rounded-xl bg-brand text-white text-xs font-semibold">Simpan</button></div></form></template></div></div></div>

    <div x-show="editCommodityModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto"><div class="flex items-center justify-center min-h-screen px-4"><div @click="editCommodityModal = false" class="fixed inset-0 bg-ink/50 backdrop-blur-sm"></div><div class="relative bg-surface rounded-3xl p-6 max-w-lg w-full shadow-2xl"><h3 class="font-bold text-lg text-ink mb-3">Edit Data Komoditas</h3><template x-if="selectedCommodity" :key="selectedCommodity.id"><form action="{{ route('farmbridge.admin.commodities.update') }}" method="POST" class="space-y-3">@csrf<input type="hidden" name="_tab" value="my_activity"><input type="hidden" name="commodity_id" :value="selectedCommodity.id"><input type="text" name="name" :value="selectedCommodity.name" class="w-full px-3 py-2 rounded-xl border border-line text-xs" required><input type="text" name="unit" :value="selectedCommodity.unit" class="w-full px-3 py-2 rounded-xl border border-line text-xs" required><textarea name="description" rows="2" class="w-full px-3 py-2 rounded-xl border border-line text-xs" :value="selectedCommodity.description || ''"></textarea><div class="flex justify-end gap-2"><button type="button" @click="editCommodityModal = false" class="px-4 py-2 rounded-xl border border-line text-xs font-semibold">Batal</button><button type="submit" class="px-5 py-2 rounded-xl bg-violet text-white text-xs font-semibold">Simpan</button></div></form></template></div></div></div>

    <div x-show="resetPasswordModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto"><div class="flex items-center justify-center min-h-screen px-4"><div @click="resetPasswordModal = false" class="fixed inset-0 bg-ink/50 backdrop-blur-sm"></div><div class="relative bg-surface rounded-3xl p-6 max-w-md w-full shadow-2xl"><h3 class="font-bold text-lg text-ink mb-3">Reset Kata Sandi Akun</h3><template x-if="selectedResetUser"><form action="{{ route('farmbridge.admin.users.reset-password') }}" method="POST" class="space-y-3">@csrf<input type="hidden" name="user_id" :value="selectedResetUser.id"><div class="p-3 rounded-xl bg-violet-soft text-xs text-violet font-bold" x-text="selectedResetUser.name + ' (' + selectedResetUser.email + ')'"></div><input type="text" name="new_password" value="password123" minlength="6" class="w-full px-3 py-2 rounded-xl border border-line text-xs" required><div class="flex justify-end gap-2"><button type="button" @click="resetPasswordModal = false" class="px-4 py-2 rounded-xl border border-line text-xs font-semibold">Batal</button><button type="submit" class="px-5 py-2 rounded-xl bg-violet text-white text-xs font-semibold">Simpan Kata Sandi</button></div></form></template></div></div></div>

    <div x-show="newDemandModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto"><div class="flex items-center justify-center min-h-screen px-4"><div @click="newDemandModal = false" class="fixed inset-0 bg-ink/50 backdrop-blur-sm"></div><div class="relative bg-surface rounded-3xl p-6 max-w-lg w-full shadow-2xl"><h3 class="font-bold text-lg text-ink mb-3">Buka Permintaan Kolektif</h3><form action="{{ route('farmbridge.create-demand') }}" method="POST" class="space-y-3">@csrf<input type="text" name="commodity_name" list="commodity_suggestions" value="Cabai Merah Keriting" class="w-full px-3 py-2 rounded-xl border border-line text-xs" required><input type="hidden" name="commodity_unit" value="kg"><input type="number" name="required_quantity" value="1000" min="10" class="w-full px-3 py-2 rounded-xl border border-line text-xs" required><input type="date" name="needed_date" value="{{ now()->addDays(7)->toDateString() }}" class="w-full px-3 py-2 rounded-xl border border-line text-xs" required><textarea name="delivery_location" rows="2" class="w-full px-3 py-2 rounded-xl border border-line text-xs" required>Gudang Sentral Bandung</textarea>@include('partials.payment-methods')<div class="flex justify-end gap-2"><button type="button" @click="newDemandModal = false" class="px-4 py-2 rounded-xl border border-line text-xs font-semibold">Batal</button><button type="submit" class="px-5 py-2 rounded-xl bg-wallet text-white text-xs font-semibold">Terbitkan Permintaan</button></div></form></div></div></div>

    <div x-show="contributeModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto"><div class="flex items-center justify-center min-h-screen px-4"><div @click="contributeModal = false" class="fixed inset-0 bg-ink/50 backdrop-blur-sm"></div><div class="relative bg-surface rounded-3xl p-6 max-w-lg w-full shadow-2xl"><h3 class="font-bold text-lg text-ink mb-3">Pasok Permintaan Kolektif</h3><template x-if="selectedDemand"><form action="{{ route('farmbridge.contribute') }}" method="POST" class="space-y-3">@csrf<input type="hidden" name="demand_id" :value="selectedDemand.id"><input type="number" name="contributed_quantity" x-model="contributeQty" min="1" class="w-full px-3 py-2 rounded-xl border border-line text-xs" required><div class="flex justify-end gap-2"><button type="button" @click="contributeModal = false" class="px-4 py-2 rounded-xl border border-line text-xs font-semibold">Batal</button><button type="submit" class="px-5 py-2 rounded-xl bg-brand text-white text-xs font-semibold">Kirim Pasokan</button></div></form></template></div></div></div>

    <div x-show="cartModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto"><div class="flex items-center justify-center min-h-screen px-4"><div @click="cartModal = false" class="fixed inset-0 bg-ink/50 backdrop-blur-sm"></div><div class="relative bg-surface rounded-3xl p-6 max-w-xl w-full shadow-2xl"><h3 class="font-bold text-lg text-ink mb-3">Keranjang Belanja Saya</h3>@if($cartCount > 0)<div class="space-y-2 mb-4">@foreach($cartItems as $ci)<div class="flex items-center justify-between text-xs py-2 border-b border-line"><span>{{ $ci->product->title }} ({{ $ci->quantity }})</span><form action="{{ route('farmbridge.cart.remove') }}" method="POST">@csrf<input type="hidden" name="product_id" value="{{ $ci->product->id }}"><button type="submit" class="text-coral font-bold">Hapus</button></form></div>@endforeach</div><form action="{{ route('farmbridge.cart.checkout') }}" method="POST" class="space-y-3">@csrf<textarea name="delivery_address" x-model="deliveryAddress" rows="2" class="w-full px-3 py-2 rounded-xl border border-line text-xs" required></textarea><textarea name="delivery_notes" x-model="deliveryNotes" rows="2" placeholder="Catatan pengiriman (opsional): patokan rumah, warna pagar..." class="w-full px-3 py-2 rounded-xl border border-line text-xs"></textarea>@include('partials.payment-methods')<div class="flex justify-end gap-2"><button type="button" @click="cartModal = false" class="px-4 py-2 rounded-xl border border-line text-xs font-semibold">Tutup</button><button type="submit" class="px-5 py-2 rounded-xl bg-brand text-white text-xs font-semibold">Checkout</button></div></form>@else<p class="text-xs text-ink-muted py-6 text-center">Keranjang Anda masih kosong.</p>@endif</div></div></div>

    <div x-show="newHarvestPlanModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto"><div class="flex items-center justify-center min-h-screen px-4"><div @click="newHarvestPlanModal = false" class="fixed inset-0 bg-ink/50 backdrop-blur-sm"></div><div class="relative bg-surface rounded-3xl p-6 max-w-lg w-full shadow-2xl"><h3 class="font-bold text-lg text-ink mb-3">Tambah Rencana Panen</h3><form action="{{ route('farmbridge.harvest-plans.store') }}" method="POST" class="space-y-3" x-data="{ commName: '', priceVal: '', get bounds() { return window.segaRiaGetPriceBounds(this.commName); }, get outOfRange() { return this.bounds && this.priceVal !== '' && (Number(this.priceVal) < this.bounds.min || Number(this.priceVal) > this.bounds.max); } }">@csrf<input type="text" name="commodity_name" x-model="commName" list="commodity_suggestions" placeholder="Komoditas" class="w-full px-3 py-2 rounded-xl border border-line text-xs" required><input type="hidden" name="commodity_unit" value="kg"><input type="number" name="estimated_quantity" placeholder="Estimasi Jumlah" min="1" class="w-full px-3 py-2 rounded-xl border border-line text-xs" required><input type="date" name="estimated_harvest_date" value="{{ now()->addDays(5)->toDateString() }}" class="w-full px-3 py-2 rounded-xl border border-line text-xs" required><input type="number" name="target_price" x-model="priceVal" :min="bounds ? bounds.min : 500" :max="bounds ? bounds.max : null" placeholder="Target Harga Jual (Opsional, Rp/satuan)" class="w-full px-3 py-2 rounded-xl border border-line text-xs"><template x-if="bounds"><div class="p-2 rounded-xl text-[11px] border" :class="outOfRange ? 'bg-coral-soft/60 border-coral/30 text-coral font-bold' : 'bg-brand-soft/60 border-brand/20 text-brand font-semibold'"><span x-text="'Harga Pasar: ' + window.segaRiaFormatRp(bounds.price) + '/' + bounds.unit + ' · Batas ±10%: ' + window.segaRiaFormatRp(bounds.min) + ' – ' + window.segaRiaFormatRp(bounds.max)"></span></div></template><div class="flex justify-end gap-2"><button type="button" @click="newHarvestPlanModal = false" class="px-4 py-2 rounded-xl border border-line text-xs font-semibold">Batal</button><button type="submit" class="px-5 py-2 rounded-xl bg-brand text-white text-xs font-semibold">Terbitkan</button></div></form></div></div></div>
</body>
</html>
