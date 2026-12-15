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
                        brand: '#075C46',
                        'brand-hover': '#054434',
                        'brand-bright': '#0D8A6A',
                        'brand-soft': '#ECFDF5',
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
        @keyframes floatSlow {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-6px); }
        }
        .card-enter {
            animation: fadeUp 0.55s cubic-bezier(0.22, 1, 0.36, 1) both;
        }
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(18px) scale(0.985); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
    </style>
</head>
<body class="relative min-h-screen bg-[#ECFDF5] text-ink antialiased flex flex-col justify-between overflow-x-hidden">

    @include('partials.toast')

    <!-- Latar Pemandangan Petani & Sawah Terasering (#075C46) -->
    <div class="fixed inset-0 -z-10 overflow-hidden pointer-events-none select-none">
        <svg class="w-full h-full object-cover" viewBox="0 0 1440 900" preserveAspectRatio="xMidYMid slice" xmlns="http://www.w3.org/2000/svg">
            <defs>
                <linearGradient id="skyAuth" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0%" stop-color="#FFFFFF" />
                    <stop offset="55%" stop-color="#ECFDF5" />
                    <stop offset="100%" stop-color="#CBEFE0" />
                </linearGradient>
                <radialGradient id="sunGlow" cx="72%" cy="28%" r="42%">
                    <stop offset="0%" stop-color="#FFFFFF" stop-opacity="0.95" />
                    <stop offset="45%" stop-color="#D1FAE5" stop-opacity="0.55" />
                    <stop offset="100%" stop-color="#ECFDF5" stop-opacity="0" />
                </radialGradient>
                <linearGradient id="hillFar" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0%" stop-color="#8FD4BE" />
                    <stop offset="100%" stop-color="#4AA78B" />
                </linearGradient>
                <linearGradient id="hillMid" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0%" stop-color="#0D8A6A" />
                    <stop offset="100%" stop-color="#075C46" />
                </linearGradient>
                <linearGradient id="hillNear" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0%" stop-color="#075C46" />
                    <stop offset="100%" stop-color="#043A2C" />
                </linearGradient>
            </defs>

            <rect width="1440" height="900" fill="url(#skyAuth)" />
            <rect width="1440" height="900" fill="url(#sunGlow)" />

            <!-- Pegunungan Jauh -->
            <path d="M0 440 Q260 350 540 415 T1100 370 T1440 410 L1440 900 L0 900 Z" fill="url(#hillFar)" opacity="0.45" />

            <!-- Terasering Bukit Tengah -->
            <path d="M0 530 Q360 440 760 510 T1440 465 L1440 900 L0 900 Z" fill="url(#hillMid)" opacity="0.82" />
            <path d="M0 575 Q370 490 770 555 T1440 515" fill="none" stroke="#FFFFFF" stroke-opacity="0.16" stroke-width="2" />
            <path d="M0 620 Q380 540 780 600 T1440 565" fill="none" stroke="#FFFFFF" stroke-opacity="0.12" stroke-width="2" />

            <!-- Lahan Depan -->
            <path d="M0 665 Q420 595 880 660 T1440 615 L1440 900 L0 900 Z" fill="url(#hillNear)" />
            <path d="M0 725 Q460 665 920 720 T1440 685" fill="none" stroke="#34D399" stroke-opacity="0.16" stroke-width="2" />
            <path d="M0 790 Q500 740 980 785 T1440 755" fill="none" stroke="#34D399" stroke-opacity="0.12" stroke-width="2" />

            <!-- Siluet Petani Bertopi Caping di Sisi Kiri Lahan -->
            <g transform="translate(155, 520)" fill="#032C21">
                <!-- Bayangan pijakan -->
                <ellipse cx="48" cy="142" rx="44" ry="8" fill="#021E17" opacity="0.45" />
                <!-- Kaki -->
                <path d="M36 96 L28 140 L37 141 L46 100 Z" />
                <path d="M56 96 L64 140 L55 141 L47 100 Z" />
                <!-- Badan sedikit membungkuk memanen -->
                <path d="M31 50 Q48 44 63 54 L60 98 L33 98 Z" />
                <!-- Lengan memegang keranjang panen -->
                <path d="M58 56 Q77 66 80 82 L71 84 Q68 72 54 65 Z" />
                <!-- Keranjang hasil panen -->
                <path d="M68 79 L96 79 L91 102 L73 102 Z" fill="#054434" />
                <path d="M71 79 Q82 68 93 79 Z" fill="#0D8A6A" />
                <!-- Kepala & Caping Petani -->
                <circle cx="51" cy="39" r="9" />
                <path d="M23 35 L52 17 L81 35 Q52 39 23 35 Z" />
            </g>

            <!-- Rumpun Tanaman Panen di Sisi Kanan -->
            <g transform="translate(1150, 625)" fill="#043528" opacity="0.85">
                <path d="M20 90 Q10 45 0 20 Q18 42 28 88 Z" />
                <path d="M30 90 Q32 38 38 10 Q42 42 38 88 Z" />
                <path d="M40 90 Q54 45 72 24 Q55 52 46 90 Z" />
                <path d="M76 92 Q68 54 62 32 Q76 52 84 90 Z" />
                <path d="M86 92 Q96 48 112 28 Q98 56 92 92 Z" />
            </g>
        </svg>
    </div>

    <!-- Header Pill Mengambang (Senada dengan Landing Page) -->
    <div class="contents" x-data="{ faqOpen: false }" @keydown.escape.window="faqOpen = false">
        <header class="pt-5 px-4 sm:px-6 z-20">
            <div class="max-w-4xl mx-auto bg-white/80 backdrop-blur-xl border border-white/80 rounded-full px-3.5 sm:px-5 py-2.5 shadow-[0_10px_30px_rgba(7,92,70,0.10)] flex items-center justify-between gap-2.5">
                <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                    <a href="{{ route('farmbridge.index') }}"
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-slate-100/90 hover:bg-brand-soft text-xs font-bold text-ink hover:text-brand border border-slate-200/80 transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" /></svg>
                        <span>Kembali</span>
                    </a>
                    <a href="{{ route('farmbridge.index') }}" class="hidden sm:flex items-center gap-2 shrink-0">
                        <div class="w-7 h-7 rounded-full bg-brand text-white flex items-center justify-center">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 21c-4.97 0-9-4.03-9-9 0-4.97 4.03-9 9-9 4.97 0 9 4.03 9 9 0 1.66-.45 3.22-1.24 4.56M12 21c0-4.5 3.5-8 8-8M12 21V9" />
                            </svg>
                        </div>
                        <span class="font-display font-extrabold text-sm tracking-tight text-ink">Farm<span class="text-brand">Bridge</span></span>
                    </a>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <div class="inline-flex items-center p-1 rounded-full bg-slate-100/80 border border-slate-200/70">
                        <span class="px-3.5 sm:px-4 py-1.5 rounded-full bg-brand text-white text-xs font-bold shadow-xs">Masuk</span>
                        <a href="{{ route('register') }}" class="px-3.5 sm:px-4 py-1.5 rounded-full text-xs font-bold text-ink hover:text-brand transition-colors">Daftar</a>
                    </div>
                    <button type="button" @click="faqOpen = true"
                            class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full bg-white hover:bg-brand-soft border border-slate-200/90 text-xs font-bold text-ink hover:text-brand transition-colors">
                        <svg class="w-3.5 h-3.5 text-brand" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9 5.25h.008v.008H12v-.008z" /></svg>
                        <span>FAQ</span>
                    </button>
                </div>
            </div>
        </header>

        <!-- Kartu Login Transparan Putih di Tengah -->
        <main class="flex-1 flex items-center justify-center px-4 py-8 z-10"
              x-data="{
                  showPass: false,
                  showDemo: false,
                  fillDemo(email) {
                      const emailInput = document.getElementById('email');
                      const passInput = document.getElementById('password');
                      if (emailInput) emailInput.value = email;
                      if (passInput) passInput.value = 'password';
                  }
              }">
            <div class="card-enter w-full max-w-[420px] bg-white/80 backdrop-blur-2xl border border-white/80 rounded-[32px] p-7 sm:p-8 shadow-[0_24px_64px_-12px_rgba(7,92,70,0.22)]">

                <div class="text-center mb-6">
                    <h1 class="font-display font-extrabold text-2xl sm:text-[28px] tracking-tight text-ink">Masuk</h1>
                </div>

                <form action="{{ route('login.attempt') }}" method="POST" class="space-y-4">
                    @csrf

                    <div>
                        <label for="email" class="block text-[11px] font-bold text-ink-muted uppercase tracking-wider mb-1.5">Email</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                               placeholder="nama@email.com"
                               class="w-full px-4 py-3 rounded-2xl bg-white/80 focus:bg-white border {{ $errors->has('email') ? 'border-red-400' : 'border-slate-200/90' }} text-sm text-ink placeholder:text-slate-400 focus:ring-2 focus:ring-brand/25 focus:border-brand transition-all">
                        @error('email')
                            <p class="mt-1.5 text-xs text-red-600 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password" class="block text-[11px] font-bold text-ink-muted uppercase tracking-wider mb-1.5">Kata Sandi</label>
                        <div class="relative">
                            <input id="password" name="password" :type="showPass ? 'text' : 'password'" required
                                   placeholder="••••••••"
                                   class="w-full pl-4 pr-24 py-3 rounded-2xl bg-white/80 focus:bg-white border {{ $errors->has('password') ? 'border-red-400' : 'border-slate-200/90' }} text-sm text-ink placeholder:text-slate-400 focus:ring-2 focus:ring-brand/25 focus:border-brand transition-all">
                            <button type="button" @click="showPass = !showPass"
                                    class="absolute right-3.5 top-1/2 -translate-y-1/2 text-[11px] font-bold text-ink-muted hover:text-brand transition-colors"
                                    x-text="showPass ? 'Sembunyikan' : 'Tampilkan'"></button>
                        </div>
                        @error('password')
                            <p class="mt-1.5 text-xs text-red-600 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex items-center justify-between pt-0.5 text-xs">
                        <label class="inline-flex items-center gap-2 cursor-pointer text-ink-muted">
                            <input type="checkbox" name="remember" class="rounded border-slate-300 text-brand focus:ring-brand">
                            <span>Ingat saya</span>
                        </label>
                        <a href="{{ route('register') }}" class="font-bold text-brand hover:underline">Daftar Akun</a>
                    </div>

                    <button type="submit"
                            class="w-full mt-2 py-3.5 px-6 rounded-full bg-brand hover:bg-brand-hover text-white font-bold text-sm shadow-sm transition-all duration-150 active:scale-[0.98]">
                        Masuk
                    </button>
                </form>

                <!-- Akun Demo (1-Klik Isi Otomatis) -->
                <div class="mt-5 pt-4 border-t border-slate-200/80">
                    <button type="button" @click="showDemo = !showDemo"
                            class="w-full flex items-center justify-between text-xs font-bold text-ink-muted hover:text-brand transition-colors">
                        <span>Akun Demo Pengujian (Klik untuk Lihat)</span>
                        <svg class="w-4 h-4 transition-transform duration-200" :class="showDemo ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" /></svg>
                    </button>

                    <div x-show="showDemo" x-cloak x-transition class="mt-3 space-y-2">
                        @php
                            $demoAccounts = [
                                ['role' => 'Pembeli', 'email' => 'buyer@farmbridge.com', 'badge' => 'bg-sky-50 text-sky-700 border-sky-200'],
                                ['role' => 'Petani 1', 'email' => 'petani@farmbridge.com', 'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
                                ['role' => 'Petani 2', 'email' => 'siti@farmbridge.com', 'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
                                ['role' => 'Admin', 'email' => 'admin@farmbridge.com', 'badge' => 'bg-slate-100 text-slate-700 border-slate-200'],
                            ];
                        @endphp
                        @foreach($demoAccounts as $acc)
                            <div class="flex items-center justify-between gap-2 px-3 py-2 rounded-2xl bg-white/90 border border-slate-200/80 text-xs">
                                <div class="min-w-0">
                                    <span class="inline-block text-[10px] font-bold px-2 py-0.5 rounded-full border {{ $acc['badge'] }} mb-0.5">{{ $acc['role'] }}</span>
                                    <p class="font-semibold text-ink truncate">{{ $acc['email'] }}</p>
                                </div>
                                <button type="button" @click="fillDemo('{{ $acc['email'] }}')"
                                        class="px-3 py-1.5 rounded-full bg-brand-soft hover:bg-brand text-brand hover:text-white text-[11px] font-bold transition-colors shrink-0">
                                    Isi Otomatis
                                </button>
                            </div>
                        @endforeach
                        <p class="text-[11px] text-ink-muted text-center pt-1">Kata sandi semua akun demo: <span class="font-bold text-ink">password</span></p>
                    </div>
                </div>
            </div>
        </main>

        <!-- Modal FAQ -->
        <div x-show="faqOpen" x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/45 backdrop-blur-xs"
             @click.self="faqOpen = false"
             x-transition.opacity>
            <div class="bg-white rounded-3xl border border-slate-200 shadow-2xl w-full max-w-lg max-h-[88vh] flex flex-col overflow-hidden" @click.stop>
                <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between shrink-0">
                    <h2 class="font-display font-extrabold text-base text-ink">Pertanyaan Umum (FAQ)</h2>
                    <button type="button" @click="faqOpen = false" class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center font-bold">✕</button>
                </div>
                <div class="p-6 space-y-4 overflow-y-auto text-xs sm:text-sm text-ink-muted leading-relaxed">
                    <div>
                        <p class="font-bold text-ink mb-1">1. Apa itu FarmBridge?</p>
                        <p>FarmBridge adalah marketplace pertanian yang menghubungkan petani langsung dengan pembeli (rumah tangga, restoran, hingga distributor) dengan harga pasar transparan.</p>
                    </div>
                    <div>
                        <p class="font-bold text-ink mb-1">2. Bagaimana sistem Pembelian Langsung &amp; Kolektif?</p>
                        <p>Pembelian Langsung cocok untuk belanja harian dari satu petani. Untuk kebutuhan partai besar, pembeli dapat membuat Permintaan Kolektif agar beberapa petani dapat urun pasok bersama.</p>
                    </div>
                    <div>
                        <p class="font-bold text-ink mb-1">3. Apakah transaksi dan dana pembeli aman?</p>
                        <p>Ya. Pembayaran ditahan dengan aman dan baru diteruskan kepada petani setelah pembeli mengonfirmasi bahwa barang sudah diterima.</p>
                    </div>
                    <div>
                        <p class="font-bold text-ink mb-1">4. Bagaimana cara daftar akun baru?</p>
                        <p>Klik tombol Daftar, pilih peran Pembeli atau Petani, lalu isi nama usaha/petani, email, dan kata sandi Anda.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="h-6"></div>

</body>
</html>

