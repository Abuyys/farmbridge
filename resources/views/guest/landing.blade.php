@php
    $hasActiveMarketFilters = !empty($filters['q']) || !empty($filters['commodity']) || !empty($filters['grade']) || (($filters['sort'] ?? 'latest') !== 'latest');
    $featuredPrices = isset($priceReferences) ? $priceReferences->take(4) : collect();
    $allPriceCount = isset($priceReferences) ? $priceReferences->count() : 0;
@endphp
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FarmBridge — Panen Segar Langsung dari Petani</title>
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
<body class="bg-ground text-ink font-body antialiased flex flex-col min-h-screen"
      x-data="{ showAllPrices: false, showAdvancedFilter: {{ (!empty($filters['grade']) || (($filters['sort'] ?? 'latest') !== 'latest')) ? 'true' : 'false' }} }">

    <!-- 1. Clean Navbar -->
    <header class="bg-brand text-white sticky top-0 z-40 shadow-sm">
        <div class="max-w-6xl mx-auto px-6 py-3.5 flex items-center justify-between gap-4">
            <a href="{{ route('farmbridge.index') }}" class="flex items-center gap-3 shrink-0">
                <div class="w-10 h-10 rounded-full bg-white text-brand flex items-center justify-center shadow-sm">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21c-4.97 0-9-4.03-9-9 0-4.97 4.03-9 9-9 4.97 0 9 4.03 9 9 0 1.66-.45 3.22-1.24 4.56M12 21c0-4.5 3.5-8 8-8M12 21V9" /></svg>
                </div>
                <div>
                    <div class="font-display font-extrabold text-xl leading-none tracking-tight">FarmBridge</div>
                    <div class="text-[11px] text-white/90 mt-0.5 hidden sm:block">Marketplace &amp; Pasokan Kolektif Petani</div>
                </div>
            </a>

            <nav class="hidden md:flex items-center gap-6 text-xs font-bold text-white/90">
                <a href="#katalog" class="hover:text-white transition-colors">Katalog</a>
                <a href="#harga-pasar" class="hover:text-white transition-colors">Harga Pasar</a>
                <a href="#cara-kerja" class="hover:text-white transition-colors">Cara Kerja</a>
            </nav>

            <div class="flex items-center gap-2 shrink-0">
                <a href="{{ route('login') }}"
                   class="px-4 py-2 rounded-full text-xs font-bold text-white border border-white/40 hover:bg-white/10 transition-colors">
                    Masuk
                </a>
                <a href="{{ route('register') }}"
                   class="px-4 py-2 rounded-full text-xs font-bold bg-white hover:bg-brand-soft text-brand shadow-sm transition-colors">
                    Daftar
                </a>
            </div>
        </div>
    </header>

    <!-- Flash Notifications -->
    <div class="max-w-6xl w-full mx-auto px-6 pt-3 space-y-2 empty:hidden">
        @if(session('success'))
            <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 4500)" x-show="show" x-transition
                 class="p-3.5 rounded-2xl bg-brand text-white shadow-sm flex items-center justify-between gap-3">
                <div class="flex items-center gap-2 text-xs sm:text-sm font-semibold">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    <span>{{ session('success') }}</span>
                </div>
                <button type="button" @click="show = false" class="text-white/80 hover:text-white font-bold text-lg leading-none">&times;</button>
            </div>
        @endif
        @if(session('error'))
            <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 4500)" x-show="show" x-transition
                 class="p-3.5 rounded-2xl bg-coral text-white shadow-sm flex items-center justify-between gap-3">
                <div class="flex items-center gap-2 text-xs sm:text-sm font-semibold">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" /></svg>
                    <span>{{ session('error') }}</span>
                </div>
                <button type="button" @click="show = false" class="text-white/80 hover:text-white font-bold text-lg leading-none">&times;</button>
            </div>
        @endif
    </div>

    <main class="flex-1 max-w-6xl w-full mx-auto px-6 py-5 space-y-6">

        <!-- 2. Compact Buyer-Focused Hero (Leaves Trust Bar & Catalog Peeking Above the Fold) -->
        <section class="bg-gradient-to-br from-emerald-900 via-brand to-teal-900 text-white rounded-3xl p-6 sm:p-8 shadow-sm relative overflow-hidden">
            <!-- Subtle Dot Grid Pattern -->
            <svg class="absolute inset-0 w-full h-full opacity-[0.06] pointer-events-none" xmlns="http://www.w3.org/2000/svg">
                <defs>
                    <pattern id="hero-dots" width="24" height="24" patternUnits="userSpaceOnUse">
                        <circle cx="2" cy="2" r="1.5" fill="currentColor" />
                    </pattern>
                </defs>
                <rect width="100%" height="100%" fill="url(#hero-dots)" />
            </svg>
            <!-- Soft Radial Glows -->
            <div class="absolute -top-20 -right-16 w-72 h-72 rounded-full bg-brand-bright/25 blur-3xl pointer-events-none"></div>
            <div class="absolute -bottom-24 left-1/3 w-64 h-64 rounded-full bg-amber/20 blur-3xl pointer-events-none"></div>
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-center relative z-10">
                <div class="lg:col-span-8 space-y-3.5">
                    <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/15 text-white text-[11px] font-bold">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                        <span>Langsung dari Kebun Petani Terverifikasi · Escrow Terlindungi</span>
                    </div>
                    <h1 class="font-display font-extrabold text-2xl sm:text-3xl lg:text-4xl leading-tight tracking-tight">
                        Panen Segar Langsung dari Petani, Eceran hingga Partai Besar
                    </h1>
                    <p class="text-sm text-white/90 max-w-2xl leading-relaxed">
                        Dapatkan pasokan sayuran dan komoditas segar dengan harga transparan mengacu pasar induk PIHPS—untuk kebutuhan dapur harian maupun pasokan rutin restoran dan katering.
                    </p>
                    <div class="flex flex-wrap items-center gap-3 pt-1">
                        <a href="#katalog"
                           class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-white hover:bg-brand-soft text-brand font-bold text-xs sm:text-sm shadow-sm transition-colors">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 21v-7.5a.75.75 0 01.75-.75h3a.75.75 0 01.75.75V21m-4.5 0H2.36m11.14 0H18m0 0h3.64m-1.39 0V9.349m-16.5 11.65V9.35" /></svg>
                            <span>Belanja Sekarang</span>
                        </a>
                        <a href="{{ route('register') }}"
                           class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-wallet hover:opacity-95 text-white font-bold text-xs sm:text-sm shadow-sm transition-colors">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584" /></svg>
                            <span>Butuh Pasokan Partai Besar?</span>
                        </a>
                    </div>
                </div>

                <!-- Compact Side Card (Does not add vertical height on desktop) -->
                <div class="hidden lg:flex lg:col-span-4 flex-col gap-2.5 bg-white/10 backdrop-blur-sm border border-white/15 rounded-2xl p-4 text-xs">
                    <div class="flex items-center justify-between font-bold text-white">
                        <span>Ringkasan Hari Ini</span>
                        <span class="px-2 py-0.5 rounded-full bg-white text-brand text-[10px]">Siap Kirim</span>
                    </div>
                    <div class="bg-white rounded-xl p-3 text-ink flex items-center justify-between">
                        <div>
                            <div class="text-[11px] text-ink-muted font-semibold">Panen Siap Belanja</div>
                            <div class="font-display font-extrabold text-lg tabular-nums">{{ $products->count() }} Produk</div>
                        </div>
                        <div class="w-9 h-9 rounded-xl bg-brand-soft text-brand flex items-center justify-center">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21c-4.97 0-9-4.03-9-9 0-4.97 4.03-9 9-9 4.97 0 9 4.03 9 9 0 1.66-.45 3.22-1.24 4.56M12 21c0-4.5 3.5-8 8-8M12 21V9" /></svg>
                        </div>
                    </div>
                    <div class="bg-white/15 rounded-xl p-3 text-white flex items-center justify-between">
                        <div>
                            <div class="text-[11px] text-white/85 font-semibold">Referensi Harga PIHPS</div>
                            <div class="font-display font-extrabold text-sm tabular-nums">{{ $allPriceCount }} Komoditas Terpantau</div>
                        </div>
                        <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25" /></svg>
                    </div>
                </div>
            </div>
        </section>

        <!-- 3. Trust Bar / Jaminan Keamanan Transaksi -->
        <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="bg-surface rounded-2xl border border-line p-3.5 flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-brand-soft text-brand flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21c-4.97 0-9-4.03-9-9 0-4.97 4.03-9 9-9 4.97 0 9 4.03 9 9 0 1.66-.45 3.22-1.24 4.56M12 21c0-4.5 3.5-8 8-8M12 21V9" /></svg>
                </div>
                <div class="min-w-0">
                    <div class="font-display font-bold text-xs text-ink">Langsung dari Petani Mitra</div>
                    <div class="text-[11px] text-ink-muted leading-snug">Tanpa rantai tengkulak panjang</div>
                </div>
            </div>

            <div class="bg-surface rounded-2xl border border-line p-3.5 flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-violet-soft text-violet flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z" /></svg>
                </div>
                <div class="min-w-0">
                    <div class="font-display font-bold text-xs text-ink">Standar Mutu Jelas</div>
                    <div class="text-[11px] text-ink-muted leading-snug">Label Grade A/B &amp; asal kebun</div>
                </div>
            </div>

            <div class="bg-surface rounded-2xl border border-line p-3.5 flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-wallet-soft text-wallet flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" /></svg>
                </div>
                <div class="min-w-0">
                    <div class="font-display font-bold text-xs text-ink">Dana Aman (Escrow)</div>
                    <div class="text-[11px] text-ink-muted leading-snug">Cair setelah klik Sudah Diterima</div>
                </div>
            </div>

            <div class="bg-surface rounded-2xl border border-line p-3.5 flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-amber-soft text-amber flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25" /></svg>
                </div>
                <div class="min-w-0">
                    <div class="font-display font-bold text-xs text-ink">Harga Transparan</div>
                    <div class="text-[11px] text-ink-muted leading-snug">Mengacu pada harga pasar PIHPS</div>
                </div>
            </div>
        </section>

        <!-- 4. Quick Category Chips + Search + Katalog Produk -->
        <section id="katalog" class="space-y-4 scroll-mt-20">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-3">
                <div>
                    <h2 class="font-display font-extrabold text-xl text-ink">Katalog Hasil Panen Segar</h2>
                    <p class="text-xs text-ink-muted">
                        Pilih komoditas di bawah untuk menyaring cepat. Checkout langsung membutuhkan akun Pembeli.
                    </p>
                </div>

                <!-- Search Form -->
                <form action="{{ route('farmbridge.index') }}#katalog" method="GET" class="flex items-center gap-2 w-full md:w-auto">
                    @if(!empty($filters['commodity']))
                        <input type="hidden" name="commodity" value="{{ $filters['commodity'] }}">
                    @endif
                    @if(!empty($filters['grade']))
                        <input type="hidden" name="grade" value="{{ $filters['grade'] }}">
                    @endif
                    @if(!empty($filters['sort']))
                        <input type="hidden" name="sort" value="{{ $filters['sort'] }}">
                    @endif
                    <div class="relative flex-1 md:w-72">
                        <svg class="w-4 h-4 text-ink-muted absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" /></svg>
                        <input type="text"
                               name="q"
                               value="{{ $filters['q'] ?? '' }}"
                               placeholder="Cari cabai, Lembang, Pak Budi..."
                               class="w-full pl-10 pr-3.5 py-2 rounded-full bg-surface border border-line text-xs text-ink focus:ring-2 focus:ring-brand focus:border-brand">
                    </div>
                    <button type="button"
                            @click="showAdvancedFilter = !showAdvancedFilter"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-surface border border-line hover:bg-ground text-xs font-bold text-ink shrink-0 transition-colors">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-9.75 0h9.75" /></svg>
                        <span class="hidden sm:inline">Filter</span>
                    </button>
                </form>
            </div>

            <!-- 1-Click Quick Category Chips -->
            <div class="flex items-center gap-2 overflow-x-auto pb-1">
                <a href="{{ route('farmbridge.index', array_filter(['q' => $filters['q'] ?? null, 'grade' => $filters['grade'] ?? null, 'sort' => ($filters['sort'] ?? 'latest') !== 'latest' ? $filters['sort'] : null])) }}#katalog"
                   class="px-4 py-1.5 rounded-full text-xs font-bold whitespace-nowrap border transition-colors {{ empty($filters['commodity']) ? 'bg-brand text-white border-brand shadow-xs' : 'bg-surface text-ink border-line hover:bg-brand-soft hover:text-brand' }}">
                    Semua
                </a>
                @foreach($commodities as $c)
                    @php $isSelectedComm = (string)($filters['commodity'] ?? '') === (string)$c->id; @endphp
                    <a href="{{ route('farmbridge.index', array_filter(['commodity' => $c->id, 'q' => $filters['q'] ?? null, 'grade' => $filters['grade'] ?? null, 'sort' => ($filters['sort'] ?? 'latest') !== 'latest' ? $filters['sort'] : null])) }}#katalog"
                       class="px-4 py-1.5 rounded-full text-xs font-bold whitespace-nowrap border transition-colors {{ $isSelectedComm ? 'bg-brand text-white border-brand shadow-xs' : 'bg-surface text-ink border-line hover:bg-brand-soft hover:text-brand' }}">
                        {{ $c->name }}
                    </a>
                @endforeach
            </div>

            <!-- Optional Advanced Filter Bar -->
            <form x-show="showAdvancedFilter" x-cloak x-transition
                  action="{{ route('farmbridge.index') }}#katalog" method="GET"
                  class="bg-surface rounded-2xl border border-line p-4 grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
                <input type="hidden" name="q" value="{{ $filters['q'] ?? '' }}">
                <input type="hidden" name="commodity" value="{{ $filters['commodity'] ?? '' }}">
                <div>
                    <label class="block text-[10px] font-bold text-ink-muted uppercase tracking-wider mb-1">Grade Mutu</label>
                    <input type="text" name="grade" value="{{ $filters['grade'] ?? '' }}" placeholder="Misal: Grade A"
                           class="w-full px-3.5 py-2 rounded-xl border border-line text-xs text-ink focus:ring-2 focus:ring-brand focus:border-brand">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-ink-muted uppercase tracking-wider mb-1">Urutkan</label>
                    <select name="sort" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs text-ink focus:ring-2 focus:ring-brand focus:border-brand">
                        <option value="latest" {{ ($filters['sort'] ?? 'latest') === 'latest' ? 'selected' : '' }}>Terbaru</option>
                        <option value="price_asc" {{ ($filters['sort'] ?? '') === 'price_asc' ? 'selected' : '' }}>Harga Termurah</option>
                        <option value="price_desc" {{ ($filters['sort'] ?? '') === 'price_desc' ? 'selected' : '' }}>Harga Termahal</option>
                    </select>
                </div>
                <div class="sm:col-span-2 flex items-center gap-2">
                    <button type="submit" class="flex-1 px-4 py-2 rounded-full bg-brand hover:bg-brand-hover text-white font-bold text-xs transition-colors">
                        Terapkan
                    </button>
                    @if($hasActiveMarketFilters)
                        <a href="{{ route('farmbridge.index') }}#katalog" class="px-4 py-2 rounded-full bg-ground hover:bg-line text-ink font-bold text-xs transition-colors">
                            Reset
                        </a>
                    @endif
                </div>
            </form>

            <!-- Product Grid (3 cols) -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-5 items-stretch">
                @forelse($products as $prod)
                    <article class="group bg-surface rounded-3xl border border-line overflow-hidden flex flex-col hover:-translate-y-1 hover:shadow-lg transition-all duration-300">
                        <div class="relative aspect-[4/3] bg-ground overflow-hidden">
                            @if($prod->image_path)
                                <img src="{{ asset($prod->image_path) }}" alt="{{ $prod->title }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                            @else
                                <div class="w-full h-full bg-gradient-to-br from-brand-soft via-emerald-50 to-wallet-soft flex flex-col items-center justify-center text-brand relative">
                                    <svg class="absolute inset-0 w-full h-full opacity-[0.08] pointer-events-none" xmlns="http://www.w3.org/2000/svg">
                                        <defs>
                                            <pattern id="card-dots-{{ $prod->id }}" width="16" height="16" patternUnits="userSpaceOnUse">
                                                <circle cx="2" cy="2" r="1" fill="currentColor" />
                                            </pattern>
                                        </defs>
                                        <rect width="100%" height="100%" fill="url(#card-dots-{{ $prod->id }})" />
                                    </svg>
                                    <div class="w-16 h-16 rounded-2xl bg-white/80 shadow-xs flex items-center justify-center relative z-10 group-hover:scale-105 transition-transform duration-300">
                                        <svg class="w-9 h-9 text-brand" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 21c-4.97 0-9-4.03-9-9 0-4.97 4.03-9 9-9 4.97 0 9 4.03 9 9 0 1.66-.45 3.22-1.24 4.56M12 21c0-4.5 3.5-8 8-8M12 21V9m0 0c0-2.5-2-4.5-4.5-4.5" />
                                        </svg>
                                    </div>
                                    <span class="text-xs font-bold mt-2.5 relative z-10 text-brand-hover">{{ $prod->commodity->name }}</span>
                                </div>
                            @endif
                            <span class="absolute top-3 left-3 bg-surface/95 text-brand text-[11px] font-bold px-2.5 py-1 rounded-full shadow-xs">
                                {{ $prod->commodity->name }}
                            </span>
                            <span class="absolute top-3 right-3 bg-brand text-white text-[11px] font-bold px-2.5 py-1 rounded-full shadow-xs">
                                {{ $prod->grade ?? 'Grade A' }}
                            </span>
                            <span class="absolute bottom-3 left-3 bg-surface text-ink text-xs font-bold px-3 py-1 rounded-full shadow-sm inline-flex items-center gap-1">
                                <svg class="w-3.5 h-3.5 text-brand shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" /></svg>
                                <span>{{ $prod->farmer->farmerProfile->city ?? 'Bandung Barat' }}</span>
                            </span>
                        </div>

                        <div class="p-4 flex-1 flex flex-col justify-between gap-3">
                            <div>
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-semibold text-ink-muted truncate">
                                        {{ $prod->farmer->farmerProfile->farm_name ?? $prod->farmer->name ?? 'Petani Mitra' }}
                                    </span>
                                    <span class="text-ink-muted font-semibold tabular-nums shrink-0">
                                        Stok {{ number_format($prod->available_quantity, 0, ',', '.') }} {{ $prod->commodity->unit }}
                                    </span>
                                </div>
                                <h3 class="font-display font-bold text-base text-ink mt-1 line-clamp-2">{{ $prod->title }}</h3>
                                @if($prod->description)
                                    <p class="text-xs text-ink-muted mt-1 line-clamp-2">{{ $prod->description }}</p>
                                @endif
                            </div>

                            <div class="flex items-center justify-between pt-3 border-t border-line gap-2">
                                <div class="font-display font-extrabold text-base text-ink tabular-nums">
                                    Rp {{ number_format($prod->price_per_unit, 0, ',', '.') }}<span class="text-xs font-normal text-ink-muted">/{{ $prod->commodity->unit }}</span>
                                </div>

                                @if($prod->available_quantity <= 0)
                                    <button type="button" disabled class="px-3.5 py-2 rounded-full text-xs font-bold bg-ground text-ink-muted cursor-not-allowed">
                                        Habis Terjual
                                    </button>
                                @else
                                    <a href="{{ route('login') }}"
                                       class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full text-xs font-bold bg-brand hover:bg-brand-hover text-white transition-colors shrink-0">
                                        <span>Masuk untuk Beli</span>
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" /></svg>
                                    </a>
                                @endif
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="md:col-span-3 p-12 text-center bg-surface rounded-3xl border border-line">
                        <div class="w-16 h-16 rounded-2xl bg-brand-soft text-brand mx-auto mb-3 flex items-center justify-center">
                            <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                            </svg>
                        </div>
                        <p class="text-sm font-bold text-ink">Belum ada produk panen yang sesuai</p>
                        <p class="text-xs text-ink-muted mt-1">Coba pilih kategori komoditas lain atau reset filter untuk melihat seluruh stok panen.</p>
                        @if($hasActiveMarketFilters)
                            <a href="{{ route('farmbridge.index') }}#katalog" class="inline-flex items-center gap-1.5 mt-4 px-5 py-2.5 rounded-full bg-brand hover:bg-brand-hover text-white text-xs font-bold transition-colors">
                                <span>Reset Filter</span>
                            </a>
                        @endif
                    </div>
                @endforelse
            </div>
        </section>

        <!-- 5. Cuplikan Harga Acuan Pasar Hari Ini (PIHPS) -->
        <section id="harga-pasar" class="space-y-4 scroll-mt-20">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 class="font-display font-extrabold text-xl text-ink">Harga Acuan Pasar Hari Ini (PIHPS)</h2>
                    <p class="text-xs text-ink-muted">Referensi harga pasar induk agar Anda yakin harga panen di FarmBridge wajar dan transparan.</p>
                </div>
                @if($allPriceCount > 0)
                    <button type="button"
                            @click="showAllPrices = !showAllPrices"
                            class="inline-flex items-center gap-1.5 text-xs font-bold text-amber bg-amber-soft hover:bg-amber/20 px-4 py-2 rounded-full transition-colors self-start sm:self-auto">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25" /></svg>
                        <span x-text="showAllPrices ? 'Sembunyikan tabel lengkap' : 'Lihat semua harga pasar ({{ $allPriceCount }})'"></span>
                    </button>
                @endif
            </div>

            @if($featuredPrices->count() > 0)
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    @foreach($featuredPrices as $ref)
                        <div class="bg-surface rounded-2xl border border-line p-4 flex flex-col justify-between gap-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold text-ink truncate">{{ $ref->commodity->name }}</span>
                                <span class="px-2 py-0.5 rounded-full bg-amber-soft text-amber text-[10px] font-bold shrink-0">PIHPS</span>
                            </div>
                            <div class="font-display font-extrabold text-xl text-brand tabular-nums">
                                Rp {{ number_format($ref->price, 0, ',', '.') }}<span class="text-xs font-normal text-ink-muted">/{{ $ref->commodity->unit }}</span>
                            </div>
                            <div class="text-[11px] text-ink-muted truncate">
                                {{ $ref->market_location }}
                            </div>
                        </div>
                    @endforeach
                </div>

                <!-- Expandable Full PIHPS Table -->
                <div x-show="showAllPrices" x-cloak x-transition class="bg-surface rounded-3xl border border-line overflow-hidden shadow-sm">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs text-ink-muted">
                            <thead class="bg-ground text-ink font-bold border-b border-line uppercase tracking-wider">
                                <tr>
                                    <th class="p-3.5 px-5">Komoditas</th>
                                    <th class="p-3.5 px-5">Satuan</th>
                                    <th class="p-3.5 px-5">Harga Acuan</th>
                                    <th class="p-3.5 px-5">Lokasi Pasar</th>
                                    <th class="p-3.5 px-5">Sumber Data</th>
                                    <th class="p-3.5 px-5">Tanggal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach($priceReferences as $ref)
                                    <tr class="hover:bg-ground/60">
                                        <td class="p-3.5 px-5 font-bold text-ink">{{ $ref->commodity->name }}</td>
                                        <td class="p-3.5 px-5">{{ $ref->commodity->unit }}</td>
                                        <td class="p-3.5 px-5 font-display font-extrabold text-brand tabular-nums">Rp {{ number_format($ref->price, 0, ',', '.') }}</td>
                                        <td class="p-3.5 px-5">{{ $ref->market_location }}</td>
                                        <td class="p-3.5 px-5">{{ $ref->source }}</td>
                                        <td class="p-3.5 px-5 font-mono">{{ $ref->recorded_at }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @else
                <div class="p-6 bg-surface rounded-2xl border border-line text-xs text-ink-muted text-center">
                    Data referensi harga pasar PIHPS belum tersedia saat ini.
                </div>
            @endif
        </section>

        <!-- 6. Cara Kerja 2 Model Penjualan (Edukasi Fitur Unggulan tanpa menampilkan daftar kolektif aktif) -->
        <section id="cara-kerja" class="space-y-4 scroll-mt-20">
            <div>
                <h2 class="font-display font-extrabold text-xl text-ink">Cara Kerja 2 Model Pembelian di FarmBridge</h2>
                <p class="text-xs text-ink-muted">Fleksibel untuk belanja harian dapur rumah tangga hingga kontrak pasokan partai besar restoran &amp; hotel.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5 items-stretch">
                <!-- Jalur 1: Belanja Langsung -->
                <div class="bg-surface rounded-3xl border border-line p-6 flex flex-col justify-between gap-4">
                    <div class="space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-brand-soft text-brand text-xs font-bold">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 21v-7.5a.75.75 0 01.75-.75h3a.75.75 0 01.75.75V21m-4.5 0H2.36m11.14 0H18m0 0h3.64m-1.39 0V9.349m-16.5 11.65V9.35" /></svg>
                                <span>Jalur 1 · Belanja Langsung</span>
                            </div>
                            <span class="text-[11px] font-semibold text-ink-muted">Direct Marketplace</span>
                        </div>
                        <h3 class="font-display font-extrabold text-lg text-ink">Cocok untuk Kebutuhan Harian &amp; Cepat</h3>
                        <p class="text-xs text-ink-muted leading-relaxed">
                            Pilih stok panen segar langsung dari satu kebun petani sesuai lokasi terdekat Anda.
                        </p>
                        <ul class="space-y-2 text-xs text-ink pt-1">
                            <li class="flex items-start gap-2">
                                <svg class="w-4 h-4 text-brand shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                <span>Pilih produk panen siap kirim atau kumpulkan di Keranjang.</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <svg class="w-4 h-4 text-brand shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                <span>Pembayaran ditahan aman di Escrow hingga barang tiba.</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <svg class="w-4 h-4 text-brand shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                <span>Klik <strong>Sudah Diterima</strong> untuk mencairkan dana ke petani.</span>
                            </li>
                        </ul>
                    </div>
                    <div class="pt-3 border-t border-line">
                        <a href="#katalog" class="inline-flex items-center gap-1.5 text-xs font-bold text-brand hover:underline">
                            <span>Lihat Produk Siap Beli</span>
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" /></svg>
                        </a>
                    </div>
                </div>

                <!-- Jalur 2: Collective Order -->
                <div class="bg-surface rounded-3xl border border-line p-6 flex flex-col justify-between gap-4">
                    <div class="space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-wallet-soft text-wallet text-xs font-bold">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584" /></svg>
                                <span>Jalur 2 · Collective Order</span>
                            </div>
                            <span class="text-[11px] font-semibold text-ink-muted">Partai Besar / Horeca</span>
                        </div>
                        <h3 class="font-display font-extrabold text-lg text-ink">Cocok untuk Restoran, Katering &amp; Distributor</h3>
                        <p class="text-xs text-ink-muted leading-relaxed">
                            Butuh ratusan hingga ribuan kg sekaligus? Gabungkan pasokan dari banyak petani secara otomatis dan terukur.
                        </p>
                        <ul class="space-y-2 text-xs text-ink pt-1">
                            <li class="flex items-start gap-2">
                                <svg class="w-4 h-4 text-wallet shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                <span>Pembeli pasang kebutuhan jumlah &amp; tanggal target (harga mengacu PIHPS).</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <svg class="w-4 h-4 text-wallet shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                <span>Beberapa petani urun pasok &amp; dicocokkan otomatis oleh <strong>Smart Matching</strong>.</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <svg class="w-4 h-4 text-wallet shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                <span>Jika kuota kurang saat deadline, <strong>dana sisa otomatis di-refund</strong>.</span>
                            </li>
                        </ul>
                    </div>
                    <div class="pt-3 border-t border-line">
                        <a href="{{ route('register') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-wallet hover:underline">
                            <span>Daftar Pembeli untuk Pakai Collective Order</span>
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" /></svg>
                        </a>
                    </div>
                </div>
            </div>
        </section>

        <!-- 7. Banner Ajakan Daftar (Bottom CTA) -->
        <section class="bg-wallet text-white rounded-3xl p-6 sm:p-8 flex flex-col md:flex-row md:items-center justify-between gap-5 shadow-sm">
            <div class="space-y-1.5 max-w-2xl">
                <span class="inline-block text-[11px] font-bold uppercase tracking-wider bg-white/15 px-3 py-1 rounded-full">
                    Gabung Ekosistem FarmBridge
                </span>
                <h2 class="font-display font-extrabold text-xl sm:text-2xl leading-snug">
                    Punya Usaha Kuliner, Restoran, atau Butuh Pasokan Rutin?
                </h2>
                <p class="text-xs sm:text-sm text-white/85">
                    Buat akun Pembeli gratis untuk mulai belanja langsung, membuka permintaan kolektif, memantau kiriman, dan menikmati perlindungan dana escrow.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-3 shrink-0">
                <a href="{{ route('register') }}"
                   class="px-5 py-3 rounded-full bg-white hover:bg-brand-soft text-wallet font-bold text-xs sm:text-sm shadow-sm transition-colors">
                    Daftar Akun Pembeli
                </a>
                <a href="{{ route('login') }}"
                   class="px-5 py-3 rounded-full border border-white/40 hover:bg-white/10 text-white font-bold text-xs sm:text-sm transition-colors">
                    Sudah Punya Akun? Masuk
                </a>
            </div>
        </section>

    </main>

    <!-- Footer Produk -->
    <footer class="bg-surface border-t border-line mt-10">
        <div class="max-w-6xl mx-auto px-6 py-8 grid grid-cols-1 md:grid-cols-3 gap-6 text-xs text-ink-muted">
            <div class="space-y-2">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-full bg-brand text-white flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21c-4.97 0-9-4.03-9-9 0-4.97 4.03-9 9-9 4.97 0 9 4.03 9 9 0 1.66-.45 3.22-1.24 4.56M12 21c0-4.5 3.5-8 8-8M12 21V9" /></svg>
                    </div>
                    <span class="font-display font-extrabold text-base text-ink">FarmBridge</span>
                </div>
                <p class="leading-relaxed">
                    Platform penghubung petani lokal dengan pembeli rumah tangga, restoran, hotel, dan distributor pangan melalui transaksi langsung maupun pasokan kolektif yang transparan.
                </p>
            </div>

            <div>
                <div class="font-display font-bold text-ink mb-2.5">Kategori Komoditas</div>
                <div class="flex flex-wrap gap-1.5">
                    @foreach($commodities->take(8) as $c)
                        <a href="{{ route('farmbridge.index', ['commodity' => $c->id]) }}#katalog"
                           class="px-2.5 py-1 rounded-full bg-ground hover:bg-brand-soft hover:text-brand font-medium transition-colors">
                            {{ $c->name }}
                        </a>
                    @endforeach
                </div>
            </div>

            <div>
                <div class="font-display font-bold text-ink mb-2.5">Akses Cepat Akun</div>
                <ul class="space-y-1.5">
                    <li><a href="{{ route('register') }}" class="hover:text-brand font-semibold">Daftar Akun Pembeli</a></li>
                    <li><a href="{{ route('register') }}" class="hover:text-brand font-semibold">Daftar sebagai Petani Mitra</a></li>
                    <li><a href="{{ route('login') }}" class="hover:text-brand font-semibold">Masuk ke Akun Anda</a></li>
                    <li><a href="#harga-pasar" class="hover:text-brand font-semibold">Cek Harga Acuan PIHPS</a></li>
                </ul>
            </div>
        </div>
        <div class="border-t border-line py-4 px-6">
            <div class="max-w-6xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-2 text-[11px] text-ink-muted">
                <span>&copy; {{ date('Y') }} FarmBridge. Pasar Panen Segar &amp; Pasokan Kolektif Petani Indonesia.</span>
                <span>Transaksi Dilindungi Sistem Escrow</span>
            </div>
        </div>
    </footer>

</body>
</html>
