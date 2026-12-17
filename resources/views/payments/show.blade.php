@php
    $isPending = $payment->status === 'pending';
    $isPaid = in_array($payment->status, ['paid', 'partially_refunded', 'refunded'], true);
    $isCancelled = $payment->status === 'failed';
    $expiresIso = optional($payment->expires_at ?? now()->addHours(24))->toIso8601String();
    $expiresDisplay = optional($payment->expires_at ?? now()->addHours(24))->format('d M Y, H:i');
    $isBuyerOwner = ($payment->order?->buyer_id ?? $payment->buyerDemand?->buyer_id) === auth()->id();
    $canComplete = $isPending && ($isBuyerOwner || auth()->user()->isAdmin());
    $qrUrl = asset('images/qris-farmbridge.png');
    $paymentCode = $payment->virtualPaymentCode();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kode Pembayaran — {{ $payment->payment_reference }} | FarmBridge</title>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="min-h-screen bg-[#111317] text-white antialiased"
      x-data="{
          expiresAtMs: new Date(@js($expiresIso)).getTime(),
          countdownText: '23:59:59',
          proofPreviewUrl: '',
          proofFileName: '',
          copiedCode: false,
          submitting: false,
          init() {
              this.tick();
              setInterval(() => this.tick(), 1000);
          },
          tick() {
              const diff = Math.max(0, Math.floor((this.expiresAtMs - Date.now()) / 1000));
              const h = String(Math.floor(diff / 3600)).padStart(2, '0');
              const m = String(Math.floor((diff % 3600) / 60)).padStart(2, '0');
              const s = String(diff % 60).padStart(2, '0');
              this.countdownText = `${h}:${m}:${s}`;
          },
          copyCode(val) {
              if (navigator.clipboard) {
                  navigator.clipboard.writeText(val);
                  this.copiedCode = true;
                  setTimeout(() => this.copiedCode = false, 2200);
              }
          },
          onProofSelected(e) {
              const file = e.target.files && e.target.files[0];
              if (!file) {
                  this.proofPreviewUrl = '';
                  this.proofFileName = '';
                  return;
              }
              this.proofFileName = file.name;
              const reader = new FileReader();
              reader.onload = (ev) => { this.proofPreviewUrl = ev.target.result; };
              reader.readAsDataURL(file);
          }
      }">

    @include('partials.toast')

    <div class="max-w-md mx-auto min-h-screen flex flex-col px-4 py-5 justify-between gap-6">
        <div class="space-y-5">
            <!-- Top Bar seperti Foto 2 -->
            <header class="flex items-center justify-between gap-3">
                <a href="{{ route('farmbridge.index', ['tab' => 'my_activity']) }}"
                   class="w-9 h-9 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center text-white transition-colors"
                   aria-label="Kembali">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </a>
                <div class="text-center">
                    <div class="font-bold text-sm text-white">Kode pembayaran</div>
                    <div class="text-[11px] text-slate-400 inline-flex items-center gap-1">
                        <svg class="w-3 h-3 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                        </svg>
                        <span class="font-mono">{{ $payment->payment_reference }}</span>
                    </div>
                </div>
                <span class="w-9"></span>
            </header>

            <!-- Hero Status + Nominal + Countdown (Foto 2) -->
            <div class="flex items-start justify-between gap-4 pt-1">
                <div class="space-y-1.5 min-w-0">
                    @if($isPending)
                        <h1 class="text-2xl font-extrabold tracking-tight text-white leading-snug">
                            Menunggu pembayaran<br>
                            <span class="tabular-nums">Rp{{ number_format($payment->amount, 0, ',', '.') }}</span>
                        </h1>
                        <div class="flex flex-wrap items-center gap-2 text-xs text-slate-300 pt-1">
                            <span>Kedaluwarsa dalam</span>
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-red-600 text-white font-bold font-mono text-[11px] tabular-nums">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span x-text="countdownText"></span>
                            </span>
                        </div>
                        <p class="text-xs text-slate-400">
                            Jatuh tempo pada <strong class="text-slate-200">{{ $expiresDisplay }} WIB</strong>
                        </p>
                    @elseif($isPaid)
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-500/20 text-emerald-300 text-xs font-bold">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                            </svg>
                            Pembayaran Selesai
                        </span>
                        <h1 class="text-2xl font-extrabold tracking-tight text-white leading-snug">
                            Rp{{ number_format($payment->amount, 0, ',', '.') }}
                        </h1>
                        <p class="text-xs text-slate-300">
                            Dibayar via <strong>{{ $payment->payment_method_label }}</strong> pada {{ optional($payment->paid_at)->format('d M Y, H:i') }} WIB
                        </p>
                    @else
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-red-500/20 text-red-300 text-xs font-bold">Pembayaran Dibatalkan</span>
                        <h1 class="text-2xl font-extrabold tracking-tight text-white">Rp{{ number_format($payment->amount, 0, ',', '.') }}</h1>
                    @endif
                </div>

                <div class="w-12 h-12 rounded-full flex items-center justify-center shrink-0 {{ $isPaid ? 'bg-emerald-500 text-white' : ($isCancelled ? 'bg-red-600 text-white' : 'bg-amber-500 text-slate-950') }}">
                    @if($isPaid)
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                        </svg>
                    @else
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    @endif
                </div>
            </div>

            <!-- Kartu Kode Pembayaran (QRIS / VA / Bank / E-Wallet) -->
            @if($isPending)
                <div class="rounded-2xl bg-[#1F2228] border border-white/10 p-5 space-y-4 shadow-xl">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="px-2 py-0.5 rounded bg-white text-[#111317] font-mono text-xs font-black tracking-wide">
                                {{ strtoupper($payment->payment_method === 'qris' ? 'QRIS' : ($payment->payment_method === 'virtual_account' ? 'VA' : $payment->payment_method)) }}
                            </span>
                            <span class="font-bold text-sm text-white">{{ $payment->payment_method_label }}</span>
                        </div>
                        <span class="text-[11px] font-mono text-slate-400">{{ $payment->order?->order_code ?? ('COL-' . $payment->buyer_demand_id) }}</span>
                    </div>

                    @if($payment->payment_method === 'qris')
                        <div class="bg-white rounded-2xl p-4 w-56 h-56 mx-auto flex items-center justify-center shadow-inner">
                            <img src="{{ $qrUrl }}" alt="QRIS FarmBridge {{ $payment->payment_reference }}" class="w-full h-full object-contain">
                        </div>

                        <a href="{{ $qrUrl }}"
                           download="QRIS-{{ $payment->payment_reference }}.png"
                           class="w-full py-2.5 px-4 rounded-xl bg-[#00AA5B] hover:bg-[#00944F] text-white font-bold text-sm flex items-center justify-center gap-2 transition-colors">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                            </svg>
                            <span>Simpan kode QR</span>
                        </a>
                    @else
                        <div class="rounded-2xl bg-[#14171C] border border-white/10 p-4 space-y-2 text-center">
                            <div class="text-[11px] uppercase tracking-wider text-slate-400 font-bold">Kode / Nomor Pembayaran</div>
                            <div class="font-mono text-2xl font-extrabold tracking-widest text-emerald-400 tabular-nums">{{ $paymentCode }}</div>
                            <button type="button" @click="copyCode('{{ $paymentCode }}')"
                                    class="w-full mt-2 py-2.5 px-4 rounded-xl bg-[#00AA5B] hover:bg-[#00944F] text-white font-bold text-sm cursor-pointer transition-colors">
                                <span x-text="copiedCode ? 'Kode Disalin!' : 'Salin Kode Pembayaran'"></span>
                            </button>
                        </div>
                    @endif
                </div>

                <p class="text-xs text-slate-400 leading-relaxed">
                    Ambil tangkapan layar halaman ini atau catat kode pembayaran Anda sebagai bukti pembayaran.
                </p>

                <!-- Form Upload Bukti & Konfirmasi Pembayaran Selesai -->
                @if($canComplete)
                    <form action="{{ route('farmbridge.payments.complete', $payment) }}"
                          method="POST"
                          enctype="multipart/form-data"
                          @submit="submitting = true"
                          class="rounded-2xl bg-[#1F2228] border border-emerald-500/30 p-4 space-y-3.5">
                        @csrf
                        <div>
                            <h2 class="font-bold text-sm text-white">Konfirmasi &amp; Simpan Bukti Pembayaran</h2>
                            <p class="text-[11px] text-slate-400 mt-0.5">Setelah bayar, unggah bukti pembayaran (foto/screenshot) lalu klik Selesaikan Pembayaran agar tersimpan di database.</p>
                        </div>

                        <div class="space-y-2">
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-300">
                                Bukti Pembayaran (JPG / PNG)
                            </label>
                            <input type="file"
                                   name="payment_proof"
                                   accept="image/jpeg,image/png,image/webp"
                                   @change="onProofSelected($event)"
                                   class="block w-full text-xs text-slate-300 file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-emerald-600 file:text-white hover:file:bg-emerald-500 cursor-pointer bg-[#14171C] rounded-xl border border-white/10 p-1.5">
                            <template x-if="proofPreviewUrl">
                                <div class="rounded-xl overflow-hidden border border-white/10 bg-[#14171C] p-2 space-y-1">
                                    <img :src="proofPreviewUrl" alt="Preview Bukti Pembayaran" class="max-h-44 mx-auto rounded-lg object-contain">
                                    <div class="text-[11px] text-emerald-400 text-center truncate" x-text="proofFileName"></div>
                                </div>
                            </template>
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-300 mb-1">
                                Catatan Bukti (Opsional)
                            </label>
                            <input type="text"
                                   name="proof_note"
                                   placeholder="Misal: Transfer a.n. Dapur Nusantara via GoPay"
                                   class="w-full px-3.5 py-2 rounded-xl bg-[#14171C] border border-white/10 text-xs text-white placeholder:text-slate-500 focus:border-emerald-500 focus:ring-emerald-500">
                        </div>

                        <button type="submit"
                                :disabled="submitting"
                                class="w-full py-3 px-4 rounded-xl bg-[#00AA5B] hover:bg-[#00944F] text-white font-extrabold text-sm cursor-pointer disabled:opacity-60 transition-colors">
                            <span x-text="submitting ? 'Menyimpan Bukti...' : 'Selesaikan Pembayaran'"></span>
                        </button>
                    </form>
                @endif
            @else
                <!-- Kartu Ringkasan Bukti Pembayaran Tersimpan di Database -->
                <div class="rounded-2xl bg-[#1F2228] border border-white/10 p-5 space-y-4">
                    <div class="flex items-center justify-between text-xs border-b border-white/10 pb-3">
                        <span class="text-slate-400">Status Database</span>
                        <span class="px-2.5 py-0.5 rounded-full font-bold uppercase {{ $isPaid ? 'bg-emerald-500/20 text-emerald-300' : 'bg-red-500/20 text-red-300' }}">
                            {{ strtoupper($payment->status) }}
                        </span>
                    </div>

                    <div class="space-y-2 text-xs">
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-400">Metode</span>
                            <strong class="text-white">{{ $payment->payment_method_label }}</strong>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-400">Referensi</span>
                            <strong class="font-mono text-white">{{ $payment->payment_reference }}</strong>
                        </div>
                        @if($payment->proof_note)
                            <div class="p-3 rounded-xl bg-[#14171C] border border-white/10 text-slate-200">
                                <span class="text-[10px] uppercase tracking-wider text-slate-400 block mb-0.5">Catatan Bukti</span>
                                {{ $payment->proof_note }}
                            </div>
                        @endif
                    </div>

                    @if($payment->proof_image_path)
                        <div class="space-y-2">
                            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Bukti Pembayaran Tersimpan</div>
                            <a href="{{ asset($payment->proof_image_path) }}" target="_blank" class="block rounded-xl overflow-hidden border border-white/10 bg-[#14171C] p-2">
                                <img src="{{ asset($payment->proof_image_path) }}" alt="Bukti Pembayaran {{ $payment->payment_reference }}" class="max-h-64 mx-auto rounded-lg object-contain">
                            </a>
                        </div>
                    @endif
                </div>
            @endif

            <!-- Panduan Cara Pembayaran (Foto 2) -->
            <div class="space-y-2.5 text-xs text-slate-300">
                <h3 class="font-extrabold text-sm text-white">Bagaimana cara melakukan pembayaran dengan {{ $payment->payment_method_label }}?</h3>
                <ol class="list-decimal list-inside space-y-1.5 text-slate-300 leading-relaxed">
                    @if($payment->payment_method === 'qris')
                        <li>Ketuk <strong>"Simpan kode QR"</strong> atau ambil tangkapan layar untuk menyimpan kode QR ke ponsel Anda.</li>
                        <li>Buka aplikasi <strong>DANA, GoPay, OVO, atau m-Banking</strong> lalu pindai / pilih gambar QRIS yang tersimpan.</li>
                        <li>Unggah bukti pembayaran pada formulir di atas lalu klik <strong>"Selesaikan Pembayaran"</strong> agar pesanan diteruskan ke petani.</li>
                    @else
                        <li>Salin kode pembayaran <strong>{{ $paymentCode }}</strong> di atas.</li>
                        <li>Transfer sesuai nominal <strong>Rp{{ number_format($payment->amount, 0, ',', '.') }}</strong>.</li>
                        <li>Unggah bukti pembayaran dan klik <strong>"Selesaikan Pembayaran"</strong>.</li>
                    @endif
                </ol>
            </div>
        </div>

        <!-- Tombol Lihat Pesanan di bagian bawah seperti Foto 2 -->
        <div class="pt-2 space-y-2">
            <a href="{{ route('farmbridge.index', ['tab' => $payment->payment_type === 'collective' ? 'collective' : 'my_activity']) }}"
               class="w-full py-3 px-4 rounded-xl bg-[#272A31] hover:bg-[#32363F] border border-white/10 text-white font-bold text-sm text-center block transition-colors">
                Lihat pesanan
            </a>
        </div>
    </div>
</body>
</html>
