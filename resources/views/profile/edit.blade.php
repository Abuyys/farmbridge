<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Profil &amp; Pengaturan Akun — FarmBridge</title>
    <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        ground: '#F2F6F4',
                        surface: '#FFFFFF',
                        brand: '#047857',
                        'brand-hover': '#065F46',
                        'brand-soft': '#D1FAE5',
                        wallet: '#075985',
                        'wallet-soft': '#E0F2FE',
                        coral: '#B91C1C',
                        'coral-soft': '#FEE2E2',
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
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>body { font-family: 'Plus Jakarta Sans', sans-serif; }</style>
</head>
<body class="bg-ground text-ink antialiased min-h-screen flex flex-col">

    <!-- Navbar -->
    <header class="bg-brand text-white sticky top-0 z-40 shadow-sm">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
            <a href="{{ route('farmbridge.index') }}" class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-full bg-white text-brand flex items-center justify-center shadow-sm">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 21c-4.97 0-9-4.03-9-9 0-4.97 4.03-9 9-9 4.97 0 9 4.03 9 9 0 1.66-.45 3.22-1.24 4.56M12 21c0-4.5 3.5-8 8-8M12 21V9" />
                    </svg>
                </div>
                <span class="font-display text-lg font-extrabold tracking-tight">FarmBridge</span>
            </a>

            <div class="flex items-center gap-2">
                <a href="{{ route('farmbridge.index') }}" class="px-3.5 py-2 rounded-full text-xs font-bold bg-white/15 hover:bg-white/25 text-white transition">
                    &larr; Kembali
                </a>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="px-3.5 py-2 rounded-full text-xs font-bold bg-white text-coral hover:bg-coral-soft transition cursor-pointer">
                        Keluar
                    </button>
                </form>
            </div>
        </div>
    </header>

    <main class="max-w-5xl mx-auto px-4 sm:px-6 py-7 w-full flex-1 space-y-5">

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h1 class="font-display text-2xl font-extrabold text-ink">Profil &amp; Akun</h1>
                <p class="text-xs text-ink-muted">Kelola informasi akun dan alamat {{ $user->isFarmer() ? 'kebun' : ($user->isBuyer() ? 'usaha' : 'administrator') }} Anda.</p>
            </div>
            <span class="px-3 py-1 rounded-full text-xs font-bold uppercase self-start sm:self-auto {{ $user->isFarmer() ? 'bg-brand-soft text-brand' : ($user->isBuyer() ? 'bg-wallet-soft text-wallet' : 'bg-violet-soft text-violet') }}">
                {{ $user->isFarmer() ? 'Petani' : ($user->isBuyer() ? 'Pembeli' : 'Admin') }}
            </span>
        </div>

        @if(session('success'))
            <div data-auto-dismiss="4000" class="p-3.5 rounded-2xl bg-brand text-white text-xs sm:text-sm font-semibold shadow-sm transition-opacity duration-300">
                {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div data-auto-dismiss="4000" class="p-3.5 rounded-2xl bg-coral text-white text-xs sm:text-sm font-semibold shadow-sm transition-opacity duration-300">
                {{ session('error') }}
            </div>
        @endif
        <script>
            document.querySelectorAll('[data-auto-dismiss]').forEach(function (el) {
                var ms = parseInt(el.getAttribute('data-auto-dismiss'), 10) || 4000;
                setTimeout(function () {
                    el.style.opacity = '0';
                    setTimeout(function () { el.remove(); }, 300);
                }, ms);
            });
        </script>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Form 1: Informasi Akun & Password -->
            <div class="bg-surface rounded-3xl border border-line p-6 shadow-sm">
                <h2 class="font-display text-base font-bold text-ink mb-1">Informasi Akun</h2>
                <p class="text-xs text-ink-muted mb-4">Perbarui nama, email, atau password Anda.</p>

                <form action="{{ route('profile.account.update') }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-ink uppercase mb-1">Nama Lengkap</label>
                        <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                               class="w-full px-3.5 py-2.5 rounded-xl border border-line text-sm text-ink focus:ring-2 focus:ring-brand focus:border-brand">
                        @error('name')<p class="text-xs text-coral mt-1">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-ink uppercase mb-1">Alamat Email</label>
                        <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                               class="w-full px-3.5 py-2.5 rounded-xl border border-line text-sm text-ink focus:ring-2 focus:ring-brand focus:border-brand">
                        @error('email')<p class="text-xs text-coral mt-1">{{ $message }}</p>@enderror
                    </div>

                    <div class="pt-3 border-t border-line space-y-3">
                        <p class="text-xs font-bold text-ink-muted">Ubah Password (Opsional)</p>
                        <div>
                            <label class="block text-[11px] font-bold text-ink-muted uppercase mb-1">Password Saat Ini</label>
                            <input type="password" name="current_password" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs text-ink">
                            @error('current_password')<p class="text-xs text-coral mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-ink-muted uppercase mb-1">Password Baru</label>
                            <input type="password" name="password" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs text-ink">
                            @error('password')<p class="text-xs text-coral mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-ink-muted uppercase mb-1">Konfirmasi Password Baru</label>
                            <input type="password" name="password_confirmation" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs text-ink">
                        </div>
                    </div>

                    <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-ink hover:opacity-90 text-white font-semibold text-xs shadow-sm cursor-pointer">
                        Simpan Akun
                    </button>
                </form>
            </div>

            <!-- Form 2: Profil Khusus Role -->
            @if($user->isFarmer() || $user->isAdmin())
                <div class="bg-surface rounded-3xl border border-line p-6 shadow-sm">
                    <h2 class="font-display text-base font-bold text-ink mb-1">Profil Petani &amp; Kebun</h2>
                    <p class="text-xs text-ink-muted mb-4">Lokasi asal komoditas dan kontak kebun Anda.</p>

                    @php $fp = $user->farmerProfile; @endphp
                    <form action="{{ route('profile.farmer.update') }}" method="POST" class="space-y-3.5">
                        @csrf
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-ink uppercase mb-1">Nama Kebun</label>
                                <input type="text" name="farm_name" value="{{ old('farm_name', $fp?->farm_name) }}" placeholder="Tani Makmur" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-ink uppercase mb-1">Telepon / WA</label>
                                <input type="text" name="phone" value="{{ old('phone', $fp?->phone) }}" placeholder="0812xxxxxxxx" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-ink uppercase mb-1">Alamat Lengkap *</label>
                            <textarea name="address" rows="2" required class="w-full px-3.5 py-2 rounded-xl border border-line text-xs">{{ old('address', $fp?->address) }}</textarea>
                            @error('address')<p class="text-xs text-coral mt-1">{{ $message }}</p>@enderror
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-ink uppercase mb-1">Desa / Kelurahan</label>
                                <input type="text" name="village" value="{{ old('village', $fp?->village) }}" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-ink uppercase mb-1">Kecamatan</label>
                                <input type="text" name="district" value="{{ old('district', $fp?->district) }}" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs">
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-ink uppercase mb-1">Kota / Kabupaten *</label>
                                <input type="text" name="city" value="{{ old('city', $fp?->city) }}" required class="w-full px-3.5 py-2 rounded-xl border border-line text-xs">
                                @error('city')<p class="text-xs text-coral mt-1">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-ink uppercase mb-1">Provinsi *</label>
                                <input type="text" name="province" value="{{ old('province', $fp?->province) }}" required class="w-full px-3.5 py-2 rounded-xl border border-line text-xs">
                                @error('province')<p class="text-xs text-coral mt-1">{{ $message }}</p>@enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[11px] font-bold text-ink-muted uppercase mb-1">Latitude (Opsional)</label>
                                <input type="number" step="0.0000001" name="latitude" value="{{ old('latitude', $fp?->latitude) }}" placeholder="-6.8166" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-ink-muted uppercase mb-1">Longitude (Opsional)</label>
                                <input type="number" step="0.0000001" name="longitude" value="{{ old('longitude', $fp?->longitude) }}" placeholder="107.6166" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs">
                            </div>
                        </div>

                        <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-brand hover:bg-brand-hover text-white font-semibold text-xs shadow-sm cursor-pointer">
                            Simpan Profil Petani
                        </button>
                    </form>
                </div>
            @endif

            @if($user->isBuyer() || $user->isAdmin())
                <div class="bg-surface rounded-3xl border border-line p-6 shadow-sm">
                    <h2 class="font-display text-base font-bold text-ink mb-1">Profil Usaha Pembeli</h2>
                    <p class="text-xs text-ink-muted mb-4">Informasi usaha dan alamat tujuan pengiriman.</p>

                    @php $bp = $user->buyerProfile; @endphp
                    <form action="{{ route('profile.buyer.update') }}" method="POST" class="space-y-3.5">
                        @csrf
                        <div>
                            <label class="block text-xs font-bold text-ink uppercase mb-1">Nama Usaha / Instansi *</label>
                            <input type="text" name="business_name" value="{{ old('business_name', $bp?->business_name) }}" required placeholder="Restoran Dapur Sunda" class="w-full px-3.5 py-2.5 rounded-xl border border-line text-xs">
                            @error('business_name')<p class="text-xs text-coral mt-1">{{ $message }}</p>@enderror
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-ink uppercase mb-1">Jenis Usaha</label>
                                <input type="text" name="business_type" value="{{ old('business_type', $bp?->business_type) }}" placeholder="Restoran / Katering" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-ink uppercase mb-1">Telepon / WA</label>
                                <input type="text" name="phone" value="{{ old('phone', $bp?->phone) }}" placeholder="0898xxxxxxxx" class="w-full px-3.5 py-2 rounded-xl border border-line text-xs">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-ink uppercase mb-1">Alamat Pengiriman *</label>
                            <textarea name="address" rows="3" required class="w-full px-3.5 py-2 rounded-xl border border-line text-xs">{{ old('address', $bp?->address) }}</textarea>
                            @error('address')<p class="text-xs text-coral mt-1">{{ $message }}</p>@enderror
                        </div>

                        <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-wallet hover:opacity-90 text-white font-semibold text-xs shadow-sm cursor-pointer">
                            Simpan Profil Pembeli
                        </button>
                    </form>
                </div>
            @endif

            @if($user->isAdmin())
                <div class="bg-violet-soft/60 rounded-3xl border border-violet/20 p-6 flex flex-col justify-between lg:col-span-2">
                    <div>
                        <h2 class="font-display text-base font-bold text-violet mb-1">Akun Administrator</h2>
                        <p class="text-xs text-ink-muted">Anda memiliki akses penuh untuk mengelola komoditas, moderasi produk, dan pengawasan transaksi.</p>
                    </div>
                    <a href="{{ route('farmbridge.index') }}" class="mt-4 inline-flex items-center justify-center py-2.5 px-4 rounded-xl bg-violet text-white font-semibold text-xs self-start">
                        Kembali ke Workspace &rarr;
                    </a>
                </div>
            @endif
        </div>

    </main>
</body>
</html>
