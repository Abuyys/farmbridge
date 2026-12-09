@php
    $buyerBusinessName = $currentUser?->buyerProfile?->business_name ?: ($currentUser?->name ?? 'Pembeli');
    $buyerCity = $currentUser?->buyerProfile?->city;
    $initials = collect(explode(' ', trim($buyerBusinessName)))
        ->filter()
        ->take(2)
        ->map(fn($w) => strtoupper(mb_substr($w, 0, 1)))
        ->implode('') ?: 'FB';

    $totalPayments = isset($myPayments) ? $myPayments->sum('amount') : 0;
    $totalRefunds = isset($myRefunds) ? $myRefunds->sum('amount') : 0;
    $cartCount = isset($cartItems) ? $cartItems->count() : 0;

    $shippedDirectOrder = null;
    $shippedDirectItem = null;
    $packingDirectOrder = null;
    $packingDirectItem = null;

    if (isset($myOrders)) {
        foreach ($myOrders as $ord) {
            foreach ($ord->items as $it) {
                if (!$shippedDirectItem && $it->status === 'shipped') {
                    $shippedDirectOrder = $ord;
                    $shippedDirectItem = $it;
                }
                if (!$packingDirectItem && $it->status === 'packing') {
                    $packingDirectOrder = $ord;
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

    $hasActiveMarketFilters = !empty($filters['q']) || !empty($filters['commodity']) || !empty($filters['grade']) || (($filters['sort'] ?? 'latest') !== 'latest');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FarmBridge — Pembeli</title>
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
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">
    <style>
        .material-symbols-outlined { display: inline-block; width: 1em; height: 1em; line-height: 1 !important; box-sizing: content-box; overflow: hidden; white-space: nowrap; direction: ltr; vertical-align: middle; }
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="bg-ground text-ink font-body antialiased"
      x-data="{
          activeTab: '{{ $initialTab ?? session('active_tab', 'marketplace') }}',
          mobileMenu: false,
          showFilterPanel: false,
          selectedDemandView: null,
          showCollectiveGuide: false,
          showDemoTools: false,
          profileMenu: false,
          buyModal: false,
          cartModal: false,
          newDemandModal: false,
          selectedProduct: null,
          buyQty: 10,
          deliveryAddress: @js($currentUser?->buyerProfile?->address ?? 'Jl. Merdeka No. 10, Bandung')
      }">
    <div class="min-h-screen flex flex-col">

        <!-- Top Navbar (1 Baris + Hamburger di HP) -->
        <header class="bg-brand text-white sticky top-0 z-40 shadow-sm">
            <div class="max-w-[1400px] mx-auto px-4 sm:px-6 py-3 flex items-center justify-between gap-4">
                <a href="{{ route('farmbridge.index') }}" class="flex items-center gap-3 shrink-0">
                    <div class="w-10 h-10 rounded-full bg-white text-brand flex items-center justify-center shadow-sm">
                        <span class="material-symbols-outlined text-2xl" style="font-variation-settings: 'FILL' 1;">eco</span>
                    </div>
                    <div>
                        <div class="font-display font-extrabold text-xl leading-none tracking-tight">FarmBridge</div>
                        <div class="text-[11px] text-white/90 mt-0.5 hidden sm:block">
                            {{ $buyerBusinessName }}@if($buyerCity) · {{ $buyerCity }}@endif
                        </div>
                    </div>
                </a>

                <nav class="hidden lg:flex items-center gap-1">
                    <button type="button" @click="activeTab = 'marketplace'"
                            :class="activeTab === 'marketplace' ? 'bg-white text-brand shadow-xs' : 'text-white/90 hover:bg-white/15 hover:text-white'"
                            class="px-3.5 py-2 rounded-full text-xs font-bold transition-colors cursor-pointer">
                        Marketplace
                    </button>
                    <button type="button" @click="activeTab = 'collective'; selectedDemandView = null"
                            :class="activeTab === 'collective' ? 'bg-white text-brand shadow-xs' : 'text-white/90 hover:bg-white/15 hover:text-white'"
                            class="px-3.5 py-2 rounded-full text-xs font-bold transition-colors cursor-pointer">
                        Permintaan Kolektif
                    </button>
                    <button type="button" @click="activeTab = 'smart_matching'"
                            :class="activeTab === 'smart_matching' ? 'bg-white text-brand shadow-xs' : 'text-white/90 hover:bg-white/15 hover:text-white'"
                            class="px-3.5 py-2 rounded-full text-xs font-bold transition-colors cursor-pointer">
                        Smart Matching
                    </button>
                    <button type="button" @click="activeTab = 'prices'"
                            :class="activeTab === 'prices' ? 'bg-white text-brand shadow-xs' : 'text-white/90 hover:bg-white/15 hover:text-white'"
                            class="px-3.5 py-2 rounded-full text-xs font-bold transition-colors cursor-pointer">
                        Harga Acuan
                    </button>
                    <button type="button" @click="activeTab = 'my_activity'"
                            :class="activeTab === 'my_activity' ? 'bg-white text-brand shadow-xs' : 'text-white/90 hover:bg-white/15 hover:text-white'"
                            class="px-3.5 py-2 rounded-full text-xs font-bold transition-colors cursor-pointer">
                        Riwayat Transaksi
                    </button>
                </nav>

                <div class="flex items-center gap-2 shrink-0">
                    <button type="button" @click="cartModal = true"
                            class="inline-flex items-center gap-1.5 bg-white hover:bg-brand-soft text-brand text-xs font-bold px-3.5 py-2 rounded-full shadow-sm transition-colors cursor-pointer">
                        <span class="material-symbols-outlined text-lg">shopping_cart</span>
                        <span class="hidden sm:inline">Keranjang</span>
                        <span class="px-1.5 py-0.5 rounded-full bg-brand text-white text-[10px] font-mono">{{ $cartCount }}</span>
                    </button>

                    <div class="relative hidden lg:block" @click.outside="profileMenu = false">
                        <button type="button" @click="profileMenu = !profileMenu"
                                class="w-10 h-10 rounded-full bg-white text-brand font-extrabold text-sm flex items-center justify-center shadow-sm hover:bg-brand-soft transition-colors cursor-pointer">
                            {{ $initials }}
                        </button>
                        <div x-show="profileMenu" x-cloak x-transition
                             class="absolute right-0 mt-2 w-52 bg-surface text-ink rounded-2xl border border-line shadow-xl py-2 z-50">
                            <div class="px-4 py-2 border-b border-line">
                                <div class="font-display font-bold text-xs text-ink truncate">{{ $currentUser->name }}</div>
                                <div class="text-[11px] text-ink-muted truncate">{{ $currentUser->email }}</div>
                            </div>
                            <a href="{{ route('profile.edit') }}" class="flex items-center gap-2 px-4 py-2 text-xs font-semibold text-ink hover:bg-ground">
                                <span class="material-symbols-outlined text-base text-ink-muted">store</span>
                                <span>Profil Usaha</span>
                            </a>
                            <button type="button" @click="activeTab = 'my_activity'; profileMenu = false" class="w-full flex items-center gap-2 px-4 py-2 text-xs font-semibold text-ink hover:bg-ground text-left">
                                <span class="material-symbols-outlined text-base text-ink-muted">receipt_long</span>
                                <span>Riwayat &amp; Akad</span>
                            </button>
                            <div class="border-t border-line mt-1 pt-1">
                                <form action="{{ route('logout') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="w-full flex items-center gap-2 px-4 py-2 text-xs font-bold text-coral hover:bg-coral-soft text-left">
                                        <span class="material-symbols-outlined text-base">logout</span>
                                        <span>Keluar</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <button type="button" @click="mobileMenu = !mobileMenu"
                            class="lg:hidden w-10 h-10 rounded-xl bg-white/15 hover:bg-white/25 text-white flex items-center justify-center" aria-label="Menu">
                        <svg x-show="!mobileMenu" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                        </svg>
                        <svg x-show="mobileMenu" x-cloak class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Mobile Hamburger Drawer -->
            <div x-show="mobileMenu" x-cloak x-transition class="lg:hidden bg-brand-hover border-t border-white/15 px-4 py-3 space-y-1.5">
                <button type="button" @click="activeTab = 'marketplace'; mobileMenu = false" :class="activeTab === 'marketplace' ? 'bg-white text-brand' : 'text-white'" class="w-full text-left px-3.5 py-2 rounded-xl text-xs font-bold">Marketplace</button>
                <button type="button" @click="activeTab = 'collective'; selectedDemandView = null; mobileMenu = false" :class="activeTab === 'collective' ? 'bg-white text-brand' : 'text-white'" class="w-full text-left px-3.5 py-2 rounded-xl text-xs font-bold">Permintaan Kolektif</button>
                <button type="button" @click="activeTab = 'smart_matching'; mobileMenu = false" :class="activeTab === 'smart_matching' ? 'bg-white text-brand' : 'text-white'" class="w-full text-left px-3.5 py-2 rounded-xl text-xs font-bold">Smart Matching</button>
                <button type="button" @click="activeTab = 'prices'; mobileMenu = false" :class="activeTab === 'prices' ? 'bg-white text-brand' : 'text-white'" class="w-full text-left px-3.5 py-2 rounded-xl text-xs font-bold">Harga Acuan</button>
                <button type="button" @click="activeTab = 'my_activity'; mobileMenu = false" :class="activeTab === 'my_activity' ? 'bg-white text-brand' : 'text-white'" class="w-full text-left px-3.5 py-2 rounded-xl text-xs font-bold">Riwayat Transaksi</button>
                <div class="pt-2 border-t border-white/15 grid grid-cols-2 gap-2">
                    <a href="{{ route('profile.edit') }}" class="text-center px-3 py-2 rounded-xl bg-white/15 text-white text-xs font-bold">Profil Usaha</a>
                    <form action="{{ route('logout') }}" method="POST">@csrf<button type="submit" class="w-full px-3 py-2 rounded-xl bg-coral text-white text-xs font-bold">Keluar</button></form>
                </div>
            </div>
        </header>

        <!-- Flash Alerts -->
        <div class="max-w-[1400px] w-full mx-auto px-4 sm:px-6 pt-4 space-y-2.5 empty:hidden">
            @if(session('success'))
                <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 4500)" x-show="show" x-transition
                     class="p-3.5 rounded-2xl bg-brand text-white shadow-sm flex items-center justify-between gap-3 text-xs sm:text-sm font-semibold">
                    <span>{{ session('success') }}</span>
                    <button type="button" @click="show = false" class="text-white/80 hover:text-white font-bold">&times;</button>
                </div>
            @endif
            @if(session('error'))
                <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 4500)" x-show="show" x-transition
                     class="p-3.5 rounded-2xl bg-coral text-white shadow-sm flex items-center justify-between gap-3 text-xs sm:text-sm font-semibold">
                    <span>{{ session('error') }}</span>
                    <button type="button" @click="show = false" class="text-white/80 hover:text-white font-bold">&times;</button>
                </div>
            @endif
            @if($errors->any())
                <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 5500)" x-show="show" x-transition
                     class="p-3.5 rounded-2xl bg-coral-soft border border-coral/30 text-coral text-xs flex items-start justify-between gap-3">
                    <ul class="list-disc list-inside">@foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul>
                    <button type="button" @click="show = false" class="font-bold">&times;</button>
                </div>
            @endif
            @if($currentUser && !$currentUser->hasCompleteProfile())
                <div class="p-3.5 rounded-2xl bg-wallet-soft border border-wallet/20 text-wallet flex items-center justify-between gap-3 text-xs">
                    <span class="font-semibold">Lengkapi alamat pengiriman usaha Anda agar transaksi berjalan lancar.</span>
                    <a href="{{ route('profile.edit') }}" class="px-3.5 py-1.5 rounded-full bg-wallet text-white font-bold shrink-0">Lengkapi Profil</a>
                </div>
            @endif
            @if(isset($newlyClosedDemands) && count($newlyClosedDemands) > 0)
                <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 5500)" x-show="show" x-transition
                     class="p-3.5 rounded-2xl bg-wallet text-white shadow-sm flex items-center justify-between gap-3 text-xs">
                    <span><strong>{{ count($newlyClosedDemands) }}</strong> permintaan kolektif ditutup otomatis. Dana sisa telah dikembalikan.</span>
                    <button type="button" @click="show = false" class="font-bold">&times;</button>
                </div>
            @endif
        </div>

        <main class="flex-1 max-w-[1400px] w-full mx-auto px-4 sm:px-6 py-5 space-y-5">

            <!-- Hero Ringkas + Escrow (Tanpa Menu Fitur) -->
            <section class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
                <div class="lg:col-span-7 bg-gradient-to-br from-emerald-900 via-brand to-teal-900 text-white rounded-3xl p-6 flex flex-col justify-between gap-4 shadow-sm relative overflow-hidden">
                    <svg class="absolute inset-0 w-full h-full opacity-[0.06] pointer-events-none" xmlns="http://www.w3.org/2000/svg">
                        <defs><pattern id="buyer-hero-dots" width="24" height="24" patternUnits="userSpaceOnUse"><circle cx="2" cy="2" r="1.5" fill="currentColor" /></pattern></defs>
                        <rect width="100%" height="100%" fill="url(#buyer-hero-dots)" />
                    </svg>
                    <div class="absolute -top-20 -right-16 w-64 h-64 rounded-full bg-brand-bright/25 blur-3xl pointer-events-none"></div>

                    <div class="relative z-10 space-y-1.5">
                        <h1 class="font-display font-extrabold text-2xl sm:text-3xl leading-tight tracking-tight">
                            Panen Segar Langsung Kebun, Eceran hingga Partai Besar
                        </h1>
                        <p class="text-xs sm:text-sm text-white/85 max-w-xl">
                            Belanja cepat dari petani mitra atau buka permintaan kolektif dengan harga acuan pasar.
                        </p>
                    </div>

                    <div class="relative z-10 flex flex-wrap items-center gap-2.5">
                        <button type="button" @click="activeTab = 'marketplace'; $nextTick(() => document.getElementById('buyer-catalog')?.scrollIntoView({ behavior: 'smooth' }))"
                                class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-white hover:bg-brand-soft text-brand font-bold text-xs shadow-sm transition-all active:scale-[0.98] cursor-pointer">
                            <span class="material-symbols-outlined text-base">storefront</span>
                            <span>Belanja Sekarang</span>
                        </button>
                        <button type="button" @click="newDemandModal = true"
                                class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-wallet hover:opacity-95 text-white font-bold text-xs shadow-sm transition-all active:scale-[0.98] cursor-pointer">
                            <span class="material-symbols-outlined text-base">add_circle</span>
                            <span>+ Buat Permintaan Kolektif</span>
                        </button>
                    </div>
                </div>

                <div class="lg:col-span-5 bg-gradient-to-br from-wallet to-sky-900 text-white rounded-3xl p-5 flex flex-col justify-between gap-4 shadow-sm relative overflow-hidden">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-xl">account_balance_wallet</span>
                            <span class="font-display font-bold text-sm">Escrow &amp; Pengembalian Dana</span>
                        </div>
                        <span class="text-[11px] font-semibold bg-white text-wallet px-2.5 py-0.5 rounded-full">Terlindungi</span>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="bg-white rounded-2xl p-3.5 text-ink">
                            <div class="text-[11px] font-semibold text-ink-muted">Escrow Berjalan</div>
                            <div class="font-display font-extrabold text-lg text-ink mt-0.5 tabular-nums">
                                Rp {{ number_format($totalPayments, 0, ',', '.') }}
                            </div>
                        </div>
                        <div class="bg-white/15 rounded-2xl p-3.5 text-white">
                            <div class="text-[11px] font-semibold text-white">Dana Kembali</div>
                            <div class="font-display font-extrabold text-lg mt-0.5 tabular-nums">
                                Rp {{ number_format($totalRefunds, 0, ',', '.') }}
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-between text-xs font-semibold">
                        <button type="button" @click="newDemandModal = true" class="hover:underline cursor-pointer">+ Buat Kolektif</button>
                        <button type="button" @click="activeTab = 'my_activity'" class="hover:underline cursor-pointer">Riwayat &amp; Akad</button>
                        <button type="button" @click="activeTab = 'my_activity'; $nextTick(() => document.getElementById('buyer-refund-section')?.scrollIntoView({ behavior: 'smooth' }))" class="hover:underline cursor-pointer">Cek Refund</button>
                    </div>
                </div>
            </section>

            <!-- 2 Highlight Status Cards -->
            <section class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @if($shippedDirectItem && $shippedDirectOrder)
                    <div class="bg-surface rounded-3xl border border-line p-4 sm:p-5 flex items-center justify-between gap-4">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-11 h-11 rounded-2xl bg-brand-soft text-brand flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-2xl">local_shipping</span>
                            </div>
                            <div class="min-w-0">
                                <div class="text-[11px] font-bold text-brand">Dikirim · #{{ $shippedDirectOrder->order_code }}</div>
                                <div class="font-display font-bold text-sm text-ink truncate">
                                    {{ $shippedDirectItem->productListing->title ?? 'Panen' }} ({{ number_format($shippedDirectItem->quantity, 0, ',', '.') }} {{ $shippedDirectItem->productListing->commodity->unit ?? 'kg' }})
                                </div>
                            </div>
                        </div>
                        <form action="{{ route('farmbridge.confirm-order-receipt') }}" method="POST" class="shrink-0" x-data="{ loading: false }" @submit="loading = true">
                            @csrf
                            <input type="hidden" name="order_item_id" value="{{ $shippedDirectItem->id }}">
                            <button type="submit" :disabled="loading" class="bg-brand hover:bg-brand-hover text-white text-xs font-semibold px-4 py-2 rounded-xl shadow-sm transition-all active:scale-[0.98] cursor-pointer disabled:opacity-60">
                                <span x-text="loading ? 'Memproses...' : 'Sudah Diterima'"></span>
                            </button>
                        </form>
                    </div>
                @elseif($shippedCollectiveItem && $shippedCollectiveDemand)
                    <div class="bg-surface rounded-3xl border border-line p-4 sm:p-5 flex items-center justify-between gap-4">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-11 h-11 rounded-2xl bg-brand-soft text-brand flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-2xl">local_shipping</span>
                            </div>
                            <div class="min-w-0">
                                <div class="text-[11px] font-bold text-brand">Kolektif Dikirim · #COL-{{ str_pad($shippedCollectiveDemand->id, 3, '0', STR_PAD_LEFT) }}</div>
                                <div class="font-display font-bold text-sm text-ink truncate">
                                    {{ $shippedCollectiveDemand->commodity->name ?? 'Komoditas' }} ({{ number_format($shippedCollectiveItem->contributed_quantity, 0, ',', '.') }} {{ $shippedCollectiveDemand->commodity->unit ?? 'kg' }})
                                </div>
                            </div>
                        </div>
                        <form action="{{ route('farmbridge.confirm-receipt') }}" method="POST" class="shrink-0" x-data="{ loading: false }" @submit="loading = true">
                            @csrf
                            <input type="hidden" name="item_id" value="{{ $shippedCollectiveItem->id }}">
                            <button type="submit" :disabled="loading" class="bg-brand hover:bg-brand-hover text-white text-xs font-semibold px-4 py-2 rounded-xl shadow-sm transition-all active:scale-[0.98] cursor-pointer disabled:opacity-60">
                                <span x-text="loading ? 'Memproses...' : 'Sudah Diterima'"></span>
                            </button>
                        </form>
                    </div>
                @elseif($packingDirectItem && $packingDirectOrder)
                    <div class="bg-surface rounded-3xl border border-line p-4 sm:p-5 flex items-center justify-between gap-4">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-11 h-11 rounded-2xl bg-amber-soft text-amber flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-2xl">inventory_2</span>
                            </div>
                            <div class="min-w-0">
                                <div class="text-[11px] font-bold text-amber">Dikemas · #{{ $packingDirectOrder->order_code }}</div>
                                <div class="font-display font-bold text-sm text-ink truncate">{{ $packingDirectItem->productListing->title ?? 'Hasil Panen' }}</div>
                            </div>
                        </div>
                        <button type="button" @click="activeTab = 'my_activity'" class="bg-white hover:bg-slate-50 text-ink border border-line text-xs font-semibold px-4 py-2 rounded-xl shrink-0 cursor-pointer">
                            Lacak Kiriman
                        </button>
                    </div>
                @else
                    <div class="bg-surface rounded-3xl border border-line p-4 sm:p-5 flex items-center justify-between gap-4">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-11 h-11 rounded-2xl bg-brand-soft text-brand flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-2xl">local_shipping</span>
                            </div>
                            <div class="min-w-0">
                                <div class="text-[11px] font-bold text-brand">Status Pengiriman</div>
                                <div class="font-display font-bold text-sm text-ink truncate">Belum ada kiriman aktif</div>
                            </div>
                        </div>
                        <button type="button" @click="activeTab = 'my_activity'" class="bg-white hover:bg-slate-50 text-ink border border-line text-xs font-semibold px-4 py-2 rounded-xl shrink-0 cursor-pointer">
                            Riwayat
                        </button>
                    </div>
                @endif

                @if($highlightDemand)
                    <div class="bg-surface rounded-3xl border border-line p-4 sm:p-5 flex items-center justify-between gap-4">
                        <div class="flex items-center gap-3 flex-1 min-w-0">
                            <div class="w-11 h-11 rounded-2xl bg-violet-soft text-violet flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-2xl">auto_awesome</span>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="text-[11px] font-bold text-violet">
                                    Kolektif #{{ $highlightDemand->id }} · {{ number_format($highlightDemand->fulfilled_quantity, 0, ',', '.') }}/{{ number_format($highlightDemand->required_quantity, 0, ',', '.') }} {{ $highlightDemand->commodity->unit ?? 'kg' }}
                                </div>
                                <div class="font-display font-bold text-sm text-ink truncate">
                                    {{ $highlightDemand->commodity->name ?? 'Komoditas' }} · Rp {{ number_format($highlightDemand->buyer_price, 0, ',', '.') }}/{{ $highlightDemand->commodity->unit ?? 'kg' }}
                                </div>
                                <div class="w-full h-1.5 bg-ground rounded-full mt-1.5 overflow-hidden">
                                    <div class="h-full bg-brand-bright rounded-full" style="width: {{ $highlightPercent }}%"></div>
                                </div>
                            </div>
                        </div>
                        <button type="button" @click="activeTab = 'collective'; selectedDemandView = {{ $highlightDemand->id }}"
                                class="bg-violet-soft hover:bg-violet/20 text-violet text-xs font-bold px-4 py-2 rounded-xl shrink-0 cursor-pointer">
                            Lihat Detail
                        </button>
                    </div>
                @else
                    <div class="bg-surface rounded-3xl border border-line p-4 sm:p-5 flex items-center justify-between gap-4">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-11 h-11 rounded-2xl bg-violet-soft text-violet flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-2xl">auto_awesome</span>
                            </div>
                            <div class="min-w-0">
                                <div class="text-[11px] font-bold text-violet">Pasokan Kolektif</div>
                                <div class="font-display font-bold text-sm text-ink truncate">Belum ada permintaan aktif</div>
                            </div>
                        </div>
                        <button type="button" @click="newDemandModal = true" class="bg-violet-soft hover:bg-violet/20 text-violet text-xs font-bold px-4 py-2 rounded-xl shrink-0 cursor-pointer">
                            + Buat
                        </button>
                    </div>
                @endif
            </section>

            <!-- ========================================== -->
            <!-- TAB 1: MARKETPLACE + SIDEBAR FILTER KATALOG -->
            <!-- ========================================== -->
            <section id="buyer-catalog" x-show="activeTab === 'marketplace'" x-transition class="space-y-4">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="font-display font-extrabold text-xl text-ink">Hasil Panen Segar</h2>
                    <div class="flex items-center gap-2">
                        <button type="button" @click="showFilterPanel = !showFilterPanel"
                                class="lg:hidden inline-flex items-center gap-1.5 text-xs font-bold text-ink bg-surface border border-line px-3.5 py-2 rounded-full">
                            <span class="material-symbols-outlined text-base">tune</span>
                            <span>Filter</span>
                        </button>
                        @if($hasActiveMarketFilters)
                            <a href="{{ route('farmbridge.index', ['tab' => 'marketplace']) }}" class="text-xs font-bold text-brand bg-brand-soft px-3.5 py-2 rounded-full">Reset</a>
                        @endif
                    </div>
                </div>

                <div class="flex flex-col lg:flex-row gap-6 items-start">
                    <!-- Sidebar Filter Katalog -->
                    <aside :class="showFilterPanel ? 'block' : 'hidden lg:block'" class="w-full lg:w-60 shrink-0">
                        <form action="{{ route('farmbridge.index') }}" method="GET" class="bg-surface rounded-3xl border border-line p-5 space-y-4 lg:sticky lg:top-20">
                            <input type="hidden" name="tab" value="marketplace">
                            <div class="flex items-center justify-between">
                                <h3 class="font-display font-bold text-sm text-ink">Filter Katalog</h3>
                                @if($hasActiveMarketFilters)
                                    <a href="{{ route('farmbridge.index', ['tab' => 'marketplace']) }}" class="text-[11px] font-bold text-brand hover:underline">Reset</a>
                                @endif
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-ink-muted uppercase mb-1">Cari Produk / Petani</label>
                                <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cabai, Lembang..." class="w-full px-3 py-2 rounded-xl border border-line text-xs text-ink">
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-ink-muted uppercase mb-1">Komoditas</label>
                                <select name="commodity" class="w-full px-3 py-2 rounded-xl border border-line text-xs text-ink">
                                    <option value="">Semua Komoditas</option>
                                    @foreach($commodities as $c)
                                        <option value="{{ $c->id }}" {{ (string)($filters['commodity'] ?? '') === (string)$c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-ink-muted uppercase mb-1">Grade</label>
                                <input type="text" name="grade" value="{{ $filters['grade'] ?? '' }}" placeholder="Grade A" class="w-full px-3 py-2 rounded-xl border border-line text-xs text-ink">
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-ink-muted uppercase mb-1">Urutkan</label>
                                <select name="sort" class="w-full px-3 py-2 rounded-xl border border-line text-xs text-ink">
                                    <option value="latest" {{ ($filters['sort'] ?? 'latest') === 'latest' ? 'selected' : '' }}>Terbaru</option>
                                    <option value="price_asc" {{ ($filters['sort'] ?? '') === 'price_asc' ? 'selected' : '' }}>Harga Termurah</option>
                                    <option value="price_desc" {{ ($filters['sort'] ?? '') === 'price_desc' ? 'selected' : '' }}>Harga Termahal</option>
                                </select>
                            </div>
                            <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-brand hover:bg-brand-hover text-white font-semibold text-xs shadow-sm cursor-pointer">
                                Terapkan
                            </button>
                        </form>
                    </aside>

                    <!-- 4-Column Product Grid -->
                    <div class="flex-1 w-full grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 items-stretch">
                        @forelse($products as $prod)
                            <article class="group bg-surface rounded-3xl border border-line overflow-hidden flex flex-col hover:-translate-y-1 hover:shadow-lg transition-all duration-300">
                                <div class="relative aspect-[4/3] bg-ground overflow-hidden">
                                    @if($prod->image_path)
                                        <img src="{{ asset($prod->image_path) }}" alt="{{ $prod->title }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                                    @else
                                        <div class="w-full h-full bg-gradient-to-br from-brand-soft via-emerald-50 to-wallet-soft flex flex-col items-center justify-center text-brand">
                                            <svg class="w-10 h-10" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 21c-4.97 0-9-4.03-9-9 0-4.97 4.03-9 9-9 4.97 0 9 4.03 9 9 0 1.66-.45 3.22-1.24 4.56M12 21c0-4.5 3.5-8 8-8M12 21V9" />
                                            </svg>
                                            <span class="text-xs font-bold mt-1.5">{{ $prod->commodity->name }}</span>
                                        </div>
                                    @endif
                                    <span class="absolute top-3 left-3 bg-surface/95 text-brand text-[11px] font-bold px-2.5 py-1 rounded-full">{{ $prod->commodity->name }}</span>
                                    <span class="absolute top-3 right-3 bg-brand text-white text-[11px] font-bold px-2.5 py-1 rounded-full">{{ $prod->grade ?? 'Grade A' }}</span>
                                    <span class="absolute bottom-3 left-3 bg-surface text-ink text-[11px] font-bold px-2.5 py-1 rounded-full shadow-xs">
                                        {{ $prod->farmer->farmerProfile->city ?? 'Bandung Barat' }}
                                    </span>
                                </div>

                                <div class="p-4 flex-1 flex flex-col justify-between gap-3">
                                    <div>
                                        <div class="flex items-center justify-between text-xs">
                                            <span class="text-ink-muted truncate">{{ $prod->farmer->farmerProfile->farm_name ?? $prod->farmer->name ?? 'Petani' }}</span>
                                            <span class="font-semibold text-ink-muted tabular-nums shrink-0">{{ number_format($prod->available_quantity, 0, ',', '.') }} {{ $prod->commodity->unit }}</span>
                                        </div>
                                        <h3 class="font-display font-bold text-sm sm:text-base text-ink mt-1 line-clamp-2">{{ $prod->title }}</h3>
                                    </div>

                                    <div class="pt-2.5 border-t border-line space-y-2.5">
                                        <div class="font-display font-extrabold text-base text-ink tabular-nums">
                                            Rp {{ number_format($prod->price_per_unit, 0, ',', '.') }}<span class="text-xs font-normal text-ink-muted">/{{ $prod->commodity->unit }}</span>
                                        </div>
                                        @if($prod->available_quantity <= 0)
                                            <button type="button" disabled class="w-full py-2 rounded-xl text-xs font-semibold bg-ground text-ink-muted cursor-not-allowed">Habis Terjual</button>
                                        @else
                                            <div class="grid grid-cols-2 gap-1.5">
                                                <form action="{{ route('farmbridge.cart.add') }}" method="POST" x-data="{ loading: false }" @submit="loading = true">
                                                    @csrf
                                                    <input type="hidden" name="product_id" value="{{ $prod->id }}">
                                                    <input type="hidden" name="quantity" value="1">
                                                    <button type="submit" :disabled="loading"
                                                            class="w-full py-2 px-2 rounded-xl text-xs font-semibold bg-white hover:bg-brand-soft text-brand border border-brand/30 transition-all active:scale-[0.98] cursor-pointer disabled:opacity-60">
                                                        <span x-text="loading ? '...' : '+ Keranjang'"></span>
                                                    </button>
                                                </form>
                                                <button type="button"
                                                        @click="selectedProduct = {{ $prod }}; buyQty = Math.min(10, {{ (int) $prod->available_quantity }}); buyModal = true"
                                                        class="w-full py-2 px-2 rounded-xl text-xs font-semibold bg-brand hover:bg-brand-hover text-white shadow-sm transition-all active:scale-[0.98] cursor-pointer">
                                                    Beli Langsung
                                                </button>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </article>
                        @empty
                            <div class="sm:col-span-2 lg:col-span-3 xl:col-span-4 p-12 text-center bg-surface rounded-3xl border border-line space-y-3">
                                <p class="text-sm font-bold text-ink">Belum ada produk panen yang sesuai</p>
                                @if($hasActiveMarketFilters)
                                    <a href="{{ route('farmbridge.index', ['tab' => 'marketplace']) }}" class="inline-block px-5 py-2 rounded-xl bg-brand text-white text-xs font-semibold">Reset Filter</a>
                                @endif
                            </div>
                        @endforelse
                    </div>
                </div>
            </section>

            <!-- ========================================== -->
            <!-- TAB 2: PERMINTAAN KOLEKTIF (MASTER-DETAIL) -->
            <!-- ========================================== -->
            <section x-show="activeTab === 'collective'" x-cloak x-transition class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <h2 class="font-display font-extrabold text-xl text-ink">Permintaan Kolektif</h2>
                        <button type="button" @click="showCollectiveGuide = !showCollectiveGuide"
                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-surface border border-line text-[11px] font-bold text-ink-muted hover:text-brand cursor-pointer">
                            <span class="material-symbols-outlined text-sm">help</span>
                            <span>Panduan</span>
                        </button>
                    </div>
                    <button type="button" @click="newDemandModal = true"
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-wallet hover:opacity-90 text-white font-semibold text-xs shadow-sm cursor-pointer">
                        <span>+ Buat Permintaan</span>
                    </button>
                </div>

                <!-- Panduan Ringkas (Tersembunyi secara default) -->
                <div x-show="showCollectiveGuide" x-cloak x-transition class="bg-surface border border-line rounded-3xl p-4 grid grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                    <div class="bg-ground p-3 rounded-2xl"><strong class="text-ink block">1. Petani Pasok</strong><span class="text-ink-muted text-[11px]">Masuk status Dikemas.</span></div>
                    <div class="bg-ground p-3 rounded-2xl"><strong class="text-ink block">2. Kirim Panen</strong><span class="text-ink-muted text-[11px]">Petani kirim sebelum batas waktu.</span></div>
                    <div class="bg-ground p-3 rounded-2xl"><strong class="text-ink block">3. Konfirmasi</strong><span class="text-ink-muted text-[11px]">Pembeli klik Sudah Diterima.</span></div>
                    <div class="bg-ground p-3 rounded-2xl"><strong class="text-ink block">4. Dana Cair / Refund</strong><span class="text-ink-muted text-[11px]">Dana cair ke petani atau refund otomatis.</span></div>
                </div>

                <!-- MASTER VIEW: Daftar Ringkas (4 Info Inti per Kartu) -->
                <div x-show="selectedDemandView === null" class="space-y-4">
                    <form action="{{ route('farmbridge.index') }}" method="GET" class="bg-surface p-3.5 rounded-2xl border border-line grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5 items-center">
                        <input type="hidden" name="tab" value="collective">
                        <input type="text" name="cq" value="{{ $filters['cq'] ?? '' }}" placeholder="Cari komoditas / kota..." class="lg:col-span-2 px-3.5 py-2 rounded-xl border border-line text-xs text-ink">
                        <select name="c_commodity" class="px-3 py-2 rounded-xl border border-line text-xs text-ink">
                            <option value="">Semua Komoditas</option>
                            @foreach($commodities as $c)
                                <option value="{{ $c->id }}" {{ (string)($filters['c_commodity'] ?? '') === (string)$c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                            @endforeach
                        </select>
                        <select name="c_status" class="px-3 py-2 rounded-xl border border-line text-xs text-ink">
                            <option value="">Semua Status</option>
                            <option value="open" {{ ($filters['c_status'] ?? '') === 'open' ? 'selected' : '' }}>Terbuka</option>
                            <option value="partially_fulfilled" {{ ($filters['c_status'] ?? '') === 'partially_fulfilled' ? 'selected' : '' }}>Sebagian</option>
                            <option value="fulfilled" {{ ($filters['c_status'] ?? '') === 'fulfilled' ? 'selected' : '' }}>Terpenuhi</option>
                            <option value="expired" {{ ($filters['c_status'] ?? '') === 'expired' ? 'selected' : '' }}>Berakhir</option>
                        </select>
                        <div class="flex items-center gap-2">
                            <button type="submit" class="flex-1 px-4 py-2 rounded-xl bg-wallet text-white font-semibold text-xs cursor-pointer">Filter</button>
                            @if(!empty($filters['cq']) || !empty($filters['c_commodity']) || !empty($filters['c_status']))
                                <a href="{{ route('farmbridge.index', ['tab' => 'collective']) }}" class="px-3 py-2 rounded-xl bg-ground text-ink font-semibold text-xs">Reset</a>
                            @endif
                        </div>
                    </form>

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        @forelse($demands as $demand)
                            @php
                                $percent = $demand->required_quantity > 0 ? min(100, round(($demand->fulfilled_quantity / $demand->required_quantity) * 100)) : 0;
                                $daysToDeadline = $demand->deadline_at ? (int) now()->diffInDays($demand->deadline_at, false) : null;
                                $shortStatus = match($demand->status) {
                                    'open' => 'Terbuka',
                                    'partially_fulfilled' => 'Sebagian',
                                    'fulfilled' => 'Terpenuhi',
                                    'expired' => 'Berakhir',
                                    default => ucfirst($demand->status),
                                };
                                $statusPill = match($demand->status) {
                                    'fulfilled' => 'bg-brand-soft text-brand',
                                    'expired' => 'bg-ground text-ink-muted',
                                    default => 'bg-amber-soft text-amber',
                                };
                            @endphp
                            <div class="bg-surface rounded-3xl border border-line p-5 flex flex-col justify-between gap-4 hover:shadow-md transition-shadow">
                                <div class="space-y-2.5">
                                    <!-- 1. Komoditas + Grade + Status -->
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-wallet-soft text-wallet truncate">
                                            {{ $demand->commodity->name }} · {{ $demand->required_grade ?? 'Grade A' }}
                                        </span>
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold shrink-0 {{ $statusPill }}">{{ $shortStatus }}</span>
                                    </div>

                                    <!-- 2. Pembeli & Kota Tujuan -->
                                    <div>
                                        <div class="font-display font-bold text-base text-ink">
                                            {{ number_format($demand->required_quantity, 0, ',', '.') }} {{ $demand->commodity->unit }} {{ $demand->commodity->name }}
                                        </div>
                                        <div class="text-xs text-ink-muted mt-0.5 truncate">
                                            {{ $demand->buyer->name ?? 'Pembeli' }} · {{ $demand->delivery_location }}
                                        </div>
                                    </div>

                                    <!-- 3. Harga/satuan & Sisa Deadline -->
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

                                <!-- 4. Progress bar + Lihat Detail -->
                                <div class="space-y-3 pt-2 border-t border-line">
                                    <div>
                                        <div class="flex justify-between text-[11px] text-ink-muted mb-1 tabular-nums">
                                            <span class="font-bold text-ink">{{ $percent }}%</span>
                                            <span>{{ number_format($demand->fulfilled_quantity, 0, ',', '.') }} / {{ number_format($demand->required_quantity, 0, ',', '.') }} {{ $demand->commodity->unit }}</span>
                                        </div>
                                        <div class="w-full h-2.5 bg-ground rounded-full overflow-hidden">
                                            <div class="h-full bg-gradient-to-r from-brand to-brand-bright rounded-full" style="width: {{ $percent }}%"></div>
                                        </div>
                                    </div>

                                    <button type="button" @click="selectedDemandView = {{ $demand->id }}"
                                            class="w-full py-2 px-4 rounded-xl text-xs font-semibold bg-white hover:bg-ground text-ink border border-line transition-colors cursor-pointer">
                                        Lihat Detail
                                    </button>
                                </div>
                            </div>
                        @empty
                            <div class="md:col-span-2 lg:col-span-3 p-12 text-center bg-surface rounded-3xl border border-line space-y-3">
                                <p class="text-sm font-bold text-ink">Belum ada permintaan kolektif</p>
                                <button type="button" @click="newDemandModal = true" class="px-4 py-2 rounded-xl bg-wallet text-white text-xs font-semibold">+ Buat Permintaan</button>
                            </div>
                        @endforelse
                    </div>
                </div>

                <!-- DETAIL VIEW: Fokus 1 Permintaan -->
                @foreach($demands as $demand)
                    @php
                        $percent = $demand->required_quantity > 0 ? min(100, round(($demand->fulfilled_quantity / $demand->required_quantity) * 100)) : 0;
                        $remaining = max(0, $demand->required_quantity - $demand->fulfilled_quantity);
                        $isDemandOwner = $currentUser && ($demand->buyer_id === $currentUser->id);
                        $allItems = $demand->collectiveBatch ? $demand->collectiveBatch->items : collect();
                    @endphp
                    <div x-show="selectedDemandView === {{ $demand->id }}" x-cloak x-transition class="space-y-4">
                        <button type="button" @click="selectedDemandView = null"
                                class="inline-flex items-center gap-1.5 text-xs font-bold text-brand hover:underline cursor-pointer">
                            <span class="material-symbols-outlined text-base">arrow_back</span>
                            <span>Kembali ke Daftar</span>
                        </button>

                        <div class="bg-surface rounded-3xl border border-line p-6 space-y-5 shadow-sm">
                            <!-- Ringkasan Permintaan & Pembayaran Escrow -->
                            <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-6">
                                <div class="flex-1 space-y-3">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-wallet-soft text-wallet">{{ $demand->commodity->name }}</span>
                                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-ground text-ink">{{ $demand->required_grade ?? 'Grade A' }}</span>
                                        @if($demand->payment)
                                            <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-brand-soft text-brand">Escrow Terbayar ({{ $demand->payment->payment_reference }})</span>
                                        @else
                                            <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-coral-soft text-coral">Escrow Belum Dibayar</span>
                                        @endif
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
                                            <span class="font-bold text-ink">Terkumpul {{ $percent }}% ({{ number_format($demand->fulfilled_quantity, 0, ',', '.') }} / {{ number_format($demand->required_quantity, 0, ',', '.') }} {{ $demand->commodity->unit }})</span>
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

                                    @if($demand->payment && $demand->payment->refunds->count() > 0)
                                        <div class="p-3 rounded-xl bg-wallet-soft text-wallet text-xs">
                                            <strong class="block">Refund Diterbitkan</strong>
                                            <span>Rp {{ number_format($demand->payment->refunds->sum('amount'), 0, ',', '.') }}</span>
                                        </div>
                                    @endif

                                    @if($isDemandOwner)
                                        <div class="space-y-2 pt-2 border-t border-line">
                                            @if(in_array($demand->status, ['open', 'partially_fulfilled']) && $remaining > 0)
                                                <form action="{{ route('farmbridge.generate-matches') }}" method="POST">
                                                    @csrf
                                                    <input type="hidden" name="demand_id" value="{{ $demand->id }}">
                                                    <button type="submit" class="w-full py-2 px-3 rounded-xl font-semibold text-xs bg-violet-soft hover:bg-violet/20 text-violet cursor-pointer">
                                                        Cari Petani Cocok
                                                    </button>
                                                </form>
                                            @endif
                                            @if(!$demand->payment && in_array($demand->status, ['open', 'partially_fulfilled']))
                                                <form action="{{ route('farmbridge.pay-demand') }}" method="POST" x-data="{ loading: false }" @submit="loading = true">
                                                    @csrf
                                                    <input type="hidden" name="demand_id" value="{{ $demand->id }}">
                                                    <button type="submit" :disabled="loading" class="w-full py-2 px-3 rounded-xl font-semibold text-xs bg-wallet text-white cursor-pointer disabled:opacity-60">
                                                        <span x-text="loading ? 'Memproses...' : 'Bayar Escrow'"></span>
                                                    </button>
                                                </form>
                                            @elseif($demand->payment && in_array($demand->status, ['open', 'partially_fulfilled']))
                                                <form x-show="showDemoTools" x-cloak action="{{ route('farmbridge.simulate-deadline') }}" method="POST" class="space-y-1">
                                                    @csrf
                                                    <input type="hidden" name="demand_id" value="{{ $demand->id }}">
                                                    <div class="text-[10px] font-bold text-ink-muted text-center">Simulasi Demo</div>
                                                    <button type="submit" class="w-full py-2 px-3 rounded-lg font-semibold text-[11px] bg-slate-50 hover:bg-slate-100 text-slate-600 border border-dashed border-slate-300 cursor-pointer">
                                                        Simulasi Deadline Berakhir
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <!-- Lacak Kiriman (Stepper 4 Titik Visual per Petani) -->
                            <div class="pt-4 border-t border-line space-y-3">
                                <h4 class="font-display font-bold text-sm text-ink">Pasokan &amp; Lacak Kiriman Petani</h4>
                                @if($allItems->count() > 0)
                                    <div class="space-y-3">
                                        @foreach($allItems as $item)
                                            @php
                                                $isCancelled = in_array($item->status, ['cancelled', 'auto_cancelled']);
                                                $cStep = match($item->status) {
                                                    'accepted', 'packing' => 1,
                                                    'shipped' => 2,
                                                    'completed' => 4,
                                                    default => 1,
                                                };
                                                $cBadgeLabel = match($item->status) {
                                                    'accepted', 'packing' => 'Dikemas',
                                                    'shipped' => 'Dikirim',
                                                    'completed' => 'Selesai',
                                                    'auto_cancelled' => 'Auto-Batal',
                                                    'cancelled' => 'Dibatalkan',
                                                    default => ucfirst($item->status),
                                                };
                                                $cBadgeClass = match($item->status) {
                                                    'accepted', 'packing' => 'bg-amber-soft text-amber',
                                                    'shipped' => 'bg-wallet-soft text-wallet',
                                                    'completed' => 'bg-brand-soft text-brand',
                                                    'auto_cancelled' => 'bg-coral-soft text-coral',
                                                    default => 'bg-surface text-ink-muted border border-line',
                                                };
                                            @endphp
                                            <div class="p-4 rounded-2xl bg-ground border border-line space-y-3 text-xs">
                                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                                    <div class="flex flex-wrap items-center gap-2">
                                                        <strong class="text-sm text-ink">{{ $item->harvestPlan->farmer->name ?? 'Petani' }}</strong>
                                                        <span class="text-ink-muted">· {{ number_format($item->contributed_quantity, 0, ',', '.') }} {{ $demand->commodity->unit }}</span>
                                                        <span class="text-ink-muted">· Rp {{ number_format($item->contributed_quantity * $item->unit_price, 0, ',', '.') }}</span>
                                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $cBadgeClass }}">{{ $cBadgeLabel }}</span>
                                                    </div>

                                                    @if($item->status === 'shipped' && $isDemandOwner)
                                                        <form action="{{ route('farmbridge.confirm-receipt') }}" method="POST" x-data="{ loading: false }" @submit="loading = true">
                                                            @csrf
                                                            <input type="hidden" name="item_id" value="{{ $item->id }}">
                                                            <button type="submit" :disabled="loading" class="px-4 py-2 rounded-xl text-xs font-semibold text-white bg-brand hover:bg-brand-hover shadow-sm cursor-pointer disabled:opacity-60">
                                                                <span x-text="loading ? 'Memproses...' : 'Sudah Diterima'"></span>
                                                            </button>
                                                        </form>
                                                    @endif
                                                </div>

                                                @if(!$isCancelled)
                                                    <div class="grid grid-cols-4 gap-1 items-center text-[10px] font-bold pt-2 border-t border-line/70">
                                                        @foreach(['Dikemas', 'Dikirim', 'Diterima', 'Dana Cair'] as $idx => $label)
                                                            @php $sNum = $idx + 1; $done = $cStep >= $sNum; @endphp
                                                            <div class="flex flex-col items-center text-center gap-1 relative">
                                                                @if($idx > 0)
                                                                    <div class="hidden sm:block absolute top-2.5 -left-1/2 w-full h-0.5 {{ $done ? 'bg-brand-bright' : 'bg-line' }}"></div>
                                                                @endif
                                                                <span class="w-5 h-5 rounded-full {{ $done ? ($sNum === 1 ? 'bg-amber text-white' : ($sNum === 2 ? 'bg-wallet text-white' : 'bg-brand text-white')) : 'bg-line text-ink-muted' }} flex items-center justify-center relative z-10">
                                                                    @if($done)
                                                                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                                                                    @else
                                                                        {{ $sNum }}
                                                                    @endif
                                                                </span>
                                                                <span class="{{ $done ? 'text-ink' : 'text-ink-muted' }}">{{ $label }}</span>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <p class="text-xs text-ink-muted py-4 text-center bg-ground rounded-2xl">Belum ada pasokan petani untuk permintaan ini.</p>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </section>

            <!-- ========================================== -->
            <!-- TAB 3: SMART MATCHING                      -->
            <!-- ========================================== -->
            <section x-show="activeTab === 'smart_matching'" x-cloak x-transition class="space-y-4">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="font-display font-extrabold text-xl text-ink">Rekomendasi Smart Matching</h2>
                    <button type="button" @click="activeTab = 'collective'; selectedDemandView = null" class="px-4 py-2 rounded-full bg-violet-soft text-violet font-bold text-xs cursor-pointer">
                        Permintaan Kolektif
                    </button>
                </div>

                @if(isset($smartMatches) && $smartMatches->count() > 0)
                    <div class="space-y-4">
                        @foreach($smartMatches as $rec)
                            @php
                                $md = $rec->buyerDemand;
                                $unit = $md?->commodity?->unit ?? 'kg';
                                $rem = $md ? max(0, (float) $md->required_quantity - (float) $md->fulfilled_quantity) : 0;
                            @endphp
                            <div class="bg-surface rounded-3xl border border-line p-5 space-y-3">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div>
                                        <div class="flex items-center gap-2 mb-1">
                                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-violet-soft text-violet">Skor {{ number_format($rec->match_score, 1) }}/100</span>
                                            <span class="text-xs text-ink-muted">{{ $md?->commodity?->name ?? 'Komoditas' }}</span>
                                        </div>
                                        <h3 class="font-display font-bold text-base text-ink">
                                            Target {{ number_format($md?->required_quantity ?? 0, 0, ',', '.') }} {{ $unit }} (Sisa {{ number_format($rem, 0, ',', '.') }} {{ $unit }})
                                        </h3>
                                    </div>
                                    @if($md && $currentUser && $md->buyer_id === $currentUser->id && in_array($md->status, ['open', 'partially_fulfilled']) && $rem > 0)
                                        <form action="{{ route('farmbridge.generate-matches') }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="demand_id" value="{{ $md->id }}">
                                            <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold bg-violet text-white cursor-pointer">Hitung Ulang</button>
                                        </form>
                                    @endif
                                </div>
                                <div class="space-y-2">
                                    @foreach($rec->items as $mi)
                                        @php $hp = $mi->harvestPlan; @endphp
                                        <div class="p-3 rounded-2xl bg-ground border border-line flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                                            <span><strong>{{ $hp?->farmer?->name ?? 'Petani' }}</strong> · {{ $hp?->grade ?? 'Grade A' }} · Panen {{ optional($hp?->estimated_harvest_date)->format('d M Y') }}</span>
                                            <span class="text-brand font-bold tabular-nums">Cocok {{ number_format($mi->matched_quantity, 0, ',', '.') }} {{ $unit }} ({{ number_format($mi->match_score, 1) }}/100)</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="p-10 text-center bg-surface rounded-3xl border border-line text-ink-muted text-xs">
                        Belum ada rekomendasi Smart Matching.
                    </div>
                @endif
            </section>

            <!-- ========================================== -->
            <!-- TAB 4: HARGA ACUAN PIHPS                   -->
            <!-- ========================================== -->
            <section x-show="activeTab === 'prices'" x-cloak x-transition class="space-y-4">
                <h2 class="font-display font-extrabold text-xl text-ink">Harga Acuan Pasar (PIHPS)</h2>
                <div class="bg-surface rounded-3xl border border-line overflow-hidden shadow-sm">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs sm:text-sm text-ink-muted">
                            <thead class="bg-ground text-ink font-bold border-b border-line text-xs uppercase">
                                <tr><th class="p-4 px-5">Komoditas</th><th class="p-4 px-5">Satuan</th><th class="p-4 px-5">Harga Acuan</th><th class="p-4 px-5">Lokasi Pasar</th><th class="p-4 px-5">Tanggal</th></tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach($priceReferences as $ref)
                                    <tr class="hover:bg-ground/60">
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
            <!-- TAB 5: RIWAYAT TRANSAKSI & AKAD            -->
            <!-- ========================================== -->
            <section x-show="activeTab === 'my_activity'" x-cloak x-transition class="space-y-5">
                <h2 class="font-display font-extrabold text-xl text-ink">Riwayat Transaksi &amp; Akad</h2>

                <!-- Pesanan Langsung -->
                <div class="bg-surface rounded-3xl border border-line p-5 sm:p-6 space-y-4">
                    <h3 class="font-display font-bold text-base text-ink">Pembelian Langsung</h3>
                    @if($myOrders->count() > 0)
                        <div class="divide-y divide-line">
                            @foreach($myOrders as $ord)
                                <div class="py-4 space-y-3">
                                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-mono text-xs font-bold text-brand bg-brand-soft px-2.5 py-0.5 rounded-full">{{ $ord->order_code }}</span>
                                            <span class="text-xs font-bold px-2.5 py-0.5 rounded-full bg-ground text-ink">
                                                {{ match($ord->status) { 'packing' => 'Dikemas', 'shipped' => 'Dikirim', 'completed' => 'Selesai', default => ucfirst($ord->status) } }}
                                            </span>
                                        </div>
                                        <span class="font-display font-extrabold text-sm text-ink tabular-nums">Rp {{ number_format($ord->total_amount, 0, ',', '.') }}</span>
                                    </div>

                                    @foreach($ord->items as $it)
                                        @php $step = match($it->status) { 'packing' => 1, 'shipped' => 2, 'completed' => 4, default => 1 }; @endphp
                                        <div class="p-3.5 rounded-2xl bg-ground border border-line space-y-3 text-xs">
                                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                                <div>
                                                    <strong class="text-ink">{{ $it->quantity }} {{ $it->productListing->commodity->unit ?? 'kg' }} &times; {{ $it->productListing->title ?? 'Produk' }}</strong>
                                                    <span class="text-ink-muted block">Petani: {{ $it->productListing->farmer->name ?? 'Petani' }}</span>
                                                </div>
                                                @if($it->status === 'shipped')
                                                    <form action="{{ route('farmbridge.confirm-order-receipt') }}" method="POST" x-data="{ loading: false }" @submit="loading = true">
                                                        @csrf
                                                        <input type="hidden" name="order_item_id" value="{{ $it->id }}">
                                                        <input type="hidden" name="_tab" value="my_activity">
                                                        <button type="submit" :disabled="loading" class="px-4 py-2 rounded-xl text-xs font-semibold text-white bg-brand hover:bg-brand-hover cursor-pointer disabled:opacity-60">
                                                            <span x-text="loading ? 'Memproses...' : 'Sudah Diterima'"></span>
                                                        </button>
                                                    </form>
                                                @elseif($it->status === 'completed')
                                                    <span class="text-[11px] text-brand font-bold">Selesai</span>
                                                @endif
                                            </div>

                                            <div class="grid grid-cols-4 gap-1 items-center text-[10px] font-bold pt-2 border-t border-line/70">
                                                @foreach(['Dikemas', 'Dikirim', 'Diterima', 'Dana Cair'] as $idx => $label)
                                                    @php $sNum = $idx + 1; $done = $step >= $sNum; @endphp
                                                    <div class="flex flex-col items-center text-center gap-1 relative">
                                                        @if($idx > 0)<div class="hidden sm:block absolute top-2.5 -left-1/2 w-full h-0.5 {{ $done ? 'bg-brand-bright' : 'bg-line' }}"></div>@endif
                                                        <span class="w-5 h-5 rounded-full {{ $done ? ($sNum === 1 ? 'bg-amber text-white' : ($sNum === 2 ? 'bg-wallet text-white' : 'bg-brand text-white')) : 'bg-line text-ink-muted' }} flex items-center justify-center relative z-10">
                                                            @if($done)<svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>@else{{ $sNum }}@endif
                                                        </span>
                                                        <span class="{{ $done ? 'text-ink' : 'text-ink-muted' }}">{{ $label }}</span>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-xs text-ink-muted py-4 text-center">Belum ada pembelian langsung.</p>
                    @endif
                </div>

                <!-- Pembayaran & Refund -->
                <div id="buyer-refund-section" class="bg-surface rounded-3xl border border-line p-5 sm:p-6 space-y-4">
                    <h3 class="font-display font-bold text-base text-ink">Pembayaran &amp; Pengembalian Dana</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="p-4 rounded-2xl bg-ground border border-line">
                            <span class="text-[11px] font-bold uppercase text-ink-muted block">Total Pembayaran</span>
                            <span class="font-display font-extrabold text-xl text-ink tabular-nums">Rp {{ number_format($totalPayments, 0, ',', '.') }}</span>
                        </div>
                        <div class="p-4 rounded-2xl bg-wallet-soft border border-wallet/20">
                            <span class="text-[11px] font-bold uppercase text-wallet block">Total Refund Diterima</span>
                            <span class="font-display font-extrabold text-xl text-wallet tabular-nums">Rp {{ number_format($totalRefunds, 0, ',', '.') }}</span>
                        </div>
                    </div>

                    @if(isset($myRefunds) && $myRefunds->count() > 0)
                        <div class="space-y-2">
                            @foreach($myRefunds as $ref)
                                <div class="p-3 rounded-2xl bg-wallet-soft/60 border border-wallet/20 flex items-center justify-between gap-2 text-xs">
                                    <div><strong class="font-mono text-wallet">{{ $ref->refund_reference }}</strong> · <span class="text-ink-muted">{{ $ref->reason }}</span></div>
                                    <strong class="text-wallet tabular-nums">+ Rp {{ number_format($ref->amount, 0, ',', '.') }}</strong>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <!-- Kesepakatan (Akad) -->
                <div id="buyer-agreements-section" class="bg-surface rounded-3xl border border-line p-5 sm:p-6 space-y-3">
                    <h3 class="font-display font-bold text-base text-ink">Kesepakatan Pasokan Kolektif</h3>
                    @if(isset($myAgreements) && $myAgreements->count() > 0)
                        <div class="divide-y divide-line text-xs">
                            @foreach($myAgreements as $agr)
                                @php $cbi = $agr->collectiveBatchItem; $dem = $cbi?->collectiveBatch?->buyerDemand; @endphp
                                <div class="py-3 flex items-center justify-between gap-2">
                                    <div>
                                        <span class="font-mono font-bold text-ink">#AGR-{{ str_pad($agr->id, 4, '0', STR_PAD_LEFT) }}</span> ·
                                        <strong>{{ $dem?->commodity?->name ?? 'Komoditas' }}</strong> ·
                                        <span class="text-ink-muted">{{ $cbi?->harvestPlan?->farmer?->name ?? 'Petani' }} ({{ number_format($cbi?->accepted_quantity ?? 0, 0, ',', '.') }} {{ $dem?->commodity?->unit ?? 'kg' }})</span>
                                    </div>
                                    <strong class="text-ink tabular-nums">Rp {{ number_format(($cbi?->accepted_quantity ?? 0) * ($cbi?->unit_price ?? 0), 0, ',', '.') }}</strong>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-xs text-ink-muted py-4 text-center">Belum ada kesepakatan tercatat.</p>
                    @endif
                </div>
            </section>
        </main>

        <!-- Footer Bersih + Toggle Mode Simulasi Demo -->
        <footer class="bg-surface border-t border-line py-4 px-6 mt-auto">
            <div class="max-w-[1400px] mx-auto flex flex-col sm:flex-row items-center justify-between gap-2 text-[11px] text-ink-muted">
                <span>&copy; {{ date('Y') }} FarmBridge · Marketplace &amp; Pasokan Kolektif Petani</span>
                <button type="button" @click="showDemoTools = !showDemoTools"
                        :class="showDemoTools ? 'bg-amber-soft text-amber border-amber/30' : 'bg-ground text-ink-muted border-line'"
                        class="px-3 py-1 rounded-full border text-[11px] font-semibold cursor-pointer transition-colors">
                    <span x-text="showDemoTools ? 'Mode Simulasi Demo: Aktif' : 'Mode Simulasi Demo'"></span>
                </button>
            </div>
        </footer>
    </div>

    <datalist id="commodity_suggestions">
        @foreach($commodities as $c)
            <option value="{{ $c->name }}">Satuan: {{ $c->unit }}</option>
        @endforeach
    </datalist>

    <!-- MODAL 1: BELI LANGSUNG -->
    <div x-show="buyModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen px-4 py-8">
            <div @click="buyModal = false" class="fixed inset-0 bg-ink/50 backdrop-blur-sm"></div>
            <div x-show="buyModal" x-transition class="relative bg-surface rounded-3xl border border-line shadow-2xl max-w-lg w-full p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-display font-extrabold text-lg text-ink">Beli Hasil Panen</h3>
                    <button type="button" @click="buyModal = false" class="text-ink-muted hover:text-ink font-bold text-xl">&times;</button>
                </div>
                <template x-if="selectedProduct">
                    <form action="{{ route('farmbridge.buy') }}" method="POST" class="space-y-4" x-data="{ loading: false }" @submit="loading = true">
                        @csrf
                        <input type="hidden" name="product_id" :value="selectedProduct.id">
                        <div class="bg-ground p-3.5 rounded-2xl border border-line text-xs space-y-1">
                            <div class="font-bold text-sm text-ink" x-text="selectedProduct.title"></div>
                            <div class="flex justify-between text-ink-muted">
                                <span>Harga:</span>
                                <strong class="text-brand" x-text="'Rp ' + Number(selectedProduct.price_per_unit).toLocaleString('id-ID') + '/' + selectedProduct.commodity.unit"></strong>
                            </div>
                            <div class="flex justify-between text-ink-muted">
                                <span>Stok:</span>
                                <strong class="text-ink" x-text="selectedProduct.available_quantity + ' ' + selectedProduct.commodity.unit"></strong>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-ink uppercase mb-1">Jumlah (<span x-text="selectedProduct.commodity.unit"></span>)</label>
                            <input type="number" name="quantity" x-model="buyQty" min="1" :max="selectedProduct.available_quantity" class="w-full px-4 py-2.5 rounded-xl border border-line font-bold text-sm" required>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-ink uppercase mb-1">Alamat Pengiriman</label>
                            <textarea name="delivery_address" x-model="deliveryAddress" rows="2" class="w-full px-4 py-2.5 rounded-xl border border-line text-xs" required></textarea>
                        </div>
                        <div class="p-3.5 bg-brand-soft rounded-2xl flex justify-between items-center">
                            <span class="text-xs font-bold text-brand">Total</span>
                            <span class="font-display font-extrabold text-base text-brand tabular-nums" x-text="'Rp ' + (Number(buyQty || 0) * Number(selectedProduct.price_per_unit)).toLocaleString('id-ID')"></span>
                        </div>
                        <div class="flex justify-end gap-2">
                            <button type="button" @click="buyModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold bg-white border border-line cursor-pointer">Batal</button>
                            <button type="submit" :disabled="loading" class="px-5 py-2 rounded-xl text-xs font-semibold text-white bg-brand hover:bg-brand-hover cursor-pointer disabled:opacity-60">
                                <span x-text="loading ? 'Memproses...' : 'Konfirmasi & Bayar'"></span>
                            </button>
                        </div>
                    </form>
                </template>
            </div>
        </div>
    </div>

    <!-- MODAL 2: KERANJANG -->
    <div x-show="cartModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen px-4 py-8">
            <div @click="cartModal = false" class="fixed inset-0 bg-ink/50 backdrop-blur-sm"></div>
            <div x-show="cartModal" x-transition class="relative bg-surface rounded-3xl border border-line shadow-2xl max-w-xl w-full p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-display font-extrabold text-lg text-ink">Keranjang Belanja</h3>
                    <button type="button" @click="cartModal = false" class="text-ink-muted hover:text-ink font-bold text-xl">&times;</button>
                </div>
                @if($cartCount > 0)
                    <div class="divide-y divide-line max-h-64 overflow-y-auto mb-4">
                        @foreach($cartItems as $ci)
                            <div class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                                <div>
                                    <strong class="text-sm text-ink block">{{ $ci->product->title }}</strong>
                                    <span class="text-ink-muted">Rp {{ number_format($ci->product->price_per_unit, 0, ',', '.') }}/{{ $ci->product->commodity->unit }}</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <form action="{{ route('farmbridge.cart.update') }}" method="POST" class="flex items-center gap-1">
                                        @csrf<input type="hidden" name="product_id" value="{{ $ci->product->id }}">
                                        <input type="number" name="quantity" value="{{ $ci->quantity }}" min="1" max="{{ $ci->product->available_quantity }}" class="w-14 px-2 py-1 rounded-lg border border-line text-center font-bold text-xs">
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-ground text-ink font-semibold">Ubah</button>
                                    </form>
                                    <form action="{{ route('farmbridge.cart.remove') }}" method="POST">
                                        @csrf<input type="hidden" name="product_id" value="{{ $ci->product->id }}">
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-white border border-coral/30 text-coral font-semibold">Hapus</button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <form action="{{ route('farmbridge.cart.checkout') }}" method="POST" class="space-y-3 pt-3 border-t border-line" x-data="{ loading: false }" @submit="loading = true">
                        @csrf
                        <textarea name="delivery_address" x-model="deliveryAddress" rows="2" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required></textarea>
                        <div class="p-3.5 bg-brand-soft rounded-2xl flex justify-between items-center">
                            <span class="text-xs font-bold text-brand">Total ({{ $cartCount }} Produk)</span>
                            <span class="font-display font-extrabold text-lg text-brand tabular-nums">Rp {{ number_format($cartTotal ?? 0, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-end gap-2">
                            <button type="button" @click="cartModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold bg-white border border-line">Tutup</button>
                            <button type="submit" :disabled="loading" class="px-5 py-2 rounded-xl text-xs font-semibold text-white bg-brand hover:bg-brand-hover disabled:opacity-60">
                                <span x-text="loading ? 'Memproses...' : 'Checkout & Bayar'"></span>
                            </button>
                        </div>
                    </form>
                @else
                    <div class="py-8 text-center space-y-3">
                        <div class="text-sm font-bold text-ink">Keranjang masih kosong</div>
                        <button type="button" @click="cartModal = false; activeTab = 'marketplace'" class="px-5 py-2 rounded-xl bg-brand text-white text-xs font-semibold">Mulai Belanja</button>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- MODAL 3: BUAT PERMINTAAN KOLEKTIF -->
    <div x-show="newDemandModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true"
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
        <div class="flex items-center justify-center min-h-screen px-4 py-8">
            <div @click="newDemandModal = false" class="fixed inset-0 bg-ink/50 backdrop-blur-sm"></div>
            <div x-show="newDemandModal" x-transition class="relative bg-surface rounded-3xl border border-line shadow-2xl max-w-lg w-full p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-display font-extrabold text-lg text-ink">Buat Permintaan Kolektif</h3>
                    <button type="button" @click="newDemandModal = false" class="text-ink-muted hover:text-ink font-bold text-xl">&times;</button>
                </div>
                <form action="{{ route('farmbridge.create-demand') }}" method="POST" class="space-y-3.5" x-data="{ loading: false }" @submit="loading = true">
                    @csrf
                    <div class="grid grid-cols-3 gap-2.5">
                        <div class="col-span-2">
                            <label class="block text-xs font-bold uppercase mb-1">Komoditas</label>
                            <input type="text" name="commodity_name" x-model="demandCommodity" list="commodity_suggestions" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required>
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase mb-1">Satuan</label>
                            <input type="text" name="commodity_unit" value="kg" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="block text-xs font-bold uppercase mb-1">Total Kebutuhan</label>
                            <input type="number" name="required_quantity" x-model="demandQty" min="10" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required>
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase mb-1">Grade</label>
                            <input type="text" name="required_grade" value="Grade A" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase mb-1">Target Tanggal</label>
                        <input type="date" name="needed_date" value="{{ now()->addDays(7)->toDateString() }}" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase mb-1">Alamat Penerimaan</label>
                        <textarea name="delivery_location" x-model="demandLoc" rows="2" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs" required></textarea>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-wallet-soft text-wallet text-xs space-y-1">
                        <div class="flex justify-between"><span>Harga / Satuan:</span><strong x-text="'Rp ' + Number(systemPrice).toLocaleString('id-ID')"></strong></div>
                        <div class="flex justify-between font-bold"><span>Estimasi Escrow:</span><span x-text="'Rp ' + (Number(systemPrice) * Number(demandQty || 0)).toLocaleString('id-ID')"></span></div>
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" @click="newDemandModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold bg-white border border-line">Batal</button>
                        <button type="submit" :disabled="loading" class="px-5 py-2 rounded-xl text-xs font-semibold text-white bg-wallet disabled:opacity-60">
                            <span x-text="loading ? 'Memproses...' : 'Pasang Permintaan'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
