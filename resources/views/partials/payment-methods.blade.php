<div x-data="{ method: '{{ $defaultMethod ?? 'qris' }}' }" class="space-y-2.5">
    <label class="block text-[11px] font-bold text-ink-muted uppercase tracking-wider">Metode Pembayaran</label>
    <div class="grid grid-cols-2 gap-2">
        <label class="cursor-pointer block">
            <input type="radio" name="payment_method" value="qris" x-model="method" class="peer sr-only" required>
            <div class="px-3 py-2 rounded-xl border border-line bg-surface text-xs font-semibold text-ink-muted text-center hover:bg-ground peer-checked:border-brand peer-checked:bg-brand-soft peer-checked:text-brand peer-checked:font-bold peer-checked:ring-1 peer-checked:ring-brand/25 transition-colors">
                QRIS
            </div>
        </label>
        <label class="cursor-pointer block">
            <input type="radio" name="payment_method" value="cod" x-model="method" class="peer sr-only" required>
            <div class="px-3 py-2 rounded-xl border border-line bg-surface text-xs font-semibold text-ink-muted text-center hover:bg-ground peer-checked:border-brand peer-checked:bg-brand-soft peer-checked:text-brand peer-checked:font-bold peer-checked:ring-1 peer-checked:ring-brand/25 transition-colors">
                COD
            </div>
        </label>
    </div>

    <div x-show="method === 'qris'" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100">
        @include('partials.qris-card')
    </div>
</div>

