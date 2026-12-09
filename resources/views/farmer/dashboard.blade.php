@php
    $farmName = $currentUser?->farmerProfile?->farm_name ?: ($currentUser?->name ?? 'Petani Mitra');
    $farmCity = $currentUser?->farmerProfile?->city;
    $initials = collect(explode(' ', trim($farmName)))
        ->filter()
        ->take(2)
        ->map(fn($w) => strtoupper(mb_substr($w, 0, 1)))
        ->implode('') ?: 'PT';

    $packingOrdersCount = isset($incomingOrders) ? $incomingOrders->where('status', 'packing')->count() : 0;
    $shippedOrdersCount = isset($incomingOrders) ? $incomingOrders->where('status', 'shipped')->count() : 0;
    $completedOrdersCount = isset($incomingOrders) ? $incomingOrders->where('status', 'completed')->count() : 0;
    $packingContribCount = isset($myContributions) ? $myContributions->whereIn('status', ['accepted', 'packing'])->count() : 0;
    $needToShipTotal = $packingOrdersCount + $packingContribCount;

    $paidPayoutTotal = isset($myPayouts) ? $myPayouts->where('status', 'paid')->sum('net_amount') : 0;
    $paidPayoutCount = isset($myPayouts) ? $myPayouts->where('status', 'paid')->count() : 0;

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
    $hasUrgentTasks = $needToShipTotal > 0 || $slaWarningCount > 0 || $lowStockCount > 0 || $outOfStockCount > 0 || $incompleteProfile;
    $hasActiveMarketFilters = !empty($filters['q']) || !empty($filters['commodity']) || !empty($filters['grade']) || (($filters['sort'] ?? 'latest') !== 'latest');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FarmBridge — Dashboard Petani</title>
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
          mobileSidebarOpen: false,
          orderStatusFilter: 'all',
          selectedDemandView: null,
          showCollectiveGuide: false,
          showDemoTools: false,
          contributeModal: false,
          selectedDemand: null,
          contributeQty: 50,
          newListingModal: false,
          editListingModal: false,
          selectedListing: null,
          newHarvestPlanModal: false,
          editHarvestPlanModal: false,
          selectedHarvestPlan: null
      }">

    <div class="min-h-screen flex">
        <div x-show="mobileSidebarOpen" x-cloak @click="mobileSidebarOpen = false"
             class="fixed inset-0 bg-ink/50 backdrop-blur-sm z-40 lg:hidden"></div>

        <!-- Sidebar Kiri Workspace Petani -->
        <aside :class="mobileSidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
               class="fixed lg:sticky top-0 left-0 z-50 lg:z-30 h-screen w-72 bg-surface border-r border-line flex flex-col justify-between transition-transform duration-200 ease-out shrink-0">
            <div class="flex flex-col flex-1 overflow-y-auto">
                <div class="p-5 border-b border-line flex items-center justify-between gap-2">
                    <a href="{{ route('farmbridge.index') }}" class="flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-full bg-brand text-white flex items-center justify-center shadow-sm shrink-0">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 21c-4.97 0-9-4.03-9-9 0-4.97 4.03-9 9-9 4.97 0 9 4.03 9 9 0 1.66-.45 3.22-1.24 4.56M12 21c0-4.5 3.5-8 8-8M12 21V9" />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <div class="font-display font-extrabold text-lg leading-none text-ink tracking-tight">FarmBridge</div>
                            <div class="text-[11px] font-bold text-brand mt-1 truncate">Seller Petani</div>
                        </div>
                    </a>
                    <button type="button" @click="mobileSidebarOpen = false" class="lg:hidden text-ink-muted hover:text-ink p-1">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <div class="px-5 py-4 border-b border-line bg-ground/50 flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-brand-soft text-brand font-extrabold text-xs flex items-center justify-center shrink-0">{{ $initials }}</div>
                    <div class="min-w-0">
                        <div class="font-display font-bold text-xs text-ink truncate">{{ $farmName }}</div>
                        <div class="text-[11px] text-ink-muted truncate">{{ $farmCity ?: $currentUser->email }}</div>
                    </div>
                </div>

                <nav class="p-3 space-y-1 flex-1">
                    <button type="button" @click="activeTab = 'marketplace'; mobileSidebarOpen = false"
                            :class="activeTab === 'marketplace' ? 'bg-brand text-white shadow-xs' : 'text-ink-muted hover:bg-ground hover:text-ink'"
                            class="w-full px-3.5 py-2.5 rounded-xl text-xs font-bold flex items-center justify-between gap-2 transition-colors cursor-pointer">
                        <span class="inline-flex items-center gap-2.5 truncate">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 21v-7.5a.75.75 0 01.75-.75h3a.75.75 0 01.75.75V21m-4.5 0H2.36m11.14 0H18m0 0h3.64m-1.39 0V9.349m-16.5 11.65V9.35" /></svg>
                            <span class="truncate">Barang Jualan Saya</span>
                        </span>
                        <span :class="activeTab === 'marketplace' ? 'bg-white/20 text-white' : 'bg-ground text-ink-muted'" class="px-2 py-0.5 rounded-full text-[10px] font-mono">{{ $totalProductsCount }}</span>
                    </button>

                    <button type="button" @click="activeTab = 'incoming_orders'; mobileSidebarOpen = false"
                            :class="activeTab === 'incoming_orders' ? 'bg-brand text-white shadow-xs' : 'text-ink-muted hover:bg-ground hover:text-ink'"
                            class="w-full px-3.5 py-2.5 rounded-xl text-xs font-bold flex items-center justify-between gap-2 transition-colors cursor-pointer">
                        <span class="inline-flex items-center gap-2.5 truncate">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4" /></svg>
                            <span class="truncate">Pesanan Pembelian</span>
                        </span>
                        <span :class="activeTab === 'incoming_orders' ? 'bg-white/20 text-white' : ($packingOrdersCount > 0 ? 'bg-amber text-white' : 'bg-ground text-ink-muted')" class="px-2 py-0.5 rounded-full text-[10px] font-mono">
                            {{ $packingOrdersCount > 0 ? $packingOrdersCount : (isset($incomingOrders) ? $incomingOrders->count() : 0) }}
                        </span>
                    </button>

                    <button type="button" @click="activeTab = 'collective'; selectedDemandView = null; mobileSidebarOpen = false"
                            :class="activeTab === 'collective' ? 'bg-brand text-white shadow-xs' : 'text-ink-muted hover:bg-ground hover:text-ink'"
                            class="w-full px-3.5 py-2.5 rounded-xl text-xs font-bold flex items-center justify-between gap-2 transition-colors cursor-pointer">
                        <span class="inline-flex items-center gap-2.5 truncate">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584" /></svg>
                            <span class="truncate">Collective Order</span>
                        </span>
                        <span :class="activeTab === 'collective' ? 'bg-white/20 text-white' : 'bg-ground text-ink-muted'" class="px-2 py-0.5 rounded-full text-[10px] font-mono">{{ $demands->count() }}</span>
                    </button>

                    <button type="button" @click="activeTab = 'smart_matching'; mobileSidebarOpen = false"
                            :class="activeTab === 'smart_matching' ? 'bg-brand text-white shadow-xs' : 'text-ink-muted hover:bg-ground hover:text-ink'"
                            class="w-full px-3.5 py-2.5 rounded-xl text-xs font-bold flex items-center justify-between gap-2 transition-colors cursor-pointer">
                        <span class="inline-flex items-center gap-2.5 truncate">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25" /></svg>
                            <span class="truncate">Rencana Panen &amp; Match</span>
                        </span>
                        <span :class="activeTab === 'smart_matching' ? 'bg-white/20 text-white' : 'bg-ground text-ink-muted'" class="px-2 py-0.5 rounded-full text-[10px] font-mono">{{ $smartMatchesCount }}</span>
                    </button>

                    <button type="button" @click="activeTab = 'prices'; mobileSidebarOpen = false"
                            :class="activeTab === 'prices' ? 'bg-brand text-white shadow-xs' : 'text-ink-muted hover:bg-ground hover:text-ink'"
                            class="w-full px-3.5 py-2.5 rounded-xl text-xs font-bold flex items-center justify-between gap-2 transition-colors cursor-pointer">
                        <span class="inline-flex items-center gap-2.5 truncate">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25" /></svg>
                            <span class="truncate">Harga Acuan Pasar</span>
                        </span>
                    </button>

                    <button type="button" @click="activeTab = 'my_activity'; mobileSidebarOpen = false"
                            :class="activeTab === 'my_activity' ? 'bg-brand text-white shadow-xs' : 'text-ink-muted hover:bg-ground hover:text-ink'"
                            class="w-full px-3.5 py-2.5 rounded-xl text-xs font-bold flex items-center justify-between gap-2 transition-colors cursor-pointer">
                        <span class="inline-flex items-center gap-2.5 truncate">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a2.25 2.25 0 00-2.25-2.25H15a3 3 0 11-6 0H5.25A2.25 2.25 0 003 12m18 0v6a2.25 2.25 0 01-2.25 2.25H5.25A2.25 2.25 0 013 18v-6" /></svg>
                            <span class="truncate">Riwayat &amp; Pencairan</span>
                        </span>
                    </button>
                </nav>
            </div>

            <div class="p-3 border-t border-line space-y-1">
                <a href="{{ route('profile.edit') }}" class="w-full px-3.5 py-2.5 rounded-xl text-xs font-semibold text-ink hover:bg-ground flex items-center gap-2.5">
                    <svg class="w-4 h-4 text-ink-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" /></svg>
                    <span>Profil Kebun</span>
                </a>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full px-3.5 py-2.5 rounded-xl text-xs font-bold text-coral hover:bg-coral-soft flex items-center gap-2.5 cursor-pointer text-left">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" /></svg>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </aside>

        <!-- Konten Kanan -->
        <div class="flex-1 min-w-0 flex flex-col">
            <header class="bg-surface border-b border-line sticky top-0 z-20 px-4 sm:px-6 py-3">
                <div class="max-w-6xl mx-auto flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 flex-1 min-w-0">
                        <button type="button" @click="mobileSidebarOpen = true" class="lg:hidden w-10 h-10 rounded-xl bg-ground border border-line text-ink flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" /></svg>
                        </button>
                        <form action="{{ route('farmbridge.index') }}" method="GET" class="relative flex-1 max-w-md">
                            <input type="hidden" name="tab" value="marketplace">
                            <svg class="w-4 h-4 text-ink-muted absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" /></svg>
                            <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari barang jualan..." class="w-full pl-10 pr-4 py-2 rounded-full bg-ground border border-line text-xs text-ink">
                        </form>
                    </div>
                    <button type="button" @click="newListingModal = true"
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-brand hover:bg-brand-hover text-white font-semibold text-xs shadow-sm transition-all active:scale-[0.98] cursor-pointer shrink-0">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
                        <span>Jual Hasil Panen</span>
                    </button>
                </div>
            </header>

            <!-- Flash Alerts -->
            <div class="max-w-6xl w-full mx-auto px-4 sm:px-6 pt-4 space-y-2.5 empty:hidden">
                @if(session('success'))
                    <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 4500)" x-show="show" x-transition class="p-3.5 rounded-2xl bg-brand text-white text-xs sm:text-sm font-semibold flex justify-between">
                        <span>{{ session('success') }}</span>
                        <button type="button" @click="show = false" class="font-bold">&times;</button>
                    </div>
                @endif
                @if(session('error'))
                    <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 4500)" x-show="show" x-transition class="p-3.5 rounded-2xl bg-coral text-white text-xs sm:text-sm font-semibold flex justify-between">
                        <span>{{ session('error') }}</span>
                        <button type="button" @click="show = false" class="font-bold">&times;</button>
                    </div>
                @endif
                @if($errors->any())
                    <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 5500)" x-show="show" x-transition class="p-3.5 rounded-2xl bg-coral-soft border border-coral/30 text-coral text-xs flex justify-between">
                        <ul class="list-disc list-inside">@foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul>
                        <button type="button" @click="show = false" class="font-bold">&times;</button>
                    </div>
                @endif
                @if(isset($newlyAutoCancelled) && count($newlyAutoCancelled) > 0)
                    <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 5500)" x-show="show" x-transition class="p-3.5 rounded-2xl bg-coral text-white text-xs flex justify-between">
                        <span><strong>{{ count($newlyAutoCancelled) }}</strong> pasokan kolektif dibatalkan otomatis karena melewati batas kirim.</span>
                        <button type="button" @click="show = false" class="font-bold">&times;</button>
                    </div>
                @endif
                @if($slaWarningCount > 0)
                    <div class="p-3.5 rounded-2xl bg-amber-soft border border-amber/30 text-amber text-xs flex items-center justify-between gap-3">
                        <span><strong>Peringatan Pengiriman SLA:</strong> {{ $slaWarningCount }} pasokan kolektif mendekati batas kirim H+14. Segera kirim barang.</span>
                        <button type="button" @click="activeTab = 'collective'; selectedDemandView = null" class="px-3.5 py-1.5 rounded-xl bg-amber text-white font-bold shrink-0 cursor-pointer">Lihat</button>
                    </div>
                @endif
            </div>

            <main class="flex-1 max-w-6xl w-full mx-auto px-4 sm:px-6 py-5 space-y-5">

                <!-- 1. Sapaan + 4 KPI Penjual -->
                <section class="space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <h1 class="font-display font-extrabold text-xl sm:text-2xl text-ink">Halo, {{ $currentUser->name }}</h1>
                        <button type="button" @click="newHarvestPlanModal = true"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white hover:bg-slate-50 text-ink border border-line font-semibold text-xs self-start sm:self-auto cursor-pointer">
                            <span>+ Rencana Panen</span>
                        </button>
                    </div>

                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                        <button type="button" @click="activeTab = '{{ $packingOrdersCount > 0 ? 'incoming_orders' : 'collective' }}'; orderStatusFilter = 'packing'"
                                class="text-left bg-surface rounded-3xl border border-line p-4 sm:p-5 hover:border-amber/50 hover:shadow-md transition-all cursor-pointer">
                            <span class="text-xs font-bold text-ink-muted block mb-2">Perlu Dikirim</span>
                            <div class="font-display font-extrabold text-2xl text-ink tabular-nums">{{ $needToShipTotal }}</div>
                            <div class="text-[11px] text-ink-muted mt-1">{{ $packingOrdersCount }} Pesanan · {{ $packingContribCount }} Kolektif</div>
                        </button>

                        <button type="button" @click="activeTab = 'my_activity'"
                                class="text-left bg-gradient-to-br from-wallet to-sky-900 text-white rounded-3xl p-4 sm:p-5 hover:shadow-md transition-all cursor-pointer">
                            <span class="text-xs font-bold text-white/80 block mb-2">Pendapatan Cair</span>
                            <div class="font-display font-extrabold text-lg sm:text-2xl tabular-nums">Rp {{ number_format($paidPayoutTotal, 0, ',', '.') }}</div>
                            <div class="text-[11px] text-white/80 mt-1">{{ $paidPayoutCount }} pencairan</div>
                        </button>

                        <button type="button" @click="activeTab = 'marketplace'"
                                class="text-left bg-surface rounded-3xl border border-line p-4 sm:p-5 hover:border-brand/50 hover:shadow-md transition-all cursor-pointer">
                            <span class="text-xs font-bold text-ink-muted block mb-2">Produk Aktif</span>
                            <div class="font-display font-extrabold text-2xl text-ink tabular-nums">{{ $activeProductsCount }} <span class="text-sm font-semibold text-ink-muted">/ {{ $totalProductsCount }}</span></div>
                            <div class="text-[11px] mt-1">
                                @if($outOfStockCount > 0 || $lowStockCount > 0)
                                    <span class="font-bold text-amber">{{ $lowStockCount }} menipis · {{ $outOfStockCount }} habis</span>
                                @else
                                    <span class="text-brand font-semibold">Stok aman</span>
                                @endif
                            </div>
                        </button>

                        <button type="button" @click="activeTab = 'smart_matching'"
                                class="text-left bg-surface rounded-3xl border border-line p-4 sm:p-5 hover:border-violet/50 hover:shadow-md transition-all cursor-pointer">
                            <span class="text-xs font-bold text-ink-muted block mb-2">Peluang Kolektif</span>
                            <div class="font-display font-extrabold text-2xl text-ink tabular-nums">{{ $openDemandsCount }}</div>
                            <div class="text-[11px] text-violet font-semibold mt-1">{{ $smartMatchesCount }} Smart Match</div>
                        </button>
                    </div>
                </section>

                <!-- 2. Tugas Mendesak Hari Ini -->
                @if($hasUrgentTasks)
                    <section class="bg-surface rounded-3xl border border-line p-4 sm:p-5 space-y-2.5">
                        <div class="flex items-center gap-2 text-xs font-bold text-ink">
                            <span class="w-2 h-2 rounded-full bg-amber animate-pulse"></span>
                            <span>Tugas Hari Ini</span>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5 text-xs">
                            @if($packingOrdersCount > 0)
                                <div class="p-3 rounded-2xl bg-amber-soft/50 border border-amber/30 flex items-center justify-between gap-2">
                                    <span><strong>{{ $packingOrdersCount }}</strong> pesanan menunggu dikirim</span>
                                    <button type="button" @click="activeTab = 'incoming_orders'; orderStatusFilter = 'packing'" class="px-3 py-1.5 rounded-lg bg-brand text-white font-semibold cursor-pointer">Kirim</button>
                                </div>
                            @endif
                            @if($slaWarningCount > 0)
                                <div class="p-3 rounded-2xl bg-coral-soft/50 border border-coral/30 flex items-center justify-between gap-2">
                                    <span><strong>{{ $slaWarningCount }}</strong> pasokan kolektif melewati H+10</span>
                                    <button type="button" @click="activeTab = 'collective'; selectedDemandView = null" class="px-3 py-1.5 rounded-lg bg-brand text-white font-semibold cursor-pointer">Lihat</button>
                                </div>
                            @elseif($packingContribCount > 0)
                                <div class="p-3 rounded-2xl bg-wallet-soft/50 border border-wallet/20 flex items-center justify-between gap-2">
                                    <span><strong>{{ $packingContribCount }}</strong> pasokan kolektif perlu dikirim</span>
                                    <button type="button" @click="activeTab = 'collective'; selectedDemandView = null" class="px-3 py-1.5 rounded-lg bg-white border border-line font-semibold cursor-pointer">Lihat</button>
                                </div>
                            @endif
                            @if($lowStockCount > 0 || $outOfStockCount > 0)
                                <div class="p-3 rounded-2xl bg-ground border border-line flex items-center justify-between gap-2">
                                    <span><strong>{{ $lowStockCount + $outOfStockCount }}</strong> produk stok menipis/habis</span>
                                    <button type="button" @click="activeTab = 'marketplace'" class="px-3 py-1.5 rounded-lg bg-white border border-line font-semibold cursor-pointer">Cek Stok</button>
                                </div>
                            @endif
                            @if($incompleteProfile)
                                <div class="p-3 rounded-2xl bg-wallet-soft/50 border border-wallet/20 flex items-center justify-between gap-2">
                                    <span>Profil kebun belum lengkap</span>
                                    <a href="{{ route('profile.edit') }}" class="px-3 py-1.5 rounded-lg bg-white border border-line font-semibold">Lengkapi</a>
                                </div>
                            @endif
                        </div>
                    </section>
                @endif

                <!-- ========================================== -->
                <!-- TAB 1: BARANG JUALAN SAYA                  -->
                <!-- ========================================== -->
                <section x-show="activeTab === 'marketplace'" x-transition class="space-y-4">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="font-display font-extrabold text-xl text-ink">Barang Jualan Saya</h2>
                        <button type="button" @click="newListingModal = true" class="px-4 py-2 rounded-xl bg-brand hover:bg-brand-hover text-white font-semibold text-xs cursor-pointer">+ Tambah</button>
                    </div>

                    <form action="{{ route('farmbridge.index') }}" method="GET" class="bg-surface p-3.5 rounded-2xl border border-line grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5 items-center">
                        <input type="hidden" name="tab" value="marketplace">
                        <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari produk..." class="lg:col-span-2 px-3.5 py-2 rounded-xl border border-line text-xs">
                        <select name="commodity" class="px-3 py-2 rounded-xl border border-line text-xs">
                            <option value="">Semua Jenis Barang</option>
                            @foreach($commodities as $c)
                                <option value="{{ $c->id }}" {{ (string)($filters['commodity'] ?? '') === (string)$c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                            @endforeach
                        </select>
                        <select name="sort" class="px-3 py-2 rounded-xl border border-line text-xs">
                            <option value="latest" {{ ($filters['sort'] ?? 'latest') === 'latest' ? 'selected' : '' }}>Terbaru</option>
                            <option value="price_asc" {{ ($filters['sort'] ?? '') === 'price_asc' ? 'selected' : '' }}>Termurah</option>
                            <option value="price_desc" {{ ($filters['sort'] ?? '') === 'price_desc' ? 'selected' : '' }}>Termahal</option>
                        </select>
                        <div class="flex items-center gap-2">
                            <button type="submit" class="flex-1 px-4 py-2 rounded-xl bg-brand text-white font-semibold text-xs cursor-pointer">Cari</button>
                            @if($hasActiveMarketFilters)
                                <a href="{{ route('farmbridge.index', ['tab' => 'marketplace']) }}" class="px-3 py-2 rounded-xl bg-white border border-line text-xs font-semibold">Reset</a>
                            @endif
                        </div>
                    </form>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-5 items-stretch">
                        @forelse($products as $prod)
                            @php
                                $qty = (float) $prod->available_quantity;
                                $isOut = $qty <= 0;
                                $isLow = $qty > 0 && $qty <= 10;
                                $refPrice = $pihpsPriceMap->get(strtolower($prod->commodity->name ?? ''));
                            @endphp
                            <article class="group bg-surface rounded-3xl border border-line overflow-hidden flex flex-col justify-between hover:-translate-y-1 hover:shadow-lg transition-all duration-300">
                                <div>
                                    <div class="relative aspect-[4/3] bg-ground overflow-hidden">
                                        @if($prod->image_path)
                                            <img src="{{ asset($prod->image_path) }}" alt="{{ $prod->title }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                                        @else
                                            <div class="w-full h-full bg-gradient-to-br from-brand-soft via-emerald-50 to-wallet-soft flex flex-col items-center justify-center text-brand">
                                                <svg class="w-10 h-10" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21c-4.97 0-9-4.03-9-9 0-4.97 4.03-9 9-9 4.97 0 9 4.03 9 9 0 1.66-.45 3.22-1.24 4.56M12 21c0-4.5 3.5-8 8-8M12 21V9" /></svg>
                                                <span class="text-xs font-bold mt-1.5">{{ $prod->commodity->name }}</span>
                                            </div>
                                        @endif
                                        <span class="absolute top-3 left-3 bg-surface/95 text-brand text-[11px] font-bold px-2.5 py-1 rounded-full">{{ $prod->commodity->name }}</span>
                                        <span class="absolute top-3 right-3 text-[11px] font-bold px-2.5 py-1 rounded-full {{ $prod->status === 'active' ? 'bg-brand text-white' : 'bg-ink text-white' }}">
                                            {{ match($prod->status) { 'active' => 'Aktif', 'draft' => 'Draf', 'inactive' => 'Nonaktif', 'sold_out' => 'Habis', default => ucfirst($prod->status) } }}
                                        </span>
                                        @if($isOut)
                                            <span class="absolute bottom-3 left-3 bg-coral text-white text-[11px] font-bold px-3 py-1 rounded-full">Stok Habis</span>
                                        @elseif($isLow)
                                            <span class="absolute bottom-3 left-3 bg-amber text-white text-[11px] font-bold px-3 py-1 rounded-full">Menipis ({{ number_format($qty, 0, ',', '.') }})</span>
                                        @endif
                                    </div>
                                    <div class="p-4 space-y-1.5">
                                        <div class="flex items-center justify-between text-xs">
                                            <span class="font-semibold text-brand">{{ $prod->grade ?? 'Grade A' }}</span>
                                            <span class="font-bold tabular-nums {{ $isOut ? 'text-coral' : ($isLow ? 'text-amber' : 'text-ink-muted') }}">
                                                Stok {{ number_format($qty, 0, ',', '.') }} {{ $prod->commodity->unit }}
                                            </span>
                                        </div>
                                        <h3 class="font-display font-bold text-base text-ink line-clamp-2">{{ $prod->title }}</h3>
                                    </div>
                                </div>

                                <div class="p-4 pt-3 border-t border-line space-y-3">
                                    <div>
                                        <div class="font-display font-extrabold text-lg text-ink tabular-nums">
                                            Rp {{ number_format($prod->price_per_unit, 0, ',', '.') }}<span class="text-xs font-normal text-ink-muted">/{{ $prod->commodity->unit }}</span>
                                        </div>
                                        @if($refPrice)
                                            <div class="text-[11px] text-ink-muted tabular-nums">Acuan PIHPS: <strong class="text-amber">Rp {{ number_format($refPrice, 0, ',', '.') }}</strong></div>
                                        @endif
                                    </div>

                                    <div class="grid grid-cols-2 gap-2">
                                        <button type="button" @click="selectedListing = {{ $prod }}; editListingModal = true"
                                                class="px-3 py-2 rounded-lg text-xs font-semibold bg-white hover:bg-slate-50 text-ink border border-line cursor-pointer">
                                            Edit
                                        </button>
                                        <form action="{{ route('farmbridge.delete-listing') }}" method="POST" onsubmit="return confirm('Hapus barang jualan ini?')" x-data="{ loading: false }" @submit="loading = true">
                                            @csrf<input type="hidden" name="listing_id" value="{{ $prod->id }}">
                                            <button type="submit" :disabled="loading" class="w-full px-3 py-2 rounded-lg text-xs font-semibold bg-white hover:bg-coral-soft text-coral border border-coral/30 cursor-pointer disabled:opacity-60">
                                                <span x-text="loading ? '...' : 'Hapus'"></span>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </article>
                        @empty
                            <div class="md:col-span-3 p-12 text-center bg-surface rounded-3xl border border-line space-y-3">
                                <p class="text-sm font-bold text-ink">Belum ada produk jualan</p>
                                <button type="button" @click="newListingModal = true" class="px-5 py-2.5 rounded-xl bg-brand text-white text-xs font-semibold cursor-pointer">Jual Hasil Panen</button>
                            </div>
                        @endforelse
                    </div>
                </section>

                <!-- ========================================== -->
                <!-- TAB 2: PESANAN PEMBELIAN (FILTER STATUS)   -->
                <!-- ========================================== -->
                <section x-show="activeTab === 'incoming_orders'" x-cloak x-transition class="space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <h2 class="font-display font-extrabold text-xl text-ink">Pesanan Pembelian</h2>
                        <div class="flex flex-wrap items-center gap-1.5 bg-surface p-1.5 rounded-2xl border border-line self-start">
                            <button type="button" @click="orderStatusFilter = 'all'" :class="orderStatusFilter === 'all' ? 'bg-brand text-white' : 'text-ink-muted'" class="px-3 py-1.5 rounded-xl text-xs font-semibold cursor-pointer">Semua ({{ isset($incomingOrders) ? $incomingOrders->count() : 0 }})</button>
                            <button type="button" @click="orderStatusFilter = 'packing'" :class="orderStatusFilter === 'packing' ? 'bg-amber text-white' : 'text-ink-muted'" class="px-3 py-1.5 rounded-xl text-xs font-semibold cursor-pointer">Perlu Dikirim ({{ $packingOrdersCount }})</button>
                            <button type="button" @click="orderStatusFilter = 'shipped'" :class="orderStatusFilter === 'shipped' ? 'bg-wallet text-white' : 'text-ink-muted'" class="px-3 py-1.5 rounded-xl text-xs font-semibold cursor-pointer">Dikirim ({{ $shippedOrdersCount }})</button>
                            <button type="button" @click="orderStatusFilter = 'completed'" :class="orderStatusFilter === 'completed' ? 'bg-brand text-white' : 'text-ink-muted'" class="px-3 py-1.5 rounded-xl text-xs font-semibold cursor-pointer">Selesai ({{ $completedOrdersCount }})</button>
                        </div>
                    </div>

                    @if(isset($incomingOrders) && $incomingOrders->count() > 0)
                        <div class="space-y-3">
                            @foreach($incomingOrders as $ordItem)
                                @php
                                    $ordBadge = match($ordItem->status) { 'packing' => 'bg-amber-soft text-amber', 'shipped' => 'bg-wallet-soft text-wallet', 'completed' => 'bg-brand-soft text-brand', default => 'bg-ground text-ink-muted' };
                                    $ordLabel = match($ordItem->status) { 'packing' => 'Dikemas', 'shipped' => 'Dikirim', 'completed' => 'Selesai', default => ucfirst($ordItem->status) };
                                @endphp
                                <div x-show="orderStatusFilter === 'all' || orderStatusFilter === '{{ $ordItem->status }}'" x-transition
                                     class="bg-surface rounded-3xl border border-line p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
                                    <div class="space-y-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-mono text-xs font-bold text-brand bg-brand-soft px-2.5 py-0.5 rounded-full">{{ $ordItem->order->order_code ?? ('ORD-' . $ordItem->order_id) }}</span>
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $ordBadge }}">{{ $ordLabel }}</span>
                                        </div>
                                        <h3 class="font-display font-bold text-base text-ink">{{ $ordItem->productListing->title ?? 'Produk Panen' }}</h3>
                                        <div class="text-xs text-ink-muted">
                                            {{ $ordItem->order->buyer->name ?? 'Pembeli' }} ·
                                            <strong>{{ number_format($ordItem->quantity, 0, ',', '.') }} {{ $ordItem->productListing->commodity->unit ?? 'kg' }}</strong> ·
                                            <strong class="text-brand">Rp {{ number_format($ordItem->subtotal, 0, ',', '.') }}</strong> ·
                                            {{ $ordItem->order->delivery_address ?? '-' }}
                                        </div>
                                    </div>
                                    @if($ordItem->status === 'packing')
                                        <form action="{{ route('farmbridge.ship-order-item') }}" method="POST" x-data="{ loading: false }" @submit="loading = true" class="shrink-0">
                                            @csrf<input type="hidden" name="order_item_id" value="{{ $ordItem->id }}"><input type="hidden" name="_tab" value="incoming_orders">
                                            <button type="submit" :disabled="loading" class="px-4 py-2.5 rounded-xl text-xs font-semibold text-white bg-brand hover:bg-brand-hover shadow-sm cursor-pointer disabled:opacity-60">
                                                <span x-text="loading ? 'Memproses...' : 'Ubah ke Dikirim'"></span>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="p-10 text-center bg-surface rounded-3xl border border-line text-xs text-ink-muted">Belum ada pesanan pembelian.</div>
                    @endif
                </section>

                <!-- ========================================== -->
                <!-- TAB 3: COLLECTIVE ORDER (MASTER-DETAIL)    -->
                <!-- ========================================== -->
                <section x-show="activeTab === 'collective'" x-cloak x-transition class="space-y-4">
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5">
                            <h2 class="font-display font-extrabold text-xl text-ink">Collective Order</h2>
                            <button type="button" @click="showCollectiveGuide = !showCollectiveGuide"
                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-surface border border-line text-[11px] font-bold text-ink-muted hover:text-brand cursor-pointer">
                                <span>? Panduan</span>
                            </button>
                        </div>
                    </div>

                    <div x-show="showCollectiveGuide" x-cloak x-transition class="bg-surface border border-line rounded-3xl p-4 grid grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                        <div class="bg-ground p-3 rounded-2xl"><strong class="block">1. Ikut Pasok</strong><span class="text-ink-muted text-[11px]">Status langsung Dikemas.</span></div>
                        <div class="bg-ground p-3 rounded-2xl"><strong class="block">2. Kirim Barang</strong><span class="text-ink-muted text-[11px]">Klik Kirim sebelum batas waktu.</span></div>
                        <div class="bg-ground p-3 rounded-2xl"><strong class="block">3. Diterima</strong><span class="text-ink-muted text-[11px]">Pembeli konfirmasi tiba.</span></div>
                        <div class="bg-ground p-3 rounded-2xl"><strong class="block">4. Dana Cair</strong><span class="text-ink-muted text-[11px]">Pembayaran masuk otomatis.</span></div>
                    </div>

                    <!-- MASTER VIEW: Daftar Ringkas -->
                    <div x-show="selectedDemandView === null" class="space-y-4">
                        <form action="{{ route('farmbridge.index') }}" method="GET" class="bg-surface p-3.5 rounded-2xl border border-line grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5 items-center">
                            <input type="hidden" name="tab" value="collective">
                            <input type="text" name="cq" value="{{ $filters['cq'] ?? '' }}" placeholder="Cari Jenis Barang / kota..." class="lg:col-span-2 px-3.5 py-2 rounded-xl border border-line text-xs">
                            <select name="c_commodity" class="px-3 py-2 rounded-xl border border-line text-xs">
                                <option value="">Semua Jenis Barang</option>
                                @foreach($commodities as $c)<option value="{{ $c->id }}" {{ (string)($filters['c_commodity'] ?? '') === (string)$c->id ? 'selected' : '' }}>{{ $c->name }}</option>@endforeach
                            </select>
                            <select name="c_status" class="px-3 py-2 rounded-xl border border-line text-xs">
                                <option value="">Semua Status</option>
                                <option value="open" {{ ($filters['c_status'] ?? '') === 'open' ? 'selected' : '' }}>Terbuka</option>
                                <option value="partially_fulfilled" {{ ($filters['c_status'] ?? '') === 'partially_fulfilled' ? 'selected' : '' }}>Sebagian</option>
                                <option value="fulfilled" {{ ($filters['c_status'] ?? '') === 'fulfilled' ? 'selected' : '' }}>Terpenuhi</option>
                                <option value="expired" {{ ($filters['c_status'] ?? '') === 'expired' ? 'selected' : '' }}>Berakhir</option>
                            </select>
                            <div class="flex items-center gap-2">
                                <button type="submit" class="flex-1 px-4 py-2 rounded-xl bg-brand text-white font-semibold text-xs cursor-pointer">Filter</button>
                                @if(!empty($filters['cq']) || !empty($filters['c_commodity']) || !empty($filters['c_status']))
                                    <a href="{{ route('farmbridge.index', ['tab' => 'collective']) }}" class="px-3 py-2 rounded-xl bg-white border border-line text-xs font-semibold">Reset</a>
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
                                <div class="bg-surface rounded-3xl border border-line p-5 flex flex-col justify-between gap-4 hover:shadow-md transition-shadow">
                                    <div class="space-y-2.5">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-wallet-soft text-wallet truncate">
                                                {{ $demand->commodity->name }} · {{ $demand->required_grade ?? 'Grade A' }}
                                            </span>
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold shrink-0 {{ $statusPill }}">{{ $shortStatus }}</span>
                                        </div>

                                        <div>
                                            <div class="font-display font-bold text-base text-ink">
                                                {{ number_format($demand->required_quantity, 0, ',', '.') }} {{ $demand->commodity->unit }} {{ $demand->commodity->name }}
                                            </div>
                                            <div class="text-xs text-ink-muted mt-0.5 truncate">{{ $demand->buyer->name ?? 'Pembeli' }} · {{ $demand->delivery_location }}</div>
                                        </div>

                                        <div class="flex items-center justify-between text-xs pt-1">
                                            <span class="font-display font-extrabold text-base text-brand tabular-nums">
                                                Rp {{ number_format($demand->buyer_price, 0, ',', '.') }}<span class="text-[11px] font-normal text-ink-muted">/{{ $demand->commodity->unit }}</span>
                                            </span>
                                            @if($daysToDeadline !== null)
                                                <span class="font-semibold {{ $daysToDeadline < 0 ? 'text-coral' : ($daysToDeadline <= 2 ? 'text-amber' : 'text-ink-muted') }}">
                                                    {{ $daysToDeadline < 0 ? 'Berakhir' : ($daysToDeadline === 0 ? 'Hari ini' : $daysToDeadline . ' hari lagi') }}
                                                </span>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="space-y-3 pt-2 border-t border-line">
                                        <div>
                                            <div class="flex justify-between text-[11px] text-ink-muted mb-1 tabular-nums">
                                                <span class="font-bold text-ink">{{ $percent }}%</span>
                                                <span>Sisa {{ number_format($remaining, 0, ',', '.') }} {{ $demand->commodity->unit }}</span>
                                            </div>
                                            <div class="w-full h-2.5 bg-ground rounded-full overflow-hidden">
                                                <div class="h-full bg-gradient-to-r from-brand to-brand-bright rounded-full" style="width: {{ $percent }}%"></div>
                                            </div>
                                        </div>

                                        <div class="grid {{ $canContribute ? 'grid-cols-2' : 'grid-cols-1' }} gap-2">
                                            <button type="button" @click="selectedDemandView = {{ $demand->id }}"
                                                    class="py-2 px-3 rounded-xl text-xs font-semibold bg-white hover:bg-ground text-ink border border-line cursor-pointer">
                                                Lihat Detail
                                            </button>
                                            @if($canContribute)
                                                <button type="button" @click="selectedDemand = {{ $demand }}; contributeQty = Math.min(100, {{ $remaining }}); contributeModal = true"
                                                        class="py-2 px-3 rounded-xl text-xs font-semibold bg-brand hover:bg-brand-hover text-white cursor-pointer">
                                                    Ikut Pasok
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="md:col-span-2 lg:col-span-3 p-10 text-center bg-surface rounded-3xl border border-line text-xs text-ink-muted">Belum ada permintaan kolektif.</div>
                            @endforelse
                        </div>
                    </div>

                    <!-- DETAIL VIEW: Fokus 1 Permintaan -->
                    @foreach($demands as $demand)
                        @php
                            $percent = $demand->required_quantity > 0 ? min(100, round(($demand->fulfilled_quantity / $demand->required_quantity) * 100)) : 0;
                            $remaining = max(0, $demand->required_quantity - $demand->fulfilled_quantity);
                            $allItems = $demand->collectiveBatch ? $demand->collectiveBatch->items : collect();
                            $visibleItems = $currentUser ? $allItems->filter(fn($it) => $it->harvestPlan && $it->harvestPlan->farmer_id === $currentUser->id) : collect();
                            $canContribute = $remaining > 0 && $demand->status !== 'expired' && !($demand->deadline_at && $demand->deadline_at->isPast());
                        @endphp
                        <div x-show="selectedDemandView === {{ $demand->id }}" x-cloak x-transition class="space-y-4">
                            <button type="button" @click="selectedDemandView = null" class="inline-flex items-center gap-1.5 text-xs font-bold text-brand hover:underline cursor-pointer">
                                <span>&larr; Kembali ke Daftar</span>
                            </button>

                            <div class="bg-surface rounded-3xl border border-line p-6 space-y-5 shadow-sm">
                                <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-6">
                                    <div class="flex-1 space-y-3">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="px-3 py-1 rounded-full text-xs font-bold bg-wallet-soft text-wallet">{{ $demand->commodity->name }}</span>
                                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-ground text-ink">{{ $demand->required_grade ?? 'Grade A' }}</span>
                                        </div>
                                        <h3 class="font-display font-extrabold text-xl text-ink">
                                            {{ number_format($demand->required_quantity, 0, ',', '.') }} {{ $demand->commodity->unit }} {{ $demand->commodity->name }}
                                        </h3>
                                        <div class="text-xs text-ink-muted flex flex-wrap gap-x-4 gap-y-1">
                                            <span>Pembeli: <strong class="text-ink">{{ $demand->buyer->name ?? 'Pembeli' }}</strong></span>
                                            <span>Tujuan: <strong class="text-ink">{{ $demand->delivery_location }}</strong></span>
                                            <span>Target: <strong class="text-ink">{{ \Carbon\Carbon::parse($demand->needed_date)->format('d M Y') }}</strong></span>
                                        </div>
                                        <div>
                                            <div class="flex justify-between text-xs mb-1.5 tabular-nums">
                                                <span class="font-bold text-ink">Terkumpul {{ $percent }}%</span>
                                                <span class="text-coral font-semibold">Sisa {{ number_format($remaining, 0, ',', '.') }} {{ $demand->commodity->unit }}</span>
                                            </div>
                                            <div class="w-full h-3 bg-ground rounded-full overflow-hidden">
                                                <div class="h-full bg-gradient-to-r from-brand to-brand-bright rounded-full" style="width: {{ $percent }}%"></div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="lg:w-72 bg-ground rounded-2xl p-4 border border-line space-y-3 shrink-0">
                                        <div>
                                            <span class="text-[11px] font-bold text-ink-muted uppercase block">Harga / {{ $demand->commodity->unit }}</span>
                                            <div class="font-display font-extrabold text-2xl text-brand tabular-nums">Rp {{ number_format($demand->buyer_price, 0, ',', '.') }}</div>
                                        </div>
                                        @if($canContribute)
                                            <button type="button" @click="selectedDemand = {{ $demand }}; contributeQty = Math.min(100, {{ $remaining }}); contributeModal = true"
                                                    class="w-full py-2.5 px-4 rounded-xl font-semibold text-xs bg-brand hover:bg-brand-hover text-white cursor-pointer">
                                                Ikut Pasok Hasil Panen
                                            </button>
                                        @endif
                                    </div>
                                </div>

                                <!-- Pasokan Saya & Stepper 4 Titik -->
                                <div class="pt-4 border-t border-line space-y-3">
                                    <h4 class="font-display font-bold text-sm text-ink">Pasokan Saya &amp; Lacak Kiriman</h4>
                                    @if($visibleItems->count() > 0)
                                        @foreach($visibleItems as $item)
                                            @php
                                                $isCancelled = in_array($item->status, ['cancelled', 'auto_cancelled']);
                                                $cStep = match($item->status) { 'accepted', 'packing' => 1, 'shipped' => 2, 'completed' => 4, default => 1 };
                                                $cBadgeLabel = match($item->status) { 'accepted', 'packing' => 'Dikemas', 'shipped' => 'Dikirim', 'completed' => 'Selesai', 'auto_cancelled' => 'DIBATALKAN OTOMATIS', 'cancelled' => 'Dibatalkan', default => ucfirst($item->status) };
                                                $cBadgeClass = match($item->status) { 'accepted', 'packing' => 'bg-amber-soft text-amber', 'shipped' => 'bg-wallet-soft text-wallet', 'completed' => 'bg-brand-soft text-brand', 'auto_cancelled' => 'bg-coral-soft text-coral', default => 'bg-surface text-ink-muted border border-line' };
                                            @endphp
                                            <div class="p-4 rounded-2xl bg-ground border border-line space-y-3 text-xs">
                                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                                    <div class="flex flex-wrap items-center gap-2">
                                                        <strong class="text-sm text-ink">{{ number_format($item->contributed_quantity, 0, ',', '.') }} {{ $demand->commodity->unit }}</strong>
                                                        <span class="text-ink-muted">· Rp {{ number_format($item->contributed_quantity * $item->unit_price, 0, ',', '.') }}</span>
                                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $cBadgeClass }}">{{ $cBadgeLabel }}</span>
                                                    </div>

                                                    @if(in_array($item->status, ['accepted', 'packing']))
                                                        <div class="flex items-center gap-2">
                                                            <form action="{{ route('farmbridge.ship-contribution') }}" method="POST" x-data="{ loading: false }" @submit="loading = true">
                                                                @csrf<input type="hidden" name="item_id" value="{{ $item->id }}">
                                                                <button type="submit" :disabled="loading" class="px-3.5 py-1.5 rounded-lg text-xs font-semibold text-white bg-brand hover:bg-brand-hover cursor-pointer disabled:opacity-60">
                                                                    <span x-text="loading ? 'Memproses...' : 'Ubah ke Dikirim'"></span>
                                                                </button>
                                                            </form>
                                                            <form action="{{ route('farmbridge.cancel-contribution') }}" method="POST" onsubmit="return confirm('Batalkan pasokan ini?')">
                                                                @csrf<input type="hidden" name="item_id" value="{{ $item->id }}">
                                                                <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-white hover:bg-coral-soft text-coral border border-coral/30 cursor-pointer">Batalkan</button>
                                                            </form>
                                                        </div>
                                                    @endif
                                                </div>

                                                @if($item->isWarningPeriod())
                                                    <div class="p-2.5 rounded-xl bg-amber-soft border border-amber/30 text-amber text-[11px] font-semibold">
                                                        PERINGATAN H+{{ $item->days_passed }}: Segera ubah ke Dikirim dalam {{ max(0, 14 - $item->days_passed) }} hari lagi sebelum otomatis dibatalkan.
                                                    </div>
                                                @endif

                                                @if(!$isCancelled)
                                                    <div class="grid grid-cols-4 gap-1 items-center text-[10px] font-bold pt-2 border-t border-line/70">
                                                        @foreach(['Dikemas', 'Dikirim', 'Diterima', 'Dana Cair'] as $idx => $label)
                                                            @php $sNum = $idx + 1; $done = $cStep >= $sNum; @endphp
                                                            <div class="flex flex-col items-center text-center gap-1 relative">
                                                                @if($idx > 0)<div class="hidden sm:block absolute top-2.5 -left-1/2 w-full h-0.5 {{ $done ? 'bg-brand-bright' : 'bg-line' }}"></div>@endif
                                                                <span class="w-5 h-5 rounded-full {{ $done ? ($sNum === 1 ? 'bg-amber text-white' : ($sNum === 2 ? 'bg-wallet text-white' : 'bg-brand text-white')) : 'bg-line text-ink-muted' }} flex items-center justify-center relative z-10">
                                                                    @if($done)<svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>@else{{ $sNum }}@endif
                                                                </span>
                                                                <span class="{{ $done ? 'text-ink' : 'text-ink-muted' }}">{{ $label }}</span>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                @endif

                                                @if(in_array($item->status, ['accepted', 'packing']))
                                                    <div x-show="showDemoTools" x-cloak class="pt-2 border-t border-line flex flex-wrap items-center justify-between gap-2 text-[11px] text-ink-muted">
                                                        <span>Simulasi Demo (H+{{ $item->days_passed }})</span>
                                                        <div class="flex items-center gap-1.5">
                                                            <form action="{{ route('farmbridge.simulate-sla') }}" method="POST" class="inline">@csrf<input type="hidden" name="item_id" value="{{ $item->id }}"><input type="hidden" name="days" value="11"><button type="submit" class="px-2.5 py-1 rounded-lg bg-slate-50 border border-dashed border-slate-300 font-semibold cursor-pointer">Simulasi H+11</button></form>
                                                            <form action="{{ route('farmbridge.simulate-sla') }}" method="POST" class="inline">@csrf<input type="hidden" name="item_id" value="{{ $item->id }}"><input type="hidden" name="days" value="14"><button type="submit" class="px-2.5 py-1 rounded-lg bg-slate-50 border border-dashed border-slate-300 font-semibold cursor-pointer">Simulasi H+14</button></form>
                                                        </div>
                                                    </div>
                                                @endif
                                            </div>
                                        @endforeach
                                    @else
                                        <p class="text-xs text-ink-muted py-4 text-center bg-ground rounded-2xl">Anda belum ikut memasok pada permintaan ini.</p>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </section>

                <!-- ========================================== -->
                <!-- TAB 4: RENCANA PANEN & SMART MATCHING      -->
                <!-- ========================================== -->
                <section x-show="activeTab === 'smart_matching'" x-cloak x-transition class="space-y-6">
                    <div class="space-y-4">
                        <div class="flex items-center justify-between gap-3">
                            <h2 class="font-display font-extrabold text-xl text-ink">Rencana Panen Saya</h2>
                            <button type="button" @click="newHarvestPlanModal = true" class="px-4 py-2 rounded-xl bg-brand hover:bg-brand-hover text-white font-semibold text-xs cursor-pointer">+ Tambah Rencana</button>
                        </div>

                        @if(isset($myHarvestPlans) && $myHarvestPlans->count() > 0)
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                @foreach($myHarvestPlans as $plan)
                                    <div class="bg-surface rounded-3xl border border-line p-5 flex flex-col justify-between gap-3">
                                        <div class="space-y-1.5">
                                            <div class="flex items-center justify-between">
                                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-brand-soft text-brand">{{ $plan->commodity->name ?? 'Jenis Barang' }}</span>
                                                <span class="text-[10px] font-bold text-ink-muted uppercase">{{ strtoupper($plan->status) }}</span>
                                            </div>
                                            <div class="font-display font-extrabold text-lg text-ink tabular-nums">
                                                {{ number_format($plan->available_quantity, 0, ',', '.') }} / {{ number_format($plan->estimated_quantity, 0, ',', '.') }} {{ $plan->commodity->unit ?? 'kg' }}
                                            </div>
                                            <div class="text-xs text-ink-muted">Panen: {{ optional($plan->estimated_harvest_date)->format('d M Y') }} · {{ $plan->grade ?? 'Grade A' }}</div>
                                        </div>
                                        <div class="grid grid-cols-2 gap-2 pt-3 border-t border-line">
                                            <button type="button" @click="selectedHarvestPlan = {{ $plan->toJson() }}; editHarvestPlanModal = true" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-white border border-line cursor-pointer">Edit</button>
                                            <form action="{{ route('farmbridge.harvest-plans.delete') }}" method="POST" onsubmit="return confirm('Hapus rencana panen ini?')">
                                                @csrf<input type="hidden" name="harvest_plan_id" value="{{ $plan->id }}">
                                                <button type="submit" class="w-full px-3 py-1.5 rounded-lg text-xs font-semibold bg-white hover:bg-coral-soft text-coral border border-coral/30 cursor-pointer">Hapus</button>
                                            </form>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="p-8 text-center bg-surface rounded-3xl border border-line text-xs text-ink-muted">Belum ada rencana panen.</div>
                        @endif
                    </div>

                    <div class="space-y-4">
                        <h2 class="font-display font-extrabold text-xl text-ink">Rekomendasi Smart Matching</h2>
                        @if(isset($smartMatches) && $smartMatches->count() > 0)
                            <div class="space-y-3">
                                @foreach($smartMatches as $rec)
                                    @php $md = $rec->buyerDemand; $unit = $md?->commodity?->unit ?? 'kg'; $rem = $md ? max(0, (float) $md->required_quantity - (float) $md->fulfilled_quantity) : 0; @endphp
                                    <div class="bg-surface rounded-3xl border border-line p-5 space-y-3">
                                        <div class="flex items-center justify-between">
                                            <div>
                                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-violet-soft text-violet">Skor {{ number_format($rec->match_score, 1) }}/100</span>
                                                <h3 class="font-bold text-base text-ink mt-1">{{ $md?->commodity?->name ?? 'Jenis Barang' }} — Sisa {{ number_format($rem, 0, ',', '.') }} {{ $unit }}</h3>
                                                <p class="text-xs text-ink-muted">{{ $md?->buyer?->name ?? 'Pembeli' }} · Rp {{ number_format($md?->buyer_price ?? 0, 0, ',', '.') }}/{{ $unit }}</p>
                                            </div>
                                        </div>
                                        @foreach($rec->items as $mi)
                                            @php
                                                $hp = $mi->harvestPlan;
                                                $canTakeMatch = $currentUser && ($hp?->farmer_id === $currentUser->id) && $md && $rem > 0 && in_array($md->status, ['open', 'partially_fulfilled']) && !($md->deadline_at && $md->deadline_at->isPast()) && (float) ($hp?->available_quantity ?? 0) > 0;
                                                $takeQty = min((float) $mi->matched_quantity, $rem, (float) ($hp?->available_quantity ?? 0));
                                            @endphp
                                            <div class="p-3 rounded-2xl bg-ground border border-line flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                                                <span>Cocok {{ number_format($mi->matched_quantity, 0, ',', '.') }} {{ $unit }} (Panen {{ optional($hp?->estimated_harvest_date)->format('d M Y') }})</span>
                                                @if($canTakeMatch && $takeQty >= 1)
                                                    <form action="{{ route('farmbridge.contribute') }}" method="POST" x-data="{ loading: false }" @submit="loading = true">
                                                        @csrf
                                                        <input type="hidden" name="_tab" value="smart_matching">
                                                        <input type="hidden" name="demand_id" value="{{ $md->id }}">
                                                        <input type="hidden" name="harvest_plan_id" value="{{ $hp->id }}">
                                                        <input type="hidden" name="match_recommendation_id" value="{{ $rec->id }}">
                                                        <input type="hidden" name="contributed_quantity" value="{{ $takeQty }}">
                                                        <button type="submit" :disabled="loading" class="px-3.5 py-1.5 rounded-xl bg-brand text-white font-semibold cursor-pointer disabled:opacity-60">
                                                            <span x-text="loading ? 'Memproses...' : 'Pasok {{ number_format($takeQty, 0, ',', '.') }} {{ $unit }}'"></span>
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="p-8 text-center bg-surface rounded-3xl border border-line text-xs text-ink-muted">Belum ada rekomendasi Smart Matching.</div>
                        @endif
                    </div>
                </section>

                <!-- ========================================== -->
                <!-- TAB 5: HARGA ACUAN PIHPS                   -->
                <!-- ========================================== -->
                <section x-show="activeTab === 'prices'" x-cloak x-transition class="space-y-4">
                    <h2 class="font-display font-extrabold text-xl text-ink">Harga Acuan Pasar (PIHPS)</h2>
                    <div class="bg-surface rounded-3xl border border-line overflow-hidden">
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs sm:text-sm text-ink-muted">
                                <thead class="bg-ground text-ink font-bold border-b border-line text-xs uppercase">
                                    <tr><th class="p-4 px-5">Jenis Barang</th><th class="p-4 px-5">Satuan</th><th class="p-4 px-5">Harga Acuan</th><th class="p-4 px-5">Lokasi Pasar</th><th class="p-4 px-5">Tanggal</th></tr>
                                </thead>
                                <tbody class="divide-y divide-line">
                                    @foreach($priceReferences as $ref)
                                        <tr>
                                            <td class="p-4 px-5 font-bold text-ink">{{ $ref->commodity->name }}</td>
                                            <td class="p-4 px-5">{{ $ref->commodity->unit }}</td>
                                            <td class="p-4 px-5 font-display font-extrabold text-brand tabular-nums">Rp {{ number_format($ref->price, 0, ',', '.') }}</td>
                                            <td class="p-4 px-5">{{ $ref->market_location }}</td>
                                            <td class="p-4 px-5 font-mono text-xs">{{ $ref->recorded_at }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>

                <!-- ========================================== -->
                <!-- TAB 6: RIWAYAT & PENCAIRAN DANA            -->
                <!-- ========================================== -->
                <section x-show="activeTab === 'my_activity'" x-cloak x-transition class="space-y-5">
                    <h2 class="font-display font-extrabold text-xl text-ink">Riwayat &amp; Pencairan Dana</h2>

                    <div class="bg-gradient-to-br from-emerald-900 via-brand to-teal-900 text-white rounded-3xl p-6 space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-white/15">
                            <div>
                                <span class="text-xs font-bold text-brand-soft uppercase">Total Pendapatan Cair</span>
                                <div class="font-display font-extrabold text-3xl mt-1 tabular-nums">Rp {{ number_format($myPayouts->sum('net_amount'), 0, ',', '.') }}</div>
                            </div>
                            <span class="px-3.5 py-1.5 rounded-full bg-white/15 text-xs font-bold self-start">{{ $myPayouts->count() }} Pencairan</span>
                        </div>
                        <div class="space-y-2">
                            @forelse($myPayouts as $payout)
                                <div class="p-3 rounded-2xl bg-white/10 flex items-center justify-between text-xs">
                                    <div>
                                        <strong class="block">{{ $payout->order_item_id ? 'Penjualan Marketplace' : 'Pasokan Kolektif' }}</strong>
                                        <span class="text-white/75 text-[11px]">{{ \Carbon\Carbon::parse($payout->paid_at)->format('d M Y, H:i') }}</span>
                                    </div>
                                    <span class="font-extrabold text-brand-soft tabular-nums">+ Rp {{ number_format($payout->net_amount, 0, ',', '.') }}</span>
                                </div>
                            @empty
                                <p class="text-xs text-white/75">Belum ada pencairan dana.</p>
                            @endforelse
                        </div>
                    </div>

                    <div class="bg-surface rounded-3xl border border-line p-5 space-y-3">
                        <h3 class="font-display font-bold text-base text-ink">Kesepakatan Pasokan Kolektif</h3>
                        @if(isset($myAgreements) && $myAgreements->count() > 0)
                            <div class="divide-y divide-line text-xs">
                                @foreach($myAgreements as $agr)
                                    @php $cbi = $agr->collectiveBatchItem; $dem = $cbi?->collectiveBatch?->buyerDemand; @endphp
                                    <div class="py-3 flex items-center justify-between gap-2">
                                        <div>
                                            <span class="font-mono font-bold">#AGR-{{ str_pad($agr->id, 4, '0', STR_PAD_LEFT) }}</span> ·
                                            <strong>{{ $dem?->commodity?->name ?? 'Jenis Barang' }}</strong> ·
                                            <span class="text-ink-muted">{{ $dem?->buyer?->name ?? 'Pembeli' }} ({{ number_format($cbi?->accepted_quantity ?? 0, 0, ',', '.') }} {{ $dem?->commodity?->unit ?? 'kg' }})</span>
                                        </div>
                                        <strong class="text-brand tabular-nums">Rp {{ number_format(($cbi?->accepted_quantity ?? 0) * ($cbi?->unit_price ?? 0), 0, ',', '.') }}</strong>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="text-xs text-ink-muted py-4 text-center">Belum ada kesepakatan tercatat.</p>
                        @endif
                    </div>
                </section>
            </main>

            <!-- Footer + Toggle Mode Simulasi Demo -->
            <footer class="bg-surface border-t border-line py-4 px-6 mt-auto">
                <div class="max-w-6xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-2 text-[11px] text-ink-muted">
                    <span>&copy; {{ date('Y') }} FarmBridge · Workspace Petani Mitra</span>
                    <button type="button" @click="showDemoTools = !showDemoTools"
                            :class="showDemoTools ? 'bg-amber-soft text-amber border-amber/30' : 'bg-ground text-ink-muted border-line'"
                            class="px-3 py-1 rounded-full border text-[11px] font-semibold cursor-pointer">
                        <span x-text="showDemoTools ? 'Mode Simulasi Demo: Aktif' : 'Mode Simulasi Demo'"></span>
                    </button>
                </div>
            </footer>
        </div>
    </div>

    <datalist id="commodity_suggestions">
        @foreach($commodities as $c)<option value="{{ $c->name }}">Satuan: {{ $c->unit }}</option>@endforeach
    </datalist>

    <!-- MODAL 1: IKUT PASOK -->
    <div x-show="contributeModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto"><div class="flex items-center justify-center min-h-screen px-4"><div @click="contributeModal = false" class="fixed inset-0 bg-ink/50 backdrop-blur-sm"></div><div x-show="contributeModal" x-transition class="relative bg-surface rounded-3xl border border-line shadow-2xl max-w-lg w-full p-6"><div class="flex items-center justify-between mb-4"><h3 class="font-display font-extrabold text-lg text-ink">Ikut Pasok Kolektif</h3><button type="button" @click="contributeModal = false" class="text-xl font-bold">&times;</button></div><template x-if="selectedDemand"><form action="{{ route('farmbridge.contribute') }}" method="POST" class="space-y-4" x-data="{ loading: false }" @submit="loading = true">@csrf<input type="hidden" name="demand_id" :value="selectedDemand.id"><div class="bg-ground p-3.5 rounded-2xl border border-line text-xs space-y-1"><div class="font-bold text-sm text-ink" x-text="selectedDemand.commodity.name"></div><div class="flex justify-between"><span>Harga:</span><strong class="text-brand" x-text="'Rp ' + Number(selectedDemand.buyer_price).toLocaleString('id-ID') + '/' + selectedDemand.commodity.unit"></strong></div><div class="flex justify-between"><span>Sisa:</span><strong class="text-coral" x-text="(selectedDemand.required_quantity - selectedDemand.fulfilled_quantity) + ' ' + selectedDemand.commodity.unit"></strong></div></div>@if(isset($myHarvestPlans) && $myHarvestPlans->count() > 0)<div><label class="block text-xs font-bold uppercase mb-1">Sumber Rencana Panen (Opsional)</label><select name="harvest_plan_id" class="w-full px-3.5 py-2.5 rounded-xl border border-line text-xs bg-white"><option value="">Otomatis pilih / buat rencana panen</option>@foreach($myHarvestPlans as $hp)@if((float) $hp->available_quantity > 0)<option value="{{ $hp->id }}">{{ $hp->commodity->name ?? 'Komoditas' }} · Sisa {{ number_format($hp->available_quantity, 0, ',', '.') }} {{ $hp->commodity->unit ?? 'kg' }} (Panen {{ optional($hp->estimated_harvest_date)->format('d M Y') }})</option>@endif @endforeach</select></div>@endif<div><label class="block text-xs font-bold uppercase mb-1">Kuantitas (<span x-text="selectedDemand.commodity.unit"></span>)</label><input type="number" name="contributed_quantity" x-model="contributeQty" min="1" :max="selectedDemand.required_quantity - selectedDemand.fulfilled_quantity" class="w-full px-4 py-2.5 rounded-xl border border-line font-bold text-sm" required></div><div class="p-3.5 bg-brand-soft rounded-2xl flex justify-between"><span class="text-xs font-bold text-brand">Pendapatan</span><strong class="text-brand" x-text="'Rp ' + (Number(contributeQty || 0) * Number(selectedDemand.buyer_price)).toLocaleString('id-ID')"></strong></div><div class="flex justify-end gap-2"><button type="button" @click="contributeModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold border border-line">Batal</button><button type="submit" :disabled="loading" class="px-5 py-2 rounded-xl text-xs font-semibold text-white bg-brand hover:bg-brand-hover disabled:opacity-60"><span x-text="loading ? 'Memproses...' : 'Kirim Pasokan'"></span></button></div></form></template></div></div></div>

    <!-- MODAL 2: TAMBAH JUALAN -->
    <div x-show="newListingModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto"><div class="flex items-center justify-center min-h-screen px-4"><div @click="newListingModal = false" class="fixed inset-0 bg-ink/50 backdrop-blur-sm"></div><div x-show="newListingModal" x-transition class="relative bg-surface rounded-3xl border border-line shadow-2xl max-w-lg w-full p-6"><div class="flex items-center justify-between mb-4"><h3 class="font-display font-extrabold text-lg text-ink">Jual Hasil Panen Baru</h3><button type="button" @click="newListingModal = false" class="text-xl font-bold">&times;</button></div><form action="{{ route('farmbridge.create-listing') }}" method="POST" enctype="multipart/form-data" class="space-y-3.5" x-data="{ loading: false }" @submit="loading = true">@csrf<div class="grid grid-cols-3 gap-2.5"><div class="col-span-2"><label class="block text-xs font-bold uppercase mb-1">Jenis Barang</label><input type="text" name="commodity_name" list="commodity_suggestions" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required></div><div><label class="block text-xs font-bold uppercase mb-1">Satuan</label><input type="text" name="commodity_unit" value="kg" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs"></div></div><div><label class="block text-xs font-bold uppercase mb-1">Judul</label><input type="text" name="title" placeholder="Cabai Merah Petik Pagi" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required></div><div class="grid grid-cols-2 gap-2.5"><div><label class="block text-xs font-bold uppercase mb-1">Harga (Rp)</label><input type="number" name="price_per_unit" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required></div><div><label class="block text-xs font-bold uppercase mb-1">Stok</label><input type="number" name="initial_quantity" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required></div></div><div><label class="block text-xs font-bold uppercase mb-1">Grade</label><input type="text" name="grade" value="Grade A" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs"></div><div><label class="block text-xs font-bold uppercase mb-1">Deskripsi</label><textarea name="description" rows="2" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs"></textarea></div><div><label class="block text-xs font-bold uppercase mb-1">Foto (Opsional)</label><input type="file" name="image" accept="image/png,image/jpeg,image/webp" class="w-full text-xs"></div><div class="flex justify-end gap-2"><button type="button" @click="newListingModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold border border-line">Batal</button><button type="submit" :disabled="loading" class="px-5 py-2 rounded-xl text-xs font-semibold text-white bg-brand hover:bg-brand-hover disabled:opacity-60"><span x-text="loading ? 'Memproses...' : 'Terbitkan'"></span></button></div></form></div></div></div>

    <!-- MODAL 3: EDIT JUALAN -->
    <div x-show="editListingModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto"><div class="flex items-center justify-center min-h-screen px-4"><div @click="editListingModal = false" class="fixed inset-0 bg-ink/50 backdrop-blur-sm"></div><div x-show="editListingModal" x-transition class="relative bg-surface rounded-3xl border border-line shadow-2xl max-w-lg w-full p-6"><div class="flex items-center justify-between mb-4"><h3 class="font-display font-extrabold text-lg text-ink">Edit Barang Jualan</h3><button type="button" @click="editListingModal = false" class="text-xl font-bold">&times;</button></div><template x-if="selectedListing" :key="selectedListing.id"><form action="{{ route('farmbridge.update-listing') }}" method="POST" enctype="multipart/form-data" class="space-y-3.5" x-data="{ loading: false }" @submit="loading = true">@csrf<input type="hidden" name="listing_id" :value="selectedListing.id"><div class="grid grid-cols-3 gap-2.5"><div class="col-span-2"><label class="block text-xs font-bold uppercase mb-1">Jenis Barang</label><input type="text" name="commodity_name" list="commodity_suggestions" :value="selectedListing.commodity ? selectedListing.commodity.name : ''" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required></div><div><label class="block text-xs font-bold uppercase mb-1">Satuan</label><input type="text" name="commodity_unit" :value="selectedListing.commodity ? selectedListing.commodity.unit : 'kg'" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs"></div></div><div><label class="block text-xs font-bold uppercase mb-1">Judul</label><input type="text" name="title" :value="selectedListing.title" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required></div><div class="grid grid-cols-2 gap-2.5"><div><label class="block text-xs font-bold uppercase mb-1">Harga</label><input type="number" name="price_per_unit" :value="selectedListing.price_per_unit" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required></div><div><label class="block text-xs font-bold uppercase mb-1">Stok</label><input type="number" name="available_quantity" :value="selectedListing.available_quantity" min="0" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required></div></div><div class="grid grid-cols-2 gap-2.5"><div><label class="block text-xs font-bold uppercase mb-1">Grade</label><input type="text" name="grade" :value="selectedListing.grade" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs"></div><div><label class="block text-xs font-bold uppercase mb-1">Status</label><select name="status" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs bg-white"><option value="active" :selected="selectedListing.status === 'active'">Aktif</option><option value="draft" :selected="selectedListing.status === 'draft'">Draf</option><option value="inactive" :selected="selectedListing.status === 'inactive'">Nonaktif</option><option value="sold_out" :selected="selectedListing.status === 'sold_out'">Habis</option></select></div></div><textarea name="description" rows="2" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" :value="selectedListing.description || ''"></textarea><input type="file" name="image" accept="image/png,image/jpeg,image/webp" class="w-full text-xs"><div class="flex justify-end gap-2"><button type="button" @click="editListingModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold border border-line">Batal</button><button type="submit" :disabled="loading" class="px-5 py-2 rounded-xl text-xs font-semibold text-white bg-brand hover:bg-brand-hover disabled:opacity-60"><span x-text="loading ? 'Memproses...' : 'Simpan'"></span></button></div></form></template></div></div></div>

    <!-- MODAL 4: TAMBAH RENCANA PANEN -->
    <div x-show="newHarvestPlanModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto"><div class="flex items-center justify-center min-h-screen px-4"><div @click="newHarvestPlanModal = false" class="fixed inset-0 bg-ink/50 backdrop-blur-sm"></div><div x-show="newHarvestPlanModal" x-transition class="relative bg-surface rounded-3xl border border-line shadow-2xl max-w-lg w-full p-6"><div class="flex items-center justify-between mb-4"><h3 class="font-display font-extrabold text-lg text-ink">Tambah Rencana Panen</h3><button type="button" @click="newHarvestPlanModal = false" class="text-xl font-bold">&times;</button></div><form action="{{ route('farmbridge.harvest-plans.store') }}" method="POST" class="space-y-3.5" x-data="{ loading: false }" @submit="loading = true">@csrf<div class="grid grid-cols-3 gap-2.5"><div class="col-span-2"><label class="block text-xs font-bold uppercase mb-1">Jenis Barang</label><input type="text" name="commodity_name" list="commodity_suggestions" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required></div><div><label class="block text-xs font-bold uppercase mb-1">Satuan</label><input type="text" name="commodity_unit" value="kg" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs"></div></div><div class="grid grid-cols-2 gap-2.5"><div><label class="block text-xs font-bold uppercase mb-1">Estimasi</label><input type="number" name="estimated_quantity" min="1" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required></div><div><label class="block text-xs font-bold uppercase mb-1">Tanggal Panen</label><input type="date" name="estimated_harvest_date" value="{{ now()->addDays(5)->toDateString() }}" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required></div></div><input type="text" name="grade" value="Grade A" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs"><textarea name="notes" rows="2" placeholder="Catatan..." class="w-full px-3.5 py-2 rounded-xl border border-line text-xs"></textarea><div class="flex justify-end gap-2"><button type="button" @click="newHarvestPlanModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold border border-line">Batal</button><button type="submit" :disabled="loading" class="px-5 py-2 rounded-xl text-xs font-semibold text-white bg-brand disabled:opacity-60"><span x-text="loading ? 'Memproses...' : 'Simpan'"></span></button></div></form></div></div></div>

    <!-- MODAL 5: EDIT RENCANA PANEN -->
    <div x-show="editHarvestPlanModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto"><div class="flex items-center justify-center min-h-screen px-4"><div @click="editHarvestPlanModal = false" class="fixed inset-0 bg-ink/50 backdrop-blur-sm"></div><div x-show="editHarvestPlanModal" x-transition class="relative bg-surface rounded-3xl border border-line shadow-2xl max-w-lg w-full p-6"><div class="flex items-center justify-between mb-4"><h3 class="font-display font-extrabold text-lg text-ink">Edit Rencana Panen</h3><button type="button" @click="editHarvestPlanModal = false" class="text-xl font-bold">&times;</button></div><template x-if="selectedHarvestPlan" :key="selectedHarvestPlan.id"><form action="{{ route('farmbridge.harvest-plans.update') }}" method="POST" class="space-y-3.5" x-data="{ loading: false }" @submit="loading = true">@csrf<input type="hidden" name="harvest_plan_id" :value="selectedHarvestPlan.id"><div class="grid grid-cols-3 gap-2.5"><div class="col-span-2"><input type="text" name="commodity_name" list="commodity_suggestions" :value="selectedHarvestPlan.commodity ? selectedHarvestPlan.commodity.name : ''" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required></div><div><input type="text" name="commodity_unit" :value="selectedHarvestPlan.commodity ? selectedHarvestPlan.commodity.unit : 'kg'" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs"></div></div><div class="grid grid-cols-2 gap-2.5"><input type="number" name="estimated_quantity" :value="selectedHarvestPlan.estimated_quantity" min="1" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required><input type="number" name="available_quantity" :value="selectedHarvestPlan.available_quantity" min="0" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required></div><div class="grid grid-cols-2 gap-2.5"><input type="date" name="estimated_harvest_date" :value="(selectedHarvestPlan.estimated_harvest_date || '').slice(0, 10)" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required><select name="status" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs bg-white"><option value="published" :selected="selectedHarvestPlan.status === 'published'">PUBLISHED</option><option value="partially_allocated" :selected="selectedHarvestPlan.status === 'partially_allocated'">PARTIAL</option><option value="fully_allocated" :selected="selectedHarvestPlan.status === 'fully_allocated'">FULL</option><option value="harvested" :selected="selectedHarvestPlan.status === 'harvested'">HARVESTED</option><option value="draft" :selected="selectedHarvestPlan.status === 'draft'">DRAFT</option><option value="cancelled" :selected="selectedHarvestPlan.status === 'cancelled'">CANCELLED</option></select></div><input type="text" name="grade" :value="selectedHarvestPlan.grade" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs"><textarea name="notes" rows="2" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" :value="selectedHarvestPlan.notes || ''"></textarea><div class="flex justify-end gap-2"><button type="button" @click="editHarvestPlanModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold border border-line">Batal</button><button type="submit" :disabled="loading" class="px-5 py-2 rounded-xl text-xs font-semibold text-white bg-brand disabled:opacity-60"><span x-text="loading ? 'Memproses...' : 'Simpan'"></span></button></div></form></template></div></div></div>

</body>
</html>
