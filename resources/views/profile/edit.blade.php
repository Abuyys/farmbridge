<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Profil &amp; Pengaturan Akun — FarmBridge</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>body { font-family: 'Plus Jakarta Sans', sans-serif; }</style>
</head>
<body class="bg-slate-50 text-slate-800 antialiased min-h-screen flex flex-col">

    <!-- Navbar -->
    <header class="bg-white border-b border-slate-200 sticky top-0 z-40 shadow-sm">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <a href="{{ route('farmbridge.index') }}" class="flex items-center space-x-2.5">
                <div class="w-9 h-9 rounded-xl bg-emerald-600 text-white flex items-center justify-center text-lg">🌱</div>
                <span class="text-lg font-extrabold text-slate-900">Farm<span class="text-emerald-600">Bridge</span></span>
            </a>

            <div class="flex items-center space-x-3">
                <a href="{{ route('farmbridge.index') }}" class="px-3.5 py-2 rounded-xl text-xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 transition">
                    &larr; Kembali ke Aplikasi
                </a>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="px-3.5 py-2 rounded-xl text-xs font-bold text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 transition">
                        Keluar
                    </button>
                </form>
            </div>
        </div>
    </header>

    <main class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 w-full flex-1 space-y-6">

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h1 class="text-2xl font-black text-slate-900">Profil &amp; Pengaturan Akun</h1>
                <p class="text-xs text-slate-500">Kelola data akun dan informasi {{ $user->isFarmer() ? 'lahan/kelompok tani' : ($user->isBuyer() ? 'usaha pembeli' : 'administrator') }} Anda.</p>
            </div>
            <span class="px-3 py-1 rounded-full text-xs font-extrabold uppercase {{ $user->isFarmer() ? 'bg-emerald-100 text-emerald-800' : ($user->isBuyer() ? 'bg-blue-100 text-blue-800' : 'bg-purple-100 text-purple-800') }}">
                Role: {{ $user->role }}
            </span>
        </div>

        @if(session('success'))
            <div data-auto-dismiss="4000" class="p-4 rounded-2xl bg-emerald-500 text-white text-sm font-semibold shadow transition-opacity duration-300">
                ✅ {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div data-auto-dismiss="4000" class="p-4 rounded-2xl bg-rose-500 text-white text-sm font-semibold shadow transition-opacity duration-300">
                ⚠️ {{ session('error') }}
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
            <div class="bg-white rounded-3xl border border-slate-200 p-6 shadow-sm">
                <h2 class="text-base font-bold text-slate-900 mb-1">Informasi Akun</h2>
                <p class="text-xs text-slate-500 mb-5">Perbarui nama, email login, atau ubah password Anda.</p>

                <form action="{{ route('profile.account.update') }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Nama Lengkap</label>
                        <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                            class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm text-slate-900 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                        @error('name')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Alamat Email</label>
                        <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                            class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm text-slate-900 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                        @error('email')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                    </div>

                    <div class="pt-3 border-t border-slate-100">
                        <p class="text-xs font-bold text-slate-500 mb-3">Ubah Password (Opsional — kosongkan jika tidak ingin mengubah)</p>
                        <div class="space-y-3">
                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Password Saat Ini</label>
                                <input type="password" name="current_password" class="w-full px-4 py-2 rounded-xl border border-slate-300 text-xs text-slate-900">
                                @error('current_password')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Password Baru</label>
                                <input type="password" name="password" class="w-full px-4 py-2 rounded-xl border border-slate-300 text-xs text-slate-900">
                                @error('password')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Konfirmasi Password Baru</label>
                                <input type="password" name="password_confirmation" class="w-full px-4 py-2 rounded-xl border border-slate-300 text-xs text-slate-900">
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs shadow transition">
                        Simpan Informasi Akun
                    </button>
                </form>
            </div>

            <!-- Form 2: Profil Khusus Role -->
            @if($user->isFarmer() || $user->isAdmin())
                <div class="bg-white rounded-3xl border border-slate-200 p-6 shadow-sm">
                    <h2 class="text-base font-bold text-slate-900 mb-1">🌾 Profil Petani &amp; Kebun</h2>
                    <p class="text-xs text-slate-500 mb-5">Informasi usaha tani dan lokasi asal komoditas Anda.</p>

                    @php $fp = $user->farmerProfile; @endphp
                    <form action="{{ route('profile.farmer.update') }}" method="POST" class="space-y-4">
                        @csrf
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Nama Kebun / Kelompok Tani</label>
                                <input type="text" name="farm_name" value="{{ old('farm_name', $fp?->farm_name) }}" placeholder="Kelompok Tani Makmur"
                                    class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-xs text-slate-900">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Nomor Telepon / WA</label>
                                <input type="text" name="phone" value="{{ old('phone', $fp?->phone) }}" placeholder="0812xxxxxxxx"
                                    class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-xs text-slate-900">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Alamat Lengkap *</label>
                            <textarea name="address" rows="2" required class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-xs text-slate-900">{{ old('address', $fp?->address) }}</textarea>
                            @error('address')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Desa / Kelurahan</label>
                                <input type="text" name="village" value="{{ old('village', $fp?->village) }}" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-xs text-slate-900">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Kecamatan</label>
                                <input type="text" name="district" value="{{ old('district', $fp?->district) }}" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-xs text-slate-900">
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Kota / Kabupaten *</label>
                                <input type="text" name="city" value="{{ old('city', $fp?->city) }}" required class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-xs text-slate-900">
                                @error('city')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Provinsi *</label>
                                <input type="text" name="province" value="{{ old('province', $fp?->province) }}" required class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-xs text-slate-900">
                                @error('province')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Latitude (Opsional)</label>
                                <input type="number" step="0.0000001" name="latitude" value="{{ old('latitude', $fp?->latitude) }}" placeholder="-6.8166" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-xs text-slate-900">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Longitude (Opsional)</label>
                                <input type="number" step="0.0000001" name="longitude" value="{{ old('longitude', $fp?->longitude) }}" placeholder="107.6166" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-xs text-slate-900">
                            </div>
                        </div>

                        <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow transition">
                            Simpan Profil Petani
                        </button>
                    </form>
                </div>
            @endif
            @if($user->isBuyer() || $user->isAdmin())
                <div class="bg-white rounded-3xl border border-slate-200 p-6 shadow-sm">
                    <h2 class="text-base font-bold text-slate-900 mb-1">🏢 Profil Usaha Pembeli</h2>
                    <p class="text-xs text-slate-500 mb-5">Informasi perusahaan, restoran, atau alamat tujuan pengiriman.</p>

                    @php $bp = $user->buyerProfile; @endphp
                    <form action="{{ route('profile.buyer.update') }}" method="POST" class="space-y-4">
                        @csrf
                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Nama Usaha / Instansi *</label>
                            <input type="text" name="business_name" value="{{ old('business_name', $bp?->business_name) }}" required placeholder="PT Nusantara Rasa Kuliner"
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-xs text-slate-900">
                            @error('business_name')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Jenis Usaha</label>
                                <input type="text" name="business_type" value="{{ old('business_type', $bp?->business_type) }}" placeholder="Restoran / Distributor / UMKM"
                                    class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-xs text-slate-900">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Nomor Telepon / WA</label>
                                <input type="text" name="phone" value="{{ old('phone', $bp?->phone) }}" placeholder="0898xxxxxxxx"
                                    class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-xs text-slate-900">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Alamat Pengiriman Utama *</label>
                            <textarea name="address" rows="3" required class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-xs text-slate-900">{{ old('address', $bp?->address) }}</textarea>
                            @error('address')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                        </div>

                        <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow transition">
                            Simpan Profil Pembeli
                        </button>
                    </form>
                </div>
            @endif
            @if($user->isAdmin())
                <div class="bg-purple-50 rounded-3xl border border-purple-200 p-6 flex flex-col justify-between lg:col-span-2">
                    <div>
                        <h2 class="text-base font-bold text-purple-950 mb-1">🛡️ Akun Administrator (Akses Penuh)</h2>
                        <p class="text-xs text-purple-800 leading-relaxed">
                            Anda login sebagai Administrator platform FarmBridge. Anda dapat mengelola komoditas, mengaktifkan/menonaktifkan produk marketplace, mereset password pengguna, serta menggunakan seluruh fungsi Petani &amp; Pembeli.
                        </p>
                    </div>
                    <a href="{{ route('farmbridge.index') }}" class="mt-4 inline-flex items-center justify-center py-2.5 px-4 rounded-xl bg-purple-600 hover:bg-purple-700 text-white font-bold text-xs shadow transition self-start">
                        Kembali ke Aplikasi &rarr;
                    </a>
                </div>
            @endif
        </div>

    </main>

</body>
</html>
