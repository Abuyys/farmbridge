<div x-data="{ method: '{{ $defaultMethod ?? 'qris' }}' }" class="space-y-2.5">
    <div class="flex items-center justify-between">
        <label class="block text-[11px] font-bold text-ink-muted uppercase tracking-wider">Metode Pembayaran</label>
        <span class="text-[11px] font-semibold text-brand" x-text="{
            qris: 'QRIS Instan',
            ewallet: 'E-Wallet',
            virtual_account: 'Virtual Account',
            bank_transfer: 'Transfer Bank',
            cod: 'Bayar di Tempat (COD)'
        }[method] || 'QRIS'"></span>
    </div>

    <div class="rounded-2xl border border-line bg-surface divide-y divide-line/70 overflow-hidden">
        <!-- 1. QRIS -->
        <label class="flex items-center justify-between gap-3 px-3.5 py-3 cursor-pointer hover:bg-ground/50 transition-colors">
            <input type="radio" name="payment_method" value="qris" x-model="method" class="sr-only" required>
            <div class="min-w-0 space-y-1">
                <div class="flex items-center gap-2">
                    <span class="px-1.5 py-0.5 rounded bg-ink text-white font-mono text-[10px] font-extrabold tracking-wide">QRIS</span>
                    <span class="text-xs font-bold text-ink">QRIS</span>
                    <span class="px-1.5 py-0.5 rounded-full bg-brand-soft text-brand text-[10px] font-bold">Instant</span>
                </div>
                <div class="flex flex-wrap items-center gap-1.5 text-[10px] font-bold">
                    <span class="px-1.5 py-0.5 rounded bg-sky-50 text-sky-700">DANA</span>
                    <span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700">GoPay</span>
                    <span class="px-1.5 py-0.5 rounded bg-violet-50 text-violet-700">OVO</span>
                    <span class="px-1.5 py-0.5 rounded bg-blue-50 text-blue-700">BCA</span>
                    <span class="text-ink-muted font-medium">+ lainnya</span>
                </div>
            </div>
            <span class="w-5 h-5 rounded-full border-2 flex items-center justify-center shrink-0 transition-colors"
                  :class="method === 'qris' ? 'border-brand bg-brand text-white' : 'border-line bg-surface'">
                <svg x-show="method === 'qris'" class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                </svg>
            </span>
        </label>

        <!-- 2. E-Wallet -->
        <label class="flex items-center justify-between gap-3 px-3.5 py-2.5 cursor-pointer hover:bg-ground/50 transition-colors">
            <input type="radio" name="payment_method" value="ewallet" x-model="method" class="sr-only" required>
            <div class="min-w-0">
                <div class="text-xs font-bold text-ink">E-Wallet</div>
                <div class="text-[11px] text-ink-muted">GoPay, OVO, DANA, ShopeePay</div>
            </div>
            <span class="w-5 h-5 rounded-full border-2 flex items-center justify-center shrink-0 transition-colors"
                  :class="method === 'ewallet' ? 'border-brand bg-brand text-white' : 'border-line bg-surface'">
                <svg x-show="method === 'ewallet'" class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                </svg>
            </span>
        </label>

        <!-- 3. Virtual Account -->
        <label class="flex items-center justify-between gap-3 px-3.5 py-2.5 cursor-pointer hover:bg-ground/50 transition-colors">
            <input type="radio" name="payment_method" value="virtual_account" x-model="method" class="sr-only" required>
            <div class="min-w-0">
                <div class="text-xs font-bold text-ink">Virtual Account (VA)</div>
                <div class="text-[11px] text-ink-muted">BCA, BRI, BNI, Mandiri</div>
            </div>
            <span class="w-5 h-5 rounded-full border-2 flex items-center justify-center shrink-0 transition-colors"
                  :class="method === 'virtual_account' ? 'border-brand bg-brand text-white' : 'border-line bg-surface'">
                <svg x-show="method === 'virtual_account'" class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                </svg>
            </span>
        </label>

        <!-- 4. Transfer Bank -->
        <label class="flex items-center justify-between gap-3 px-3.5 py-2.5 cursor-pointer hover:bg-ground/50 transition-colors">
            <input type="radio" name="payment_method" value="bank_transfer" x-model="method" class="sr-only" required>
            <div class="min-w-0">
                <div class="text-xs font-bold text-ink">Transfer Bank</div>
                <div class="text-[11px] text-ink-muted">Transfer manual rekening FarmBridge</div>
            </div>
            <span class="w-5 h-5 rounded-full border-2 flex items-center justify-center shrink-0 transition-colors"
                  :class="method === 'bank_transfer' ? 'border-brand bg-brand text-white' : 'border-line bg-surface'">
                <svg x-show="method === 'bank_transfer'" class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                </svg>
            </span>
        </label>

        <!-- 5. COD -->
        <label class="flex items-center justify-between gap-3 px-3.5 py-2.5 cursor-pointer hover:bg-ground/50 transition-colors">
            <input type="radio" name="payment_method" value="cod" x-model="method" class="sr-only" required>
            <div class="min-w-0">
                <div class="text-xs font-bold text-ink">COD (Bayar di Tempat)</div>
                <div class="text-[11px] text-ink-muted">Bayar tunai langsung saat barang diterima</div>
            </div>
            <span class="w-5 h-5 rounded-full border-2 flex items-center justify-center shrink-0 transition-colors"
                  :class="method === 'cod' ? 'border-brand bg-brand text-white' : 'border-line bg-surface'">
                <svg x-show="method === 'cod'" class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                </svg>
            </span>
        </label>
    </div>

    <div x-show="method !== 'cod'" class="px-3 py-2 rounded-xl bg-brand-soft/70 border border-brand/20 text-[11px] text-brand font-semibold">
        Setelah klik <strong>Buat Pesanan</strong>, halaman Kode Pembayaran (<span x-text="method === 'qris' ? 'QRIS' : method.replace('_', ' ').toUpperCase()"></span>) akan terbuka untuk selesaikan pembayaran &amp; simpan bukti ke database.
    </div>
    <div x-show="method === 'cod'" x-cloak class="px-3 py-2 rounded-xl bg-ground border border-line text-[11px] text-ink-muted font-medium">
        Pesanan COD langsung masuk ke petani untuk dikemas dan dibayar saat barang sampai.
    </div>
</div>
