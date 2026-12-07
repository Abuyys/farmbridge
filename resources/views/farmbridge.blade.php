<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>FarmBridge — Platform Agribisnis Kolektif & Marketplace Petani</title>
    <!-- Tailwind CSS CDN & Alpine.js -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 antialiased min-h-screen flex flex-col" x-data="{ activeTab: '{{ $initialTab ?? session('active_tab', 'marketplace') }}', adminSection: 'overview', buyModal: false, cartModal: false, selectedProduct: null, buyQty: 10, deliveryAddress: @js($currentUser?->buyerProfile?->address ?? 'Jl. Merdeka No. 10, Bandung'), contributeModal: false, selectedDemand: null, contributeQty: 50, newListingModal: false, editListingModal: false, selectedListing: null, editCommodityModal: false, selectedCommodity: null, newDemandModal: false, newHarvestPlanModal: false, editHarvestPlanModal: false, selectedHarvestPlan: null, resetPasswordModal: false, selectedResetUser: null }">

    <!-- Top Announcement Bar -->
    <div class="bg-emerald-950 text-emerald-200 text-xs px-4 py-2 border-b border-emerald-900/50">
        <div class="max-w-7xl mx-auto flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center space-x-2">
                <span class="inline-block w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                <span><strong>MySQL XAMPP Live</strong> • Database: <code>farmbridge</code> • Port: 3306</span>
            </div>
            <div class="flex items-center space-x-3 text-emerald-300">
                <span>Versi: Laravel 10 (Tanpa Docker)</span>
                <span>•</span>
                <span>SDG 8: Ekonomi Berkelanjutan</span>
            </div>
        </div>
    </div>

    <!-- Main Navigation Bar -->
    <header class="bg-white border-b border-slate-200 sticky top-0 z-40 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between">
            
            <!-- Logo & Brand -->
            <div class="flex items-center space-x-3">
                <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-emerald-600 to-teal-500 text-white flex items-center justify-center font-extrabold text-2xl shadow-md shadow-emerald-200">
                    🌱
                </div>
                <div>
                    <a href="/" class="text-xl font-extrabold text-slate-900 tracking-tight flex items-center space-x-1">
                        <span>Farm</span><span class="text-emerald-600">Bridge</span>
                    </a>
                    <p class="text-xs text-slate-500 font-medium">Marketplace & Pasokan Kolektif Petani</p>
                </div>
            </div>

            <!-- Auth Navigation & Role Actions -->
            <div class="flex items-center space-x-2.5 sm:space-x-3">
                @auth
                    <div class="hidden md:flex flex-col text-right">
                        <span class="text-[11px] text-slate-400 font-semibold uppercase tracking-wider">Masuk Sebagai:</span>
                        <span class="text-xs font-bold text-slate-800">
                            @if($currentRole === 'farmer')
                                🌾 {{ $currentUser->name }} <span class="text-emerald-600">(Petani)</span>
                            @elseif($currentRole === 'buyer')
                                🏢 {{ $currentUser->name }} <span class="text-blue-600">(Pembeli)</span>
                            @elseif($currentRole === 'admin')
                                🛡️ {{ $currentUser->name }} <span class="text-purple-600">(Admin)</span>
                            @endif
                        </span>
                    </div>

                    @if(in_array($currentRole, ['farmer', 'admin']))
                        <button @click="newListingModal = true" class="hidden sm:inline-flex items-center px-3.5 py-2 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-sm transition">
                            + Jual Hasil Panen
                        </button>
                    @endif
                    @if(in_array($currentRole, ['buyer', 'admin']))
                        <button @click="newDemandModal = true" class="hidden sm:inline-flex items-center px-3.5 py-2 rounded-xl text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 shadow-sm transition">
                            + Buat Permintaan Kolektif
                        </button>
                        <button type="button" @click="cartModal = true" class="inline-flex items-center space-x-1.5 px-3.5 py-2 rounded-xl text-xs font-bold text-emerald-900 bg-emerald-100 hover:bg-emerald-200 border border-emerald-300 shadow-xs transition">
                            <span>🛒 Keranjang</span>
                            <span class="px-1.5 py-0.5 rounded-full text-[10px] bg-emerald-700 text-white font-mono">{{ isset($cartItems) ? $cartItems->count() : 0 }}</span>
                        </button>
                    @endif

                    <a href="{{ route('profile.edit') }}" class="inline-flex items-center px-3 py-2 rounded-xl text-xs font-bold border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 shadow-xs transition">
                        👤 Profil
                    </a>

                    <form action="{{ route('logout') }}" method="POST" class="inline">
                        @csrf
                        <button type="submit" class="inline-flex items-center px-3 py-2 rounded-xl text-xs font-bold text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 transition">
                            Keluar
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="inline-flex items-center px-4 py-2 rounded-xl text-xs font-bold border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 shadow-xs transition">
                        Masuk
                    </a>
                    <a href="{{ route('register') }}" class="inline-flex items-center px-4 py-2 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-sm transition">
                        Daftar Akun
                    </a>
                @endauth
            </div>

        </div>
    </header>

    <!-- Notification Toasts & SLA Alerts -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4 w-full space-y-3">
        @if(session('success'))
            <div class="p-4 rounded-2xl bg-emerald-500 text-white shadow-lg flex items-center justify-between" x-data="{ show: true }" x-init="setTimeout(() => show = false, 4000)" x-show="show" x-transition>
                <div class="flex items-center space-x-3">
                    <span class="text-xl">✅</span>
                    <span class="text-sm font-semibold">{{ session('success') }}</span>
                </div>
                <button @click="show = false" class="text-emerald-100 hover:text-white font-bold">&times;</button>
            </div>
        @endif
        @if(session('error'))
            <div class="p-4 rounded-2xl bg-rose-500 text-white shadow-lg flex items-center justify-between" x-data="{ show: true }" x-init="setTimeout(() => show = false, 4000)" x-show="show" x-transition>
                <div class="flex items-center space-x-3">
                    <span class="text-xl">⚠️</span>
                    <span class="text-sm font-semibold">{{ session('error') }}</span>
                </div>
                <button @click="show = false" class="text-rose-100 hover:text-white font-bold">&times;</button>
            </div>
        @endif

        @if($errors->any())
            <div class="p-4 rounded-2xl bg-rose-50 border border-rose-300 text-rose-800 text-xs shadow-sm flex items-start justify-between gap-3" x-data="{ show: true }" x-init="setTimeout(() => show = false, 5000)" x-show="show" x-transition>
                <div class="space-y-1">
                    <strong class="font-bold block">Terjadi kesalahan input:</strong>
                    <ul class="list-disc list-inside">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
                <button @click="show = false" class="text-rose-500 hover:text-rose-800 font-bold text-base leading-none">&times;</button>
            </div>
        @endif

        @if($currentUser && !$currentUser->hasCompleteProfile())
            <div class="p-4 rounded-2xl bg-blue-50 border border-blue-200 text-blue-900 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-sm">
                <div class="text-xs sm:text-sm">
                    <strong class="font-bold block">Profil {{ $currentUser->isFarmer() ? 'Kebun / Petani' : 'Usaha Pembeli' }} Belum Lengkap</strong>
                    <span>Lengkapi alamat dan detail kontak Anda agar proses transaksi dan pengiriman berjalan lancar.</span>
                </div>
                <a href="{{ route('profile.edit') }}" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shrink-0 transition">
                    Lengkapi Profil &rarr;
                </a>
            </div>
        @endif

        @if($currentRole === 'farmer' && isset($newlyAutoCancelled) && count($newlyAutoCancelled) > 0)
            <div class="p-4 rounded-2xl bg-rose-600 text-white shadow-lg flex items-center justify-between" x-data="{ show: true }" x-init="setTimeout(() => show = false, 5000)" x-show="show" x-transition>
                <div class="flex items-center space-x-3">
                    <span class="text-xl">❌</span>
                    <div class="text-xs sm:text-sm">
                        <strong class="block">Pembatalan Otomatis (SLA 14 Hari Terlewati):</strong>
                        <span>{{ count($newlyAutoCancelled) }} kontribusi kolektif dibatalkan otomatis karena tidak dikirimkan dalam 14 hari. Kuota permintaan telah dikembalikan.</span>
                    </div>
                </div>
                <button @click="show = false" class="text-rose-100 hover:text-white font-bold">&times;</button>
            </div>
        @endif

        @if(in_array($currentRole, ['buyer', 'admin']) && isset($newlyClosedDemands) && count($newlyClosedDemands) > 0)
            <div class="p-4 rounded-2xl bg-indigo-600 text-white shadow-lg flex items-center justify-between" x-data="{ show: true }" x-init="setTimeout(() => show = false, 5000)" x-show="show" x-transition>
                <div class="flex items-center space-x-3">
                    <span class="text-xl">💸</span>
                    <div class="text-xs sm:text-sm">
                        <strong class="block">Penutupan Deadline Kolektif &amp; Refund Otomatis:</strong>
                        <span>{{ count($newlyClosedDemands) }} permintaan kolektif melewati batas waktu dan telah ditutup otomatis. Selisih dana yang tidak terpenuhi telah dikembalikan (refund).</span>
                    </div>
                </div>
                <button @click="show = false" class="text-indigo-100 hover:text-white font-bold">&times;</button>
            </div>
        @endif

        @if(in_array($currentRole, ['farmer', 'admin']) && isset($slaWarningItems) && $slaWarningItems->count() > 0)
            <div class="p-4 rounded-2xl bg-amber-50 border-2 border-amber-400 text-amber-900 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-start space-x-3">
                    <span class="text-2xl">⏰</span>
                    <div class="text-xs sm:text-sm">
                        <strong class="font-extrabold text-amber-950 block">Peringatan Pengiriman SLA (Sudah Melewati 10 Hari!):</strong>
                        <span>Ada <strong>{{ $slaWarningItems->count() }} pasokan kolektif Anda</strong> yang disetujui lebih dari 10 hari lalu dan belum dikirimkan. Segera ubah status menjadi <strong>Sedang Dikirim</strong> sebelum dibatalkan otomatis pada hari ke-14!</span>
                    </div>
                </div>
                <button @click="activeTab = 'collective'" class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold text-xs shrink-0 shadow-sm transition">
                    Lihat Pasokan &rarr;
                </button>
            </div>
        @endif
    </div>

    <!-- Hero Section -->
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 pb-4 w-full">
        <div class="bg-gradient-to-r from-emerald-900 via-teal-900 to-slate-900 rounded-3xl p-8 sm:p-12 text-white shadow-xl relative overflow-hidden">
            <div class="max-w-2xl relative z-10">
                <div class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/40 mb-3">
                    🌾 Direct Marketplace & Collective Order
                </div>
                <h1 class="text-3xl sm:text-4xl lg:text-5xl font-black tracking-tight leading-tight mb-4">
                    Hubungkan Hasil Panen Petani Langsung dengan Pembeli
                </h1>
                <p class="text-slate-300 text-sm sm:text-base leading-relaxed mb-6">
                    Beli hasil pertanian segar langsung dari petani, atau buat permintaan kuantitas besar yang dipenuhi bersama oleh kelompok tani secara transparan tanpa perantara.
                </p>
                <div class="flex flex-wrap items-center gap-3">
                    <button @click="activeTab = 'marketplace'" :class="activeTab === 'marketplace' ? 'bg-white text-emerald-900 shadow-lg' : 'bg-white/10 text-white hover:bg-white/20'" class="px-5 py-3 rounded-xl text-xs sm:text-sm font-bold transition">
                        {{ $currentRole === 'farmer' ? '🌾 Barang Jualan Saya' : '🛒 Belanja di Marketplace' }}
                    </button>
                    @if(in_array($currentRole, ['farmer', 'admin']))
                        <button @click="activeTab = 'incoming_orders'" :class="activeTab === 'incoming_orders' ? 'bg-white text-emerald-900 shadow-lg' : 'bg-white/10 text-white hover:bg-white/20'" class="px-5 py-3 rounded-xl text-xs sm:text-sm font-bold transition">
                            📦 Pesanan Pembelian ({{ isset($incomingOrders) ? $incomingOrders->where('status', 'packing')->count() : 0 }})
                        </button>
                    @endif
                    @if($currentUser)
                        <button @click="activeTab = 'collective'" :class="activeTab === 'collective' ? 'bg-white text-emerald-900 shadow-lg' : 'bg-white/10 text-white hover:bg-white/20'" class="px-5 py-3 rounded-xl text-xs sm:text-sm font-bold transition">
                            🤝 Permintaan Kolektif (Urun Pasok)
                        </button>
                    @endif
                    @if(in_array($currentRole, ['farmer', 'buyer', 'admin']))
                        <button @click="activeTab = 'smart_matching'" :class="activeTab === 'smart_matching' ? 'bg-white text-emerald-900 shadow-lg' : 'bg-white/10 text-white hover:bg-white/20'" class="px-5 py-3 rounded-xl text-xs sm:text-sm font-bold transition">
                            {{ $currentRole === 'buyer' ? '✨ Smart Matching' : '🌱 Rencana Panen & Smart Match' }}
                        </button>
                    @endif
                    <button @click="activeTab = 'prices'" :class="activeTab === 'prices' ? 'bg-white text-emerald-900 shadow-lg' : 'bg-white/10 text-white hover:bg-white/20'" class="px-5 py-3 rounded-xl text-xs sm:text-sm font-bold transition">
                        📊 Harga Acuan PIHPS
                    </button>
                </div>
            </div>
            <!-- Background Decorative Shape -->
            <div class="absolute -right-16 -bottom-16 w-80 h-80 rounded-full bg-emerald-500/10 blur-3xl pointer-events-none"></div>
        </div>
    </section>

    <!-- Main Navigation Tabs -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-4 w-full">
        <div class="flex items-center justify-between border-b border-slate-200">
            <nav class="flex space-x-8 overflow-x-auto">
                <button @click="activeTab = 'marketplace'" :class="activeTab === 'marketplace' ? 'border-emerald-600 text-emerald-600 font-bold' : 'border-transparent text-slate-500 hover:text-slate-700'" class="py-4 px-1 border-b-2 text-sm transition flex items-center space-x-2 whitespace-nowrap">
                    <span>{{ $currentRole === 'farmer' ? '🌾 Barang Jualan Saya' : '🛒 Marketplace Hasil Panen' }}</span>
                    <span class="ml-2 py-0.5 px-2 rounded-full text-xs bg-slate-100 text-slate-600 font-mono">{{ $products->count() }}</span>
                </button>
                @if(in_array($currentRole, ['farmer', 'admin']))
                    <button @click="activeTab = 'incoming_orders'" :class="activeTab === 'incoming_orders' ? 'border-emerald-600 text-emerald-600 font-bold' : 'border-transparent text-slate-500 hover:text-slate-700'" class="py-4 px-1 border-b-2 text-sm transition flex items-center space-x-2 whitespace-nowrap">
                        <span>📦 Pesanan Pembelian</span>
                        <span class="ml-2 py-0.5 px-2 rounded-full text-xs bg-orange-100 text-orange-700 font-mono">{{ isset($incomingOrders) ? $incomingOrders->count() : 0 }}</span>
                    </button>
                @endif
                @if($currentUser)
                    <button @click="activeTab = 'collective'" :class="activeTab === 'collective' ? 'border-emerald-600 text-emerald-600 font-bold' : 'border-transparent text-slate-500 hover:text-slate-700'" class="py-4 px-1 border-b-2 text-sm transition flex items-center space-x-2 whitespace-nowrap">
                        <span>🤝 Collective Order (Partai Besar)</span>
                        <span class="ml-2 py-0.5 px-2 rounded-full text-xs bg-emerald-100 text-emerald-700 font-mono">{{ $demands->count() }}</span>
                    </button>
                @endif
                @if(in_array($currentRole, ['farmer', 'buyer', 'admin']))
                    <button @click="activeTab = 'smart_matching'" :class="activeTab === 'smart_matching' ? 'border-emerald-600 text-emerald-600 font-bold' : 'border-transparent text-slate-500 hover:text-slate-700'" class="py-4 px-1 border-b-2 text-sm transition flex items-center space-x-2 whitespace-nowrap">
                        <span>{{ $currentRole === 'buyer' ? '✨ Smart Matching' : '🌱 Rencana Panen & Smart Match' }}</span>
                        <span class="ml-2 py-0.5 px-2 rounded-full text-xs bg-teal-100 text-teal-700 font-mono">{{ isset($smartMatches) ? $smartMatches->count() : 0 }}</span>
                    </button>
                @endif
                <button @click="activeTab = 'prices'" :class="activeTab === 'prices' ? 'border-emerald-600 text-emerald-600 font-bold' : 'border-transparent text-slate-500 hover:text-slate-700'" class="py-4 px-1 border-b-2 text-sm transition flex items-center space-x-2 whitespace-nowrap">
                    <span>📊 Referensi Harga Pasar</span>
                </button>
                @if($currentUser)
                    <button @click="activeTab = 'my_activity'" :class="activeTab === 'my_activity' ? 'border-emerald-600 text-emerald-600 font-bold' : 'border-transparent text-slate-500 hover:text-slate-700'" class="py-4 px-1 border-b-2 text-sm transition flex items-center space-x-2 whitespace-nowrap">
                        <span>{{ $currentRole === 'admin' ? '🛡️ Panel Kelola & Monitoring Admin' : '📋 Riwayat Transaksi Saya' }}</span>
                    </button>
                @endif
            </nav>

            <div class="text-xs text-slate-500 hidden sm:block">
                Mode: <strong class="text-slate-800">{{ ucfirst($currentRole) }}</strong>
            </div>
        </div>
    </div>

    <!-- Main Content Area -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 w-full flex-1">

        <!-- ========================================== -->
        <!-- TAB 1: DIRECT MARKETPLACE                  -->
        <!-- ========================================== -->
        <div x-show="activeTab === 'marketplace'" x-transition>
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
                <div>
                    @if($currentRole === 'farmer')
                        <h2 class="text-2xl font-black text-slate-900 tracking-tight">Barang yang Saya Jual ({{ $currentUser->name ?? 'Petani' }})</h2>
                        <p class="text-xs sm:text-sm text-slate-500">Menampilkan khusus produk panen milik Anda sendiri. Akun petani hanya mengelola jualannya dan tidak dapat membeli barang.</p>
                    @else
                        <h2 class="text-2xl font-black text-slate-900 tracking-tight">Katalog Hasil Panen Petani</h2>
                        <p class="text-xs sm:text-sm text-slate-500">Stok riil dipanen langsung dari kebun petani mitra FarmBridge.</p>
                    @endif
                </div>
                @if(in_array($currentRole, ['farmer', 'admin']))
                    <button @click="newListingModal = true" class="inline-flex items-center space-x-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow transition">
                        <span>+ Tambah Jualan Baru</span>
                    </button>
                @endif
            </div>

            <!-- Bar Pencarian & Filter Marketplace -->
            <form action="{{ route('farmbridge.index') }}" method="GET" class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs mb-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
                <input type="hidden" name="tab" value="marketplace">
                <div class="lg:col-span-2">
                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Cari Produk / Petani / Kota</label>
                    <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Misal: Cabai, Lembang, Pak Budi..." class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-xs text-slate-900 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Komoditas</label>
                    <select name="commodity" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs text-slate-900 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                        <option value="">Semua Komoditas</option>
                        @foreach($commodities as $c)
                            <option value="{{ $c->id }}" {{ (string)($filters['commodity'] ?? '') === (string)$c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Grade</label>
                    <input type="text" name="grade" value="{{ $filters['grade'] ?? '' }}" placeholder="Misal: Grade A" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-xs text-slate-900 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Urutkan</label>
                    <select name="sort" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs text-slate-900 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                        <option value="latest" {{ ($filters['sort'] ?? 'latest') === 'latest' ? 'selected' : '' }}>Terbaru</option>
                        <option value="price_asc" {{ ($filters['sort'] ?? '') === 'price_asc' ? 'selected' : '' }}>Harga Termurah</option>
                        <option value="price_desc" {{ ($filters['sort'] ?? '') === 'price_desc' ? 'selected' : '' }}>Harga Termahal</option>
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit" class="flex-1 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs transition">
                        🔍 Cari
                    </button>
                    @if(!empty($filters['q']) || !empty($filters['commodity']) || !empty($filters['grade']) || (($filters['sort'] ?? 'latest') !== 'latest'))
                        <a href="{{ route('farmbridge.index', ['tab' => 'marketplace']) }}" class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition">
                            Reset
                        </a>
                    @endif
                </div>
            </form>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                @forelse($products as $prod)
                    <div class="bg-white rounded-3xl border border-slate-200 overflow-hidden shadow-sm hover:shadow-md transition flex flex-col justify-between">
                        <div>
                            @if($prod->image_path)
                                <div class="h-40 w-full bg-slate-100 overflow-hidden border-b border-slate-100">
                                    <img src="{{ asset($prod->image_path) }}" alt="{{ $prod->title }}" class="w-full h-full object-cover">
                                </div>
                            @else
                                <div class="h-24 w-full bg-gradient-to-br from-emerald-50 via-teal-50 to-slate-100 border-b border-slate-100 flex items-center justify-center text-3xl">
                                    🌾
                                </div>
                            @endif

                            <!-- Header Card / Badge -->
                            <div class="p-5 pb-3">
                                <div class="flex items-center justify-between mb-2">
                                    <span class="px-2.5 py-1 rounded-lg text-[10px] font-extrabold uppercase tracking-wider bg-emerald-100 text-emerald-800">
                                        {{ $prod->commodity->name }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-slate-100 text-slate-700">
                                        {{ $prod->grade ?? 'Grade A' }}
                                    </span>
                                </div>
                                <h3 class="font-bold text-slate-900 text-base leading-snug line-clamp-2">
                                    {{ $prod->title }}
                                </h3>
                                <p class="text-xs text-slate-500 mt-1 line-clamp-2">
                                    {{ $prod->description }}
                                </p>
                            </div>

                            <!-- Petani & Lokasi -->
                            <div class="px-5 py-2.5 bg-slate-50 border-t border-b border-slate-100 text-xs text-slate-600 flex items-center space-x-2">
                                <span>🌾</span>
                                <div class="truncate">
                                    <span class="font-semibold text-slate-800">{{ $prod->farmer->name ?? 'Petani' }}</span>
                                    <span class="text-slate-400">• {{ $prod->farmer->farmerProfile->city ?? 'Bandung Barat' }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Footer Card: Harga & Tombol Beli -->
                        <div class="p-5 pt-4">
                            <div class="flex items-baseline justify-between mb-3">
                                <div>
                                    <span class="text-xs text-slate-400 font-semibold block">Harga per {{ $prod->commodity->unit }}</span>
                                    <span class="text-xl font-extrabold text-emerald-700">
                                        Rp {{ number_format($prod->price_per_unit, 0, ',', '.') }}
                                    </span>
                                </div>
                                <div class="text-right">
                                    <span class="text-xs text-slate-400 font-semibold block">Stok Tersedia</span>
                                    <span class="text-xs font-bold text-slate-800 px-2 py-0.5 rounded bg-slate-100">
                                        {{ number_format($prod->available_quantity, 0, ',', '.') }} {{ $prod->commodity->unit }}
                                    </span>
                                </div>
                            </div>

                            @if($currentRole === 'farmer')
                                <div class="space-y-2">
                                    <div class="w-full py-1.5 px-3 rounded-xl font-bold text-[11px] bg-emerald-50 text-emerald-800 border border-emerald-200 text-center">
                                        Status: {{ strtoupper($prod->status) }}
                                    </div>
                                    <div class="grid grid-cols-2 gap-2">
                                        <button type="button" @click="selectedListing = {{ $prod }}; editListingModal = true" class="py-2 px-3 rounded-xl font-bold text-xs bg-amber-500 hover:bg-amber-600 text-white shadow-xs transition">
                                            ✏️ Edit
                                        </button>
                                        <form action="{{ route('farmbridge.delete-listing') }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus barang jualan ini?')">
                                            @csrf
                                            <input type="hidden" name="listing_id" value="{{ $prod->id }}">
                                            <button type="submit" class="w-full py-2 px-3 rounded-xl font-bold text-xs bg-rose-500 hover:bg-rose-600 text-white shadow-xs transition">
                                                🗑️ Hapus
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @elseif($currentRole === 'admin')
                                <div class="space-y-2">
                                    <div class="w-full py-1 px-2.5 rounded-xl font-bold text-[10px] text-center {{ $prod->status === 'active' ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-slate-200 text-slate-700' }}">
                                        Status: {{ strtoupper($prod->status) }}
                                    </div>

                                    <form action="{{ route('farmbridge.admin.listings.toggle') }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="listing_id" value="{{ $prod->id }}">
                                        <button type="submit" class="w-full py-2 px-3 rounded-xl font-bold text-xs shadow-xs transition {{ $prod->status === 'active' ? 'bg-slate-700 hover:bg-slate-800 text-white' : 'bg-emerald-600 hover:bg-emerald-700 text-white' }}">
                                            {{ $prod->status === 'active' ? '🚫 Nonaktifkan Barang' : '✅ Aktifkan Barang' }}
                                        </button>
                                    </form>

                                    @if($prod->status === 'active' && $prod->available_quantity > 0)
                                        <div class="grid grid-cols-2 gap-2">
                                            <form action="{{ route('farmbridge.cart.add') }}" method="POST">
                                                @csrf
                                                <input type="hidden" name="product_id" value="{{ $prod->id }}">
                                                <input type="hidden" name="quantity" value="1">
                                                <button type="submit" class="w-full py-2 px-2 rounded-xl font-bold text-[11px] bg-blue-600 hover:bg-blue-700 text-white transition">
                                                    🛒 + Keranjang
                                                </button>
                                            </form>
                                            <button @click="selectedProduct = {{ $prod }}; buyQty = 10; buyModal = true" class="py-2 px-2 rounded-xl font-bold text-[11px] bg-emerald-600 hover:bg-emerald-700 text-white transition">
                                                Beli Langsung
                                            </button>
                                        </div>
                                    @endif

                                    @if($currentUser && $prod->farmer_id === $currentUser->id)
                                        <div class="grid grid-cols-2 gap-2">
                                            <button type="button" @click="selectedListing = {{ $prod }}; editListingModal = true" class="py-1.5 px-2 rounded-xl font-bold text-[11px] bg-amber-500 hover:bg-amber-600 text-white transition">
                                                ✏️ Edit
                                            </button>
                                            <form action="{{ route('farmbridge.delete-listing') }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus barang jualan ini?')">
                                                @csrf
                                                <input type="hidden" name="listing_id" value="{{ $prod->id }}">
                                                <button type="submit" class="w-full py-1.5 px-2 rounded-xl font-bold text-[11px] bg-rose-500 hover:bg-rose-600 text-white transition">
                                                    🗑️ Hapus
                                                </button>
                                            </form>
                                        </div>
                                    @endif
                                </div>
                            @elseif($prod->available_quantity <= 0)
                                <button disabled class="w-full py-2.5 px-4 rounded-xl font-bold text-xs bg-slate-200 text-slate-400 cursor-not-allowed">
                                    Habis Terjual
                                </button>
                            @elseif($currentRole === 'buyer')
                                <div class="space-y-2">
                                    <form action="{{ route('farmbridge.cart.add') }}" method="POST" class="flex items-center gap-2">
                                        @csrf
                                        <input type="hidden" name="product_id" value="{{ $prod->id }}">
                                        <input type="number" name="quantity" value="1" min="1" max="{{ $prod->available_quantity }}" class="w-16 px-2 py-2 rounded-xl border border-slate-300 text-xs font-bold text-center text-slate-900">
                                        <button type="submit" class="flex-1 py-2 px-3 rounded-xl font-bold text-xs bg-blue-600 hover:bg-blue-700 text-white shadow-xs transition">
                                            🛒 + Keranjang
                                        </button>
                                    </form>
                                    <button @click="selectedProduct = {{ $prod }}; buyQty = 10; buyModal = true" class="w-full py-2.5 px-4 rounded-xl font-bold text-xs bg-emerald-600 hover:bg-emerald-700 text-white shadow-sm transition flex items-center justify-center space-x-2">
                                        <span>Beli Langsung</span>
                                        <span>&rarr;</span>
                                    </button>
                                </div>
                            @elseif($currentRole === 'guest')
                                <a href="{{ route('login') }}" class="w-full py-2.5 px-4 rounded-xl font-bold text-xs bg-slate-800 hover:bg-slate-900 text-white shadow-sm transition flex items-center justify-center space-x-2">
                                    <span>Masuk sebagai Pembeli untuk Beli</span>
                                </a>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="col-span-4 p-12 text-center bg-white rounded-3xl border border-slate-200">
                        <p class="text-slate-500 font-medium">
                            {{ $currentRole === 'farmer' ? 'Anda belum memiliki barang jualan yang diterbitkan.' : 'Belum ada listing produk di marketplace saat ini.' }}
                        </p>
                    </div>
                @endforelse
            </div>
        </div>

        @if(in_array($currentRole, ['farmer', 'admin']))
            <!-- ========================================== -->
            <!-- TAB PETANI: PESANAN PEMBELIAN MASUK        -->
            <!-- ========================================== -->
            <div x-show="activeTab === 'incoming_orders'" x-transition>
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
                    <div>
                        <h2 class="text-2xl font-black text-slate-900 tracking-tight">Pesanan Pembelian Masuk (Direct Marketplace)</h2>
                        <p class="text-xs sm:text-sm text-slate-500">
                            Setiap pembelian dari pembeli langsung masuk berstatus <strong>Sedang Dikemas</strong>. Setelah selesai dikemas, klik <strong>Ubah ke Dikirim</strong> agar pembeli bisa mengonfirmasi barang diterima &amp; mencairkan dana ke akun Anda.
                        </p>
                    </div>
                </div>

                @if(isset($incomingOrders) && $incomingOrders->count() > 0)
                    <div class="space-y-4">
                        @foreach($incomingOrders as $ordItem)
                            <div class="bg-white rounded-3xl border border-slate-200 p-6 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
                                <div class="space-y-1.5">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-mono text-xs font-bold text-emerald-700 bg-emerald-50 px-2.5 py-1 rounded-lg border border-emerald-200">
                                            {{ $ordItem->order->order_code ?? ('ORD-' . $ordItem->order_id) }}
                                        </span>
                                        @php
                                            $ordBadge = match($ordItem->status) {
                                                'packing' => 'bg-orange-100 text-orange-800 border-orange-300',
                                                'shipped' => 'bg-indigo-100 text-indigo-800 border-indigo-300',
                                                'completed' => 'bg-emerald-100 text-emerald-800 border-emerald-300',
                                                default => 'bg-slate-100 text-slate-700 border-slate-200',
                                            };
                                            $ordLabel = match($ordItem->status) {
                                                'packing' => '📦 Sedang Dikemas',
                                                'shipped' => '🚚 Sedang Dikirim',
                                                'completed' => '✅ Selesai (Dana Cair)',
                                                default => strtoupper($ordItem->status),
                                            };
                                        @endphp
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $ordBadge }}">
                                            {{ $ordLabel }}
                                        </span>
                                        <span class="text-[11px] text-slate-400">
                                            Dipesan: {{ optional($ordItem->created_at)->format('d M Y, H:i') }}
                                        </span>
                                    </div>

                                    <h3 class="text-base font-extrabold text-slate-900">
                                        {{ $ordItem->productListing->title ?? 'Produk Panen' }}
                                        <span class="text-xs font-semibold text-emerald-700">({{ $ordItem->productListing->commodity->name ?? '-' }})</span>
                                    </h3>

                                    <div class="text-xs text-slate-600 space-y-0.5">
                                        <div>
                                            Pembeli: <strong>{{ $ordItem->order->buyer->name ?? 'Pembeli' }}</strong>
                                            @if($ordItem->order->buyer->buyerProfile->business_name ?? null)
                                                <span>({{ $ordItem->order->buyer->buyerProfile->business_name }})</span>
                                            @endif
                                        </div>
                                        <div>
                                            Jumlah: <strong>{{ number_format($ordItem->quantity, 0, ',', '.') }} {{ $ordItem->productListing->commodity->unit ?? 'kg' }}</strong>
                                            &times; Rp {{ number_format($ordItem->unit_price, 0, ',', '.') }}
                                            = <strong class="text-emerald-700">Rp {{ number_format($ordItem->subtotal, 0, ',', '.') }}</strong>
                                        </div>
                                        <div>
                                            Alamat Pengiriman: <span class="text-slate-700">{{ $ordItem->order->delivery_address ?? '-' }}</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="flex flex-col sm:items-end gap-2 shrink-0">
                                    @if($ordItem->status === 'packing')
                                        <form action="{{ route('farmbridge.ship-order-item') }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="order_item_id" value="{{ $ordItem->id }}">
                                            <input type="hidden" name="_tab" value="incoming_orders">
                                            <button type="submit" class="px-4 py-2.5 rounded-xl text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm transition">
                                                🚚 Ubah ke Dikirim
                                            </button>
                                        </form>
                                    @elseif($ordItem->status === 'shipped')
                                        <span class="text-xs font-semibold text-indigo-700 bg-indigo-50 px-3 py-2 rounded-xl border border-indigo-200">
                                            Menunggu Pembeli klik Sudah Diterima
                                        </span>
                                    @elseif($ordItem->status === 'completed')
                                        <span class="text-xs font-bold text-emerald-700 bg-emerald-50 px-3 py-2 rounded-xl border border-emerald-200">
                                            ✓ Dana Rp {{ number_format($ordItem->subtotal, 0, ',', '.') }} sudah masuk
                                        </span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="p-12 text-center bg-white rounded-3xl border border-slate-200">
                        <p class="text-slate-500 font-medium">Belum ada pesanan pembelian yang masuk untuk produk Anda.</p>
                    </div>
                @endif
            </div>
        @endif

        @if($currentUser)
        <!-- ========================================== -->
        <!-- TAB 2: COLLECTIVE ORDER (URUN PASOK)       -->
        <!-- ========================================== -->
        <div x-show="activeTab === 'collective'" x-transition>
            <!-- Operational Workflow & SLA Banner -->
            <div class="bg-gradient-to-r from-emerald-50 via-teal-50 to-blue-50 border border-emerald-200/80 rounded-2xl p-4 sm:p-5 mb-6 shadow-sm">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-3">
                    <div class="flex items-center space-x-2 text-xs font-bold uppercase tracking-wider text-emerald-900">
                        <span>⚡</span>
                        <span>Siklus Pasokan Kolektif & Aturan Batas Waktu (SLA 14 Hari):</span>
                    </div>
                    <span class="text-[11px] font-bold text-amber-800 bg-amber-100 border border-amber-300 px-2.5 py-0.5 rounded-full">
                        ⚠️ Peringatan Kirim H+10 • ❌ Auto-Batal H+14
                    </span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                    <div class="bg-white p-3 rounded-xl border border-slate-200 shadow-xs flex items-start space-x-2">
                        <span class="w-5 h-5 rounded-full bg-orange-500 text-white font-extrabold flex items-center justify-center text-[10px] shrink-0 mt-0.5">1</span>
                        <div>
                            <strong class="text-slate-900 block font-bold">Ikut Kolektif &rarr; Dikemas</strong>
                            <p class="text-slate-500 text-[10px] leading-tight">Petani isi jumlah, langsung masuk status Sedang Dikemas (timer SLA 14 hari aktif).</p>
                        </div>
                    </div>
                    <div class="bg-white p-3 rounded-xl border border-slate-200 shadow-xs flex items-start space-x-2">
                        <span class="w-5 h-5 rounded-full bg-indigo-600 text-white font-extrabold flex items-center justify-center text-[10px] shrink-0 mt-0.5">2</span>
                        <div>
                            <strong class="text-slate-900 block font-bold">Petani Kirim Barang</strong>
                            <p class="text-slate-500 text-[10px] leading-tight">Jika siap berangkat, petani tinggal ubah status ke Sedang Dikirim.</p>
                        </div>
                    </div>
                    <div class="bg-white p-3 rounded-xl border border-slate-200 shadow-xs flex items-start space-x-2">
                        <span class="w-5 h-5 rounded-full bg-blue-600 text-white font-extrabold flex items-center justify-center text-[10px] shrink-0 mt-0.5">3</span>
                        <div>
                            <strong class="text-slate-900 block font-bold">Pembeli Sudah Terima</strong>
                            <p class="text-slate-500 text-[10px] leading-tight">Barang tiba, pembeli klik tombol Sudah Diterima.</p>
                        </div>
                    </div>
                    <div class="bg-white p-3 rounded-xl border border-slate-200 shadow-xs flex items-start space-x-2">
                        <span class="w-5 h-5 rounded-full bg-emerald-600 text-white font-extrabold flex items-center justify-center text-[10px] shrink-0 mt-0.5">4</span>
                        <div>
                            <strong class="text-slate-900 block font-bold">Selesai &amp; Uang Cair</strong>
                            <p class="text-slate-500 text-[10px] leading-tight">Status otomatis Selesai &amp; uang langsung masuk ke petani.</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
                <div>
                    <h2 class="text-2xl font-black text-slate-900 tracking-tight">Papan Permintaan Pasokan Kolektif</h2>
                    <p class="text-xs sm:text-sm text-slate-500">
                        Pembeli menentukan harga dan kuantitas partai besar. Beberapa petani bergabung memenuhi pesanan.
                    </p>
                </div>
                @if(in_array($currentRole, ['buyer', 'admin']))
                    <button @click="newDemandModal = true" class="inline-flex items-center space-x-2 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow transition">
                        <span>+ Buka Permintaan Kolektif</span>
                    </button>
                @endif
            </div>

            <!-- Bar Pencarian & Filter Collective Order -->
            <form action="{{ route('farmbridge.index') }}" method="GET" class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs mb-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                <input type="hidden" name="tab" value="collective">
                <div class="lg:col-span-2">
                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Cari Permintaan / Lokasi / Pembeli</label>
                    <input type="text" name="cq" value="{{ $filters['cq'] ?? '' }}" placeholder="Misal: Cabai, Bandung, Nusantara..." class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-xs text-slate-900 focus:ring-2 focus:ring-blue-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Komoditas</label>
                    <select name="c_commodity" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs text-slate-900 focus:ring-2 focus:ring-blue-500 focus:outline-none">
                        <option value="">Semua Komoditas</option>
                        @foreach($commodities as $c)
                            <option value="{{ $c->id }}" {{ (string)($filters['c_commodity'] ?? '') === (string)$c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Status</label>
                    <select name="c_status" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs text-slate-900 focus:ring-2 focus:ring-blue-500 focus:outline-none">
                        <option value="">Semua Status</option>
                        <option value="open" {{ ($filters['c_status'] ?? '') === 'open' ? 'selected' : '' }}>OPEN</option>
                        <option value="partially_fulfilled" {{ ($filters['c_status'] ?? '') === 'partially_fulfilled' ? 'selected' : '' }}>PARTIALLY FULFILLED</option>
                        <option value="fulfilled" {{ ($filters['c_status'] ?? '') === 'fulfilled' ? 'selected' : '' }}>FULFILLED</option>
                        <option value="expired" {{ ($filters['c_status'] ?? '') === 'expired' ? 'selected' : '' }}>EXPIRED</option>
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit" class="flex-1 px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs transition">
                        🔍 Filter
                    </button>
                    @if(!empty($filters['cq']) || !empty($filters['c_commodity']) || !empty($filters['c_status']))
                        <a href="{{ route('farmbridge.index', ['tab' => 'collective']) }}" class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition">
                            Reset
                        </a>
                    @endif
                </div>
            </form>

            <div class="space-y-6">
                @forelse($demands as $demand)
                    @php
                        $percent = $demand->required_quantity > 0 ? min(100, round(($demand->fulfilled_quantity / $demand->required_quantity) * 100)) : 0;
                        $remaining = max(0, $demand->required_quantity - $demand->fulfilled_quantity);
                    @endphp
                    <div class="bg-white rounded-3xl border border-slate-200 p-6 shadow-sm hover:shadow-md transition">
                        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                            
                            <!-- Left Info -->
                            <div class="flex-1">
                                <div class="flex flex-wrap items-center gap-2 mb-2">
                                    <span class="px-2.5 py-1 rounded-lg text-xs font-bold uppercase tracking-wider bg-blue-100 text-blue-800">
                                        {{ $demand->commodity->name }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded text-xs font-semibold bg-slate-100 text-slate-700">
                                        Target: {{ $demand->required_grade ?? 'Grade A' }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded text-xs font-semibold {{ $demand->status === 'fulfilled' ? 'bg-emerald-100 text-emerald-800' : ($demand->status === 'expired' ? 'bg-slate-200 text-slate-700' : 'bg-amber-100 text-amber-800') }}">
                                        Status: {{ strtoupper($demand->status) }}
                                    </span>
                                    @if($demand->payment)
                                        <span class="px-2 py-0.5 rounded text-xs font-bold bg-indigo-50 text-indigo-800 border border-indigo-200">
                                            💳 {{ strtoupper($demand->payment->status) }} ({{ $demand->payment->payment_reference }})
                                        </span>
                                    @else
                                        <span class="px-2 py-0.5 rounded text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                            Escrow Belum Dibayar
                                        </span>
                                    @endif
                                </div>

                                <h3 class="text-xl font-black text-slate-900 mb-1">
                                    Dibutuhkan {{ number_format($demand->required_quantity, 0, ',', '.') }} {{ $demand->commodity->unit }} {{ $demand->commodity->name }}
                                </h3>
                                <p class="text-xs text-slate-500 flex items-center space-x-2">
                                    <span>🏢 <strong>{{ $demand->buyer->name ?? 'Pembeli' }}</strong> ({{ $demand->buyer->buyerProfile->business_type ?? 'Usaha Kuliner' }})</span>
                                    <span>•</span>
                                    <span>📍 {{ $demand->delivery_location }}</span>
                                </p>

                                <!-- Progress Bar -->
                                <div class="mt-4">
                                    <div class="flex items-center justify-between text-xs mb-1">
                                        <span class="font-bold text-slate-700">Progres Pemenuhan Kuota: {{ $percent }}%</span>
                                        <span class="text-slate-500">Terkumpul <strong>{{ number_format($demand->fulfilled_quantity, 0, ',', '.') }}</strong> dari {{ number_format($demand->required_quantity, 0, ',', '.') }} {{ $demand->commodity->unit }}</span>
                                    </div>
                                    <div class="w-full h-3 bg-slate-100 rounded-full overflow-hidden border border-slate-200">
                                        <div class="h-full bg-emerald-500 rounded-full transition-all duration-500" style="width: {{ $percent }}%"></div>
                                    </div>
                                </div>

                                <!-- Daftar Pasokan Petani & Aksi Interaktif Sesuai Role -->
                                @php
                                    $allItems = $demand->collectiveBatch ? $demand->collectiveBatch->items : collect();
                                    $visibleItems = ($currentRole === 'farmer' && $currentUser)
                                        ? $allItems->filter(fn($it) => $it->harvestPlan && $it->harvestPlan->farmer_id === $currentUser->id)
                                        : $allItems;
                                @endphp
                                @if($visibleItems->count() > 0)
                                    <div class="mt-4 pt-4 border-t border-slate-100">
                                        <span class="text-xs font-bold text-slate-700 block mb-2.5">
                                            {{ $currentRole === 'farmer' ? 'Pasokan Saya di Permintaan Ini:' : 'Daftar Pasokan Petani (Langsung Dikemas & SLA 14 Hari):' }}
                                        </span>
                                        <div class="space-y-2.5">
                                            @foreach($visibleItems as $item)
                                                <div class="p-3.5 rounded-2xl {{ $item->isWarningPeriod() ? 'bg-amber-50/90 border-2 border-amber-400' : ($item->status === 'auto_cancelled' ? 'bg-rose-50/70 border border-rose-200' : 'bg-slate-50 border border-slate-200') }} flex flex-col gap-2.5 text-xs">
                                                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
                                                        <div>
                                                            <div class="flex flex-wrap items-center gap-2">
                                                                <span class="font-bold text-slate-900">🌾 {{ $item->harvestPlan->farmer->name ?? 'Petani' }}</span>
                                                                <span class="text-slate-500">• {{ number_format($item->contributed_quantity, 0, ',', '.') }} {{ $demand->commodity->unit }}</span>
                                                                
                                                                @if(in_array($item->status, ['accepted', 'packing']))
                                                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-orange-100 text-orange-800 border border-orange-300">
                                                                        1. SEDANG DIKEMAS (Hari ke-{{ $item->days_passed }}/14)
                                                                    </span>
                                                                @elseif($item->status === 'shipped')
                                                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-indigo-100 text-indigo-800 border border-indigo-300">
                                                                        2. SEDANG DIKIRIM (Menunggu Pembeli Klik Diterima)
                                                                    </span>
                                                                @elseif($item->status === 'completed')
                                                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-300">
                                                                        3. SELESAI (DANA CAIR KE PETANI)
                                                                    </span>
                                                                @elseif($item->status === 'auto_cancelled')
                                                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-100 text-rose-800 border border-rose-300">
                                                                        ❌ DIBATALKAN OTOMATIS (Lewat 14 Hari)
                                                                    </span>
                                                                @elseif($item->status === 'cancelled')
                                                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-slate-200 text-slate-700 border border-slate-300">
                                                                        DIBATALKAN PETANI
                                                                    </span>
                                                                @endif
                                                            </div>
                                                            <p class="text-[11px] text-slate-500 mt-1">
                                                                Nilai Transaksi: <strong>Rp {{ number_format($item->contributed_quantity * $item->unit_price, 0, ',', '.') }}</strong>
                                                                @if($item->packed_at)
                                                                    <span class="text-slate-400">• Dikemas: {{ $item->packed_at->format('d M H:i') }}</span>
                                                                @endif
                                                                @if($item->shipped_at)
                                                                    <span class="text-indigo-600 font-medium">• Dikirim: {{ $item->shipped_at->format('d M H:i') }}</span>
                                                                @endif
                                                            </p>
                                                        </div>

                                                        <!-- Aksi Khusus Sesuai Role & Kepemilikan -->
                                                        @php
                                                            $isItemOwner = $currentUser && ($item->harvestPlan?->farmer_id === $currentUser->id);
                                                            $isDemandOwner = $currentUser && ($demand->buyer_id === $currentUser->id);
                                                        @endphp
                                                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                                                            @if(in_array($item->status, ['accepted', 'packing']) && in_array($currentRole, ['farmer', 'admin']) && $isItemOwner)
                                                                <form action="{{ route('farmbridge.ship-contribution') }}" method="POST">
                                                                    @csrf
                                                                    <input type="hidden" name="item_id" value="{{ $item->id }}">
                                                                    <button type="submit" class="px-3 py-1.5 rounded-xl text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm transition">
                                                                        🚚 Ubah ke Dikirim
                                                                    </button>
                                                                </form>
                                                                <form action="{{ route('farmbridge.cancel-contribution') }}" method="POST" onsubmit="return confirm('Yakin membatalkan pasokan kolektif ini? Kuota permintaan akan dikembalikan.')">
                                                                    @csrf
                                                                    <input type="hidden" name="item_id" value="{{ $item->id }}">
                                                                    <button type="submit" class="px-3 py-1.5 rounded-xl text-xs font-bold text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 transition">
                                                                        ❌ Batalkan
                                                                    </button>
                                                                </form>
                                                            @elseif($item->status === 'shipped' && in_array($currentRole, ['buyer', 'admin']) && $isDemandOwner)
                                                                <form action="{{ route('farmbridge.confirm-receipt') }}" method="POST">
                                                                    @csrf
                                                                    <input type="hidden" name="item_id" value="{{ $item->id }}">
                                                                    <button type="submit" class="px-3 py-1.5 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-sm transition">
                                                                        ✓ Sudah Diterima (Cairkan Dana)
                                                                    </button>
                                                                </form>
                                                            @elseif(in_array($item->status, ['accepted', 'packing']))
                                                                <span class="text-[11px] text-orange-700 bg-orange-50 px-2 py-1 rounded border border-orange-200">Sedang dikemas oleh <strong>{{ $item->harvestPlan->farmer->name ?? 'Petani' }}</strong></span>
                                                            @elseif($item->status === 'shipped')
                                                                <span class="text-[11px] text-indigo-700 bg-indigo-50 px-2 py-1 rounded border border-indigo-200">Menunggu Pembeli mengonfirmasi barang sudah diterima</span>
                                                            @elseif($item->status === 'completed')
                                                                <span class="text-[11px] text-emerald-700 font-bold bg-emerald-50 px-2 py-1 rounded border border-emerald-200">✓ Selesai &bull; Dana Masuk ke Petani Rp {{ number_format($item->accepted_quantity * $item->unit_price, 0, ',', '.') }}</span>
                                                            @elseif($item->status === 'auto_cancelled')
                                                                <span class="text-[11px] text-rose-700 font-bold bg-rose-100 px-2 py-1 rounded border border-rose-200">Dibatalkan otomatis (tidak dikirim &gt;14 hari)</span>
                                                            @endif
                                                        </div>
                                                    </div>

                                                    <!-- Peringatan SLA Hari ke-10..13 -->
                                                    @if($item->isWarningPeriod())
                                                        <div class="p-2.5 rounded-xl bg-amber-100 border border-amber-300 text-amber-950 text-[11px] flex items-center justify-between gap-2">
                                                            <span>⚠️ <strong>PERINGATAN H+{{ $item->days_passed }}:</strong> Pasokan belum dikirimkan! Harap segera ubah ke <strong>Sedang Dikirim</strong> dalam {{ 14 - $item->days_passed }} hari lagi sebelum otomatis dibatalkan di H+14.</span>
                                                        </div>
                                                    @endif

                                                    <!-- Panel Uji Simulasi Waktu SLA (khusus item accepted / packing) -->
                                                    @if(in_array($item->status, ['accepted', 'packing']))
                                                        <div class="pt-2 border-t border-slate-200/70 flex flex-wrap items-center justify-between gap-2 text-[10px] text-slate-500">
                                                            <span>⏱️ Uji Simulasi Timer SLA (Status saat ini: <strong>Hari ke-{{ $item->days_passed }}</strong> sejak disetujui):</span>
                                                            <div class="flex items-center gap-1.5">
                                                                <form action="{{ route('farmbridge.simulate-sla') }}" method="POST" class="inline">
                                                                    @csrf
                                                                    <input type="hidden" name="item_id" value="{{ $item->id }}">
                                                                    <input type="hidden" name="days" value="11">
                                                                    <button type="submit" class="px-2 py-1 rounded-lg bg-amber-100 hover:bg-amber-200 text-amber-900 font-bold border border-amber-300 transition">
                                                                        Simulasi H+11 (Peringatan)
                                                                    </button>
                                                                </form>
                                                                <form action="{{ route('farmbridge.simulate-sla') }}" method="POST" class="inline">
                                                                    @csrf
                                                                    <input type="hidden" name="item_id" value="{{ $item->id }}">
                                                                    <input type="hidden" name="days" value="14">
                                                                    <button type="submit" class="px-2 py-1 rounded-lg bg-rose-100 hover:bg-rose-200 text-rose-900 font-bold border border-rose-300 transition">
                                                                        Simulasi H+14 (Auto-Batal)
                                                                    </button>
                                                                </form>
                                                            </div>
                                                        </div>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            </div>

                            <!-- Right CTA & Price Box -->
                            <div class="lg:w-72 bg-slate-50 rounded-2xl p-5 border border-slate-200 flex flex-col justify-between">
                                <div>
                                    <span class="text-xs text-slate-400 font-semibold uppercase tracking-wider block">Harga Beli Pasokan</span>
                                    <span class="text-2xl font-black text-emerald-700">
                                        Rp {{ number_format($demand->buyer_price, 0, ',', '.') }}
                                    </span>
                                    <span class="text-xs text-slate-500">/ {{ $demand->commodity->unit }}</span>

                                    <div class="mt-3 text-xs text-slate-600 space-y-1">
                                        <div class="flex justify-between">
                                            <span>Sisa Kebutuhan:</span>
                                            <strong class="text-rose-600">{{ number_format($remaining, 0, ',', '.') }} {{ $demand->commodity->unit }}</strong>
                                        </div>
                                        <div class="flex justify-between">
                                            <span>Target Panen:</span>
                                            <strong class="text-slate-800">{{ \Carbon\Carbon::parse($demand->needed_date)->format('d M Y') }}</strong>
                                        </div>
                                        <div class="flex justify-between">
                                            <span>Deadline Kolektif:</span>
                                            <strong class="{{ $demand->deadline_at && $demand->deadline_at->isPast() ? 'text-rose-600' : 'text-slate-800' }}">
                                                {{ $demand->deadline_at ? $demand->deadline_at->format('d M Y, H:i') : '-' }}
                                            </strong>
                                        </div>
                                    </div>

                                    @if($demand->payment && $demand->payment->refunds->count() > 0)
                                        @php
                                            $totalDemandRefund = $demand->payment->refunds->sum('amount');
                                        @endphp
                                        <div class="mt-3 p-2.5 rounded-xl bg-indigo-50 border border-indigo-200 text-[11px] text-indigo-900">
                                            <strong class="block">💸 Refund Otomatis Diterbitkan:</strong>
                                            <span>Rp {{ number_format($totalDemandRefund, 0, ',', '.') }} ({{ $demand->payment->refunds->first()->refund_reference }})</span>
                                        </div>
                                    @endif
                                </div>

                                <div class="mt-4 pt-3 border-t border-slate-200 space-y-2">
                                    @if($demand->status === 'expired' || ($demand->deadline_at && $demand->deadline_at->isPast() && $remaining > 0))
                                        <button disabled class="w-full py-2.5 px-4 rounded-xl font-bold text-xs bg-slate-200 text-slate-600 cursor-not-allowed">
                                            ⏰ Deadline Berakhir (Ditutup)
                                        </button>
                                    @elseif($remaining <= 0 || $demand->status === 'fulfilled')
                                        <button disabled class="w-full py-2.5 px-4 rounded-xl font-bold text-xs bg-slate-200 text-slate-500 cursor-not-allowed">
                                            ✅ Kuota Terpenuhi
                                        </button>
                                    @elseif(in_array($currentRole, ['farmer', 'admin']))
                                        <button @click="selectedDemand = {{ $demand }}; contributeQty = Math.min(100, {{ $remaining }}); contributeModal = true" class="w-full py-2.5 px-4 rounded-xl font-bold text-xs bg-emerald-600 hover:bg-emerald-700 text-white shadow-sm transition">
                                            🌾 Ikut Pasok Hasil Panen
                                        </button>
                                    @elseif($currentRole === 'guest')
                                        <a href="{{ route('login') }}" class="block w-full py-2.5 px-4 rounded-xl font-bold text-xs text-center bg-slate-800 hover:bg-slate-900 text-white transition">
                                            Masuk sebagai Petani untuk Ikut Pasok
                                        </a>
                                    @else
                                        <div class="text-[11px] text-center text-slate-500 bg-white border border-slate-200 rounded-xl p-2.5">
                                            Khusus akun <strong>Petani</strong> untuk mengajukan pasokan panen.
                                        </div>
                                    @endif

                                    @if(in_array($currentRole, ['buyer', 'admin']) && $currentUser && $demand->buyer_id === $currentUser->id)
                                        @if(in_array($demand->status, ['open', 'partially_fulfilled']) && $remaining > 0)
                                            <form action="{{ route('farmbridge.generate-matches') }}" method="POST">
                                                @csrf
                                                <input type="hidden" name="demand_id" value="{{ $demand->id }}">
                                                <button type="submit" class="w-full py-1.5 px-3 rounded-xl font-bold text-[10px] bg-teal-50 hover:bg-teal-100 text-teal-800 border border-teal-200 transition">
                                                    ✨ Cari Petani Cocok (Smart Match)
                                                </button>
                                            </form>
                                        @endif
                                        @if(!$demand->payment && in_array($demand->status, ['open', 'partially_fulfilled']))
                                            <form action="{{ route('farmbridge.pay-demand') }}" method="POST">
                                                @csrf
                                                <input type="hidden" name="demand_id" value="{{ $demand->id }}">
                                                <button type="submit" class="w-full py-2 px-3 rounded-xl font-bold text-[11px] bg-blue-600 hover:bg-blue-700 text-white transition">
                                                    💳 Bayar Escrow Kolektif
                                                </button>
                                            </form>
                                        @elseif($demand->payment && in_array($demand->status, ['open', 'partially_fulfilled']))
                                            <form action="{{ route('farmbridge.simulate-deadline') }}" method="POST">
                                                @csrf
                                                <input type="hidden" name="demand_id" value="{{ $demand->id }}">
                                                <button type="submit" class="w-full py-1.5 px-3 rounded-xl font-bold text-[10px] bg-indigo-50 hover:bg-indigo-100 text-indigo-800 border border-indigo-200 transition">
                                                    ⏱️ Simulasi Deadline Berakhir (Hitung Refund)
                                                </button>
                                            </form>
                                        @endif
                                    @endif
                                </div>
                            </div>

                        </div>
                    </div>
                @empty
                    <div class="p-12 text-center bg-white rounded-3xl border border-slate-200">
                        <p class="text-slate-500 font-medium">Belum ada permintaan collective order yang terdaftar.</p>
                    </div>
                @endforelse
            </div>
        </div>
        @endif

        @if(in_array($currentRole, ['farmer', 'buyer', 'admin']))
            <!-- ========================================== -->
            <!-- TAB BARU: RENCANA PANEN & SMART MATCHING   -->
            <!-- ========================================== -->
            <div x-show="activeTab === 'smart_matching'" x-transition class="space-y-8">
                @if(in_array($currentRole, ['farmer', 'admin']))
                    <!-- Bagian A: Rencana Panen Mandiri Petani (CRUD Harvest Plans) -->
                    <div>
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-5">
                            <div>
                                <h2 class="text-2xl font-black text-slate-900 tracking-tight">Rencana Panen Saya (`harvest_plans`)</h2>
                                <p class="text-xs sm:text-sm text-slate-500">
                                    Catat proyeksi hasil panen Anda agar sistem Smart Matching otomatis mencocokkannya dengan permintaan kolektif pembeli.
                                </p>
                            </div>
                            <button type="button" @click="newHarvestPlanModal = true" class="inline-flex items-center space-x-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow transition">
                                <span>+ Tambah Rencana Panen</span>
                            </button>
                        </div>

                        @if(isset($myHarvestPlans) && $myHarvestPlans->count() > 0)
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                                @foreach($myHarvestPlans as $plan)
                                    <div class="bg-white rounded-3xl border border-slate-200 p-5 shadow-sm flex flex-col justify-between gap-4">
                                        <div>
                                            <div class="flex items-center justify-between gap-2 mb-2">
                                                <span class="px-2.5 py-1 rounded-lg text-[10px] font-extrabold uppercase bg-emerald-100 text-emerald-800">
                                                    {{ $plan->commodity->name ?? 'Komoditas' }}
                                                </span>
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700 uppercase">
                                                    {{ strtoupper($plan->status) }}
                                                </span>
                                            </div>
                                            <div class="text-lg font-black text-slate-900">
                                                Sisa Kapasitas: {{ number_format($plan->available_quantity, 0, ',', '.') }} / {{ number_format($plan->estimated_quantity, 0, ',', '.') }} {{ $plan->commodity->unit ?? 'kg' }}
                                            </div>
                                            <div class="text-xs text-slate-500 mt-1 space-y-0.5">
                                                <div>Perkiraan Panen: <strong>{{ optional($plan->estimated_harvest_date)->format('d M Y') }}</strong></div>
                                                <div>Grade: <strong>{{ $plan->grade ?? 'Grade A' }}</strong></div>
                                                @if($plan->notes)
                                                    <p class="text-slate-500 line-clamp-2 pt-1">{{ $plan->notes }}</p>
                                                @endif
                                            </div>
                                        </div>
                                        <div class="grid grid-cols-2 gap-2 pt-3 border-t border-slate-100">
                                            <button type="button" @click="selectedHarvestPlan = {{ $plan->toJson() }}; editHarvestPlanModal = true" class="py-2 px-3 rounded-xl font-bold text-xs bg-amber-500 hover:bg-amber-600 text-white transition">
                                                ✏️ Edit
                                            </button>
                                            <form action="{{ route('farmbridge.harvest-plans.delete') }}" method="POST" onsubmit="return confirm('Hapus rencana panen ini?')">
                                                @csrf
                                                <input type="hidden" name="harvest_plan_id" value="{{ $plan->id }}">
                                                <button type="submit" class="w-full py-2 px-3 rounded-xl font-bold text-xs bg-rose-500 hover:bg-rose-600 text-white transition">
                                                    🗑️ Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="p-10 text-center bg-white rounded-3xl border border-slate-200 text-slate-500 text-sm">
                                Belum ada rencana panen. Tambahkan rencana panen pertama Anda agar muncul di Smart Matching!
                            </div>
                        @endif
                    </div>
                @endif

                <!-- Bagian B: Rekomendasi Smart Matching (`match_recommendations` & `match_items`) -->
                <div>
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-5">
                        <div>
                            <h2 class="text-2xl font-black text-slate-900 tracking-tight">Rekomendasi Smart Matching</h2>
                            <p class="text-xs sm:text-sm text-slate-500">
                                {{ $currentRole === 'farmer'
                                    ? 'Permintaan kolektif pembeli yang cocok dengan rencana panen Anda berdasarkan komoditas, tanggal panen, mutu grade, dan kuantitas.'
                                    : 'Daftar petani yang rencana panennya paling sesuai untuk memenuhi permintaan kolektif Anda.' }}
                            </p>
                        </div>
                    </div>

                    @if(isset($smartMatches) && $smartMatches->count() > 0)
                        <div class="space-y-4">
                            @foreach($smartMatches as $rec)
                                @php
                                    $md = $rec->buyerDemand;
                                    $unit = $md?->commodity?->unit ?? 'kg';
                                    $rem = $md ? max(0, (float) $md->required_quantity - (float) $md->fulfilled_quantity) : 0;
                                @endphp
                                <div class="bg-white rounded-3xl border border-teal-200 p-6 shadow-sm space-y-4">
                                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                        <div>
                                            <div class="flex flex-wrap items-center gap-2 mb-1">
                                                <span class="px-2.5 py-1 rounded-lg text-xs font-extrabold bg-teal-100 text-teal-900">
                                                    ✨ Skor Kecocokan: {{ number_format($rec->match_score, 1) }}/100
                                                </span>
                                                <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-slate-100 text-slate-700 uppercase">
                                                    Status: {{ strtoupper($rec->status) }}
                                                </span>
                                                <span class="text-[11px] text-slate-400">
                                                    Dihitung: {{ optional($rec->generated_at)->format('d M Y, H:i') }}
                                                </span>
                                            </div>
                                            <h3 class="text-base font-black text-slate-900">
                                                {{ $md?->commodity?->name ?? 'Komoditas' }} — Target {{ number_format($md?->required_quantity ?? 0, 0, ',', '.') }} {{ $unit }} (Sisa {{ number_format($rem, 0, ',', '.') }} {{ $unit }})
                                            </h3>
                                            <p class="text-xs text-slate-500">
                                                Pembeli: <strong>{{ $md?->buyer?->name ?? 'Pembeli' }}</strong> • Harga: <strong class="text-emerald-700">Rp {{ number_format($md?->buyer_price ?? 0, 0, ',', '.') }}/{{ $unit }}</strong>
                                            </p>
                                        </div>

                                        @if(in_array($currentRole, ['buyer', 'admin']) && $md && $currentUser && $md->buyer_id === $currentUser->id && in_array($md->status, ['open', 'partially_fulfilled']) && $rem > 0)
                                            <form action="{{ route('farmbridge.generate-matches') }}" method="POST">
                                                @csrf
                                                <input type="hidden" name="demand_id" value="{{ $md->id }}">
                                                <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold bg-teal-600 hover:bg-teal-700 text-white transition">
                                                    🔄 Hitung Ulang Smart Match
                                                </button>
                                            </form>
                                        @endif
                                    </div>

                                    <div class="space-y-2">
                                        @foreach($rec->items as $mi)
                                            @php
                                                $hp = $mi->harvestPlan;
                                                $canTakeMatch = in_array($currentRole, ['farmer', 'admin']) && $currentUser && ($hp?->farmer_id === $currentUser->id) && $md && $rem > 0 && in_array($md->status, ['open', 'partially_fulfilled']) && !($md->deadline_at && $md->deadline_at->isPast()) && (float) ($hp?->available_quantity ?? 0) > 0;
                                                $takeQty = min((float) $mi->matched_quantity, $rem, (float) ($hp?->available_quantity ?? 0));
                                            @endphp
                                            <div class="p-3.5 rounded-2xl bg-teal-50/60 border border-teal-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                                                <div>
                                                    <span class="font-bold text-slate-900">🌾 {{ $hp?->farmer?->name ?? 'Petani' }}</span>
                                                    <span class="text-slate-600">• Rencana Panen #{{ $hp?->id }} ({{ $hp?->grade ?? 'Grade A' }}, Panen {{ optional($hp?->estimated_harvest_date)->format('d M Y') }})</span>
                                                    <div class="text-teal-800 font-semibold mt-0.5">
                                                        Kuantitas Cocok: <strong>{{ number_format($mi->matched_quantity, 0, ',', '.') }} {{ $unit }}</strong> • Skor Item: {{ number_format($mi->match_score, 1) }}/100
                                                    </div>
                                                </div>
                                                @if($canTakeMatch && $takeQty >= 1)
                                                    <form action="{{ route('farmbridge.contribute') }}" method="POST">
                                                        @csrf
                                                        <input type="hidden" name="_tab" value="smart_matching">
                                                        <input type="hidden" name="demand_id" value="{{ $md->id }}">
                                                        <input type="hidden" name="harvest_plan_id" value="{{ $hp->id }}">
                                                        <input type="hidden" name="match_recommendation_id" value="{{ $rec->id }}">
                                                        <input type="hidden" name="contributed_quantity" value="{{ $takeQty }}">
                                                        <button type="submit" class="px-3.5 py-2 rounded-xl text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white shadow-sm transition">
                                                            ⚡ Pasok {{ number_format($takeQty, 0, ',', '.') }} {{ $unit }} Sekarang
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="p-10 text-center bg-white rounded-3xl border border-slate-200 text-slate-500 text-sm">
                            Belum ada hasil Smart Matching saat ini. {{ $currentRole === 'buyer' ? 'Klik "Cari Petani Cocok (Smart Match)" pada permintaan kolektif terbuka untuk menghasilkan rekomendasi.' : 'Terbitkan Rencana Panen agar sistem mencocokkan Anda dengan permintaan pembeli.' }}
                        </div>
                    @endif
                </div>
            </div>
        @endif

        <!-- ========================================== -->
        <!-- TAB 3: HARGA ACUAN PASAR                   -->
        <!-- ========================================== -->
        <div x-show="activeTab === 'prices'" x-transition>
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
                <div>
                    <h2 class="text-2xl font-black text-slate-900 tracking-tight">Referensi Harga Pasar Pangan (PIHPS)</h2>
                    <p class="text-xs sm:text-sm text-slate-500">
                        Standar harga acuan pasar induk untuk menjaga transparansi tawar-menawar antara petani dan pembeli.
                    </p>
                </div>
            </div>

            @if($currentRole === 'admin')
                <div class="bg-purple-50 border border-purple-200 rounded-3xl p-5 mb-6">
                    <h3 class="text-sm font-bold text-purple-950 mb-3">🛡️ Admin: Catat Referensi Harga Pasar Terbaru</h3>
                    <form action="{{ route('farmbridge.admin.prices.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                        @csrf
                        <input type="hidden" name="_tab" value="prices">
                        <div>
                            <label class="block text-[10px] font-bold text-purple-900 uppercase mb-1">Komoditas</label>
                            <select name="commodity_id" class="w-full px-3 py-2 rounded-xl border border-purple-300 bg-white text-xs text-slate-900" required>
                                @foreach($allCommodities as $c)
                                    <option value="{{ $c->id }}">{{ $c->name }} ({{ $c->unit }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-purple-900 uppercase mb-1">Harga (Rp)</label>
                            <input type="number" name="price" placeholder="36000" min="100" class="w-full px-3 py-2 rounded-xl border border-purple-300 bg-white text-xs text-slate-900" required>
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-purple-900 uppercase mb-1">Lokasi Pasar</label>
                            <input type="text" name="market_location" value="Pasar Induk Caringin Bandung" class="w-full px-3 py-2 rounded-xl border border-purple-300 bg-white text-xs text-slate-900" required>
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-purple-900 uppercase mb-1">Sumber Data</label>
                            <input type="text" name="source" value="PIHPS / Admin FarmBridge" class="w-full px-3 py-2 rounded-xl border border-purple-300 bg-white text-xs text-slate-900" required>
                        </div>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-purple-600 hover:bg-purple-700 text-white font-bold text-xs shadow-sm transition">
                            + Simpan Harga
                        </button>
                    </form>
                </div>
            @endif

            <div class="bg-white rounded-3xl border border-slate-200 overflow-hidden shadow-sm">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-slate-600">
                        <thead class="bg-slate-50 text-slate-800 font-bold border-b border-slate-200 text-xs uppercase tracking-wider">
                            <tr>
                                <th class="p-4 px-6">Nama Komoditas</th>
                                <th class="p-4 px-6">Satuan</th>
                                <th class="p-4 px-6">Harga Acuan Pasar</th>
                                <th class="p-4 px-6">Lokasi Pasar</th>
                                <th class="p-4 px-6">Sumber Data</th>
                                <th class="p-4 px-6">Tanggal Dicatat</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($priceReferences as $ref)
                                <tr class="hover:bg-slate-50/80 transition">
                                    <td class="p-4 px-6 font-bold text-slate-900">{{ $ref->commodity->name }}</td>
                                    <td class="p-4 px-6">{{ $ref->commodity->unit }}</td>
                                    <td class="p-4 px-6 font-extrabold text-emerald-700">Rp {{ number_format($ref->price, 0, ',', '.') }}</td>
                                    <td class="p-4 px-6 text-slate-500">{{ $ref->market_location }}</td>
                                    <td class="p-4 px-6 text-xs text-slate-400">{{ $ref->source }}</td>
                                    <td class="p-4 px-6 text-xs font-mono text-slate-500">{{ $ref->recorded_at }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- TAB 4: RIWAYAT TRANSAKSI SAYA              -->
        <!-- ========================================== -->
        @if($currentUser)
            <div x-show="activeTab === 'my_activity'" x-transition>
                <div class="mb-6">
                    <h2 class="text-2xl font-black text-slate-900 tracking-tight">Riwayat Aktivitas & Transaksi Saya</h2>
                    <p class="text-xs sm:text-sm text-slate-500">
                        Catatan transaksi yang tersimpan di database MySQL untuk akun <strong>{{ $currentUser->name }}</strong>.
                    </p>
                </div>

                @if($currentRole === 'admin')
                    <!-- Statistik Ringkas Platform & Navigasi Sub-Bagian Admin -->
                    <div class="space-y-6 mb-8">
                        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                                <span class="text-xs text-slate-400 font-bold uppercase">Total Pengguna</span>
                                <p class="text-2xl font-black text-slate-900 mt-1">{{ $adminStats['total_users'] ?? 0 }}</p>
                                <span class="text-[11px] text-slate-500">{{ $adminStats['total_farmers'] ?? 0 }} Petani • {{ $adminStats['total_buyers'] ?? 0 }} Pembeli</span>
                            </div>
                            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                                <span class="text-xs text-slate-400 font-bold uppercase">Komoditas &amp; Listing</span>
                                <p class="text-2xl font-black text-slate-900 mt-1">{{ $adminStats['total_commodities'] ?? 0 }} / {{ $adminStats['total_listings'] ?? 0 }}</p>
                                <span class="text-[11px] text-slate-500">{{ $adminStats['total_demands'] ?? 0 }} Permintaan Kolektif</span>
                            </div>
                            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                                <span class="text-xs text-slate-400 font-bold uppercase">Order Marketplace</span>
                                <p class="text-2xl font-black text-emerald-700 mt-1">Rp {{ number_format($adminStats['total_orders_value'] ?? 0, 0, ',', '.') }}</p>
                                <span class="text-[11px] text-slate-500">{{ $adminStats['total_orders'] ?? 0 }} Transaksi Order</span>
                            </div>
                            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                                <span class="text-xs text-slate-400 font-bold uppercase">Total Dana Cair ke Petani</span>
                                <p class="text-2xl font-black text-emerald-700 mt-1">Rp {{ number_format($adminStats['total_payouts_value'] ?? 0, 0, ',', '.') }}</p>
                                <span class="text-[11px] text-slate-500">{{ $adminStats['total_payouts_count'] ?? 0 }} Payout Lunas</span>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 bg-white p-2 rounded-2xl border border-slate-200 shadow-xs">
                            <button type="button" @click="adminSection = 'overview'" :class="adminSection === 'overview' ? 'bg-purple-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'" class="px-4 py-2 rounded-xl text-xs font-bold transition">
                                📊 Ringkasan &amp; Komoditas
                            </button>
                            <button type="button" @click="adminSection = 'orders'" :class="adminSection === 'orders' ? 'bg-purple-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'" class="px-4 py-2 rounded-xl text-xs font-bold transition">
                                🛒 Semua Order &amp; Listing ({{ isset($adminStats['all_orders']) ? $adminStats['all_orders']->count() : 0 }})
                            </button>
                            <button type="button" @click="adminSection = 'collective'" :class="adminSection === 'collective' ? 'bg-purple-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'" class="px-4 py-2 rounded-xl text-xs font-bold transition">
                                🤝 Semua Kolektif ({{ isset($adminStats['all_demands']) ? $adminStats['all_demands']->count() : 0 }})
                            </button>
                            <button type="button" @click="adminSection = 'payments'" :class="adminSection === 'payments' ? 'bg-purple-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'" class="px-4 py-2 rounded-xl text-xs font-bold transition">
                                💳 Semua Pembayaran &amp; Refund ({{ isset($adminStats['all_payments']) ? $adminStats['all_payments']->count() : 0 }})
                            </button>
                            <button type="button" @click="adminSection = 'users'" :class="adminSection === 'users' ? 'bg-purple-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'" class="px-4 py-2 rounded-xl text-xs font-bold transition">
                                👥 Semua Pengguna ({{ isset($adminStats['all_users']) ? $adminStats['all_users']->count() : 0 }})
                            </button>
                            <button type="button" @click="adminSection = 'my_buyer'" :class="adminSection === 'my_buyer' ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'" class="px-4 py-2 rounded-xl text-xs font-bold transition">
                                🛍️ Aktivitas Pembeli Saya
                            </button>
                            <button type="button" @click="adminSection = 'my_farmer'" :class="adminSection === 'my_farmer' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'" class="px-4 py-2 rounded-xl text-xs font-bold transition">
                                🌾 Aktivitas Petani Saya
                            </button>
                        </div>
                    </div>
                @endif

                @if(in_array($currentRole, ['buyer', 'admin']))
                    <div class="space-y-6" x-show="'{{ $currentRole }}' === 'buyer' || adminSection === 'my_buyer'">
                        <!-- Kartu 1: Permintaan Kolektif Pembeli & Konfirmasi Penerimaan Barang -->
                        <div class="bg-white rounded-3xl border border-slate-200 p-6 shadow-sm">
                            <h3 class="text-base font-bold text-slate-900 mb-1">Permintaan Kolektif & Konfirmasi Barang Diterima</h3>
                            <p class="text-xs text-slate-500 mb-4">Klik <strong>Sudah Diterima</strong> pada pasokan yang berstatus <em>Sedang Dikirim</em> agar status selesai dan dana otomatis masuk ke petani.</p>
                            @if($myDemands->count() > 0)
                                <div class="space-y-4">
                                    @foreach($myDemands as $md)
                                        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200">
                                            <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                                                <h4 class="text-sm font-bold text-slate-900">{{ $md->commodity->name }} ({{ number_format($md->fulfilled_quantity, 0, ',', '.') }} / {{ number_format($md->required_quantity, 0, ',', '.') }} {{ $md->commodity->unit }})</h4>
                                                <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-blue-100 text-blue-800">{{ strtoupper($md->status) }}</span>
                                            </div>
                                            @if($md->collectiveBatch && $md->collectiveBatch->items->count() > 0)
                                                <div class="space-y-2 mt-2">
                                                    @foreach($md->collectiveBatch->items as $it)
                                                        <div class="p-3 rounded-xl bg-white border border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                                                            <div>
                                                                <span class="font-bold text-slate-800">🌾 {{ $it->harvestPlan->farmer->name ?? 'Petani' }}</span>
                                                                <span class="text-slate-500">• {{ number_format($it->contributed_quantity, 0, ',', '.') }} {{ $md->commodity->unit }} • Rp {{ number_format($it->contributed_quantity * $it->unit_price, 0, ',', '.') }}</span>
                                                                <span class="ml-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700">{{ strtoupper($it->status) }}</span>
                                                            </div>
                                                            <div>
                                                                @if($it->status === 'shipped')
                                                                    <form action="{{ route('farmbridge.confirm-receipt') }}" method="POST">
                                                                        @csrf
                                                                        <input type="hidden" name="item_id" value="{{ $it->id }}">
                                                                        <input type="hidden" name="_tab" value="my_activity">
                                                                        <button type="submit" class="px-3 py-1.5 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700">✓ Sudah Diterima (Cairkan Dana)</button>
                                                                    </form>
                                                                @elseif($it->status === 'completed')
                                                                    <span class="text-emerald-700 font-bold text-[11px]">✓ Selesai &bull; Dana Cair</span>
                                                                @endif
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <p class="text-xs text-slate-400 py-4 text-center">Belum ada permintaan kolektif yang dibuat.</p>
                            @endif
                        </div>

                        <!-- Kartu 2: Daftar Pembelian Langsung (Direct Orders) -->
                        <div class="bg-white rounded-3xl border border-slate-200 p-6 shadow-sm">
                            <h3 class="text-base font-bold text-slate-900 mb-4">Daftar Pembelian Langsung (Direct Orders)</h3>
                            @if($myOrders->count() > 0)
                                <div class="divide-y divide-slate-100">
                                    @foreach($myOrders as $ord)
                                        <div class="py-4 space-y-3">
                                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                                <div>
                                                    <div class="flex items-center space-x-2">
                                                        <span class="font-mono text-xs font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200">{{ $ord->order_code }}</span>
                                                        @php
                                                            $ordStatusLabel = match($ord->status) {
                                                                'packing' => 'SEDANG DIKEMAS',
                                                                'shipped' => 'SEDANG DIKIRIM',
                                                                'completed' => 'SELESAI',
                                                                default => strtoupper($ord->status),
                                                            };
                                                        @endphp
                                                        <span class="text-xs font-semibold px-2 py-0.5 rounded bg-slate-100 text-slate-700">{{ $ordStatusLabel }}</span>
                                                        @if($ord->payment)
                                                            <span class="text-[11px] font-bold px-2 py-0.5 rounded bg-indigo-50 text-indigo-800 border border-indigo-200">
                                                                💳 {{ $ord->payment->payment_reference }} ({{ strtoupper($ord->payment->status) }})
                                                            </span>
                                                        @endif
                                                    </div>
                                                    <div class="text-xs text-slate-500 mt-1">
                                                        Alamat Pengiriman: {{ $ord->delivery_address }}
                                                    </div>
                                                </div>
                                                <div class="text-right">
                                                    <span class="text-xs text-slate-400 block">Total Transaksi</span>
                                                    <span class="text-base font-extrabold text-slate-900">Rp {{ number_format($ord->total_amount, 0, ',', '.') }}</span>
                                                </div>
                                            </div>

                                            <div class="space-y-2">
                                                @foreach($ord->items as $it)
                                                    <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                                                        <div>
                                                            <span class="font-bold text-slate-800 block">
                                                                {{ $it->quantity }} {{ $it->productListing->commodity->unit ?? 'kg' }} &times; {{ $it->productListing->title ?? 'Produk' }}
                                                            </span>
                                                            <span class="text-slate-500">
                                                                Petani: <strong>{{ $it->productListing->farmer->name ?? 'Petani' }}</strong> &bull;
                                                                Status:
                                                                @if($it->status === 'packing')
                                                                    <strong class="text-orange-700">Sedang Dikemas Petani</strong>
                                                                @elseif($it->status === 'shipped')
                                                                    <strong class="text-indigo-700">Sedang Dikirim</strong>
                                                                @elseif($it->status === 'completed')
                                                                    <strong class="text-emerald-700">Selesai (Dana Diterima Petani)</strong>
                                                                @else
                                                                    <strong>{{ strtoupper($it->status) }}</strong>
                                                                @endif
                                                            </span>
                                                        </div>
                                                        <div>
                                                            @if($it->status === 'shipped')
                                                                <form action="{{ route('farmbridge.confirm-order-receipt') }}" method="POST">
                                                                    @csrf
                                                                    <input type="hidden" name="order_item_id" value="{{ $it->id }}">
                                                                    <input type="hidden" name="_tab" value="my_activity">
                                                                    <button type="submit" class="px-3 py-1.5 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-sm transition">
                                                                        ✓ Sudah Diterima (Cairkan Dana)
                                                                    </button>
                                                                </form>
                                                            @elseif($it->status === 'packing')
                                                                <span class="text-[11px] text-orange-700 bg-orange-50 px-2.5 py-1 rounded-lg border border-orange-200 font-semibold">
                                                                    📦 Menunggu petani mengirim barang
                                                                </span>
                                                            @elseif($it->status === 'completed')
                                                                <span class="text-[11px] text-emerald-700 bg-emerald-50 px-2.5 py-1 rounded-lg border border-emerald-200 font-bold">
                                                                    ✓ Diterima &amp; Lunas
                                                                </span>
                                                            @endif
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <p class="text-xs text-slate-400 py-4 text-center">Belum ada riwayat pesanan yang dibuat.</p>
                            @endif
                        </div>

                        <!-- Kartu 3: Ringkasan Pembayaran & Refund Otomatis Pembeli -->
                        <div class="bg-white rounded-3xl border border-slate-200 p-6 shadow-sm space-y-5">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <div>
                                    <h3 class="text-base font-bold text-slate-900">Riwayat Pembayaran &amp; Refund Otomatis</h3>
                                    <p class="text-xs text-slate-500">Pembayaran (`payments`) dicatat saat order/kolektif dibuat. Jika deadline kolektif berakhir dengan kekurangan kuota, refund (`refunds`) otomatis diterbitkan.</p>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200">
                                    <span class="text-[11px] font-bold uppercase text-slate-500 block">Total Pembayaran Tercatat</span>
                                    <span class="text-xl font-black text-slate-900">
                                        Rp {{ number_format(isset($myPayments) ? $myPayments->sum('amount') : 0, 0, ',', '.') }}
                                    </span>
                                    <span class="text-[11px] text-slate-500 block mt-0.5">{{ isset($myPayments) ? $myPayments->count() : 0 }} transaksi pembayaran</span>
                                </div>
                                <div class="p-4 rounded-2xl bg-indigo-50 border border-indigo-200">
                                    <span class="text-[11px] font-bold uppercase text-indigo-700 block">Total Dana Refund Diterima</span>
                                    <span class="text-xl font-black text-indigo-900">
                                        Rp {{ number_format(isset($myRefunds) ? $myRefunds->sum('amount') : 0, 0, ',', '.') }}
                                    </span>
                                    <span class="text-[11px] text-indigo-700 block mt-0.5">{{ isset($myRefunds) ? $myRefunds->count() : 0 }} pengembalian dana kolektif</span>
                                </div>
                            </div>

                            @if(isset($myRefunds) && $myRefunds->count() > 0)
                                <div>
                                    <h4 class="text-xs font-bold uppercase tracking-wider text-indigo-800 mb-2">Rincian Refund (`refunds`):</h4>
                                    <div class="space-y-2">
                                        @foreach($myRefunds as $ref)
                                            <div class="p-3.5 rounded-2xl bg-indigo-50/70 border border-indigo-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                                                <div>
                                                    <span class="font-mono font-bold text-indigo-900">{{ $ref->refund_reference }}</span>
                                                    <span class="ml-2 px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold text-[10px]">{{ strtoupper($ref->status) }}</span>
                                                    <p class="text-slate-600 mt-1">{{ $ref->reason }}</p>
                                                </div>
                                                <div class="text-right shrink-0">
                                                    <span class="text-sm font-black text-indigo-900">+ Rp {{ number_format($ref->amount, 0, ',', '.') }}</span>
                                                    <span class="block text-[10px] text-slate-500">{{ optional($ref->refunded_at)->format('d M Y, H:i') }}</span>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            @if(isset($myPayments) && $myPayments->count() > 0)
                                <div>
                                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">Rincian Pembayaran (`payments`):</h4>
                                    <div class="divide-y divide-slate-100 text-xs">
                                        @foreach($myPayments as $pay)
                                            <div class="py-2.5 flex items-center justify-between gap-3">
                                                <div>
                                                    <span class="font-mono font-bold text-slate-900">{{ $pay->payment_reference }}</span>
                                                    <span class="ml-2 px-2 py-0.5 rounded bg-slate-100 text-slate-700 text-[10px] font-bold uppercase">{{ $pay->payment_type }}</span>
                                                    <span class="ml-1 px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[10px] font-bold uppercase">{{ $pay->status }}</span>
                                                    <div class="text-slate-500 mt-0.5">
                                                        @if($pay->buyerDemand)
                                                            Kolektif: {{ $pay->buyerDemand->commodity->name ?? 'Komoditas' }}
                                                        @elseif($pay->order)
                                                            Order: {{ $pay->order->order_code }}
                                                        @endif
                                                    </div>
                                                </div>
                                                <div class="text-right shrink-0">
                                                    <strong class="text-slate-900">Rp {{ number_format($pay->amount, 0, ',', '.') }}</strong>
                                                    <span class="block text-[10px] text-slate-400">{{ optional($pay->paid_at)->format('d M Y, H:i') }}</span>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @else
                                <p class="text-xs text-slate-400 py-2 text-center">Belum ada catatan pembayaran yang terekam.</p>
                            @endif
                        </div>

                        <!-- Kartu 4: Rincian Kesepakatan Pasokan Kolektif (`agreements`) -->
                        <div class="bg-white rounded-3xl border border-slate-200 p-6 shadow-sm">
                            <h3 class="text-base font-bold text-slate-900 mb-1">Kesepakatan Pasokan Kolektif (`agreements`)</h3>
                            <p class="text-xs text-slate-500 mb-4">Dokumen kesepakatan antara Anda dengan petani pemasok pada setiap kontribusi kolektif.</p>
                            @if(isset($myAgreements) && $myAgreements->count() > 0)
                                <div class="divide-y divide-slate-100 text-xs">
                                    @foreach($myAgreements as $agr)
                                        @php
                                            $cbi = $agr->collectiveBatchItem;
                                            $dem = $cbi?->collectiveBatch?->buyerDemand;
                                        @endphp
                                        <div class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                            <div>
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <span class="font-mono font-bold text-slate-800">#AGR-{{ str_pad($agr->id, 4, '0', STR_PAD_LEFT) }}</span>
                                                    <span class="font-bold text-slate-900">{{ $dem?->commodity?->name ?? 'Komoditas' }}</span>
                                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $agr->status === 'completed' ? 'bg-emerald-100 text-emerald-800' : ($agr->status === 'cancelled' ? 'bg-rose-100 text-rose-800' : 'bg-blue-100 text-blue-800') }}">
                                                        {{ strtoupper($agr->status) }}
                                                    </span>
                                                </div>
                                                <div class="text-slate-500 mt-1">
                                                    Petani: <strong>{{ $cbi?->harvestPlan?->farmer?->name ?? 'Petani' }}</strong> •
                                                    Kuantitas: <strong>{{ number_format($cbi?->accepted_quantity ?? 0, 0, ',', '.') }} {{ $dem?->commodity?->unit ?? 'kg' }}</strong> •
                                                    Dikonfirmasi: {{ optional($agr->confirmed_at)->format('d M Y, H:i') }}
                                                </div>
                                                @if($agr->notes)
                                                    <p class="text-slate-400 mt-0.5">{{ $agr->notes }}</p>
                                                @endif
                                            </div>
                                            <div class="sm:text-right shrink-0">
                                                <strong class="text-sm text-slate-900">Rp {{ number_format(($cbi?->accepted_quantity ?? 0) * ($cbi?->unit_price ?? 0), 0, ',', '.') }}</strong>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <p class="text-xs text-slate-400 py-4 text-center">Belum ada kesepakatan kolektif yang tercatat.</p>
                            @endif
                        </div>
                    </div>
                @endif
                @if(in_array($currentRole, ['farmer', 'admin']))
                    <div class="space-y-6" x-show="'{{ $currentRole }}' === 'farmer' || adminSection === 'my_farmer'">
                        <!-- Kartu 1: Status Pasokan Petani (Packing, Shipped, Completed, Auto-Cancelled) -->
                        <div class="bg-white rounded-3xl border border-slate-200 p-6 shadow-sm">
                            <h3 class="text-base font-bold text-slate-900 mb-2">Riwayat &amp; Kontrol Pengiriman Collective Order Saya</h3>
                            <p class="text-xs text-slate-500 mb-4">Saat ikut kolektif, pasokan langsung berstatus <strong>Sedang Dikemas</strong>. Ubah menjadi <strong>Sedang Dikirim</strong> sebelum hari ke-14 agar tidak dibatalkan otomatis.</p>
                            @if($myContributions->count() > 0)
                                <div class="divide-y divide-slate-100">
                                    @foreach($myContributions as $c)
                                        <div class="py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                            <div>
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <h4 class="text-sm font-bold text-slate-900">
                                                        {{ $c->contributed_quantity }} {{ $c->collectiveBatch->buyerDemand->commodity->unit ?? 'kg' }} {{ $c->collectiveBatch->buyerDemand->commodity->name ?? 'Komoditas' }}
                                                    </h4>
                                                    @if(in_array($c->status, ['accepted', 'packing']))
                                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-orange-100 text-orange-800 border border-orange-300">
                                                            Tahap 1: Sedang Dikemas (Hari ke-{{ $c->days_passed }}/14)
                                                        </span>
                                                    @elseif($c->status === 'shipped')
                                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-100 text-indigo-800 border border-indigo-300">
                                                            Tahap 2: Sedang Dikirim (Menunggu Pembeli Klik Diterima)
                                                        </span>
                                                    @elseif($c->status === 'completed')
                                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">
                                                            Tahap 3 &amp; 4: Selesai (Dana Cair)
                                                        </span>
                                                    @elseif($c->status === 'auto_cancelled')
                                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800 border border-rose-300">
                                                            ❌ Dibatalkan Otomatis (&gt;14 Hari)
                                                        </span>
                                                    @elseif($c->status === 'cancelled')
                                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-200 text-slate-700 border border-slate-300">
                                                            Dibatalkan Petani
                                                        </span>
                                                    @endif
                                                </div>
                                                <p class="text-xs text-slate-500 mt-1">Batch Code: {{ $c->collectiveBatch->batch_code ?? '-' }} • Harga: Rp {{ number_format($c->unit_price, 0, ',', '.') }}/{{ $c->collectiveBatch->buyerDemand->commodity->unit ?? 'kg' }}</p>

                                                @if($c->isWarningPeriod())
                                                    <p class="text-xs font-bold text-amber-800 bg-amber-100 border border-amber-300 rounded-xl px-3 py-1.5 mt-2 inline-block">
                                                        ⚠️ Peringatan H+{{ $c->days_passed }}: Segera kirimkan sebelum otomatis dibatalkan pada H+14!
                                                    </p>
                                                @endif
                                            </div>
                                            <div class="flex flex-col sm:items-end gap-2">
                                                <div class="sm:text-right">
                                                    <span class="text-xs text-slate-400 block">Total Hak Pembayaran</span>
                                                    <span class="text-base font-extrabold {{ in_array($c->status, ['auto_cancelled', 'cancelled']) ? 'text-slate-400 line-through' : 'text-emerald-700' }}">Rp {{ number_format($c->contributed_quantity * $c->unit_price, 0, ',', '.') }}</span>
                                                </div>
                                                <div class="flex items-center gap-2">
                                                    @if(in_array($c->status, ['accepted', 'packing']))
                                                        <form action="{{ route('farmbridge.ship-contribution') }}" method="POST">
                                                            @csrf
                                                            <input type="hidden" name="item_id" value="{{ $c->id }}">
                                                            <input type="hidden" name="_tab" value="my_activity">
                                                            <button type="submit" class="px-3 py-1.5 rounded-xl text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm transition">
                                                                🚚 Ubah ke Dikirim
                                                            </button>
                                                        </form>
                                                        <form action="{{ route('farmbridge.cancel-contribution') }}" method="POST" onsubmit="return confirm('Yakin membatalkan pasokan kolektif ini?')">
                                                            @csrf
                                                            <input type="hidden" name="item_id" value="{{ $c->id }}">
                                                            <input type="hidden" name="_tab" value="my_activity">
                                                            <button type="submit" class="px-3 py-1.5 rounded-xl text-xs font-bold text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 transition">
                                                                ❌ Batalkan
                                                            </button>
                                                        </form>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <p class="text-xs text-slate-400 py-4 text-center">Belum ada kontribusi pasokan yang diajukan.</p>
                            @endif
                        </div>

                        <!-- Kartu 2: Saldo & Pencairan Dana Masuk (Farmer Payouts) -->
                        <div class="bg-gradient-to-br from-emerald-900 to-teal-950 text-white rounded-3xl p-6 sm:p-8 shadow-md">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6 pb-6 border-b border-emerald-800/80">
                                <div>
                                    <span class="text-xs font-bold text-emerald-300 uppercase tracking-wider block">Total Pendapatan Petani (Sudah Cair)</span>
                                    <h4 class="text-3xl font-black text-white mt-1">
                                        Rp {{ number_format($myPayouts->sum('net_amount'), 0, ',', '.') }}
                                    </h4>
                                    <p class="text-xs text-emerald-200/80 mt-1">Dana otomatis masuk ke rekening petani setelah Pembeli mengonfirmasi barang sudah diterima.</p>
                                </div>
                                <div class="px-4 py-2 rounded-xl bg-emerald-800/60 border border-emerald-700 text-xs font-bold text-emerald-200">
                                    {{ $myPayouts->count() }} Transaksi Dicairkan
                                </div>
                            </div>

                            <div class="space-y-3">
                                <h5 class="text-xs font-bold uppercase tracking-wider text-emerald-300">Rincian Pencairan Dana (Tabel `farmer_payouts`):</h5>
                                @forelse($myPayouts as $payout)
                                    <div class="p-3.5 rounded-2xl bg-white/10 backdrop-blur border border-white/15 flex items-center justify-between text-xs">
                                        <div>
                                            <span class="font-bold text-white block">
                                                @if($payout->order_item_id)
                                                    Pencairan Penjualan Marketplace ({{ $payout->orderItem->productListing->commodity->name ?? 'Hasil Panen' }})
                                                @else
                                                    Pencairan Pasokan Kolektif
                                                @endif
                                            </span>
                                            <span class="text-emerald-300 text-[11px]">Dicairkan pada: {{ \Carbon\Carbon::parse($payout->paid_at)->format('d M Y, H:i') }}</span>
                                        </div>
                                        <div class="text-right">
                                            <span class="text-sm font-black text-emerald-300">+ Rp {{ number_format($payout->net_amount, 0, ',', '.') }}</span>
                                            <span class="text-[10px] block text-emerald-400 font-bold uppercase">STATUS: {{ strtoupper($payout->status) }}</span>
                                        </div>
                                    </div>
                                @empty
                                    <p class="text-xs text-emerald-300/70 py-2">Belum ada pencairan dana yang selesai.</p>
                                @endforelse
                            </div>
                        </div>

                        <!-- Kartu 3: Rincian Kesepakatan Pasokan Petani (`agreements`) -->
                        <div class="bg-white rounded-3xl border border-slate-200 p-6 shadow-sm">
                            <h3 class="text-base font-bold text-slate-900 mb-1">Kesepakatan Pasokan Kolektif Saya (`agreements`)</h3>
                            <p class="text-xs text-slate-500 mb-4">Catatan resmi kesepakatan kuantitas, harga, dan status pada tiap pasokan kolektif Anda.</p>
                            @if(isset($myAgreements) && $myAgreements->count() > 0)
                                <div class="divide-y divide-slate-100 text-xs">
                                    @foreach($myAgreements as $agr)
                                        @php
                                            $cbi = $agr->collectiveBatchItem;
                                            $dem = $cbi?->collectiveBatch?->buyerDemand;
                                        @endphp
                                        <div class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                            <div>
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <span class="font-mono font-bold text-slate-800">#AGR-{{ str_pad($agr->id, 4, '0', STR_PAD_LEFT) }}</span>
                                                    <span class="font-bold text-slate-900">{{ $dem?->commodity?->name ?? 'Komoditas' }}</span>
                                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $agr->status === 'completed' ? 'bg-emerald-100 text-emerald-800' : ($agr->status === 'cancelled' ? 'bg-rose-100 text-rose-800' : 'bg-blue-100 text-blue-800') }}">
                                                        {{ strtoupper($agr->status) }}
                                                    </span>
                                                </div>
                                                <div class="text-slate-500 mt-1">
                                                    Pembeli: <strong>{{ $dem?->buyer?->name ?? 'Pembeli' }}</strong> •
                                                    Kuantitas: <strong>{{ number_format($cbi?->accepted_quantity ?? 0, 0, ',', '.') }} {{ $dem?->commodity?->unit ?? 'kg' }}</strong> •
                                                    Dikonfirmasi: {{ optional($agr->confirmed_at)->format('d M Y, H:i') }}
                                                </div>
                                                @if($agr->notes)
                                                    <p class="text-slate-400 mt-0.5">{{ $agr->notes }}</p>
                                                @endif
                                            </div>
                                            <div class="sm:text-right shrink-0">
                                                <strong class="text-sm text-emerald-700">Rp {{ number_format(($cbi?->accepted_quantity ?? 0) * ($cbi?->unit_price ?? 0), 0, ',', '.') }}</strong>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <p class="text-xs text-slate-400 py-4 text-center">Belum ada kesepakatan kolektif yang tercatat.</p>
                            @endif
                        </div>
                    </div>
                @endif
                @if($currentRole === 'admin')
                    <div class="space-y-8">
                        <div x-show="adminSection === 'overview'" class="space-y-8">

                        <!-- Kelola Komoditas (CRUD Admin) -->
                        <div class="bg-white rounded-3xl border border-slate-200 p-6 shadow-sm">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
                                <div>
                                    <h3 class="text-base font-bold text-slate-900">Kelola Data Komoditas Pertanian</h3>
                                    <p class="text-xs text-slate-500">Tambah, ubah, atau aktifkan/nonaktifkan komoditas yang dipakai di Marketplace &amp; Collective Order.</p>
                                </div>
                            </div>

                            <!-- Form Tambah Komoditas Baru -->
                            <form action="{{ route('farmbridge.admin.commodities.store') }}" method="POST" class="p-4 rounded-2xl bg-purple-50/70 border border-purple-200 mb-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                                @csrf
                                <input type="hidden" name="_tab" value="my_activity">
                                <div>
                                    <label class="block text-[10px] font-bold text-purple-900 uppercase mb-1">Nama Komoditas</label>
                                    <input type="text" name="name" placeholder="Contoh: Wortel Brastagi" class="w-full px-3 py-2 rounded-xl border border-purple-300 bg-white text-xs text-slate-900" required>
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-purple-900 uppercase mb-1">Satuan</label>
                                    <input type="text" name="unit" value="kg" class="w-full px-3 py-2 rounded-xl border border-purple-300 bg-white text-xs text-slate-900" required>
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-purple-900 uppercase mb-1">Harga Acuan Awal (Rp)</label>
                                    <input type="number" name="initial_price" placeholder="14000" min="100" class="w-full px-3 py-2 rounded-xl border border-purple-300 bg-white text-xs text-slate-900">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-purple-900 uppercase mb-1">Deskripsi Singkat</label>
                                    <input type="text" name="description" placeholder="Keterangan mutu komoditas..." class="w-full px-3 py-2 rounded-xl border border-purple-300 bg-white text-xs text-slate-900">
                                </div>
                                <button type="submit" class="px-4 py-2 rounded-xl bg-purple-600 hover:bg-purple-700 text-white font-bold text-xs shadow-sm transition">
                                    + Tambah Komoditas
                                </button>
                            </form>

                            <!-- Daftar Komoditas -->
                            <div class="divide-y divide-slate-100 text-xs">
                                @foreach($allCommodities as $comm)
                                    <div class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                        <div>
                                            <div class="flex items-center space-x-2">
                                                <strong class="text-sm text-slate-900">{{ $comm->name }}</strong>
                                                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-mono">{{ $comm->unit }}</span>
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $comm->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600' }}">
                                                    {{ $comm->is_active ? 'AKTIF' : 'NONAKTIF' }}
                                                </span>
                                            </div>
                                            <p class="text-slate-500 mt-0.5">{{ $comm->description ?? '-' }} • ({{ $comm->product_listings_count }} listing, {{ $comm->buyer_demands_count }} kolektif)</p>
                                        </div>
                                        <div class="flex items-center gap-2 shrink-0">
                                            <button type="button" @click="selectedCommodity = {{ $comm }}; editCommodityModal = true" class="px-3 py-1.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white font-bold text-xs">
                                                ✏️ Ubah
                                            </button>
                                            <form action="{{ route('farmbridge.admin.commodities.toggle') }}" method="POST">
                                                @csrf
                                                <input type="hidden" name="_tab" value="my_activity">
                                                <input type="hidden" name="commodity_id" value="{{ $comm->id }}">
                                                <button type="submit" class="px-3 py-1.5 rounded-xl font-bold text-xs {{ $comm->is_active ? 'bg-slate-200 hover:bg-slate-300 text-slate-800' : 'bg-emerald-600 hover:bg-emerald-700 text-white' }}">
                                                    {{ $comm->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <!-- Monitoring Aktivitas Platform -->
                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                            <!-- Monitoring Pasokan Kolektif -->
                            <div class="bg-white rounded-3xl border border-slate-200 p-6 shadow-sm">
                                <h3 class="text-base font-bold text-slate-900 mb-3">Monitoring Aktivitas Collective Order</h3>
                                @if(!empty($adminStats['all_contributions']) && $adminStats['all_contributions']->count() > 0)
                                    <div class="divide-y divide-slate-100 text-xs">
                                        @foreach($adminStats['all_contributions'] as $ct)
                                            <div class="py-3 flex items-center justify-between gap-2">
                                                <div>
                                                    <strong class="text-slate-900">🌾 {{ $ct->harvestPlan->farmer->name ?? 'Petani' }}</strong>
                                                    <span class="text-slate-500">• {{ number_format($ct->contributed_quantity, 0, ',', '.') }} {{ $ct->collectiveBatch->buyerDemand->commodity->unit ?? 'kg' }} {{ $ct->collectiveBatch->buyerDemand->commodity->name ?? '' }}</span>
                                                    <p class="text-[11px] text-slate-400">Nilai: Rp {{ number_format($ct->contributed_quantity * $ct->unit_price, 0, ',', '.') }}</p>
                                                </div>
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-800">{{ strtoupper($ct->status) }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <p class="text-xs text-slate-400 py-4 text-center">Belum ada aktivitas pasokan kolektif.</p>
                                @endif
                            </div>

                            <!-- Monitoring Pencairan Dana & Pengguna -->
                            <div class="space-y-6">
                                <div class="bg-white rounded-3xl border border-slate-200 p-6 shadow-sm">
                                    <h3 class="text-base font-bold text-slate-900 mb-2">Monitoring Pencairan Dana (`farmer_payouts`)</h3>
                                    <p class="text-xs text-slate-500 mb-3">Dana otomatis cair ketika Pembeli klik <em>Sudah Diterima</em>.</p>
                                    @if(!empty($adminStats['recent_payouts']) && $adminStats['recent_payouts']->count() > 0)
                                        <div class="divide-y divide-slate-100 text-xs">
                                            @foreach($adminStats['recent_payouts'] as $p)
                                                <div class="py-2.5 flex items-center justify-between">
                                                    <div>
                                                        <strong class="text-slate-900">🌾 {{ $p->farmer->name ?? 'Petani' }}</strong>
                                                        <span class="text-slate-500 ml-1">{{ $p->collectiveBatchItem->collectiveBatch->buyerDemand->commodity->name ?? ($p->orderItem->productListing->commodity->name ?? 'Pasokan') }}</span>
                                                    </div>
                                                    <div class="text-right">
                                                        <strong class="text-emerald-700">Rp {{ number_format($p->net_amount, 0, ',', '.') }}</strong>
                                                        <span class="ml-1 px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold text-[10px]">{{ strtoupper($p->status) }}</span>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    @else
                                        <p class="text-xs text-slate-400 py-4 text-center">Belum ada data pencairan dana.</p>
                                    @endif
                                </div>

                                <div class="bg-white rounded-3xl border border-slate-200 p-6 shadow-sm">
                                    <h3 class="text-base font-bold text-slate-900 mb-2">Monitoring Pembayaran &amp; Refund (`payments` / `refunds`)</h3>
                                    <div class="grid grid-cols-2 gap-3 mb-3 text-xs">
                                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                                            <span class="text-slate-500 block">Total Pembayaran</span>
                                            <strong class="text-sm text-slate-900">Rp {{ number_format($adminStats['total_payments_value'] ?? 0, 0, ',', '.') }}</strong>
                                        </div>
                                        <div class="p-3 rounded-xl bg-indigo-50 border border-indigo-200">
                                            <span class="text-indigo-700 block">Total Refund Kolektif</span>
                                            <strong class="text-sm text-indigo-900">Rp {{ number_format($adminStats['total_refunds_value'] ?? 0, 0, ',', '.') }}</strong>
                                        </div>
                                    </div>
                                    @if(!empty($adminStats['recent_refunds']) && $adminStats['recent_refunds']->count() > 0)
                                        <div class="divide-y divide-slate-100 text-xs">
                                            @foreach($adminStats['recent_refunds'] as $rf)
                                                <div class="py-2 flex items-center justify-between gap-2">
                                                    <div>
                                                        <strong class="font-mono text-indigo-900">{{ $rf->refund_reference }}</strong>
                                                        <span class="text-slate-500 ml-1">{{ $rf->payment->buyerDemand->buyer->name ?? 'Pembeli' }}</span>
                                                    </div>
                                                    <strong class="text-indigo-700">Rp {{ number_format($rf->amount, 0, ',', '.') }}</strong>
                                                </div>
                                            @endforeach
                                        </div>
                                    @else
                                        <p class="text-xs text-slate-400 py-2 text-center">Belum ada data refund kolektif.</p>
                                    @endif
                                </div>

                                <div class="bg-white rounded-3xl border border-slate-200 p-6 shadow-sm">
                                    <h3 class="text-base font-bold text-slate-900 mb-3">Daftar Pengguna Terdaftar</h3>
                                    @if(!empty($adminStats['all_users']))
                                        <div class="divide-y divide-slate-100 text-xs">
                                            @foreach($adminStats['all_users'] as $u)
                                                <div class="py-2 flex items-center justify-between">
                                                    <div>
                                                        <strong class="text-slate-900">{{ $u->name }}</strong>
                                                        <span class="text-slate-400 ml-1">({{ $u->email }})</span>
                                                    </div>
                                                    <div class="flex items-center gap-2 shrink-0">
                                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $u->role === 'farmer' ? 'bg-emerald-100 text-emerald-800' : ($u->role === 'buyer' ? 'bg-blue-100 text-blue-800' : 'bg-purple-100 text-purple-800') }}">
                                                            {{ $u->role }}
                                                        </span>
                                                        <button type="button" @click="selectedResetUser = {{ $u }}; resetPasswordModal = true" class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-purple-100 text-slate-700 hover:text-purple-800 font-bold text-[10px] transition">
                                                            🔑 Reset
                                                        </button>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                        </div>

                        <!-- Sub-Tab Admin: Semua Order & Listing Marketplace -->
                        <div x-show="adminSection === 'orders'" class="space-y-6">
                            <div class="bg-white rounded-3xl border border-slate-200 p-6 shadow-sm overflow-x-auto">
                                <h3 class="text-base font-bold text-slate-900 mb-3">Monitoring Semua Pesanan Marketplace (`orders`)</h3>
                                <table class="w-full text-left text-xs text-slate-600">
                                    <thead class="bg-slate-50 text-slate-800 font-bold border-b border-slate-200 uppercase">
                                        <tr>
                                            <th class="p-3">Kode Order</th>
                                            <th class="p-3">Pembeli</th>
                                            <th class="p-3">Produk &amp; Petani</th>
                                            <th class="p-3">Total</th>
                                            <th class="p-3">Pembayaran</th>
                                            <th class="p-3">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @forelse($adminStats['all_orders'] ?? [] as $ao)
                                            <tr>
                                                <td class="p-3 font-mono font-bold text-emerald-700">{{ $ao->order_code }}</td>
                                                <td class="p-3">{{ $ao->buyer->name ?? 'Pembeli' }}</td>
                                                <td class="p-3">
                                                    @foreach($ao->items as $it)
                                                        <div>{{ $it->quantity }} {{ $it->productListing->commodity->unit ?? 'kg' }} {{ $it->productListing->title ?? '-' }} <span class="text-slate-400">({{ $it->productListing->farmer->name ?? 'Petani' }})</span></div>
                                                    @endforeach
                                                </td>
                                                <td class="p-3 font-bold text-slate-900">Rp {{ number_format($ao->total_amount, 0, ',', '.') }}</td>
                                                <td class="p-3">{{ $ao->payment ? strtoupper($ao->payment->status) . ' (' . $ao->payment->payment_reference . ')' : 'BELUM ADA' }}</td>
                                                <td class="p-3"><span class="px-2 py-0.5 rounded bg-slate-100 font-bold text-[10px] uppercase">{{ $ao->status }}</span></td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="6" class="p-6 text-center text-slate-400">Belum ada order marketplace.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>

                            <div class="bg-white rounded-3xl border border-slate-200 p-6 shadow-sm overflow-x-auto">
                                <h3 class="text-base font-bold text-slate-900 mb-3">Monitoring Semua Listing Produk Petani (`product_listings`)</h3>
                                <table class="w-full text-left text-xs text-slate-600">
                                    <thead class="bg-slate-50 text-slate-800 font-bold border-b border-slate-200 uppercase">
                                        <tr>
                                            <th class="p-3">Judul Listing</th>
                                            <th class="p-3">Komoditas</th>
                                            <th class="p-3">Petani</th>
                                            <th class="p-3">Harga</th>
                                            <th class="p-3">Stok</th>
                                            <th class="p-3">Foto</th>
                                            <th class="p-3">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @forelse($adminStats['all_listings'] ?? [] as $al)
                                            <tr>
                                                <td class="p-3 font-bold text-slate-900">{{ $al->title }}</td>
                                                <td class="p-3">{{ $al->commodity->name ?? '-' }}</td>
                                                <td class="p-3">{{ $al->farmer->name ?? '-' }}</td>
                                                <td class="p-3 font-bold text-emerald-700">Rp {{ number_format($al->price_per_unit, 0, ',', '.') }}</td>
                                                <td class="p-3">{{ number_format($al->available_quantity, 0, ',', '.') }} {{ $al->commodity->unit ?? 'kg' }}</td>
                                                <td class="p-3">{{ $al->image_path ? 'Ada Foto' : 'Default' }}</td>
                                                <td class="p-3"><span class="px-2 py-0.5 rounded bg-slate-100 font-bold text-[10px] uppercase">{{ $al->status }}</span></td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="7" class="p-6 text-center text-slate-400">Belum ada listing produk.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Sub-Tab Admin: Semua Permintaan Kolektif -->
                        <div x-show="adminSection === 'collective'" class="bg-white rounded-3xl border border-slate-200 p-6 shadow-sm overflow-x-auto">
                            <h3 class="text-base font-bold text-slate-900 mb-3">Monitoring Semua Permintaan Kolektif (`buyer_demands`)</h3>
                            <table class="w-full text-left text-xs text-slate-600">
                                <thead class="bg-slate-50 text-slate-800 font-bold border-b border-slate-200 uppercase">
                                    <tr>
                                        <th class="p-3">Komoditas</th>
                                        <th class="p-3">Pembeli</th>
                                        <th class="p-3">Terpenuhi / Target</th>
                                        <th class="p-3">Harga Beli</th>
                                        <th class="p-3">Deadline</th>
                                        <th class="p-3">Escrow &amp; Refund</th>
                                        <th class="p-3">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @forelse($adminStats['all_demands'] ?? [] as $ad)
                                        <tr>
                                            <td class="p-3 font-bold text-slate-900">{{ $ad->commodity->name ?? '-' }}</td>
                                            <td class="p-3">{{ $ad->buyer->name ?? 'Pembeli' }}</td>
                                            <td class="p-3 font-mono">{{ number_format($ad->fulfilled_quantity, 0, ',', '.') }} / {{ number_format($ad->required_quantity, 0, ',', '.') }} {{ $ad->commodity->unit ?? 'kg' }}</td>
                                            <td class="p-3 font-bold text-emerald-700">Rp {{ number_format($ad->buyer_price, 0, ',', '.') }}</td>
                                            <td class="p-3">{{ $ad->deadline_at ? $ad->deadline_at->format('d M Y H:i') : '-' }}</td>
                                            <td class="p-3">
                                                @if($ad->payment)
                                                    <span class="block font-mono text-[11px]">{{ $ad->payment->payment_reference }} ({{ strtoupper($ad->payment->status) }})</span>
                                                    @if($ad->payment->refunds->count() > 0)
                                                        <span class="text-indigo-700 font-bold">Refund: Rp {{ number_format($ad->payment->refunds->sum('amount'), 0, ',', '.') }}</span>
                                                    @endif
                                                @else
                                                    <span class="text-slate-400">Belum Dibayar</span>
                                                @endif
                                            </td>
                                            <td class="p-3"><span class="px-2 py-0.5 rounded bg-slate-100 font-bold text-[10px] uppercase">{{ $ad->status }}</span></td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="7" class="p-6 text-center text-slate-400">Belum ada permintaan kolektif.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <!-- Sub-Tab Admin: Semua Pembayaran & Refund -->
                        <div x-show="adminSection === 'payments'" class="space-y-6">
                            <div class="bg-white rounded-3xl border border-slate-200 p-6 shadow-sm overflow-x-auto">
                                <h3 class="text-base font-bold text-slate-900 mb-3">Daftar Semua Pembayaran (`payments`)</h3>
                                <table class="w-full text-left text-xs text-slate-600">
                                    <thead class="bg-slate-50 text-slate-800 font-bold border-b border-slate-200 uppercase">
                                        <tr>
                                            <th class="p-3">Referensi</th>
                                            <th class="p-3">Tipe</th>
                                            <th class="p-3">Pembeli</th>
                                            <th class="p-3">Nominal</th>
                                            <th class="p-3">Tanggal Bayar</th>
                                            <th class="p-3">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @forelse($adminStats['all_payments'] ?? [] as $ap)
                                            <tr>
                                                <td class="p-3 font-mono font-bold text-slate-900">{{ $ap->payment_reference }}</td>
                                                <td class="p-3 uppercase font-bold">{{ $ap->payment_type }}</td>
                                                <td class="p-3">{{ $ap->buyerDemand->buyer->name ?? ($ap->order->buyer->name ?? '-') }}</td>
                                                <td class="p-3 font-bold text-slate-900">Rp {{ number_format($ap->amount, 0, ',', '.') }}</td>
                                                <td class="p-3">{{ optional($ap->paid_at)->format('d M Y H:i') }}</td>
                                                <td class="p-3"><span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold text-[10px] uppercase">{{ $ap->status }}</span></td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="6" class="p-6 text-center text-slate-400">Belum ada catatan pembayaran.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>

                            <div class="bg-white rounded-3xl border border-slate-200 p-6 shadow-sm overflow-x-auto">
                                <h3 class="text-base font-bold text-slate-900 mb-3">Daftar Semua Refund (`refunds`)</h3>
                                <table class="w-full text-left text-xs text-slate-600">
                                    <thead class="bg-slate-50 text-slate-800 font-bold border-b border-slate-200 uppercase">
                                        <tr>
                                            <th class="p-3">Ref Refund</th>
                                            <th class="p-3">Pembeli</th>
                                            <th class="p-3">Nominal Refund</th>
                                            <th class="p-3">Alasan</th>
                                            <th class="p-3">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @forelse($adminStats['all_refunds'] ?? [] as $arf)
                                            <tr>
                                                <td class="p-3 font-mono font-bold text-indigo-900">{{ $arf->refund_reference }}</td>
                                                <td class="p-3">{{ $arf->payment->buyerDemand->buyer->name ?? '-' }}</td>
                                                <td class="p-3 font-bold text-indigo-700">Rp {{ number_format($arf->amount, 0, ',', '.') }}</td>
                                                <td class="p-3">{{ $arf->reason }}</td>
                                                <td class="p-3"><span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold text-[10px] uppercase">{{ $arf->status }}</span></td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="5" class="p-6 text-center text-slate-400">Belum ada catatan refund.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Sub-Tab Admin: Daftar Semua Pengguna Lengkap -->
                        <div x-show="adminSection === 'users'" class="bg-white rounded-3xl border border-slate-200 p-6 shadow-sm overflow-x-auto">
                            <h3 class="text-base font-bold text-slate-900 mb-3">Monitoring Semua Pengguna Platform (`users`)</h3>
                            <table class="w-full text-left text-xs text-slate-600">
                                <thead class="bg-slate-50 text-slate-800 font-bold border-b border-slate-200 uppercase">
                                    <tr>
                                        <th class="p-3">Nama</th>
                                        <th class="p-3">Email</th>
                                        <th class="p-3">Role</th>
                                        <th class="p-3">Profil Kebun / Usaha</th>
                                        <th class="p-3">Telepon</th>
                                        <th class="p-3">Terdaftar</th>
                                        <th class="p-3">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach($adminStats['all_users'] ?? [] as $au)
                                        <tr>
                                            <td class="p-3 font-bold text-slate-900">{{ $au->name }}</td>
                                            <td class="p-3">{{ $au->email }}</td>
                                            <td class="p-3"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $au->role === 'farmer' ? 'bg-emerald-100 text-emerald-800' : ($au->role === 'buyer' ? 'bg-blue-100 text-blue-800' : 'bg-purple-100 text-purple-800') }}">{{ $au->role }}</span></td>
                                            <td class="p-3">
                                                @if($au->farmerProfile)
                                                    {{ $au->farmerProfile->farm_name }} ({{ $au->farmerProfile->city }})
                                                @elseif($au->buyerProfile)
                                                    {{ $au->buyerProfile->business_name }} ({{ $au->buyerProfile->business_type }})
                                                @else
                                                    -
                                                @endif
                                            </td>
                                            <td class="p-3">{{ $au->farmerProfile->phone ?? ($au->buyerProfile->phone ?? '-') }}</td>
                                            <td class="p-3">{{ optional($au->created_at)->format('d M Y') }}</td>
                                            <td class="p-3">
                                                <button type="button" @click="selectedResetUser = {{ $au }}; resetPasswordModal = true" class="px-3 py-1.5 rounded-xl bg-purple-600 hover:bg-purple-700 text-white font-bold text-[11px] transition">
                                                    🔑 Reset Password
                                                </button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            </div>
        @endif

    </main>

    <!-- ========================================== -->
    <!-- MODAL 1: FORM BELI PRODUK MARKETPLACE       -->
    <!-- ========================================== -->
    @if(in_array($currentRole, ['buyer', 'admin']))
    <div x-show="buyModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div @click="buyModal = false" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity"></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>
            <div class="inline-block align-bottom bg-white rounded-3xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full p-6 sm:p-8">
                
                <h3 class="text-lg font-black text-slate-900 mb-1" id="modal-title">Beli Hasil Panen Langsung</h3>
                <p class="text-xs text-slate-500 mb-4">Pesanan langsung akan mengurangi stok listing dan mencatat transaksi ke tabel `orders`.</p>

                <template x-if="selectedProduct">
                    <form action="{{ route('farmbridge.buy') }}" method="POST">
                        @csrf
                        <input type="hidden" name="product_id" :value="selectedProduct.id">

                        <div class="bg-slate-50 p-4 rounded-2xl border border-slate-200 mb-4">
                            <h4 class="font-bold text-slate-900 text-sm" x-text="selectedProduct.title"></h4>
                            <div class="flex justify-between items-center text-xs text-slate-600 mt-2">
                                <span>Harga per satuan:</span>
                                <strong class="text-emerald-700" x-text="'Rp ' + Number(selectedProduct.price_per_unit).toLocaleString('id-ID') + ' / ' + selectedProduct.commodity.unit"></strong>
                            </div>
                            <div class="flex justify-between items-center text-xs text-slate-600 mt-1">
                                <span>Sisa stok tersedia:</span>
                                <span class="font-bold text-slate-800" x-text="selectedProduct.available_quantity + ' ' + selectedProduct.commodity.unit"></span>
                            </div>
                        </div>

                        <!-- Jumlah Beli -->
                        <div class="mb-4">
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Jumlah Beli (<span x-text="selectedProduct.commodity.unit"></span>)</label>
                            <input type="number" name="quantity" x-model="buyQty" min="1" :max="selectedProduct.available_quantity" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-slate-900 font-bold focus:ring-2 focus:ring-emerald-500 focus:outline-none" required>
                        </div>

                        <!-- Alamat Pengiriman -->
                        <div class="mb-4">
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Alamat Tujuan Pengiriman</label>
                            <textarea name="delivery_address" x-model="deliveryAddress" rows="2" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-xs text-slate-900 focus:ring-2 focus:ring-emerald-500 focus:outline-none" required></textarea>
                        </div>

                        <!-- Total Bayar -->
                        <div class="p-3 bg-emerald-50 rounded-xl border border-emerald-200 flex justify-between items-center mb-6">
                            <span class="text-xs font-bold text-emerald-900">Total Pembayaran:</span>
                            <span class="text-base font-extrabold text-emerald-800" x-text="'Rp ' + (buyQty * selectedProduct.price_per_unit).toLocaleString('id-ID')"></span>
                        </div>

                        <div class="flex items-center justify-end space-x-3">
                            <button type="button" @click="buyModal = false" class="px-4 py-2.5 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100 transition">
                                Batal
                            </button>
                            <button type="submit" class="px-6 py-2.5 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-sm transition">
                                Konfirmasi & Bayar
                            </button>
                        </div>
                    </form>
                </template>
            </div>
        </div>
    </div>
    @endif

    <!-- ========================================== -->
    <!-- MODAL 2: FORM PASOK COLLECTIVE ORDER       -->
    <!-- ========================================== -->
    <div x-show="contributeModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div @click="contributeModal = false" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity"></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>
            <div class="inline-block align-bottom bg-white rounded-3xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full p-6 sm:p-8">
                
                <h3 class="text-lg font-black text-slate-900 mb-1">Ikut Pasok Kolektif (Langsung Sedang Dikemas)</h3>
                <p class="text-xs text-slate-500 mb-4">Kuantitas Anda akan <strong>langsung masuk status Sedang Dikemas</strong> dan menambah kuota permintaan pembeli. Ubah status ke <em>Dikirim</em> sebelum H+14 agar tidak otomatis dibatalkan.</p>

                <template x-if="selectedDemand">
                    <form action="{{ route('farmbridge.contribute') }}" method="POST">
                        @csrf
                        <input type="hidden" name="demand_id" :value="selectedDemand.id">

                        <div class="bg-slate-50 p-4 rounded-2xl border border-slate-200 mb-4">
                            <span class="text-xs text-slate-500">Komoditas Dibutuhkan:</span>
                            <h4 class="font-bold text-slate-900 text-sm" x-text="selectedDemand.commodity.name"></h4>
                            <div class="flex justify-between items-center text-xs text-slate-600 mt-2">
                                <span>Harga ditawarkan pembeli:</span>
                                <strong class="text-emerald-700" x-text="'Rp ' + Number(selectedDemand.buyer_price).toLocaleString('id-ID') + ' / ' + selectedDemand.commodity.unit"></strong>
                            </div>
                            <div class="flex justify-between items-center text-xs text-slate-600 mt-1">
                                <span>Sisa kebutuhan kuota:</span>
                                <span class="font-bold text-rose-600" x-text="(selectedDemand.required_quantity - selectedDemand.fulfilled_quantity) + ' ' + selectedDemand.commodity.unit"></span>
                            </div>
                        </div>

                        <!-- Kuantitas Pasokan -->
                        <div class="mb-4">
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                Kuantitas Hasil Panen yang Disanggupi (<span x-text="selectedDemand.commodity.unit"></span>)
                            </label>
                            <input type="number" name="contributed_quantity" x-model="contributeQty" min="1" :max="selectedDemand.required_quantity - selectedDemand.fulfilled_quantity" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-slate-900 font-bold focus:ring-2 focus:ring-emerald-500 focus:outline-none" required>
                        </div>

                        <!-- Hak Pembayaran Petani -->
                        <div class="p-3 bg-emerald-50 rounded-xl border border-emerald-200 flex justify-between items-center mb-6">
                            <span class="text-xs font-bold text-emerald-900">Hak Pendapatan Petani:</span>
                            <span class="text-base font-extrabold text-emerald-800" x-text="'Rp ' + (contributeQty * selectedDemand.buyer_price).toLocaleString('id-ID')"></span>
                        </div>

                        <div class="flex items-center justify-end space-x-3">
                            <button type="button" @click="contributeModal = false" class="px-4 py-2.5 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100 transition">
                                Batal
                            </button>
                            <button type="submit" class="px-6 py-2.5 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-sm transition">
                                Ikut Kolektif (Masuk Dikemas)
                            </button>
                        </div>
                    </form>
                </template>
            </div>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- MODAL 3: PETANI BUAT LISTING BARU         -->
    <!-- ========================================== -->
    <div x-show="newListingModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div @click="newListingModal = false" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity"></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>
            <div class="inline-block align-bottom bg-white rounded-3xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full p-6 sm:p-8">
                
                <h3 class="text-lg font-black text-slate-900 mb-1">Pasang Jualan Hasil Panen Baru</h3>
                <p class="text-xs text-slate-500 mb-4">Tawarkan panenmu langsung ke pembeli di marketplace.</p>

                <datalist id="commodity_suggestions">
                    @foreach($commodities as $c)
                        <option value="{{ $c->name }}">Satuan: {{ $c->unit }}</option>
                    @endforeach
                </datalist>

                <form action="{{ route('farmbridge.create-listing') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="space-y-4">
                        <div class="grid grid-cols-3 gap-3">
                            <div class="col-span-2">
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Nama Komoditas</label>
                                <input type="text" name="commodity_name" list="commodity_suggestions" placeholder="Ketik sendiri, misal: Kangkung Organik" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-xs font-medium text-slate-900 focus:ring-2 focus:ring-emerald-500 focus:outline-none" required>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Satuan</label>
                                <input type="text" name="commodity_unit" value="kg" placeholder="kg / ikat" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-xs font-medium text-slate-900 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Judul Penawaran</label>
                            <input type="text" name="title" placeholder="Contoh: Cabai Merah Keriting Petik Pagi" class="w-full px-4 py-2 rounded-xl border border-slate-300 text-xs text-slate-900 focus:ring-2 focus:ring-emerald-500 focus:outline-none" required>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Harga per Unit (Rp)</label>
                                <input type="number" name="price_per_unit" placeholder="30000" class="w-full px-4 py-2 rounded-xl border border-slate-300 text-xs text-slate-900 focus:ring-2 focus:ring-emerald-500 focus:outline-none" required>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Jumlah Stok Awal</label>
                                <input type="number" name="initial_quantity" placeholder="200" class="w-full px-4 py-2 rounded-xl border border-slate-300 text-xs text-slate-900 focus:ring-2 focus:ring-emerald-500 focus:outline-none" required>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Kualitas / Grade</label>
                            <input type="text" name="grade" value="Grade A" class="w-full px-4 py-2 rounded-xl border border-slate-300 text-xs text-slate-900 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Deskripsi Singkat</label>
                            <textarea name="description" rows="2" placeholder="Kondisi panen, lokasi kebun, perlakuan pascapanen..." class="w-full px-4 py-2 rounded-xl border border-slate-300 text-xs text-slate-900 focus:ring-2 focus:ring-emerald-500 focus:outline-none"></textarea>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Foto Hasil Panen (Opsional, Maks 2MB)</label>
                            <input type="file" name="image" accept="image/png,image/jpeg,image/webp" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs text-slate-700 bg-slate-50">
                        </div>
                    </div>

                    <div class="mt-6 flex items-center justify-end space-x-3">
                        <button type="button" @click="newListingModal = false" class="px-4 py-2.5 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100 transition">
                            Batal
                        </button>
                        <button type="submit" class="px-6 py-2.5 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-sm transition">
                            Terbitkan ke Marketplace
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- MODAL 4: PEMBELI BUAT PERMINTAAN KOLEKTIF  -->
    <!-- ========================================== -->
    <div x-show="newDemandModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto"
         x-data="{
            demandCommodity: 'Cabai Merah Keriting',
            demandQty: 1000,
            demandLoc: @js($currentUser?->buyerProfile?->address ?? 'Gudang Sentral PT Nusantara Rasa, Bandung'),
            priceMap: @js(collect($latestCommodityPrices ?? [])->mapWithKeys(fn($v) => [strtolower($v['name']) => $v['price']])),
            get marketPrice() {
                const key = (this.demandCommodity || '').trim().toLowerCase();
                return this.priceMap[key] ?? 15000;
            },
            get shippingCost() {
                const loc = (this.demandLoc || '').toLowerCase();
                let ship = 2500;
                if (loc.includes('bandung') || loc.includes('cimahi') || loc.includes('lembang')) ship = 1500;
                else if (loc.includes('jawa barat') || loc.includes('jakarta') || loc.includes('bogor') || loc.includes('bekasi') || loc.includes('depok')) ship = 2000;
                if (Number(this.demandQty || 0) >= 1000) ship = Math.max(1200, ship - 300);
                return ship;
            },
            get systemPrice() {
                return Number(this.marketPrice) + Number(this.shippingCost);
            }
         }">
        <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div @click="newDemandModal = false" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity"></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>
            <div class="inline-block align-bottom bg-white rounded-3xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full p-6 sm:p-8">
                
                <h3 class="text-lg font-black text-slate-900 mb-1">Buka Permintaan Pasokan Kolektif</h3>
                <p class="text-xs text-slate-500 mb-4">Ketik komoditas &amp; kebutuhan Anda. Harga beli per satuan ditentukan otomatis oleh sistem dari Referensi Harga Pasar + Ongkos Kirim.</p>

                <form action="{{ route('farmbridge.create-demand') }}" method="POST">
                    @csrf
                    <div class="space-y-4">
                        <div class="grid grid-cols-3 gap-3">
                            <div class="col-span-2">
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Nama Komoditas</label>
                                <input type="text" name="commodity_name" x-model="demandCommodity" list="commodity_suggestions" placeholder="Ketik sendiri, misal: Cabai Merah Keriting" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-xs font-medium text-slate-900 focus:ring-2 focus:ring-blue-500 focus:outline-none" required>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Satuan</label>
                                <input type="text" name="commodity_unit" value="kg" placeholder="kg" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-xs font-medium text-slate-900 focus:ring-2 focus:ring-blue-500 focus:outline-none">
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Total Kebutuhan</label>
                                <input type="number" name="required_quantity" x-model="demandQty" min="10" placeholder="1000" class="w-full px-4 py-2 rounded-xl border border-slate-300 text-xs text-slate-900 focus:ring-2 focus:ring-blue-500 focus:outline-none" required>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Standar Grade</label>
                                <input type="text" name="required_grade" value="Grade A Super" class="w-full px-4 py-2 rounded-xl border border-slate-300 text-xs text-slate-900 focus:ring-2 focus:ring-blue-500 focus:outline-none">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Target Tanggal Butuh</label>
                            <input type="date" name="needed_date" value="{{ now()->addDays(7)->toDateString() }}" class="w-full px-4 py-2 rounded-xl border border-slate-300 text-xs text-slate-900 focus:ring-2 focus:ring-blue-500 focus:outline-none" required>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Alamat Penerimaan Pasokan</label>
                            <textarea name="delivery_location" x-model="demandLoc" rows="2" placeholder="Gudang/Dapur restoran Anda..." class="w-full px-4 py-2 rounded-xl border border-slate-300 text-xs text-slate-900 focus:ring-2 focus:ring-blue-500 focus:outline-none" required></textarea>
                        </div>

                        <!-- Rincian Harga Otomatis oleh Sistem -->
                        <div class="p-4 rounded-2xl bg-blue-50 border border-blue-200 text-xs space-y-1.5">
                            <strong class="block text-blue-950 font-extrabold uppercase tracking-wider text-[11px]">⚖️ Harga Beli Otomatis oleh Sistem:</strong>
                            <div class="flex justify-between text-blue-900">
                                <span>Referensi Harga Pasar:</span>
                                <strong x-text="'Rp ' + Number(marketPrice).toLocaleString('id-ID')"></strong>
                            </div>
                            <div class="flex justify-between text-blue-900">
                                <span>Ongkos Kirim Sistem (per satuan):</span>
                                <strong x-text="'+ Rp ' + Number(shippingCost).toLocaleString('id-ID')"></strong>
                            </div>
                            <div class="pt-1.5 border-t border-blue-200 flex justify-between text-sm font-black text-blue-950">
                                <span>Harga Sistem / Satuan:</span>
                                <span x-text="'Rp ' + Number(systemPrice).toLocaleString('id-ID')"></span>
                            </div>
                            <div class="flex justify-between text-[11px] text-blue-800">
                                <span>Estimasi Total Escrow:</span>
                                <strong x-text="'Rp ' + (Number(systemPrice) * Number(demandQty || 0)).toLocaleString('id-ID')"></strong>
                            </div>
                        </div>
                    </div>

                    <div class="mt-6 flex items-center justify-end space-x-3">
                        <button type="button" @click="newDemandModal = false" class="px-4 py-2.5 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100 transition">
                            Batal
                        </button>
                        <button type="submit" class="px-6 py-2.5 rounded-xl text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 shadow-sm transition">
                            Pasang Permintaan Kolektif
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- MODAL 5: PETANI EDIT BARANG JUALAN         -->
    <!-- ========================================== -->
    <div x-show="editListingModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div @click="editListingModal = false" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity"></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>
            <div class="inline-block align-bottom bg-white rounded-3xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full p-6 sm:p-8">
                <h3 class="text-lg font-black text-slate-900 mb-1">Edit Barang Jualan Saya</h3>
                <p class="text-xs text-slate-500 mb-4">Perbarui harga, stok, deskripsi, atau status ketersediaan barang Anda.</p>

                <template x-if="selectedListing">
                    <form action="{{ route('farmbridge.update-listing') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="listing_id" :value="selectedListing.id">
                        <div class="space-y-4">
                            <div class="grid grid-cols-3 gap-3">
                                <div class="col-span-2">
                                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Nama Komoditas</label>
                                    <input type="text" name="commodity_name" list="commodity_suggestions" :value="selectedListing.commodity ? selectedListing.commodity.name : ''" placeholder="Ketik nama komoditas..." class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-xs font-medium text-slate-900 focus:ring-2 focus:ring-amber-500 focus:outline-none" required>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Satuan</label>
                                    <input type="text" name="commodity_unit" :value="selectedListing.commodity ? selectedListing.commodity.unit : 'kg'" placeholder="kg" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-xs font-medium text-slate-900 focus:ring-2 focus:ring-amber-500 focus:outline-none">
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Judul Penawaran</label>
                                <input type="text" name="title" :value="selectedListing.title" class="w-full px-4 py-2 rounded-xl border border-slate-300 text-xs text-slate-900" required>
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Harga per Unit (Rp)</label>
                                    <input type="number" name="price_per_unit" :value="selectedListing.price_per_unit" class="w-full px-4 py-2 rounded-xl border border-slate-300 text-xs text-slate-900" required>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Stok Tersedia</label>
                                    <input type="number" name="available_quantity" :value="selectedListing.available_quantity" min="0" class="w-full px-4 py-2 rounded-xl border border-slate-300 text-xs text-slate-900" required>
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Kualitas / Grade</label>
                                    <input type="text" name="grade" :value="selectedListing.grade" class="w-full px-4 py-2 rounded-xl border border-slate-300 text-xs text-slate-900">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Status</label>
                                    <select name="status" :value="selectedListing.status" class="w-full px-4 py-2 rounded-xl border border-slate-300 text-xs text-slate-900" required>
                                        <option value="active">ACTIVE (Tampil di Marketplace)</option>
                                        <option value="draft">DRAFT (Disimpan)</option>
                                        <option value="inactive">INACTIVE (Nonaktif)</option>
                                        <option value="sold_out">SOLD OUT (Habis)</option>
                                    </select>
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Deskripsi</label>
                                <textarea name="description" rows="2" class="w-full px-4 py-2 rounded-xl border border-slate-300 text-xs text-slate-900" x-text="selectedListing.description"></textarea>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Ganti Foto Produk (Opsional)</label>
                                <template x-if="selectedListing.image_path">
                                    <p class="text-[11px] text-emerald-700 mb-1">Foto saat ini tersimpan: <span class="font-mono" x-text="selectedListing.image_path"></span></p>
                                </template>
                                <input type="file" name="image" accept="image/png,image/jpeg,image/webp" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs text-slate-700 bg-slate-50">
                            </div>
                        </div>
                        <div class="mt-6 flex items-center justify-end space-x-3">
                            <button type="button" @click="editListingModal = false" class="px-4 py-2.5 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100">Batal</button>
                            <button type="submit" class="px-6 py-2.5 rounded-xl text-xs font-bold text-white bg-amber-500 hover:bg-amber-600 shadow-sm">Simpan Perubahan</button>
                        </div>
                    </form>
                </template>
            </div>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- MODAL 6: ADMIN EDIT KOMODITAS              -->
    <!-- ========================================== -->
    <div x-show="editCommodityModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div @click="editCommodityModal = false" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity"></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>
            <div class="inline-block align-bottom bg-white rounded-3xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full p-6 sm:p-8">
                <h3 class="text-lg font-black text-slate-900 mb-1">Ubah Data Komoditas</h3>
                <p class="text-xs text-slate-500 mb-4">Kelola nama, satuan, dan keterangan komoditas.</p>

                <template x-if="selectedCommodity">
                    <form action="{{ route('farmbridge.admin.commodities.update') }}" method="POST">
                        @csrf
                        <input type="hidden" name="_tab" value="my_activity">
                        <input type="hidden" name="commodity_id" :value="selectedCommodity.id">
                        <div class="space-y-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Nama Komoditas</label>
                                <input type="text" name="name" :value="selectedCommodity.name" class="w-full px-4 py-2 rounded-xl border border-slate-300 text-xs text-slate-900" required>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Satuan</label>
                                <input type="text" name="unit" :value="selectedCommodity.unit" class="w-full px-4 py-2 rounded-xl border border-slate-300 text-xs text-slate-900" required>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Deskripsi</label>
                                <textarea name="description" rows="2" class="w-full px-4 py-2 rounded-xl border border-slate-300 text-xs text-slate-900" x-text="selectedCommodity.description"></textarea>
                            </div>
                        </div>
                        <div class="mt-6 flex items-center justify-end space-x-3">
                            <button type="button" @click="editCommodityModal = false" class="px-4 py-2.5 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100">Batal</button>
                            <button type="submit" class="px-6 py-2.5 rounded-xl text-xs font-bold text-white bg-purple-600 hover:bg-purple-700 shadow-sm">Simpan Komoditas</button>
                        </div>
                    </form>
                </template>
            </div>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- MODAL 7: PETANI TAMBAH RENCANA PANEN       -->
    <!-- ========================================== -->
    <div x-show="newHarvestPlanModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div @click="newHarvestPlanModal = false" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity"></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>
            <div class="inline-block align-bottom bg-white rounded-3xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full p-6 sm:p-8">
                <h3 class="text-lg font-black text-slate-900 mb-1">Tambah Rencana Panen</h3>
                <p class="text-xs text-slate-500 mb-4">Catat estimasi hasil panen Anda agar sistem Smart Matching mencocokkannya dengan permintaan kolektif.</p>

                <form action="{{ route('farmbridge.harvest-plans.store') }}" method="POST">
                    @csrf
                    <div class="space-y-4">
                        <div class="grid grid-cols-3 gap-3">
                            <div class="col-span-2">
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Nama Komoditas</label>
                                <input type="text" name="commodity_name" list="commodity_suggestions" placeholder="Misal: Cabai Merah Keriting" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-xs font-medium text-slate-900 focus:ring-2 focus:ring-emerald-500 focus:outline-none" required>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Satuan</label>
                                <input type="text" name="commodity_unit" value="kg" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-xs font-medium text-slate-900 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Estimasi Kuantitas</label>
                                <input type="number" name="estimated_quantity" placeholder="300" min="1" class="w-full px-4 py-2 rounded-xl border border-slate-300 text-xs text-slate-900 focus:ring-2 focus:ring-emerald-500 focus:outline-none" required>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Perkiraan Tanggal Panen</label>
                                <input type="date" name="estimated_harvest_date" value="{{ now()->addDays(5)->toDateString() }}" class="w-full px-4 py-2 rounded-xl border border-slate-300 text-xs text-slate-900 focus:ring-2 focus:ring-emerald-500 focus:outline-none" required>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Target Grade</label>
                            <input type="text" name="grade" value="Grade A" class="w-full px-4 py-2 rounded-xl border border-slate-300 text-xs text-slate-900 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Catatan Kebun</label>
                            <textarea name="notes" rows="2" placeholder="Informasi lokasi blok, kondisi tanaman, dll..." class="w-full px-4 py-2 rounded-xl border border-slate-300 text-xs text-slate-900 focus:ring-2 focus:ring-emerald-500 focus:outline-none"></textarea>
                        </div>
                    </div>
                    <div class="mt-6 flex items-center justify-end space-x-3">
                        <button type="button" @click="newHarvestPlanModal = false" class="px-4 py-2.5 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100">Batal</button>
                        <button type="submit" class="px-6 py-2.5 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-sm">Terbitkan Rencana Panen</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- MODAL 8: PETANI EDIT RENCANA PANEN         -->
    <!-- ========================================== -->
    <div x-show="editHarvestPlanModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div @click="editHarvestPlanModal = false" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity"></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>
            <div class="inline-block align-bottom bg-white rounded-3xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full p-6 sm:p-8">
                <h3 class="text-lg font-black text-slate-900 mb-1">Edit Rencana Panen</h3>
                <p class="text-xs text-slate-500 mb-4">Perbarui estimasi, sisa kapasitas, tanggal panen, atau status alokasi.</p>

                <template x-if="selectedHarvestPlan">
                    <form action="{{ route('farmbridge.harvest-plans.update') }}" method="POST">
                        @csrf
                        <input type="hidden" name="harvest_plan_id" :value="selectedHarvestPlan.id">
                        <div class="space-y-4">
                            <div class="grid grid-cols-3 gap-3">
                                <div class="col-span-2">
                                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Nama Komoditas</label>
                                    <input type="text" name="commodity_name" list="commodity_suggestions" :value="selectedHarvestPlan.commodity ? selectedHarvestPlan.commodity.name : ''" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-xs font-medium text-slate-900" required>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Satuan</label>
                                    <input type="text" name="commodity_unit" :value="selectedHarvestPlan.commodity ? selectedHarvestPlan.commodity.unit : 'kg'" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-xs font-medium text-slate-900">
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Estimasi Total</label>
                                    <input type="number" name="estimated_quantity" :value="selectedHarvestPlan.estimated_quantity" min="1" class="w-full px-4 py-2 rounded-xl border border-slate-300 text-xs text-slate-900" required>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Sisa Tersedia</label>
                                    <input type="number" name="available_quantity" :value="selectedHarvestPlan.available_quantity" min="0" class="w-full px-4 py-2 rounded-xl border border-slate-300 text-xs text-slate-900" required>
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Tanggal Panen</label>
                                    <input type="date" name="estimated_harvest_date" :value="(selectedHarvestPlan.estimated_harvest_date || '').slice(0, 10)" class="w-full px-4 py-2 rounded-xl border border-slate-300 text-xs text-slate-900" required>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Status</label>
                                    <select name="status" :value="selectedHarvestPlan.status" class="w-full px-4 py-2 rounded-xl border border-slate-300 text-xs text-slate-900" required>
                                        <option value="published">PUBLISHED (Tersedia)</option>
                                        <option value="partially_allocated">PARTIALLY ALLOCATED</option>
                                        <option value="fully_allocated">FULLY ALLOCATED</option>
                                        <option value="harvested">HARVESTED</option>
                                        <option value="draft">DRAFT</option>
                                        <option value="cancelled">CANCELLED</option>
                                    </select>
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Grade</label>
                                <input type="text" name="grade" :value="selectedHarvestPlan.grade" class="w-full px-4 py-2 rounded-xl border border-slate-300 text-xs text-slate-900">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Catatan</label>
                                <textarea name="notes" rows="2" class="w-full px-4 py-2 rounded-xl border border-slate-300 text-xs text-slate-900" x-text="selectedHarvestPlan.notes"></textarea>
                            </div>
                        </div>
                        <div class="mt-6 flex items-center justify-end space-x-3">
                            <button type="button" @click="editHarvestPlanModal = false" class="px-4 py-2.5 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100">Batal</button>
                            <button type="submit" class="px-6 py-2.5 rounded-xl text-xs font-bold text-white bg-amber-500 hover:bg-amber-600 shadow-sm">Simpan Rencana Panen</button>
                        </div>
                    </form>
                </template>
            </div>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- MODAL 9: KERANJANG BELANJA PEMBELI         -->
    <!-- ========================================== -->
    @if(in_array($currentRole, ['buyer', 'admin']))
    <div x-show="cartModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div @click="cartModal = false" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity"></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>
            <div class="inline-block align-bottom bg-white rounded-3xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-xl sm:w-full p-6 sm:p-8">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h3 class="text-lg font-black text-slate-900">🛒 Keranjang Belanja Saya</h3>
                        <p class="text-xs text-slate-500">Kumpulkan beberapa produk petani lalu checkout sekaligus.</p>
                    </div>
                    <button type="button" @click="cartModal = false" class="text-slate-400 hover:text-slate-700 font-bold text-xl">&times;</button>
                </div>

                @if(isset($cartItems) && $cartItems->count() > 0)
                    <div class="divide-y divide-slate-100 max-h-72 overflow-y-auto mb-4">
                        @foreach($cartItems as $ci)
                            <div class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                                <div>
                                    <strong class="text-sm text-slate-900 block">{{ $ci->product->title }}</strong>
                                    <span class="text-slate-500">
                                        🌾 {{ $ci->product->farmer->name ?? 'Petani' }} •
                                        Rp {{ number_format($ci->product->price_per_unit, 0, ',', '.') }} / {{ $ci->product->commodity->unit }}
                                    </span>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <form action="{{ route('farmbridge.cart.update') }}" method="POST" class="flex items-center gap-1">
                                        @csrf
                                        <input type="hidden" name="product_id" value="{{ $ci->product->id }}">
                                        <input type="number" name="quantity" value="{{ $ci->quantity }}" min="1" max="{{ $ci->product->available_quantity }}" class="w-16 px-2 py-1 rounded-lg border border-slate-300 text-center font-bold">
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-slate-200 hover:bg-slate-300 text-slate-800 font-bold">Ubah</button>
                                    </form>
                                    <form action="{{ route('farmbridge.cart.remove') }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="product_id" value="{{ $ci->product->id }}">
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-100 hover:bg-rose-200 text-rose-700 font-bold">Hapus</button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <form action="{{ route('farmbridge.cart.checkout') }}" method="POST" class="space-y-4 pt-3 border-t border-slate-200">
                        @csrf
                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Alamat Tujuan Pengiriman</label>
                            <textarea name="delivery_address" x-model="deliveryAddress" rows="2" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-xs text-slate-900" required></textarea>
                        </div>

                        <div class="p-3.5 bg-emerald-50 rounded-2xl border border-emerald-200 flex items-center justify-between">
                            <span class="text-xs font-bold text-emerald-900">Total Pembayaran ({{ $cartItems->count() }} Produk):</span>
                            <span class="text-lg font-black text-emerald-800">Rp {{ number_format($cartTotal ?? 0, 0, ',', '.') }}</span>
                        </div>

                        <div class="flex items-center justify-end space-x-3">
                            <button type="button" @click="cartModal = false" class="px-4 py-2.5 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100">Tutup</button>
                            <button type="submit" class="px-6 py-2.5 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-sm">
                                Checkout &amp; Bayar Sekarang
                            </button>
                        </div>
                    </form>
                @else
                    <div class="py-10 text-center text-xs text-slate-500">
                        Keranjang belanja masih kosong. Klik <strong>🛒 + Keranjang</strong> pada produk yang ingin Anda beli.
                    </div>
                @endif
            </div>
        </div>
    </div>
    @endif

    <!-- ========================================== -->
    <!-- MODAL 10: ADMIN RESET PASSWORD USER        -->
    <!-- ========================================== -->
    <div x-show="resetPasswordModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div @click="resetPasswordModal = false" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity"></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>
            <div class="inline-block align-bottom bg-white rounded-3xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-md sm:w-full p-6 sm:p-8">
                <h3 class="text-lg font-black text-slate-900 mb-1">🔑 Reset Password Akun</h3>
                <p class="text-xs text-slate-500 mb-4">Admin dapat mengatur ulang password pengguna apabila user lupa password.</p>

                <template x-if="selectedResetUser">
                    <form action="{{ route('farmbridge.admin.users.reset-password') }}" method="POST" class="space-y-4">
                        @csrf
                        <input type="hidden" name="user_id" :value="selectedResetUser.id">

                        <div class="p-3.5 rounded-2xl bg-purple-50 border border-purple-200 text-xs">
                            <strong class="block text-purple-950" x-text="selectedResetUser.name"></strong>
                            <span class="text-purple-800" x-text="selectedResetUser.email + ' (' + selectedResetUser.role + ')'"></span>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Password Baru (Minimal 6 Karakter)</label>
                            <input type="text" name="new_password" value="password123" minlength="6" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-xs text-slate-900 focus:ring-2 focus:ring-purple-500 focus:outline-none" required>
                        </div>

                        <div class="mt-6 flex items-center justify-end space-x-3">
                            <button type="button" @click="resetPasswordModal = false" class="px-4 py-2.5 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100">Batal</button>
                            <button type="submit" class="px-6 py-2.5 rounded-xl text-xs font-bold text-white bg-purple-600 hover:bg-purple-700 shadow-sm">
                                Simpan Password Baru
                            </button>
                        </div>
                    </form>
                </template>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-white border-t border-slate-200 py-8 mt-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between text-xs text-slate-500 gap-4">
            <div class="flex items-center space-x-2">
                <span class="font-bold text-slate-800">FarmBridge</span>
                <span>• Platform Agribisnis Kolektif & Marketplace Mandiri</span>
            </div>
            <div>
                Teknologi: <strong>Laravel 10</strong> + <strong>MySQL XAMPP</strong> (Tanpa Docker)
            </div>
        </div>
    </footer>

</body>
</html>
