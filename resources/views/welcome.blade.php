<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>FarmBridge — Digital Empowerment for Farmers</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 antialiased min-h-screen flex flex-col">

    <!-- Header / Navbar -->
    <header class="bg-white border-b border-slate-200 sticky top-0 z-30">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 rounded-xl bg-emerald-600 text-white flex items-center justify-center font-bold text-xl shadow-sm">
                    FB
                </div>
                <div>
                    <h1 class="text-lg font-bold text-slate-900 leading-tight">FarmBridge</h1>
                    <p class="text-xs text-emerald-600 font-semibold">SDG 8 — Decent Work & Economic Growth</p>
                </div>
            </div>
            <div class="flex items-center space-x-2">
                @if($dbConnected)
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-emerald-100 text-emerald-800 border border-emerald-300">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 mr-2 animate-pulse"></span>
                        MySQL XAMPP Connected
                    </span>
                @else
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-rose-100 text-rose-800 border border-rose-300">
                        <span class="w-2 h-2 rounded-full bg-rose-500 mr-2"></span>
                        MySQL Disconnected
                    </span>
                @endif
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="flex-1 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 w-full">

        <!-- Hero Card -->
        <div class="bg-gradient-to-br from-emerald-800 to-teal-900 rounded-3xl p-8 sm:p-12 text-white shadow-xl mb-10 relative overflow-hidden">
            <div class="relative z-10 max-w-2xl">
                <div class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-emerald-700/60 text-emerald-200 border border-emerald-500/30 mb-4">
                    Inisialisasi Project Berhasil
                </div>
                <h2 class="text-3xl sm:text-4xl font-extrabold tracking-tight mb-4 leading-tight">
                    Platform Kolaborasi Petani & Pembeli Berbasis MySQL
                </h2>
                <p class="text-emerald-100 text-sm sm:text-base leading-relaxed mb-6">
                    Aplikasi FarmBridge telah terkonfigurasi dengan Laravel 10 dan database MySQL lokal XAMPP. Seluruh 18 tabel ERD (Collective Order & Direct Marketplace) telah berhasil dimigrasikan dan siap dikembangkan.
                </p>
                <div class="flex flex-wrap gap-3 text-xs font-semibold">
                    <span class="bg-white/10 backdrop-blur px-3 py-1.5 rounded-lg border border-white/20">Laravel v10</span>
                    <span class="bg-white/10 backdrop-blur px-3 py-1.5 rounded-lg border border-white/20">PHP {{ PHP_VERSION }}</span>
                    <span class="bg-white/10 backdrop-blur px-3 py-1.5 rounded-lg border border-white/20">MySQL XAMPP (Port 3306)</span>
                    <span class="bg-white/10 backdrop-blur px-3 py-1.5 rounded-lg border border-white/20">Tanpa Docker</span>
                </div>
            </div>
        </div>

        <!-- Quick Stats -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-10">
            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                <span class="text-xs font-medium text-slate-500 uppercase tracking-wider">Total Tabel DB</span>
                <p class="text-3xl font-extrabold text-slate-900 mt-2">{{ $counts['tables'] ?? 0 }}</p>
                <span class="text-xs text-emerald-600 font-semibold mt-1 inline-block">18 Tabel Bisnis + Sistem</span>
            </div>
            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                <span class="text-xs font-medium text-slate-500 uppercase tracking-wider">Akun Demo</span>
                <p class="text-3xl font-extrabold text-slate-900 mt-2">{{ $counts['users'] ?? 0 }}</p>
                <span class="text-xs text-emerald-600 font-semibold mt-1 inline-block">Admin, Farmer, Buyer</span>
            </div>
            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                <span class="text-xs font-medium text-slate-500 uppercase tracking-wider">Komoditas Awal</span>
                <p class="text-3xl font-extrabold text-slate-900 mt-2">{{ $counts['commodities'] ?? 0 }}</p>
                <span class="text-xs text-emerald-600 font-semibold mt-1 inline-block">Data Pertanian Siap</span>
            </div>
            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                <span class="text-xs font-medium text-slate-500 uppercase tracking-wider">Harga Acuan</span>
                <p class="text-3xl font-extrabold text-slate-900 mt-2">{{ $counts['price_references'] ?? 0 }}</p>
                <span class="text-xs text-emerald-600 font-semibold mt-1 inline-block">Referensi Pasar Terdaftar</span>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Left 2 Cols: Seeded Data & Commodities -->
            <div class="lg:col-span-2 space-y-8">
                <!-- Komoditas -->
                <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
                    <h3 class="text-base font-bold text-slate-900 mb-4 flex items-center justify-between">
                        <span>Daftar Komoditas Pertanian (Seeded)</span>
                        <span class="text-xs text-slate-500 font-normal">Tabel `commodities` & `price_references`</span>
                    </h3>
                    <div class="divide-y divide-slate-100">
                        @foreach($commodities as $c)
                            <div class="py-3 flex items-center justify-between">
                                <div>
                                    <h4 class="font-semibold text-slate-900 text-sm">{{ $c->name }}</h4>
                                    <p class="text-xs text-slate-500">{{ $c->description }}</p>
                                </div>
                                <div class="text-right">
                                    <span class="text-xs font-semibold px-2 py-0.5 rounded bg-slate-100 text-slate-700">Satuan: {{ $c->unit }}</span>
                                    @if($c->priceReferences->first())
                                        <div class="text-xs font-bold text-emerald-700 mt-1">
                                            Rp {{ number_format($c->priceReferences->first()->price, 0, ',', '.') }} / {{ $c->unit }}
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- 18 Tables Overview -->
                <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
                    <h3 class="text-base font-bold text-slate-900 mb-3">18 Tabel Bisnis Sesuai ERD v2.0</h3>
                    <p class="text-xs text-slate-500 mb-4">Semua tabel di bawah sudah dibuat di database MySQL `farmbridge` dan memiliki Eloquent Model masing-masing di `app/Models/`:</p>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 text-xs">
                        <span class="bg-slate-50 p-2 rounded border border-slate-200 text-slate-700 font-mono">users</span>
                        <span class="bg-slate-50 p-2 rounded border border-slate-200 text-slate-700 font-mono">farmer_profiles</span>
                        <span class="bg-slate-50 p-2 rounded border border-slate-200 text-slate-700 font-mono">buyer_profiles</span>
                        <span class="bg-slate-50 p-2 rounded border border-slate-200 text-slate-700 font-mono">commodities</span>
                        <span class="bg-slate-50 p-2 rounded border border-slate-200 text-slate-700 font-mono">harvest_plans</span>
                        <span class="bg-slate-50 p-2 rounded border border-slate-200 text-slate-700 font-mono">buyer_demands</span>
                        <span class="bg-slate-50 p-2 rounded border border-slate-200 text-slate-700 font-mono">match_recommendations</span>
                        <span class="bg-slate-50 p-2 rounded border border-slate-200 text-slate-700 font-mono">match_items</span>
                        <span class="bg-slate-50 p-2 rounded border border-slate-200 text-slate-700 font-mono">collective_batches</span>
                        <span class="bg-slate-50 p-2 rounded border border-slate-200 text-slate-700 font-mono">collective_batch_items</span>
                        <span class="bg-slate-50 p-2 rounded border border-slate-200 text-slate-700 font-mono">agreements</span>
                        <span class="bg-slate-50 p-2 rounded border border-slate-200 text-slate-700 font-mono">price_references</span>
                        <span class="bg-slate-50 p-2 rounded border border-slate-200 text-slate-700 font-mono">product_listings</span>
                        <span class="bg-slate-50 p-2 rounded border border-slate-200 text-slate-700 font-mono">orders</span>
                        <span class="bg-slate-50 p-2 rounded border border-slate-200 text-slate-700 font-mono">order_items</span>
                        <span class="bg-slate-50 p-2 rounded border border-slate-200 text-slate-700 font-mono">payments</span>
                        <span class="bg-slate-50 p-2 rounded border border-slate-200 text-slate-700 font-mono">refunds</span>
                        <span class="bg-slate-50 p-2 rounded border border-slate-200 text-slate-700 font-mono">farmer_payouts</span>
                    </div>
                </div>
            </div>

            <!-- Right Col: Akun Demo & XAMPP Guide -->
            <div class="space-y-6">
                <!-- Akun Demo -->
                <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
                    <h3 class="text-base font-bold text-slate-900 mb-3">Akun Demo (Siap Login)</h3>
                    <p class="text-xs text-slate-500 mb-4">Password semua akun di bawah adalah: <code class="bg-slate-100 text-emerald-800 px-1.5 py-0.5 rounded font-bold font-mono">password</code></p>
                    <div class="space-y-3">
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                            <div class="flex items-center justify-between font-bold text-slate-900">
                                <span>Admin</span>
                                <span class="text-[10px] bg-purple-100 text-purple-700 px-1.5 py-0.5 rounded">ROLE: admin</span>
                            </div>
                            <p class="font-mono text-slate-600 mt-1">admin@farmbridge.com</p>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                            <div class="flex items-center justify-between font-bold text-slate-900">
                                <span>Petani (Pak Budi Santoso)</span>
                                <span class="text-[10px] bg-emerald-100 text-emerald-700 px-1.5 py-0.5 rounded">ROLE: farmer</span>
                            </div>
                            <p class="font-mono text-slate-600 mt-1">petani@farmbridge.com</p>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                            <div class="flex items-center justify-between font-bold text-slate-900">
                                <span>Pembeli (Restoran Nusantara)</span>
                                <span class="text-[10px] bg-blue-100 text-blue-700 px-1.5 py-0.5 rounded">ROLE: buyer</span>
                            </div>
                            <p class="font-mono text-slate-600 mt-1">buyer@farmbridge.com</p>
                        </div>
                    </div>
                </div>

                <!-- Buka phpMyAdmin -->
                <div class="bg-emerald-50 rounded-2xl border border-emerald-200 p-6">
                    <h4 class="font-bold text-emerald-900 text-sm mb-2">Lihat Database di XAMPP</h4>
                    <p class="text-xs text-emerald-700 leading-relaxed mb-4">
                        Database <strong class="font-semibold">farmbridge</strong> sudah langsung bisa kamu buka dan kelola melalui phpMyAdmin browser:
                    </p>
                    <a href="http://localhost/phpmyadmin/index.php?route=/database/structure&db=farmbridge" target="_blank" class="inline-flex items-center justify-center w-full px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs shadow-sm transition">
                        Buka phpMyAdmin: farmbridge &rarr;
                    </a>
                </div>
            </div>
        </div>

    </main>

    <!-- Footer -->
    <footer class="bg-white border-t border-slate-200 py-6 text-center text-xs text-slate-500">
        FarmBridge &copy; 2026 — Dibuat untuk pemula dengan Laravel 10 & MySQL (XAMPP).
    </footer>

</body>
</html>
