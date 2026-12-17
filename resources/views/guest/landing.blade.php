@php
    $hasActiveMarketFilters = !empty($filters['q']) || !empty($filters['commodity']) || (($filters['sort'] ?? 'latest') !== 'latest');
    $featuredPrices = isset($priceReferences) ? $priceReferences->take(4) : collect();
    $allPriceCount = isset($priceReferences) ? $priceReferences->count() : 0;

    $fallbackProductImages = [
        'cabai-merah-keriting' => 'uploads/products/prod-1797218436-PZ4Yqa.jpg',
        'cabai' => 'uploads/products/prod-1797218436-PZ4Yqa.jpg',
        'kentang-granola' => 'uploads/products/prod-1797218548-rj70CH.jpeg',
        'kentang' => 'uploads/products/prod-1797218548-rj70CH.jpeg',
        'bawang-merah-brebes' => 'uploads/products/prod-1797218594-pELFvy.jpg',
        'bawang' => 'uploads/products/prod-1797218594-pELFvy.jpg',
    ];

    $resolveProductImg = function ($prod) use ($fallbackProductImages) {
        if (!empty($prod->image_path)) {
            return asset($prod->image_path);
        }
        $slug = strtolower((string) ($prod->commodity->slug ?? ''));
        $name = strtolower((string) ($prod->commodity->name ?? $prod->title ?? ''));
        if (isset($fallbackProductImages[$slug]) && file_exists(public_path($fallbackProductImages[$slug]))) {
            return asset($fallbackProductImages[$slug]);
        }
        foreach ($fallbackProductImages as $key => $relPath) {
            if (str_contains($name, $key) && file_exists(public_path($relPath))) {
                return asset($relPath);
            }
        }
        return null;
    };
@endphp
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SegaRia | Panen Segar, Harga Adil, Masa Depan Lebih Baik</title>
    @include('partials.favicon')
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        ground: '#FFFFFF',
                        surface: '#FFFFFF',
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
        .scroll-reveal {
            opacity: 0;
            transform: translateY(22px);
            transition: opacity 0.55s cubic-bezier(0.22, 1, 0.36, 1), transform 0.55s cubic-bezier(0.22, 1, 0.36, 1);
        }
        .scroll-reveal.is-visible {
            opacity: 1;
            transform: translateY(0);
        }
    </style>
    <script>
        function landingNav() {
            return {
                showAllPrices: false,
                faqOpen: false,
                promoIndex: 0,
                promoPaused: false,
                promoTouchStartX: 0,
                promoTouchStartY: 0,
                promoSlides: [
                    {
                        badge: 'PROMO PANEN SEGAR',
                        title: 'Cabai Merah Keriting Pilihan Kebun Lembang',
                        desc: 'Dipetik langsung saat pagi, stok segar siap kirim untuk kebutuhan rumah tangga maupun usaha kuliner.',
                        tag: 'Kualitas Grade A',
                        cta: 'Belanja Sekarang',
                        href: '#katalog',
                        img: '{{ file_exists(public_path("uploads/products/prod-1797218436-PZ4Yqa.jpg")) ? asset("uploads/products/prod-1797218436-PZ4Yqa.jpg") : "" }}'
                    },
                    {
                        badge: 'PASOKAN PARTAI & HARIAN',
                        title: 'Kentang Granola Segar Harga Petani Mitra',
                        desc: 'Bandingkan langsung dengan harga acuan PIHPS harian dan nikmati perlindungan dana Escrow hingga pesanan tiba.',
                        tag: 'Escrow 100% Aman',
                        cta: 'Lihat Katalog',
                        href: '#katalog',
                        img: '{{ file_exists(public_path("uploads/products/prod-1797218548-rj70CH.jpeg")) ? asset("uploads/products/prod-1797218548-rj70CH.jpeg") : "" }}'
                    },
                    {
                        badge: 'HARGA ACUAN TRANSPARAN',
                        title: 'Bawang Merah Brebes Langsung dari Petani',
                        desc: 'Tanpa rantai perantara panjang. Cek harga acuan pasar hari ini sebelum membeli eceran atau kolektif.',
                        tag: 'Update PIHPS Harian',
                        cta: 'Cek Harga Pasar',
                        href: '#harga-pasar',
                        img: '{{ file_exists(public_path("uploads/products/prod-1797218594-pELFvy.jpg")) ? asset("uploads/products/prod-1797218594-pELFvy.jpg") : "" }}'
                    },
                    {
                        badge: 'COLLECTIVE ORDER HORECA',
                        title: 'Butuh Ratusan Kg? Gunakan Pembelian Kolektif',
                        desc: 'Pasang target pasokan, beberapa petani urun pasok otomatis lewat Smart Matching, sisa dana di-refund jika kuota kurang.',
                        tag: 'Auto-Refund Tersedia',
                        cta: 'Pelajari Cara Kerja',
                        href: '#cara-kerja',
                        img: ''
                    }
                ],
                showAdvancedFilter: {{ (($filters['sort'] ?? 'latest') !== 'latest') ? 'true' : 'false' }},
                activeSection: 'katalog',
                hoveredSection: null,
                pillLeft: 6,
                pillWidth: 96,
                manualLockUntil: 0,
                get highlightedSection() {
                    return this.hoveredSection || this.activeSection;
                },
                init() {
                    this.$nextTick(() => {
                        this.updatePill(this.highlightedSection);
                        if (document.fonts && document.fonts.ready) {
                            document.fonts.ready.then(() => this.updatePill(this.highlightedSection));
                        }
                    });
                    this.setupScrollSpy();
                    this.setupScrollReveal();
                    setInterval(() => {
                        if (!this.promoPaused) {
                            this.promoIndex = (this.promoIndex + 1) % this.promoSlides.length;
                        }
                    }, 4800);
                },
                prevPromo() {
                    this.promoIndex = (this.promoIndex - 1 + this.promoSlides.length) % this.promoSlides.length;
                },
                nextPromo() {
                    this.promoIndex = (this.promoIndex + 1) % this.promoSlides.length;
                },
                onPromoTouchStart(e) {
                    if (!e.touches || !e.touches.length) return;
                    this.promoTouchStartX = e.touches[0].clientX;
                    this.promoTouchStartY = e.touches[0].clientY;
                    this.promoPaused = true;
                },
                onPromoTouchEnd(e) {
                    if (!e.changedTouches || !e.changedTouches.length) {
                        this.promoPaused = false;
                        return;
                    }
                    const dx = e.changedTouches[0].clientX - this.promoTouchStartX;
                    const dy = e.changedTouches[0].clientY - this.promoTouchStartY;
                    if (Math.abs(dx) > 36 && Math.abs(dx) > Math.abs(dy)) {
                        if (dx < 0) {
                            this.nextPromo();
                        } else {
                            this.prevPromo();
                        }
                    }
                    setTimeout(() => { this.promoPaused = false; }, 1200);
                },
                updatePill(id) {
                    const el = this.$refs['tab_' + id];
                    if (el) {
                        this.pillLeft = el.offsetLeft;
                        this.pillWidth = el.offsetWidth;
                    }
                },
                setHover(id) {
                    this.hoveredSection = id;
                    this.updatePill(this.highlightedSection);
                },
                goToSection(id) {
                    this.activeSection = id;
                    this.hoveredSection = null;
                    this.updatePill(id);
                    this.manualLockUntil = Date.now() + 700;
                    const target = document.getElementById(id);
                    if (target) {
                        target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }
                },
                setupScrollSpy() {
                    const ids = ['katalog', 'harga-pasar', 'cara-kerja'];
                    const onScroll = () => {
                        if (Date.now() < this.manualLockUntil) return;
                        const scrollProbe = window.scrollY + 230;
                        let current = ids[0];
                        for (const id of ids) {
                            const sec = document.getElementById(id);
                            if (sec && sec.offsetTop <= scrollProbe) {
                                current = id;
                            }
                        }
                        if (this.activeSection !== current) {
                            this.activeSection = current;
                            if (!this.hoveredSection) {
                                this.updatePill(current);
                            }
                        }
                    };
                    window.addEventListener('scroll', onScroll, { passive: true });
                    window.addEventListener('resize', () => this.updatePill(this.highlightedSection), { passive: true });
                },
                setupScrollReveal() {
                    const nodes = document.querySelectorAll('.scroll-reveal');
                    if (!('IntersectionObserver' in window)) {
                        nodes.forEach(n => n.classList.add('is-visible'));
                        return;
                    }
                    const observer = new IntersectionObserver((entries) => {
                        entries.forEach(entry => {
                            if (entry.isIntersecting) {
                                entry.target.classList.add('is-visible');
                            }
                        });
                    }, { threshold: 0.02, rootMargin: '0px 0px -20px 0px' });
                    nodes.forEach(n => observer.observe(n));
                }
            };
        }
    </script>
