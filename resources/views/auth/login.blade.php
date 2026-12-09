<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk — FarmBridge</title>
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

    <!-- Kolom Kiri: Panel Visual & Branding (Desktop) -->
    <aside class="hidden lg:flex lg:w-[45%] bg-gradient-to-br from-emerald-900 via-brand to-teal-900 text-white relative overflow-hidden flex-col justify-between p-10 xl:p-12">
        <!-- Subtle Dot Grid Pattern -->
        <svg class="absolute inset-0 w-full h-full opacity-[0.06] pointer-events-none" xmlns="http://www.w3.org/2000/svg">
            <defs>
                <pattern id="login-dots" width="24" height="24" patternUnits="userSpaceOnUse">
                    <circle cx="2" cy="2" r="1.5" fill="currentColor" />
                </pattern>
            </defs>
            <rect width="100%" height="100%" fill="url(#login-dots)" />
        </svg>
        <!-- Soft Radial Glows -->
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

        <!-- Center Value Proposition & Trust Points -->
        <div class="relative z-10 space-y-6 my-auto py-8">
            <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-white/15 border border-white/20 text-xs font-bold">
                <svg class="w-4 h-4 text-brand-soft" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>Terhubung Langsung ke Kebun Mitra</span>
            </div>

            <h2 class="font-display font-extrabold text-3xl xl:text-4xl leading-tight tracking-tight">
                Pasokan Segar dari Petani, Transparan hingga Dapur Anda.
            </h2>

            <div class="space-y-3.5 pt-2">
                <div class="flex items-start gap-3 bg-white/10 border border-white/10 rounded-2xl p-3.5 backdrop-blur-xs">
                    <div class="w-9 h-9 rounded-xl bg-white/15 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5 text-brand-soft" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 21v-7.5a.75.75 0 01.75-.75h3a.75.75 0 01.75.75V21m-4.5 0H2.36m11.14 0H18m0 0h3.64m-1.39 0V9.349m-16.5 11.65V9.35m0 0a3.001 3.001 0 003.75-.615A2.993 2.993 0 009.75 9.75c.896 0 1.7-.393 2.25-1.016a2.993 2.993 0 002.25 1.016c.896 0 1.7-.393 2.25-1.016a3.001 3.001 0 003.75.614m-16.5 0a3.004 3.004 0 01-.621-4.72L4.318 3.44A1.5 1.5 0 015.378 3h13.243a1.5 1.5 0 011.06.44l1.19 1.189a3 3 0 01-.621 4.72m-13.5 8.65h3.75a.75.75 0 00.75-.75V13.5a.75.75 0 00-.75-.75H6.75a.75.75 0 00-.75.75v3.75c0 .415.336.75.75.75z" />
                        </svg>
                    </div>
                    <div>
                        <div class="text-sm font-bold">Tanpa Perantara Panjang</div>
                        <div class="text-xs text-white/80">Jual beli hasil panen langsung antara petani mitra dan pembeli.</div>
                    </div>
                </div>

                <div class="flex items-start gap-3 bg-white/10 border border-white/10 rounded-2xl p-3.5 backdrop-blur-xs">
                    <div class="w-9 h-9 rounded-xl bg-white/15 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5 text-amber-soft" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
                        </svg>
                    </div>
                    <div>
                        <div class="text-sm font-bold">Harga Acuan Transparan (PIHPS)</div>
                        <div class="text-xs text-white/80">Standar harga pasar induk yang adil bagi petani maupun restoran.</div>
                    </div>
                </div>

                <div class="flex items-start gap-3 bg-white/10 border border-white/10 rounded-2xl p-3.5 backdrop-blur-xs">
                    <div class="w-9 h-9 rounded-xl bg-white/15 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5 text-wallet-soft" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                        </svg>
                    </div>
                    <div>
                        <div class="text-sm font-bold">Escrow &amp; Refund Otomatis</div>
                        <div class="text-xs text-white/80">Dana aman di rekening bersama hingga pesanan dikonfirmasi tiba.</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Bottom Caption -->
        <div class="relative z-10 text-xs text-white/75 flex items-center justify-between">
            <span>Ekosistem Agribisnis Digital Indonesia</span>
            <span>Terlindungi Escrow</span>
        </div>
    </aside>

    <!-- Kolom Kanan: Area Form Bersih -->
    <main class="flex-1 flex flex-col justify-between p-6 sm:p-10 lg:p-12 overflow-y-auto"
          x-data="{
              showPass: false,
              showDemo: false,
              email: @js(old('email', '')),
              password: '',
              fillDemo(demoEmail) {
                  this.email = demoEmail;
                  this.password = 'password';
              }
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
        <div class="max-w-md w-full mx-auto my-auto py-8">
            <div class="mb-6">
                <h1 class="font-display font-extrabold text-2xl sm:text-3xl text-ink tracking-tight">Selamat Datang Kembali</h1>
                <p class="text-xs sm:text-sm text-ink-muted mt-1.5">
                    Belum punya akun FarmBridge?
                    <a href="{{ route('register') }}" class="font-bold text-brand hover:text-brand-hover hover:underline">Daftar sekarang</a>
                </p>
            </div>

            <div class="bg-surface rounded-3xl border border-line p-6 sm:p-8 shadow-sm">
                @if(session('error'))
                    <div data-auto-dismiss="4000" class="mb-4 p-3.5 rounded-2xl bg-coral-soft border border-coral/30 text-xs font-semibold text-coral flex items-center gap-2 transition-opacity duration-300">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                        </svg>
                        <span>{{ session('error') }}</span>
                    </div>
                @endif

                @if(session('success'))
                    <div data-auto-dismiss="4000" class="mb-4 p-3.5 rounded-2xl bg-brand-soft border border-brand/30 text-xs font-semibold text-brand flex items-center gap-2 transition-opacity duration-300">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>{{ session('success') }}</span>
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

                <form action="{{ route('login.attempt') }}" method="POST" class="space-y-4">
                    @csrf

                    <!-- Email -->
                    <div>
                        <label for="email" class="block text-xs font-bold text-ink uppercase tracking-wider mb-1.5">Alamat Email</label>
                        <div class="relative">
                            <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-ink-muted pointer-events-none">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75" />
                                </svg>
                            </span>
                            <input id="email" name="email" type="email" x-model="email" required autofocus
                                   placeholder="contoh@farmbridge.com"
                                   class="w-full pl-10 pr-4 py-2.5 rounded-xl border {{ $errors->has('email') ? 'border-coral bg-coral-soft/30' : 'border-line' }} text-sm text-ink focus:ring-2 focus:ring-brand focus:border-brand">
                        </div>
                        @error('email')
                            <p class="mt-1 text-xs text-coral font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Password with Show/Hide -->
                    <div>
                        <label for="password" class="block text-xs font-bold text-ink uppercase tracking-wider mb-1.5">Password</label>
                        <div class="relative">
                            <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-ink-muted pointer-events-none">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                                </svg>
                            </span>
                            <input id="password" name="password" :type="showPass ? 'text' : 'password'" x-model="password" required
                                   placeholder="Masukkan password Anda"
                                   class="w-full pl-10 pr-11 py-2.5 rounded-xl border {{ $errors->has('password') ? 'border-coral bg-coral-soft/30' : 'border-line' }} text-sm text-ink focus:ring-2 focus:ring-brand focus:border-brand">
                            <button type="button" @click="showPass = !showPass"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 text-ink-muted hover:text-ink p-1"
                                    :title="showPass ? 'Sembunyikan password' : 'Lihat password'">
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

                    <div class="flex items-center justify-between text-xs pt-1">
                        <label class="inline-flex items-center gap-2 cursor-pointer text-ink-muted">
                            <input type="checkbox" name="remember" class="rounded border-line text-brand focus:ring-brand">
                            <span>Ingat saya</span>
                        </label>
                    </div>

                    <button type="submit"
                            class="w-full py-3 px-4 rounded-full bg-brand hover:bg-brand-hover text-white font-bold text-sm shadow-sm transition-colors">
                        Masuk ke FarmBridge
                    </button>
                </form>

                <!-- Accordion Akun Demo (Bersih + Tombol Isi Otomatis) -->
                <div class="mt-6 pt-5 border-t border-line">
                    <button type="button"
                            @click="showDemo = !showDemo"
                            class="w-full flex items-center justify-between text-xs font-bold text-ink-muted hover:text-ink transition-colors">
                        <span class="inline-flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-brand" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 013 3m3 0a6 6 0 01-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1121.75 8.25z" />
                            </svg>
                            <span>Lihat Akun Demo (Password: <code class="text-brand font-mono">password</code>)</span>
                        </span>
                        <svg class="w-4 h-4 transition-transform duration-200" :class="showDemo ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                        </svg>
                    </button>

                    <div x-show="showDemo" x-cloak x-transition class="mt-3 space-y-2 text-xs">
                        <div class="flex items-center justify-between gap-2 bg-ground px-3 py-2 rounded-xl border border-line">
                            <div class="min-w-0">
                                <div class="font-bold text-ink">Petani 1 (Pak Budi)</div>
                                <div class="font-mono text-[11px] text-ink-muted truncate">petani@farmbridge.com</div>
                            </div>
                            <button type="button" @click="fillDemo('petani@farmbridge.com')"
                                    class="px-3 py-1.5 rounded-full bg-brand-soft hover:bg-brand text-brand hover:text-white font-bold text-[11px] shrink-0 transition-colors">
                                Isi Otomatis
                            </button>
                        </div>

                        <div class="flex items-center justify-between gap-2 bg-ground px-3 py-2 rounded-xl border border-line">
                            <div class="min-w-0">
                                <div class="font-bold text-ink">Petani 2 (Bu Siti)</div>
                                <div class="font-mono text-[11px] text-ink-muted truncate">siti@farmbridge.com</div>
                            </div>
                            <button type="button" @click="fillDemo('siti@farmbridge.com')"
                                    class="px-3 py-1.5 rounded-full bg-brand-soft hover:bg-brand text-brand hover:text-white font-bold text-[11px] shrink-0 transition-colors">
                                Isi Otomatis
                            </button>
                        </div>

                        <div class="flex items-center justify-between gap-2 bg-ground px-3 py-2 rounded-xl border border-line">
                            <div class="min-w-0">
                                <div class="font-bold text-ink">Pembeli (Restoran)</div>
                                <div class="font-mono text-[11px] text-ink-muted truncate">buyer@farmbridge.com</div>
                            </div>
                            <button type="button" @click="fillDemo('buyer@farmbridge.com')"
                                    class="px-3 py-1.5 rounded-full bg-wallet-soft hover:bg-wallet text-wallet hover:text-white font-bold text-[11px] shrink-0 transition-colors">
                                Isi Otomatis
                            </button>
                        </div>

                        <div class="flex items-center justify-between gap-2 bg-ground px-3 py-2 rounded-xl border border-line">
                            <div class="min-w-0">
                                <div class="font-bold text-ink">Admin Platform</div>
                                <div class="font-mono text-[11px] text-ink-muted truncate">admin@farmbridge.com</div>
                            </div>
                            <button type="button" @click="fillDemo('admin@farmbridge.com')"
                                    class="px-3 py-1.5 rounded-full bg-surface hover:bg-ink text-ink hover:text-white border border-line font-bold text-[11px] shrink-0 transition-colors">
                                Isi Otomatis
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="max-w-md w-full mx-auto text-[11px] text-ink-muted text-center lg:text-left">
            &copy; {{ date('Y') }} FarmBridge · Transaksi Dilindungi Escrow
        </div>
    </main>

</body>
</html>
