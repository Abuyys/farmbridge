<div class="fixed top-4 left-1/2 -translate-x-1/2 z-[100] w-[calc(100%-2rem)] max-w-md flex flex-col gap-2 pointer-events-none">
    @if(session('success'))
        <div x-data="{ show: false }"
             x-init="setTimeout(() => show = true, 30); setTimeout(() => show = false, 4300)"
             x-show="show"
             x-cloak
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 -translate-y-6 scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100 translate-y-0 scale-100"
             x-transition:leave-end="opacity-0 -translate-y-6 scale-95"
             role="status"
             class="pointer-events-auto bg-white/95 backdrop-blur-md border border-[#075C46]/20 rounded-2xl px-4 py-3 shadow-[0_16px_40px_-10px_rgba(7,92,70,0.22)] flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <span class="w-7 h-7 rounded-full bg-[#075C46] text-white flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                    </svg>
                </span>
                <span class="text-xs sm:text-sm font-semibold text-slate-900 leading-snug">{{ session('success') }}</span>
            </div>
            <button type="button" @click="show = false" class="text-slate-400 hover:text-slate-700 font-bold text-lg leading-none px-1 cursor-pointer shrink-0">&times;</button>
        </div>
    @endif

    @if(session('error'))
        <div x-data="{ show: false }"
             x-init="setTimeout(() => show = true, 30); setTimeout(() => show = false, 4800)"
             x-show="show"
             x-cloak
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 -translate-y-6 scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100 translate-y-0 scale-100"
             x-transition:leave-end="opacity-0 -translate-y-6 scale-95"
             role="alert"
             class="pointer-events-auto bg-white/95 backdrop-blur-md border border-red-200 rounded-2xl px-4 py-3 shadow-[0_16px_40px_-10px_rgba(185,28,28,0.20)] flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <span class="w-7 h-7 rounded-full bg-red-600 text-white flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.007v.008H12v-.008z" />
                    </svg>
                </span>
                <span class="text-xs sm:text-sm font-semibold text-red-800 leading-snug">{{ session('error') }}</span>
            </div>
            <button type="button" @click="show = false" class="text-red-400 hover:text-red-700 font-bold text-lg leading-none px-1 cursor-pointer shrink-0">&times;</button>
        </div>
    @endif

    @if($errors->any())
        <div x-data="{ show: false }"
             x-init="setTimeout(() => show = true, 30); setTimeout(() => show = false, 5500)"
             x-show="show"
             x-cloak
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 -translate-y-6 scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100 translate-y-0 scale-100"
             x-transition:leave-end="opacity-0 -translate-y-6 scale-95"
             role="alert"
             class="pointer-events-auto bg-white/95 backdrop-blur-md border border-red-200 rounded-2xl px-4 py-3 shadow-[0_16px_40px_-10px_rgba(185,28,28,0.20)] flex items-start justify-between gap-3">
            <ul class="list-disc list-inside text-xs font-semibold text-red-700 space-y-0.5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
            <button type="button" @click="show = false" class="text-red-400 hover:text-red-700 font-bold text-lg leading-none px-1 cursor-pointer shrink-0">&times;</button>
        </div>
    @endif

    @if(isset($newlyClosedDemands) && count($newlyClosedDemands) > 0)
        <div x-data="{ show: false }"
             x-init="setTimeout(() => show = true, 50); setTimeout(() => show = false, 5500)"
             x-show="show"
             x-cloak
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 -translate-y-6 scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100 translate-y-0 scale-100"
             x-transition:leave-end="opacity-0 -translate-y-6 scale-95"
             class="pointer-events-auto bg-white/95 backdrop-blur-md border border-sky-200 rounded-2xl px-4 py-3 shadow-[0_16px_40px_-10px_rgba(7,89,133,0.20)] flex items-center justify-between gap-3">
            <span class="text-xs font-semibold text-sky-900">
                <strong>Penutupan Deadline Kolektif:</strong> {{ count($newlyClosedDemands) }} permintaan kolektif berakhir dan dana sisa dikembalikan.
            </span>
            <button type="button" @click="show = false" class="text-sky-400 hover:text-sky-700 font-bold text-lg leading-none px-1 cursor-pointer shrink-0">&times;</button>
        </div>
    @endif

    @if(isset($newlyAutoCancelled) && count($newlyAutoCancelled) > 0)
        <div x-data="{ show: false }"
             x-init="setTimeout(() => show = true, 50); setTimeout(() => show = false, 5500)"
             x-show="show"
             x-cloak
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 -translate-y-6 scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100 translate-y-0 scale-100"
             x-transition:leave-end="opacity-0 -translate-y-6 scale-95"
             class="pointer-events-auto bg-white/95 backdrop-blur-md border border-red-200 rounded-2xl px-4 py-3 shadow-[0_16px_40px_-10px_rgba(185,28,28,0.20)] flex items-center justify-between gap-3">
            <span class="text-xs font-semibold text-red-800">{{ count($newlyAutoCancelled) }} pasokan kolektif dibatalkan otomatis karena melewati batas waktu pengiriman.</span>
            <button type="button" @click="show = false" class="text-red-400 hover:text-red-700 font-bold text-lg leading-none px-1 cursor-pointer shrink-0">&times;</button>
        </div>
    @endif

    @if(isset($cancelledOrderAlerts) && count($cancelledOrderAlerts) > 0 && (($initialTab ?? session('active_tab', 'marketplace')) === 'marketplace'))
        <div x-data="{ show: false }"
             x-init="setTimeout(() => show = true, 60); setTimeout(() => show = false, 5200)"
             x-show="show && (typeof activeTab === 'undefined' || activeTab === 'marketplace')"
             x-cloak
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 -translate-y-6 scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100 translate-y-0 scale-100"
             x-transition:leave-end="opacity-0 -translate-y-6 scale-95"
             class="pointer-events-auto bg-white/95 backdrop-blur-md border border-amber-200 rounded-2xl px-4 py-3 shadow-[0_16px_40px_-10px_rgba(180,83,9,0.20)] flex items-center justify-between gap-3">
            <span class="text-xs font-semibold text-amber-900">
                <strong>Pesanan Dibatalkan:</strong> {{ count($cancelledOrderAlerts) }} pesanan dibatalkan oleh pembeli. Cek detail di <strong>Dana &amp; Kesepakatan</strong>.
            </span>
            <button type="button" @click="show = false" class="text-amber-500 hover:text-amber-800 font-bold text-lg leading-none px-1 cursor-pointer shrink-0">&times;</button>
        </div>
    @endif

    <!-- Client-side Dynamic Toasts (Cart & UI Actions) -->
    <div x-data="{
            toasts: [],
            pushToast(detail) {
                const id = Date.now() + Math.random();
                const item = {
                    id,
                    type: (detail && detail.type) ? detail.type : 'success',
                    message: (detail && detail.message) ? detail.message : '',
                    show: false
                };
                this.toasts.push(item);
                this.$nextTick(() => {
                    const target = this.toasts.find(t => t.id === id);
                    if (target) target.show = true;
                });
                setTimeout(() => this.dismiss(id), 3400);
            },
            dismiss(id) {
                const target = this.toasts.find(t => t.id === id);
                if (target) target.show = false;
                setTimeout(() => {
                    this.toasts = this.toasts.filter(t => t.id !== id);
                }, 250);
            }
         }"
         @fb-toast.window="pushToast($event.detail)"
         class="flex flex-col gap-2">
        <template x-for="t in toasts" :key="t.id">
            <div x-show="t.show"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 -translate-y-6 scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                 x-transition:leave="transition ease-in duration-200"
                 x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                 x-transition:leave-end="opacity-0 -translate-y-6 scale-95"
                 :class="t.type === 'error'
                     ? 'border-red-200 shadow-[0_16px_40px_-10px_rgba(185,28,28,0.20)]'
                     : (t.type === 'warning' ? 'border-amber-200 shadow-[0_16px_40px_-10px_rgba(180,83,9,0.18)]' : 'border-[#075C46]/20 shadow-[0_16px_40px_-10px_rgba(7,92,70,0.22)]')"
                 class="pointer-events-auto bg-white/95 backdrop-blur-md border rounded-2xl px-4 py-3 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <span :class="t.type === 'error' ? 'bg-red-600' : (t.type === 'warning' ? 'bg-amber-600' : 'bg-[#075C46]')"
                          class="w-7 h-7 rounded-full text-white flex items-center justify-center shrink-0">
                        <svg x-show="t.type !== 'error' && t.type !== 'warning'" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                        </svg>
                        <svg x-show="t.type === 'error' || t.type === 'warning'" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.007v.008H12v-.008z" />
                        </svg>
                    </span>
                    <span class="text-xs sm:text-sm font-semibold text-slate-900 leading-snug" x-text="t.message"></span>
                </div>
                <button type="button" @click="dismiss(t.id)" class="text-slate-400 hover:text-slate-700 font-bold text-lg leading-none px-1 cursor-pointer shrink-0">&times;</button>
            </div>
        </template>
    </div>
</div>