</head>
<body class="bg-white text-ink font-body antialiased flex flex-col min-h-screen overflow-x-hidden"
      x-data="landingNav()"
      @keydown.escape.window="faqOpen = false">

    @include('partials.toast')

    <!-- 1. Floating Pill Header (Logo + SegaRia di Kiri, Masuk, Daftar & FAQ di Pojok Kanan) -->
    <div class="sticky top-2.5 sm:top-4 z-40 px-3 sm:px-6 pointer-events-none">
        <header class="pointer-events-auto max-w-4xl mx-auto bg-white/95 backdrop-blur-md border border-slate-200/90 rounded-2xl sm:rounded-full px-3 sm:px-6 py-2 sm:py-2.5 shadow-[0_10px_30px_rgba(15,23,42,0.08)]">
            <div class="flex items-center justify-between gap-2 sm:gap-3">
                <!-- Logo & Nama Web -->
                <a href="{{ route('farmbridge.index') }}" class="flex items-center gap-2 sm:gap-2.5 shrink-0 min-h-[40px]">
                    @include('partials.brand-logo', ['boxClass' => 'w-9 h-9 rounded-xl', 'svgClass' => 'w-7 h-7'])
                    <span class="font-display font-extrabold text-[15px] sm:text-lg tracking-tight text-ink">Sega<span class="text-[#034433]">Ria</span></span>
                </a>

                <!-- Masuk, Daftar & FAQ di Pojok Kanan -->
                <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
                    <a href="{{ route('login') }}"
                       class="inline-flex items-center justify-center min-h-[40px] px-3 sm:px-5 py-1.5 sm:py-2 rounded-full text-xs font-bold text-ink border border-slate-200 hover:border-brand hover:text-brand bg-white transition-colors whitespace-nowrap">
                        Masuk
                    </a>
                    <a href="{{ route('register') }}"
                       class="inline-flex items-center justify-center min-h-[40px] px-3.5 sm:px-5 py-1.5 sm:py-2 rounded-full text-xs font-bold bg-brand hover:bg-brand-hover text-white shadow-xs transition-colors whitespace-nowrap">
                        Daftar
                    </a>
                    <button type="button" @click="faqOpen = true"
                            aria-label="Pertanyaan Umum FAQ"
                            class="inline-flex items-center justify-center gap-1 min-h-[40px] px-2.5 sm:px-3.5 py-1.5 sm:py-2 rounded-full text-xs font-bold text-ink hover:text-brand bg-slate-50 hover:bg-brand-soft border border-slate-200 transition-colors whitespace-nowrap cursor-pointer">
                        <svg class="w-4 h-4 sm:w-3.5 sm:h-3.5 text-brand shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9 5.25h.008v.008H12v-.008z" /></svg>
                        <span class="hidden min-[390px]:inline">FAQ</span>
                    </button>
                </div>
            </div>
        </header>
    </div>

    <main class="flex-1 max-w-7xl w-full mx-auto px-3.5 sm:px-6 pt-5 sm:pt-8 pb-8 sm:pb-10 space-y-7 sm:space-y-10">

        <!-- 2. Centered Minimalist White Hero -->
        <section class="text-center space-y-4 sm:space-y-5 pt-1 sm:pt-4">
            <div class="max-w-3xl mx-auto space-y-3 sm:space-y-4">
                <h1 class="font-display font-extrabold text-[26px] min-[400px]:text-3xl sm:text-5xl lg:text-[52px] leading-[1.15] tracking-tight text-ink">
                    Panen Segar, Harga Adil, <span class="text-brand">Masa Depan Lebih Baik.</span>
                </h1>
                <p class="text-[13px] sm:text-base text-ink-muted max-w-2xl mx-auto leading-relaxed">
                    Menghubungkan petani langsung dengan pembeli melalui hasil panen segar, harga pasar transparan, dan kemitraan tepercaya.
                </p>
                <div class="pt-1 flex flex-col min-[420px]:flex-row flex-wrap items-center justify-center gap-2.5 sm:gap-3">
                    <a href="{{ route('register') }}"
                       class="w-full min-[420px]:w-auto min-h-[44px] inline-flex items-center justify-center gap-2 px-6 sm:px-7 py-2.5 sm:py-3 rounded-full bg-brand hover:bg-brand-hover text-white font-bold text-xs sm:text-sm shadow-sm transition-all duration-150 active:scale-[0.98]">
                        <span>Mulai Sekarang</span>
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                        </svg>
                    </a>
                    <a href="#katalog"
                       class="w-full min-[420px]:w-auto min-h-[44px] inline-flex items-center justify-center gap-2 px-6 py-2.5 sm:py-3 rounded-full bg-white hover:bg-brand-soft text-brand border border-brand/30 font-bold text-xs sm:text-sm transition-colors">
                        <span>Lihat Hasil Panen</span>
                    </a>
                </div>
            </div>
        </section>

        <!-- 2B. Banner Iklan Promo Hasil Panen (Bisa Digeser Touch Swipe & Tombol di Mobile) -->
        <section aria-label="Promo Hasil Panen"
                 @mouseenter="promoPaused = true"
                 @mouseleave="promoPaused = false"
                 @touchstart.passive="onPromoTouchStart($event)"
                 @touchend.passive="onPromoTouchEnd($event)"
                 class="relative rounded-2xl sm:rounded-3xl overflow-hidden border border-brand/20 bg-gradient-to-r from-[#075C46] via-[#086A50] to-[#0D8A6A] text-white shadow-[0_12px_32px_rgba(7,92,70,0.14)] touch-pan-y select-none">
            <div class="relative min-h-[195px] sm:min-h-[235px]">
                <template x-for="(slide, idx) in promoSlides" :key="idx">
                    <div x-show="promoIndex === idx"
                         x-transition:enter="transition ease-out duration-350"
                         x-transition:enter-start="opacity-0 translate-x-4"
                         x-transition:enter-end="opacity-100 translate-x-0"
                         x-transition:leave="transition ease-in duration-200 absolute inset-0"
                         x-transition:leave-start="opacity-100"
                         x-transition:leave-end="opacity-0"
                         class="grid grid-cols-1 md:grid-cols-12 items-center gap-4 sm:gap-5 p-4 pb-3 sm:p-8 sm:pb-10 lg:px-12">
                        <div class="md:col-span-7 space-y-2.5 sm:space-y-3 text-left">
                            <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
                                <span class="inline-block px-2.5 py-0.5 sm:px-3 sm:py-1 rounded-full bg-white/20 text-[10px] sm:text-[11px] font-extrabold tracking-wider uppercase"
                                      x-text="slide.badge"></span>
                                <span class="inline-block px-2.5 py-0.5 sm:px-3 sm:py-1 rounded-full bg-amber-300 text-slate-900 text-[10px] sm:text-[11px] font-extrabold"
                                      x-text="slide.tag"></span>
                            </div>
                            <h2 class="font-display font-extrabold text-lg sm:text-2xl lg:text-3xl leading-snug"
                                x-text="slide.title"></h2>
                            <p class="text-xs sm:text-sm text-white/90 max-w-xl leading-relaxed line-clamp-2 sm:line-clamp-none"
                               x-text="slide.desc"></p>
                            <div class="pt-0.5 sm:pt-1">
                                <a :href="slide.href"
                                   class="inline-flex items-center gap-2 min-h-[40px] px-4 sm:px-5 py-2 rounded-full bg-white text-brand hover:bg-brand-soft font-extrabold text-xs shadow-sm transition-colors">
                                    <span x-text="slide.cta"></span>
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" /></svg>
                                </a>
                            </div>
                        </div>

                        <div class="md:col-span-5 flex justify-center md:justify-end">
                            <template x-if="slide.img">
                                <div class="w-full sm:max-w-[300px] aspect-[16/9] sm:aspect-[16/10] max-h-40 sm:max-h-none rounded-2xl overflow-hidden border-2 border-white/30 shadow-md bg-white/10">
                                    <img :src="slide.img" :alt="slide.title" class="w-full h-full object-cover" draggable="false">
                                </div>
                            </template>
                            <template x-if="!slide.img">
                                <div class="w-full sm:max-w-[300px] aspect-[16/9] sm:aspect-[16/10] max-h-40 sm:max-h-none rounded-2xl border border-white/25 bg-white/10 p-4 sm:p-5 flex flex-col justify-center gap-1.5 sm:gap-2">
                                    <div class="text-[11px] sm:text-xs font-extrabold uppercase tracking-wider text-amber-200">Hemat &amp; Terjamin</div>
                                    <div class="font-display font-extrabold text-base sm:text-xl leading-tight">100% Transaksi Dilindungi Escrow</div>
                                    <div class="text-[11px] sm:text-xs text-white/85">Dana baru cair ke petani setelah barang diterima pembeli.</div>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>
            </div>

            <!-- Kontrol Geser Desktop (Kiri & Kanan) -->
            <button type="button" @click="prevPromo()" aria-label="Slide sebelumnya"
                    class="hidden sm:flex absolute left-3 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-white/20 hover:bg-white text-white hover:text-brand items-center justify-center transition-colors cursor-pointer">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" /></svg>
            </button>
            <button type="button" @click="nextPromo()" aria-label="Slide berikutnya"
                    class="hidden sm:flex absolute right-3 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-white/20 hover:bg-white text-white hover:text-brand items-center justify-center transition-colors cursor-pointer">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" /></svg>
            </button>

            <!-- Bar Kontrol Mobile: Tombol Panah Kiri + Titik Slide + Panah Kanan (Swipe / Tap) -->
            <div class="sm:hidden flex items-center justify-between gap-3 px-4 pb-3 pt-1">
                <button type="button" @click="prevPromo()" aria-label="Geser promo ke kiri"
                        class="w-10 h-10 rounded-full bg-white/15 active:bg-white/30 text-white flex items-center justify-center cursor-pointer">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" /></svg>
                </button>
                <div class="flex items-center gap-1.5">
                    <template x-for="(slide, idx) in promoSlides" :key="'mdot-' + idx">
                        <button type="button" @click="promoIndex = idx"
                                :aria-label="'Lihat promo ' + (idx + 1)"
                                :class="promoIndex === idx ? 'w-6 bg-white' : 'w-2 bg-white/45'"
                                class="h-2 rounded-full transition-all duration-300 cursor-pointer"></button>
                    </template>
                </div>
                <button type="button" @click="nextPromo()" aria-label="Geser promo ke kanan"
                        class="w-10 h-10 rounded-full bg-white/15 active:bg-white/30 text-white flex items-center justify-center cursor-pointer">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" /></svg>
                </button>
            </div>

            <!-- Indikator Titik Desktop -->
            <div class="hidden sm:flex absolute bottom-3 left-1/2 -translate-x-1/2 items-center gap-1.5">
                <template x-for="(slide, idx) in promoSlides" :key="'dot-' + idx">
                    <button type="button" @click="promoIndex = idx"
                            :aria-label="'Lihat promo ' + (idx + 1)"
                            :class="promoIndex === idx ? 'w-6 bg-white' : 'w-2 bg-white/45 hover:bg-white/75'"
                            class="h-2 rounded-full transition-all duration-300 cursor-pointer"></button>
                </template>
            </div>
        </section>

        <!-- Unified Sticky Pill Bar (Satu Card + Animasi Sliding Hijau Tua Saat Scroll / Dilewati) -->
        <div class="sticky top-[70px] sm:top-[78px] z-30 flex justify-center pointer-events-none">
            <nav aria-label="Navigasi Halaman"
                 @mouseleave="setHover(null)"
                 class="pointer-events-auto relative inline-flex items-center p-1 sm:p-1.5 rounded-full bg-white/95 backdrop-blur-md border border-slate-200/90 shadow-[0_10px_28px_rgba(15,23,42,0.08)]">
                <!-- Sliding Active Indicator (#075C46) -->
                <div class="absolute top-1 bottom-1 sm:top-1.5 sm:bottom-1.5 rounded-full bg-brand shadow-sm transition-all duration-300 ease-out pointer-events-none"
                     :style="`left: ${pillLeft}px; width: ${pillWidth}px;`"></div>

                <a href="#katalog"
                   x-ref="tab_katalog"
                   @click.prevent="goToSection('katalog')"
                   @mouseenter="setHover('katalog')"
                   :class="highlightedSection === 'katalog' ? 'text-white' : 'text-ink'"
                   class="relative z-10 inline-flex items-center gap-1.5 min-h-[36px] sm:min-h-[38px] px-3 sm:px-5 py-1.5 sm:py-2 rounded-full text-[11px] sm:text-xs font-bold whitespace-nowrap transition-colors duration-300">
                    <span>Katalog</span>
                </a>

                <a href="#harga-pasar"
                   x-ref="tab_harga-pasar"
                   @click.prevent="goToSection('harga-pasar')"
                   @mouseenter="setHover('harga-pasar')"
                   :class="highlightedSection === 'harga-pasar' ? 'text-white' : 'text-ink'"
                   class="relative z-10 inline-flex items-center gap-1.5 min-h-[36px] sm:min-h-[38px] px-3 sm:px-5 py-1.5 sm:py-2 rounded-full text-[11px] sm:text-xs font-bold whitespace-nowrap transition-colors duration-300">
                    <span>Harga Pasar</span>
                </a>

                <a href="#cara-kerja"
                   x-ref="tab_cara-kerja"
                   @click.prevent="goToSection('cara-kerja')"
                   @mouseenter="setHover('cara-kerja')"
                   :class="highlightedSection === 'cara-kerja' ? 'text-white' : 'text-ink'"
                   class="relative z-10 inline-flex items-center gap-1.5 min-h-[36px] sm:min-h-[38px] px-3 sm:px-5 py-1.5 sm:py-2 rounded-full text-[11px] sm:text-xs font-bold whitespace-nowrap transition-colors duration-300">
                    <span>Cara Kerja</span>
                </a>
            </nav>
        </div>

        <!-- 3. Quick Category Chips + Search + Katalog Produk -->
        <section id="katalog" class="space-y-4 scroll-mt-32 sm:scroll-mt-36 scroll-reveal">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-3">
                <div>
                    <h2 class="font-display font-extrabold text-lg sm:text-xl text-ink">Katalog Hasil Panen Segar</h2>
                </div>

                <!-- Search Form -->
                <form action="{{ route('farmbridge.index') }}#katalog" method="GET" class="flex items-center gap-2 w-full md:w-auto">
                    @if(!empty($filters['commodity']))
                        <input type="hidden" name="commodity" value="{{ $filters['commodity'] }}">
                    @endif
                    @if(!empty($filters['sort']))
                        <input type="hidden" name="sort" value="{{ $filters['sort'] }}">
                    @endif
                    <div class="relative flex-1 md:w-72">
                        <svg class="w-4 h-4 text-ink-muted absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" /></svg>
                        <input type="text"
                               name="q"
                               value="{{ $filters['q'] ?? '' }}"
                               placeholder="Cari cabai, Lembang, nama petani..."
                               class="w-full min-h-[42px] pl-10 pr-3.5 py-2 rounded-full bg-white border border-line text-xs text-ink focus:ring-2 focus:ring-brand focus:border-brand">
                    </div>
                    <button type="button"
                            @click="showAdvancedFilter = !showAdvancedFilter"
                            aria-label="Filter dan urutkan katalog"
                            class="inline-flex items-center justify-center gap-1.5 min-h-[42px] px-3.5 py-2 rounded-full bg-white border border-line hover:bg-brand-soft hover:text-brand text-xs font-bold text-ink shrink-0 transition-colors cursor-pointer">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-9.75 0h9.75" /></svg>
                        <span class="hidden sm:inline">Filter</span>
                    </button>
                </form>
            </div>

            <!-- 1-Click Quick Category Chips -->
            <div class="flex items-center gap-2 overflow-x-auto pb-1 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                <a href="{{ route('farmbridge.index', array_filter(['q' => $filters['q'] ?? null, 'sort' => ($filters['sort'] ?? 'latest') !== 'latest' ? $filters['sort'] : null])) }}#katalog"
                   class="inline-flex items-center min-h-[38px] px-4 py-1.5 rounded-full text-xs font-bold whitespace-nowrap border transition-colors shrink-0 {{ empty($filters['commodity']) ? 'bg-brand text-white border-brand shadow-xs' : 'bg-white text-ink border-line hover:bg-brand-soft hover:text-brand' }}">
                    Semua
                </a>
                @foreach($commodities as $c)
                    @php $isSelectedComm = (string)($filters['commodity'] ?? '') === (string)$c->id; @endphp
                    <a href="{{ route('farmbridge.index', array_filter(['commodity' => $c->id, 'q' => $filters['q'] ?? null, 'sort' => ($filters['sort'] ?? 'latest') !== 'latest' ? $filters['sort'] : null])) }}#katalog"
                       class="inline-flex items-center min-h-[38px] px-4 py-1.5 rounded-full text-xs font-bold whitespace-nowrap border transition-colors shrink-0 {{ $isSelectedComm ? 'bg-brand text-white border-brand shadow-xs' : 'bg-white text-ink border-line hover:bg-brand-soft hover:text-brand' }}">
                        {{ $c->name }}
                    </a>
                @endforeach
            </div>

            <!-- Optional Advanced Filter Bar -->
            <form x-show="showAdvancedFilter" x-cloak x-transition
                  action="{{ route('farmbridge.index') }}#katalog" method="GET"
                  class="bg-white rounded-2xl border border-line p-4 grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                <input type="hidden" name="q" value="{{ $filters['q'] ?? '' }}">
                <input type="hidden" name="commodity" value="{{ $filters['commodity'] ?? '' }}">
                <div>
                    <label class="block text-[10px] font-bold text-ink-muted uppercase tracking-wider mb-1">Urutkan</label>
                    <select name="sort" class="w-full min-h-[40px] px-3.5 py-2 rounded-xl border border-line text-xs text-ink focus:ring-2 focus:ring-brand focus:border-brand">
                        <option value="latest" {{ ($filters['sort'] ?? 'latest') === 'latest' ? 'selected' : '' }}>Terbaru</option>
                        <option value="price_asc" {{ ($filters['sort'] ?? '') === 'price_asc' ? 'selected' : '' }}>Harga Termurah</option>
                        <option value="price_desc" {{ ($filters['sort'] ?? '') === 'price_desc' ? 'selected' : '' }}>Harga Termahal</option>
                    </select>
                </div>
                <div class="sm:col-span-2 flex items-center gap-2">
                    <button type="submit" class="flex-1 min-h-[40px] px-4 py-2 rounded-full bg-brand hover:bg-brand-hover text-white font-bold text-xs transition-colors cursor-pointer">
                        Terapkan
                    </button>
                    @if($hasActiveMarketFilters)
                        <a href="{{ route('farmbridge.index') }}#katalog" class="inline-flex items-center min-h-[40px] px-4 py-2 rounded-full bg-slate-100 hover:bg-slate-200 text-ink font-bold text-xs transition-colors">
                            Reset
                        </a>
                    @endif
                </div>
            </form>

            <!-- Product Grid (3-state responsive: 1 col -> 2 col -> 4 col) -->
            <div class="grid grid-cols-1 min-[480px]:grid-cols-2 lg:grid-cols-4 gap-3.5 sm:gap-5 items-stretch">
                @forelse($products as $prod)
                    @php $prodImg = $resolveProductImg($prod); @endphp
                    <article class="group bg-white rounded-2xl sm:rounded-3xl border border-line overflow-hidden flex flex-col hover:shadow-md transition-all duration-300">
                        <div class="relative aspect-[4/3] bg-slate-50 overflow-hidden">
                            @if($prodImg)
                                <img src="{{ $prodImg }}" alt="{{ $prod->title }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                            @else
                                <div class="w-full h-full bg-brand-soft flex flex-col items-center justify-center text-brand relative">
                                    <svg class="w-10 h-10 sm:w-12 sm:h-12 text-brand" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 21c-4.97 0-9-4.03-9-9 0-4.97 4.03-9 9-9 4.97 0 9 4.03 9 9 0 1.66-.45 3.22-1.24 4.56M12 21c0-4.5 3.5-8 8-8M12 21V9m0 0c0-2.5-2-4.5-4.5-4.5" />
                                    </svg>
                                    <span class="text-xs font-bold mt-2 text-brand">{{ $prod->commodity->name }}</span>
                                </div>
                            @endif
                            <span class="absolute top-2.5 left-2.5 bg-white/95 text-brand text-[10px] sm:text-[11px] font-bold px-2.5 py-0.5 rounded-full shadow-xs">
                                {{ $prod->commodity->name }}
                            </span>
                            <span class="absolute bottom-2.5 left-2.5 bg-white text-ink text-[11px] sm:text-xs font-bold px-2.5 py-1 rounded-full shadow-sm inline-flex items-center gap-1">
                                <svg class="w-3 h-3 sm:w-3.5 sm:h-3.5 text-brand shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" /></svg>
                                <span>{{ $prod->farmer->farmerProfile->city ?? 'Bandung Barat' }}</span>
                            </span>
                        </div>

                        <div class="p-3.5 sm:p-4 flex-1 flex flex-col justify-between gap-2.5 sm:gap-3">
                            <div>
                                <div class="flex items-center justify-between text-[11px] sm:text-xs gap-2">
                                    <span class="font-semibold text-ink-muted truncate">
                                        {{ $prod->farmer->farmerProfile->farm_name ?? $prod->farmer->name ?? 'Petani Mitra' }}
                                    </span>
                                    <span class="text-ink-muted font-semibold tabular-nums shrink-0">
                                        Stok {{ number_format($prod->available_quantity, 0, ',', '.') }} {{ $prod->commodity->unit }}
                                    </span>
                                </div>
                                <h3 class="font-display font-bold text-sm sm:text-base text-ink mt-1 line-clamp-2">{{ $prod->title }}</h3>
                                @if($prod->description)
                                    <p class="text-xs text-ink-muted mt-1 line-clamp-2">{{ $prod->description }}</p>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center justify-between pt-2.5 sm:pt-3 border-t border-line gap-2">
                                <div class="font-display font-extrabold text-[15px] sm:text-base text-ink tabular-nums">
                                    Rp {{ number_format($prod->price_per_unit, 0, ',', '.') }}<span class="text-[11px] sm:text-xs font-normal text-ink-muted">/{{ $prod->commodity->unit }}</span>
                                </div>

                                @if($prod->available_quantity <= 0)
                                    <button type="button" disabled class="min-h-[38px] px-3.5 py-1.5 rounded-full text-xs font-bold bg-slate-100 text-ink-muted cursor-not-allowed">
                                        Habis
                                    </button>
                                @else
                                    <a href="{{ route('login') }}"
                                       class="inline-flex items-center justify-center gap-1 min-h-[40px] px-3.5 sm:px-4 py-1.5 rounded-full text-xs font-bold bg-brand hover:bg-brand-hover text-white transition-colors shrink-0">
                                        <span>Masuk untuk Beli</span>
                                    </a>
                                @endif
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="min-[480px]:col-span-2 lg:col-span-4 p-8 sm:p-12 text-center bg-white rounded-3xl border border-line">
                        <div class="w-14 h-14 rounded-2xl bg-brand-soft text-brand mx-auto mb-3 flex items-center justify-center">
                            <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                            </svg>
                        </div>
                        <p class="text-sm font-bold text-ink">Produk hasil panen yang sesuai tidak ditemukan</p>
                        <p class="text-xs text-ink-muted mt-1">Coba pilih kategori komoditas lain atau reset filter untuk melihat semua hasil panen tersedia.</p>
                        @if($hasActiveMarketFilters)
                            <a href="{{ route('farmbridge.index') }}#katalog" class="inline-flex items-center gap-1.5 mt-4 min-h-[40px] px-5 py-2 rounded-full bg-brand hover:bg-brand-hover text-white text-xs font-bold transition-colors">
                                <span>Reset Filter</span>
                            </a>
                        @endif
                    </div>
                @endforelse
            </div>
        </section>

        <!-- 4. Cuplikan Harga Acuan Pasar Hari Ini (PIHPS) -->
        <section id="harga-pasar" class="space-y-4 scroll-mt-32 sm:scroll-mt-36 scroll-reveal">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 class="font-display font-extrabold text-lg sm:text-xl text-ink">Harga Acuan Pasar Hari Ini (PIHPS)</h2>
                </div>
                @if($allPriceCount > 0)
                    <button type="button"
                            @click="showAllPrices = !showAllPrices"
                            class="inline-flex items-center gap-1.5 min-h-[40px] text-xs font-bold text-brand bg-brand-soft hover:bg-brand hover:text-white px-4 py-2 rounded-full transition-colors self-start sm:self-auto cursor-pointer">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25" /></svg>
                        <span x-text="showAllPrices ? 'Sembunyikan tabel lengkap' : 'Lihat semua harga pasar ({{ $allPriceCount }})'"></span>
                    </button>
                @endif
            </div>

            @if($featuredPrices->count() > 0)
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-4">
                    @foreach($featuredPrices as $ref)
                        <div class="bg-white rounded-2xl border border-line p-3.5 sm:p-4 flex flex-col justify-between gap-1.5 sm:gap-2">
                            <div class="flex items-center justify-between gap-1.5">
                                <span class="text-[11px] sm:text-xs font-bold text-ink truncate">{{ $ref->commodity->name }}</span>
                                <span class="px-2 py-0.5 rounded-full bg-brand-soft text-brand text-[9px] sm:text-[10px] font-bold shrink-0">PIHPS</span>
                            </div>
                            <div class="font-display font-extrabold text-base sm:text-xl text-brand tabular-nums">
                                Rp {{ number_format($ref->price, 0, ',', '.') }}<span class="text-[11px] sm:text-xs font-normal text-ink-muted">/{{ $ref->commodity->unit }}</span>
                            </div>
                            <div class="text-[10px] sm:text-[11px] text-ink-muted truncate">
                                {{ $ref->market_location }}
                            </div>
                        </div>
                    @endforeach
                </div>

                <!-- Expandable Full PIHPS Table -->
                <div x-show="showAllPrices" x-cloak x-transition class="bg-white rounded-3xl border border-line overflow-hidden shadow-sm">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs text-ink-muted">
                            <thead class="bg-slate-50 text-ink font-bold border-b border-line uppercase tracking-wider">
                                <tr>
                                    <th class="p-3.5 px-5">Komoditas</th>
                                    <th class="p-3.5 px-5">Satuan</th>
                                    <th class="p-3.5 px-5">Harga Acuan</th>
                                    <th class="p-3.5 px-5">Lokasi Pasar</th>
                                    <th class="p-3.5 px-5">Sumber</th>
                                    <th class="p-3.5 px-5">Tanggal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach($priceReferences as $ref)
                                    <tr class="hover:bg-slate-50">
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
                <div class="p-6 bg-white rounded-2xl border border-line text-xs text-ink-muted text-center">
                    Data harga acuan pasar PIHPS belum tersedia.
                </div>
            @endif
        </section>

        <!-- 5. Cara Kerja 2 Model Penjualan -->
        <section id="cara-kerja" class="space-y-4 scroll-mt-36 scroll-reveal">
            <div>
                <h2 class="font-display font-extrabold text-xl text-ink">Cara Kerja 2 Model Pembelian di SegaRia</h2>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5 items-stretch">
                <!-- Path 1: Pembelian Langsung -->
                <div class="bg-white rounded-3xl border border-line p-6 flex flex-col justify-between gap-4">
                    <div class="space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-brand-soft text-brand text-xs font-bold">
                                <span>Jalur 1 · Pembelian Langsung</span>
                            </div>
                            <span class="text-[11px] font-semibold text-ink-muted">Eceran &amp; Cepat</span>
                        </div>
                        <h3 class="font-display font-extrabold text-lg text-ink">Cocok untuk Kebutuhan Harian &amp; Cepat</h3>
                        <p class="text-xs text-ink-muted leading-relaxed">
                            Pilih stok panen segar langsung dari satu petani mitra terdekat dengan lokasi Anda.
                        </p>
                        <ul class="space-y-2 text-xs text-ink pt-1">
                            <li class="flex items-start gap-2">
                                <svg class="w-4 h-4 text-brand shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                <span>Pilih hasil panen siap kirim atau masukkan ke Keranjang Belanja.</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <svg class="w-4 h-4 text-brand shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                <span>Pembayaran aman ditahan di Escrow hingga kiriman tiba.</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <svg class="w-4 h-4 text-brand shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                <span>Klik <strong>Sudah Diterima</strong> untuk mencairkan dana ke petani.</span>
                            </li>
                        </ul>
                    </div>
                    <div class="pt-3 border-t border-line">
                        <a href="#katalog" class="inline-flex items-center gap-1.5 text-xs font-bold text-brand hover:underline">
                            <span>Jelajahi Produk Siap Beli</span>
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" /></svg>
                        </a>
                    </div>
                </div>

                <!-- Path 2: Pembelian Kolektif -->
                <div class="bg-white rounded-3xl border border-line p-6 flex flex-col justify-between gap-4">
                    <div class="space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-brand-soft text-brand text-xs font-bold">
                                <span>Jalur 2 · Collective Order</span>
                            </div>
                            <span class="text-[11px] font-semibold text-ink-muted">Partai Besar / Horeca</span>
                        </div>
                        <h3 class="font-display font-extrabold text-lg text-ink">Cocok untuk Restoran, Katering &amp; Distributor</h3>
                        <p class="text-xs text-ink-muted leading-relaxed">
                            Butuh ratusan hingga ribuan kg sekaligus? Gabungkan pasokan dari banyak petani secara otomatis dan andal.
                        </p>
                        <ul class="space-y-2 text-xs text-ink pt-1">
                            <li class="flex items-start gap-2">
                                <svg class="w-4 h-4 text-brand shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                <span>Pembeli pasang target kebutuhan &amp; tenggat waktu (mengacu harga PIHPS).</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <svg class="w-4 h-4 text-brand shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                <span>Beberapa petani urun pasok &amp; dipasangkan otomatis oleh <strong>Smart Matching</strong>.</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <svg class="w-4 h-4 text-brand shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                <span>Jika kuota kurang saat tenggat berakhir, <strong>sisa dana otomatis di-refund</strong>.</span>
                            </li>
                        </ul>
                    </div>
                    <div class="pt-3 border-t border-line">
                        <a href="{{ route('register') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-brand hover:underline">
                            <span>Daftar Pembeli untuk Pakai Collective Order</span>
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" /></svg>
                        </a>
                    </div>
                </div>
            </div>
        </section>

        <!-- Bottom Sign-Up CTA Banner -->
        <section class="bg-brand text-white rounded-2xl sm:rounded-3xl p-5 sm:p-8 flex flex-col md:flex-row md:items-center justify-between gap-4 sm:gap-5 shadow-sm scroll-reveal">
            <div class="space-y-1.5 max-w-2xl">
                <span class="inline-block text-[10px] sm:text-[11px] font-bold uppercase tracking-wider bg-white/15 px-3 py-1 rounded-full">
                    Gabung Ekosistem SegaRia
                </span>
                <h2 class="font-display font-extrabold text-lg sm:text-2xl leading-snug">
                    Punya Usaha Kuliner, Restoran, atau Butuh Pasokan Rutin?
                </h2>
                <p class="text-xs sm:text-sm text-white/85">
                    Buat akun Pembeli gratis untuk belanja langsung, buka permintaan kolektif, pantau pengiriman, dan nikmati perlindungan dana escrow.
                </p>
            </div>
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 sm:gap-3 shrink-0 w-full md:w-auto">
                <a href="{{ route('register') }}"
                   class="min-h-[44px] inline-flex items-center justify-center px-5 py-2.5 rounded-full bg-white hover:bg-brand-soft text-brand font-bold text-xs sm:text-sm shadow-sm transition-colors text-center">
                    Daftar Akun Pembeli
                </a>
                <a href="{{ route('login') }}"
                   class="min-h-[44px] inline-flex items-center justify-center px-5 py-2.5 rounded-full border border-white/40 hover:bg-white/10 text-white font-bold text-xs sm:text-sm transition-colors text-center">
                    Sudah Punya Akun? Masuk
                </a>
            </div>
        </section>

    </main>

    <!-- Footer -->
    <footer class="bg-white border-t border-line mt-4 sm:mt-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-7 sm:py-8 grid grid-cols-1 md:grid-cols-3 gap-6 text-xs text-ink-muted">
            <div class="space-y-2">
                <div class="flex items-center gap-2.5">
                    @include('partials.brand-logo', ['boxClass' => 'w-9 h-9 rounded-xl', 'svgClass' => 'w-7 h-7'])
                    <span class="font-display font-extrabold text-base text-ink">Sega<span class="text-[#034433]">Ria</span></span>
                </div>
                <p class="leading-relaxed">
                    Platform yang menghubungkan petani lokal dengan pembeli rumah tangga, restoran, hotel, dan distributor pangan melalui pasokan langsung maupun kolektif yang transparan.
                </p>
            </div>

            <div>
                <div class="font-display font-bold text-ink mb-2.5">Kategori Komoditas</div>
                <div class="flex flex-wrap gap-1.5">
                    @foreach($commodities->take(8) as $c)
                        <a href="{{ route('farmbridge.index', ['commodity' => $c->id]) }}#katalog"
                           class="px-2.5 py-1 rounded-full bg-slate-100 hover:bg-brand-soft hover:text-brand font-medium transition-colors">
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
        <div class="border-t border-line py-4 px-4 sm:px-6">
            <div class="max-w-7xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-2 text-[11px] text-ink-muted">
                <span>&copy; {{ date('Y') }} SegaRia. Marketplace Hasil Panen Segar &amp; Pasokan Kolektif Petani.</span>
                <span>Transaksi Dilindungi Sistem Escrow</span>
            </div>
        </div>
    </footer>

    <!-- Modal FAQ -->
    <div x-show="faqOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/45 backdrop-blur-xs"
         @click.self="faqOpen = false"
         x-transition.opacity>
        <div class="bg-white rounded-3xl border border-line shadow-2xl w-full max-w-lg max-h-[88vh] flex flex-col overflow-hidden" @click.stop>
            <div class="px-6 py-4 border-b border-line flex items-center justify-between shrink-0">
                <h2 class="font-display font-extrabold text-base text-ink">Pertanyaan Umum (FAQ)</h2>
                <button type="button" @click="faqOpen = false" class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-ink-muted flex items-center justify-center font-bold cursor-pointer">✕</button>
            </div>
            <div class="p-6 space-y-4 overflow-y-auto text-xs sm:text-sm text-ink-muted leading-relaxed">
                <div>
                    <p class="font-bold text-ink mb-1">1. Apa itu SegaRia?</p>
                    <p>SegaRia adalah platform jual beli hasil panen langsung dari petani ke pembeli, baik pembelian eceran harian maupun partai besar secara kolektif.</p>
                </div>
                <div>
                    <p class="font-bold text-ink mb-1">2. Bagaimana cara mulai membeli hasil panen?</p>
                    <p>Anda dapat melihat produk dan harga pasar di beranda. Untuk melakukan checkout atau membuka permintaan kolektif, silakan daftar atau masuk menggunakan akun Pembeli.</p>
                </div>
                <div>
                    <p class="font-bold text-ink mb-1">3. Apakah pembayaran di SegaRia aman?</p>
                    <p>Ya. Pembayaran menggunakan sistem Escrow sehingga dana pembeli baru dicairkan ke petani setelah pembeli mengonfirmasi barang sudah diterima.</p>
                </div>
                <div>
                    <p class="font-bold text-ink mb-1">4. Bagaimana jika kuota Collective Order tidak penuh?</p>
                    <p>Jika jumlah pasokan tidak mencapai target hingga tenggat waktu berakhir, sisa dana pembeli akan dikembalikan secara otomatis (Auto-Refund).</p>
                </div>
            </div>
        </div>
    </div>

</body>
</html>
