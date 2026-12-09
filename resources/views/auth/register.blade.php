<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar Akun — FarmBridge</title>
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
                        'brand-bright': '#10B981',
                        'brand-soft': '#D1FAE5',
                        wallet: '#075985',
                        'wallet-soft': '#E0F2FE',
                        coral: '#B91C1C',
                        'coral-soft': '#FEE2E2',
                        amber: '#B45309',
                        'amber-soft': '#FEF3C7',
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
<body class="bg-ground text-ink antialiased min-h-screen flex flex-col lg:flex-row">

    <!-- Kolom Kiri: Panel Visual & Branding + Ringkasan Role -->
    <aside class="hidden lg:flex lg:w-[45%] bg-gradient-to-br from-emerald-900 via-brand to-teal-900 text-white relative overflow-hidden flex-col justify-between p-10 xl:p-12">
        <!-- Subtle Dot Grid Pattern -->
        <svg class="absolute inset-0 w-full h-full opacity-[0.06] pointer-events-none" xmlns="http://www.w3.org/2000/svg">
            <defs>
                <pattern id="reg-dots" width="24" height="24" patternUnits="userSpaceOnUse">
                    <circle cx="2" cy="2" r="1.5" fill="currentColor" />
                </pattern>
            </defs>
            <rect width="100%" height="100%" fill="url(#reg-dots)" />
        </svg>
        <div class="absolute -top-24 -left-24 w-80 h-80 rounded-full bg-brand-bright/25 blur-3xl pointer-events-none"></div>
        <div class="absolute -bottom-24 -right-24 w-80 h-80 rounded-full bg-amber/20 blur-3xl pointer-events-none"></div>

        <!-- Top Brand -->
        <div class="relative z-10 flex items-center gap-3">
            <div class="w-11 h-11 rounded-full bg-white text-brand flex items-center justify-center shadow-sm">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 21c-4.97 0-9-4.03-9-9 0-4.97 4.03-9 9-9 4.97 0 9 4.03 9 9 0 1.66-.45 3.22-1.24 4.56M12 21c0-4.5 3.5-8 8-8M12 21V9m0 0c0-2.5-2-4.5-4.5-4.5" />
                </svg>
            </div>
            <div>
                <div class="font-display font-extrabold text-xl tracking-tight leading-none">FarmBridge</div>
                <div class="text-xs text-white/80 mt-1">Marketplace &amp; Pasokan Kolektif Petani</div>
            </div>
        </div>

        <!-- Center Content -->
        <div class="relative z-10 space-y-5 my-auto py-6">
            <h2 class="font-display font-extrabold text-3xl leading-tight tracking-tight">
                Pilih Peran Anda dan Mulai Transaksi Lebih Adil.
            </h2>

            <!-- 3 Trust Points -->
            <div class="space-y-2.5 text-xs text-white/90">
                <div class="flex items-center gap-2.5">
                    <svg class="w-4 h-4 text-brand-soft shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                    </svg>
                    <span>Jual beli hasil panen langsung tanpa perantara panjang.</span>
                </div>
                <div class="flex items-center gap-2.5">
                    <svg class="w-4 h-4 text-brand-soft shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                    </svg>
                    <span>Harga acuan pasar transparan (PIHPS).</span>
                </div>
                <div class="flex items-center gap-2.5">
                    <svg class="w-4 h-4 text-brand-soft shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                    </svg>
                    <span>Transaksi aman dengan sistem Escrow &amp; Refund otomatis.</span>
                </div>
            </div>

            <!-- Perbandingan Ringkas Petani vs Pembeli -->
            <div class="space-y-3 pt-2">
                <div class="text-[11px] font-bold uppercase tracking-wider text-white/75">Panduan Memilih Peran:</div>

                <div class="bg-white/10 border border-white/15 rounded-2xl p-4 space-y-1">
                    <div class="flex items-center gap-2 font-display font-bold text-sm text-white">
                        <svg class="w-4 h-4 text-brand-soft" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v17.25m0 0c-1.472 0-2.882.265-4.185.75M12 20.25c1.472 0 2.882.265 4.185.75M18.75 4.97A48.416 48.416 0 0012 4.5c-2.291 0-4.545.16-6.75.47m13.5 0c1.01.143 2.01.317 3 .52m-3-.52l2.62 10.726c.122.499-.106 1.028-.589 1.202a5.988 5.988 0 01-2.031.352 5.988 5.988 0 01-2.031-.352c-.483-.174-.711-.703-.59-1.202L18.75 4.971zm-16.5.52c.99-.203 1.99-.377 3-.52m0 0l2.62 10.726c.122.499-.106 1.028-.589 1.202a5.989 5.989 0 01-2.031.352 5.989 5.989 0 01-2.031-.352c-.483-.174-.711-.703-.59-1.202L5.25 4.971z" />
                        </svg>
                        <span>Akun Petani / Kelompok Tani</span>
                    </div>
                    <p class="text-xs text-white/80 leading-relaxed">
                        Jual hasil panen langsung di marketplace, catat rencana panen untuk Smart Matching, dan ikut pasok permintaan kolektif partai besar.
                    </p>
                </div>

                <div class="bg-white/10 border border-white/15 rounded-2xl p-4 space-y-1">
                    <div class="flex items-center gap-2 font-display font-bold text-sm text-white">
                        <svg class="w-4 h-4 text-wallet-soft" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272M6 20.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm12.75 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0z" />
                        </svg>
                        <span>Akun Pembeli (Restoran / Horeca / Rumah Tangga)</span>
                    </div>
                    <p class="text-xs text-white/80 leading-relaxed">
                        Belanja hasil panen segar langsung dari kebun atau buka permintaan kolektif ratusan hingga ribuan kg dengan jaminan escrow &amp; refund otomatis.
                    </p>
                </div>
            </div>
        </div>

        <div class="relative z-10 text-xs text-white/75 flex items-center justify-between">
            <span>Gratis Pendaftaran Akun</span>
            <span>Terlindungi Escrow</span>
        </div>
    </aside>

    <!-- Kolom Kanan: Form Pendaftaran -->
    <main class="flex-1 flex flex-col justify-between p-6 sm:p-10 lg:p-12 overflow-y-auto"
          x-data="{
              role: @js(old('role', 'farmer')),
              showPass: false,
              showPassConfirm: false
          }">

        <!-- Navigasi Atas -->
        <div class="max-w-md w-full mx-auto flex items-center justify-between gap-4">
            <a href="{{ route('farmbridge.index') }}" class="flex items-center gap-2.5 lg:hidden">
                <div class="w-9 h-9 rounded-full bg-brand text-white flex items-center justify-center shadow-sm">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 21c-4.97 0-9-4.03-9-9 0-4.97 4.03-9 9-9 4.97 0 9 4.03 9 9 0 1.66-.45 3.22-1.24 4.56M12 21c0-4.5 3.5-8 8-8M12 21V9" />
                    </svg>
                </div>
                <span class="font-display font-extrabold text-lg text-ink">Farm<span class="text-brand">Bridge</span></span>
            </a>

            <a href="{{ route('farmbridge.index') }}"
               class="inline-flex items-center gap-1.5 text-xs font-bold text-ink-muted hover:text-brand transition-colors ml-auto lg:ml-0">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                </svg>
                <span>Kembali ke Beranda</span>
            </a>
        </div>

        <!-- Form Card -->
        <div class="max-w-md w-full mx-auto my-auto py-6">
            <div class="mb-5">
                <h1 class="font-display font-extrabold text-2xl sm:text-3xl text-ink tracking-tight">Buat Akun FarmBridge</h1>
                <p class="text-xs sm:text-sm text-ink-muted mt-1.5">
                    Sudah punya akun?
                    <a href="{{ route('login') }}" class="font-bold text-brand hover:text-brand-hover hover:underline">Masuk di sini</a>
                </p>
            </div>

            <div class="bg-surface rounded-3xl border border-line p-6 sm:p-8 shadow-sm">
                <form action="{{ route('register.store') }}" method="POST" class="space-y-4">
                    @csrf

                    <!-- Pilihan Role Interaktif dengan Checkmark -->
                    <div>
                        <label class="block text-xs font-bold text-ink uppercase tracking-wider mb-2">Saya Mendaftar Sebagai</label>
                        <div class="grid grid-cols-2 gap-3">
                            <label class="cursor-pointer relative">
                                <input type="radio" name="role" value="farmer" x-model="role" class="sr-only" required>
                                <div :class="role === 'farmer' ? 'border-brand bg-brand-soft/60 ring-2 ring-brand/20' : 'border-line bg-surface hover:bg-ground'"
                                     class="p-4 rounded-2xl border-2 text-center transition-all relative">
                                    <span x-show="role === 'farmer'" x-transition
                                          class="absolute top-2.5 right-2.5 w-5 h-5 rounded-full bg-brand text-white flex items-center justify-center">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                        </svg>
                                    </span>
                                    <div :class="role === 'farmer' ? 'bg-brand text-white' : 'bg-brand-soft text-brand'"
                                         class="w-10 h-10 rounded-xl mx-auto mb-2 flex items-center justify-center transition-colors">
                                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 21c-4.97 0-9-4.03-9-9 0-4.97 4.03-9 9-9 4.97 0 9 4.03 9 9 0 1.66-.45 3.22-1.24 4.56M12 21c0-4.5 3.5-8 8-8M12 21V9" />
                                        </svg>
                                    </div>
                                    <span class="text-xs font-extrabold text-ink block">Petani</span>
                                    <span class="text-[11px] text-ink-muted">Jual &amp; pasok panen</span>
                                </div>
                            </label>

                            <label class="cursor-pointer relative">
                                <input type="radio" name="role" value="buyer" x-model="role" class="sr-only" required>
                                <div :class="role === 'buyer' ? 'border-wallet bg-wallet-soft/60 ring-2 ring-wallet/20' : 'border-line bg-surface hover:bg-ground'"
                                     class="p-4 rounded-2xl border-2 text-center transition-all relative">
                                    <span x-show="role === 'buyer'" x-cloak x-transition
                                          class="absolute top-2.5 right-2.5 w-5 h-5 rounded-full bg-wallet text-white flex items-center justify-center">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                        </svg>
                                    </span>
                                    <div :class="role === 'buyer' ? 'bg-wallet text-white' : 'bg-wallet-soft text-wallet'"
                                         class="w-10 h-10 rounded-xl mx-auto mb-2 flex items-center justify-center transition-colors">
                                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 21v-7.5a.75.75 0 01.75-.75h3a.75.75 0 01.75.75V21m-4.5 0H2.36m11.14 0H18m0 0h3.64m-1.39 0V9.349m-16.5 11.65V9.35m0 0a3.001 3.001 0 003.75-.615A2.993 2.993 0 009.75 9.75c.896 0 1.7-.393 2.25-1.016a2.993 2.993 0 002.25 1.016c.896 0 1.7-.393 2.25-1.016a3.001 3.001 0 003.75.614" />
                                        </svg>
                                    </div>
                                    <span class="text-xs font-extrabold text-ink block">Pembeli</span>
                                    <span class="text-[11px] text-ink-muted">Beli &amp; buka kolektif</span>
                                </div>
                            </label>
                        </div>
                        @error('role')
                            <p class="mt-1 text-xs text-coral font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Dynamic Name Field -->
                    <div>
                        <label for="name" class="block text-xs font-bold text-ink uppercase tracking-wider mb-1.5"
                               x-text="role === 'buyer' ? 'Nama Usaha / Restoran' : 'Nama Lengkap / Kelompok Tani'"></label>
                        <div class="relative">
                            <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-ink-muted pointer-events-none">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                                </svg>
                            </span>
                            <input id="name" name="name" type="text" value="{{ old('name') }}" required
                                   :placeholder="role === 'buyer' ? 'Contoh: Restoran Dapur Sunda' : 'Contoh: Pak Budi / Tani Makmur'"
                                   class="w-full pl-10 pr-4 py-2.5 rounded-xl border {{ $errors->has('name') ? 'border-coral bg-coral-soft/30' : 'border-line' }} text-sm text-ink focus:ring-2 focus:ring-brand focus:border-brand">
                        </div>
                        @error('name')
                            <p class="mt-1 text-xs text-coral font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Email -->
                    <div>
                        <label for="email" class="block text-xs font-bold text-ink uppercase tracking-wider mb-1.5">Alamat Email</label>
                        <div class="relative">
                            <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-ink-muted pointer-events-none">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75" />
                                </svg>
                            </span>
                            <input id="email" name="email" type="email" value="{{ old('email') }}" required
                                   placeholder="nama@email.com"
                                   class="w-full pl-10 pr-4 py-2.5 rounded-xl border {{ $errors->has('email') ? 'border-coral bg-coral-soft/30' : 'border-line' }} text-sm text-ink focus:ring-2 focus:ring-brand focus:border-brand">
                        </div>
                        @error('email')
                            <p class="mt-1 text-xs text-coral font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Password -->
                    <div>
                        <label for="password" class="block text-xs font-bold text-ink uppercase tracking-wider mb-1.5">Password (Min. 8 Karakter)</label>
                        <div class="relative">
                            <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-ink-muted pointer-events-none">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                                </svg>
                            </span>
                            <input id="password" name="password" :type="showPass ? 'text' : 'password'" required
                                   placeholder="Minimal 8 karakter"
                                   class="w-full pl-10 pr-11 py-2.5 rounded-xl border {{ $errors->has('password') ? 'border-coral bg-coral-soft/30' : 'border-line' }} text-sm text-ink focus:ring-2 focus:ring-brand focus:border-brand">
                            <button type="button" @click="showPass = !showPass" class="absolute right-3 top-1/2 -translate-y-1/2 text-ink-muted hover:text-ink p-1">
                                <svg x-show="!showPass" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                <svg x-show="showPass" x-cloak class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88" />
                                </svg>
                            </button>
                        </div>
                        @error('password')
                            <p class="mt-1 text-xs text-coral font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Password Confirmation -->
                    <div>
                        <label for="password_confirmation" class="block text-xs font-bold text-ink uppercase tracking-wider mb-1.5">Konfirmasi Password</label>
                        <div class="relative">
                            <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-ink-muted pointer-events-none">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                                </svg>
                            </span>
                            <input id="password_confirmation" name="password_confirmation" :type="showPassConfirm ? 'text' : 'password'" required
                                   placeholder="Ulangi password"
                                   class="w-full pl-10 pr-11 py-2.5 rounded-xl border border-line text-sm text-ink focus:ring-2 focus:ring-brand focus:border-brand">
                            <button type="button" @click="showPassConfirm = !showPassConfirm" class="absolute right-3 top-1/2 -translate-y-1/2 text-ink-muted hover:text-ink p-1">
                                <svg x-show="!showPassConfirm" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                <svg x-show="showPassConfirm" x-cloak class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <button type="submit"
                            :class="role === 'buyer' ? 'bg-wallet hover:opacity-95' : 'bg-brand hover:bg-brand-hover'"
                            class="w-full py-3 px-4 rounded-full text-white font-bold text-sm shadow-sm transition-all">
                        Daftar Sekarang
                    </button>

                    <p class="text-[11px] text-ink-muted text-center leading-relaxed pt-1">
                        Data detail kebun atau alamat pengiriman usaha dapat Anda lengkapi setelah masuk melalui halaman <strong>Profil</strong>.
                    </p>
                </form>
            </div>
        </div>

        <div class="max-w-md w-full mx-auto text-[11px] text-ink-muted text-center lg:text-left">
            &copy; {{ date('Y') }} FarmBridge · Transaksi Dilindungi Escrow
        </div>
    </main>

</body>
</html>
