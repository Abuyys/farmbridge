@php
    $isPending = $payment->status === 'pending';
    $isPaid = in_array($payment->status, ['paid', 'partially_refunded', 'refunded'], true);
    $isCancelled = $payment->status === 'failed';
    $expiresIso = optional($payment->expires_at ?? now()->addHours(24))->toIso8601String();
    $expiresDisplay = optional($payment->expires_at ?? now()->addHours(24))->format('d M Y, H:i');
    $isBuyerOwner = ($payment->order?->buyer_id ?? $payment->buyerDemand?->buyer_id) === auth()->id();
    $canComplete = $isPending && ($isBuyerOwner || auth()->user()->isAdmin());
    $hasDynamicQr = !empty($qrisDataUri);
    $qrUrl = $hasDynamicQr ? $qrisDataUri : asset('images/qris-farmbridge.png');
    $merchantName = $qrisMerchant['merchant_name'] ?? 'SegaRia';
    $merchantNmid = $qrisMerchant['nmid'] ?? '';
    $paymentCode = $payment->virtualPaymentCode();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kode Pembayaran — {{ $payment->payment_reference }} | SegaRia</title>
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
<body class="min-h-screen bg-[#F4F6F9] text-[#0F172A] antialiased"
      x-data="{
          expiresAtMs: new Date(@js($expiresIso)).getTime(),
          countdownText: '23:59:59',
          proofPreviewUrl: '',
          proofFileName: '',
          copiedCode: false,
          submitting: false,
          hasDynamicQr: @js($hasDynamicQr),
          qrUrl: @js($qrUrl),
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
          downloadCroppedQr() {
              const img = new Image();
              img.crossOrigin = 'anonymous';
              img.onload = () => {
                  try {
                      const canvas = document.createElement('canvas');
                      const ctx = canvas.getContext('2d');
                      if (this.hasDynamicQr) {
                          const qrSize = 480;
                          const pad = 40;
                          const headerH = 92;
                          canvas.width = qrSize + pad * 2;
                          canvas.height = qrSize + pad * 2 + headerH;
                          ctx.fillStyle = '#FFFFFF';
                          ctx.fillRect(0, 0, canvas.width, canvas.height);
                          ctx.fillStyle = '#075C46';
                          ctx.font = 'bold 20px sans-serif';
                          ctx.textAlign = 'center';
                          ctx.fillText('SegaRia • QRIS Nominal Otomatis', canvas.width / 2, 42);
                          ctx.fillStyle = '#0F172A';
                          ctx.font = 'bold 26px sans-serif';
                          ctx.fillText('Rp{{ number_format($payment->amount, 0, ',', '.') }}', canvas.width / 2, 78);
                          ctx.drawImage(img, pad, headerH, qrSize, qrSize);
                      } else {
                          const cropW = Math.round(img.width * (424 / 722));
                          const cropH = cropW;
                          const sx = Math.round((img.width * (367 / 722)) - (cropW / 2));
                          const sy = Math.round((img.height * (587 / 1024)) - (cropH / 2));
                          const pad = 28;
                          canvas.width = cropW + pad * 2;
                          canvas.height = cropH + pad * 2;
                          ctx.fillStyle = '#FFFFFF';
                          ctx.fillRect(0, 0, canvas.width, canvas.height);
                          ctx.drawImage(img, sx, sy, cropW, cropH, pad, pad, cropW, cropH);
                      }
                      const a = document.createElement('a');
                      a.href = canvas.toDataURL('image/png');
                      a.download = 'QRIS-{{ $payment->payment_reference }}.png';
                      document.body.appendChild(a);
                      a.click();
                      a.remove();
                  } catch (e) {
                      window.open(this.qrUrl, '_blank');
                  }
              };
              img.onerror = () => window.open(this.qrUrl, '_blank');
              img.src = this.qrUrl;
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

    <!-- Top Emerald Header Bar -->
    <header class="sticky top-0 z-20 bg-[#075C46] text-white shadow-sm">
        <div class="max-w-md lg:max-w-5xl mx-auto px-4 sm:px-6 py-3 flex items-center justify-between gap-3">
            <a href="{{ route('farmbridge.index', ['tab' => $payment->payment_type === 'collective' ? 'collective' : 'my_activity']) }}"
               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white/15 hover:bg-white/25 text-white text-xs font-bold transition-colors shrink-0"
               aria-label="Kembali">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                </svg>
                <span class="hidden sm:inline">Kembali</span>
            </a>

            <div class="text-center min-w-0">
                <div class="font-bold text-sm text-white truncate">Kode Pembayaran</div>
                <div class="text-[11px] text-emerald-100 inline-flex items-center gap-1">
                    <svg class="w-3 h-3 text-emerald-200 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                    </svg>
                    <span class="font-mono">{{ $payment->payment_reference }}</span>
                </div>
            </div>

            <div class="inline-flex items-center gap-1.5 bg-white px-2.5 py-1 rounded-full shadow-2xs shrink-0">
                <span class="w-5 h-5 rounded-full bg-[#075C46] text-white flex items-center justify-center">
                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 21c-4.97 0-9-4.03-9-9 0-4.97 4.03-9 9-9 4.97 0 9 4.03 9 9 0 1.66-.45 3.22-1.24 4.56M12 21c0-4.5 3.5-8 8-8M12 21V9" />
                    </svg>
                </span>
                <span class="font-extrabold text-xs tracking-tight text-[#0F172A]">Sega<span class="text-[#034433]">Ria</span></span>
            </div>
        </div>
    </header>

    <div class="max-w-md lg:max-w-5xl mx-auto flex flex-col px-4 sm:px-6 py-5 sm:py-7 gap-5 sm:gap-6">
        <!-- Hero Status + Nominal + Countdown -->
        <section class="rounded-3xl bg-white border border-slate-200/90 p-5 sm:p-6 shadow-[0_2px_12px_rgba(15,23,42,0.04)] flex items-start justify-between gap-4">
            <div class="space-y-1.5 min-w-0">
                @if($isPending)
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[11px] font-bold">
                        Menunggu Pembayaran
                    </span>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-[#0F172A] leading-snug tabular-nums">
                        Rp{{ number_format($payment->amount, 0, ',', '.') }}
                    </h1>
                    <div class="flex flex-wrap items-center gap-2 text-xs text-slate-600 pt-0.5">
                        <span>Kedaluwarsa dalam</span>
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-rose-600 text-white font-bold font-mono text-[11px] tabular-nums">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span x-text="countdownText"></span>
                        </span>
                    </div>
                    <p class="text-xs text-slate-500">
                        Jatuh tempo pada <strong class="text-slate-800">{{ $expiresDisplay }} WIB</strong>
                    </p>
                @elseif($isPaid)
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-100 text-[#075C46] text-xs font-bold">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                        </svg>
                        Pembayaran Selesai
                    </span>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-[#0F172A] leading-snug tabular-nums">
                        Rp{{ number_format($payment->amount, 0, ',', '.') }}
                    </h1>
                    <p class="text-xs text-slate-600">
                        Dibayar via <strong class="text-slate-900">{{ $payment->payment_method_label }}</strong> pada {{ optional($payment->paid_at)->format('d M Y, H:i') }} WIB
                    </p>
                @else
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-rose-100 text-rose-700 text-xs font-bold">Pembayaran Dibatalkan</span>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-[#0F172A] tabular-nums">Rp{{ number_format($payment->amount, 0, ',', '.') }}</h1>
                @endif
            </div>

            <div class="w-12 h-12 rounded-2xl flex items-center justify-center shrink-0 {{ $isPaid ? 'bg-emerald-100 text-[#075C46]' : ($isCancelled ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700') }}">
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
        </section>

        <!-- Responsive Layout: Mobile 1 Kolom Berurutan | Desktop 2 Kolom (QRIS di Kiri, Konfirmasi di Kanan) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-6 items-start">

            <!-- CHILD 1 (Desktop Kiri Atas): Kartu QRIS / Kode Pembayaran -->
            @if($isPending)
                <div class="lg:col-span-5 rounded-3xl bg-white border border-slate-200/90 p-5 sm:p-6 space-y-4 shadow-[0_2px_12px_rgba(15,23,42,0.04)]">
                    <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-100">
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-md bg-[#075C46] text-white font-mono text-xs font-black tracking-wide">
                                {{ strtoupper($payment->payment_method === 'qris' ? 'QRIS' : ($payment->payment_method === 'virtual_account' ? 'VA' : $payment->payment_method)) }}
                            </span>
                            <span class="font-bold text-sm text-[#0F172A]">{{ $payment->payment_method_label }}</span>
                        </div>
                        <span class="text-[11px] font-mono text-slate-500">{{ $payment->order?->order_code ?? ('COL-' . $payment->buyer_demand_id) }}</span>
                    </div>

                    @if($payment->payment_method === 'qris')
                        <div class="rounded-2xl bg-[#F8FAFC] border border-slate-200/80 p-4 text-center space-y-2.5">
                            <div class="text-[11px] font-bold text-[#0F172A]">
                                {{ $merchantName }} @if($merchantNmid) <span class="text-slate-400 font-mono font-normal">({{ $merchantNmid }})</span> @endif
                            </div>

                            <!-- QR Box Dinamis (Nominal Otomatis Terkunci) -->
                            <div class="w-56 h-56 sm:w-64 sm:h-64 mx-auto rounded-2xl bg-white p-3 border border-slate-200 shadow-xs flex items-center justify-center">
                                @if($hasDynamicQr)
                                    <img src="{{ $qrUrl }}"
                                         alt="QRIS Dinamis SegaRia {{ $payment->payment_reference }}"
                                         class="w-full h-full object-contain pointer-events-none select-none">
                                @else
                                    <div class="relative w-full h-full overflow-hidden rounded-lg bg-white">
                                        <img src="{{ $qrUrl }}"
                                             alt="QRIS SegaRia {{ $payment->payment_reference }}"
                                             class="max-w-none w-[170.28%] h-auto absolute left-[-36.56%] top-[-88.44%] pointer-events-none select-none">
                                    </div>
                                @endif
                            </div>

                            <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-100 text-[#075C46] text-[11px] font-bold">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                                </svg>
                                <span>Nominal Rp{{ number_format($payment->amount, 0, ',', '.') }} terisi otomatis</span>
                            </div>

                            <p class="text-[11px] font-semibold text-slate-500">
                                Pindai QRIS di atas melalui GoPay, DANA, OVO, atau Mobile Banking — tinggal bayar tanpa ketik nominal
                            </p>
                        </div>

                        <button type="button"
                                @click="downloadCroppedQr()"
                                class="w-full py-2.5 px-4 rounded-full bg-emerald-50 hover:bg-[#075C46] text-[#075C46] hover:text-white border border-emerald-200 font-bold text-xs sm:text-sm flex items-center justify-center gap-2 transition-colors cursor-pointer">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                            </svg>
                            <span>Simpan kode QR</span>
                        </button>
                    @else
                        <div class="rounded-2xl bg-[#F8FAFC] border border-slate-200 p-4 space-y-2 text-center">
                            <div class="text-[11px] uppercase tracking-wider text-slate-500 font-bold">Kode / Nomor Pembayaran</div>
                            <div class="font-mono text-2xl font-extrabold tracking-widest text-[#075C46] tabular-nums">{{ $paymentCode }}</div>
                            <button type="button" @click="copyCode('{{ $paymentCode }}')"
                                    class="w-full mt-2 py-2.5 px-4 rounded-full bg-[#075C46] hover:bg-[#054434] text-white font-bold text-sm cursor-pointer transition-colors">
                                <span x-text="copiedCode ? 'Kode Disalin!' : 'Salin Kode Pembayaran'"></span>
                            </button>
                        </div>
                    @endif
                </div>
            @endif

            <!-- CHILD 2 (Desktop Kanan): Form Upload Bukti & Konfirmasi Pembayaran / Ringkasan Bukti -->
            <div class="{{ $isPending ? 'lg:col-span-7 lg:row-span-2' : 'lg:col-span-12' }} space-y-5">
                @if($isPending)
                    @if($canComplete)
                        <form action="{{ route('farmbridge.payments.complete', $payment) }}"
                              method="POST"
                              enctype="multipart/form-data"
                              @submit="submitting = true"
                              class="rounded-3xl bg-white border border-slate-200/90 p-5 sm:p-6 space-y-4 shadow-[0_2px_12px_rgba(15,23,42,0.04)]">
                            @csrf
                            <div class="flex items-start justify-between gap-3 pb-3 border-b border-slate-100">
                                <div>
                                    <h2 class="font-extrabold text-base sm:text-lg text-[#0F172A]">Konfirmasi &amp; Simpan Bukti Pembayaran</h2>
                                    <p class="text-xs text-slate-500 mt-0.5">Setelah transfer atau pindai QRIS berhasil, unggah tangkapan layar bukti bayar lalu selesaikan pembayaran.</p>
                                </div>
                                <span class="hidden sm:inline-flex px-2.5 py-1 rounded-full bg-emerald-50 text-[#075C46] text-[11px] font-bold shrink-0">Escrow Aman</span>
                            </div>

                            <div class="rounded-2xl bg-[#F8FAFC] border border-slate-200/80 p-3.5 flex flex-wrap items-center justify-between gap-2 text-xs">
                                <span class="text-slate-600 font-medium">Total Tagihan Pembayaran</span>
                                <strong class="text-base font-extrabold text-[#075C46] tabular-nums">Rp {{ number_format($payment->amount, 0, ',', '.') }}</strong>
                            </div>

                            <div class="space-y-2">
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-600">
                                    Bukti Pembayaran (JPG / PNG / WebP)
                                </label>
                                <input type="file"
                                       name="payment_proof"
                                       accept="image/jpeg,image/png,image/webp"
                                       @change="onProofSelected($event)"
                                       class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-bold file:bg-[#075C46] file:text-white hover:file:bg-[#054434] cursor-pointer bg-[#F8FAFC] rounded-2xl border border-slate-200 p-2">
                                <template x-if="proofPreviewUrl">
                                    <div class="rounded-2xl overflow-hidden border border-slate-200 bg-[#F8FAFC] p-3 space-y-1.5">
                                        <img :src="proofPreviewUrl" alt="Preview Bukti Pembayaran" class="max-h-52 mx-auto rounded-xl object-contain">
                                        <div class="text-[11px] font-semibold text-[#075C46] text-center truncate" x-text="proofFileName"></div>
                                    </div>
                                </template>
                            </div>

                            <div>
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                                    Catatan Bukti (Opsional)
                                </label>
                                <input type="text"
                                       name="proof_note"
                                       placeholder="Misal: Transfer a.n. Dapur Nusantara via GoPay"
                                       class="w-full px-4 py-2.5 rounded-xl bg-white border border-slate-300 text-xs text-[#0F172A] placeholder:text-slate-400 focus:border-[#075C46] focus:ring-[#075C46]">
                            </div>

                            <div class="pt-1 space-y-2.5">
                                <button type="submit"
                                        :disabled="submitting"
                                        class="w-full py-3 px-5 rounded-full bg-[#075C46] hover:bg-[#054434] text-white font-extrabold text-sm cursor-pointer disabled:opacity-60 shadow-sm transition-colors">
                                    <span x-text="submitting ? 'Menyimpan Bukti...' : 'Selesaikan Pembayaran'"></span>
                                </button>

                                <a href="{{ route('farmbridge.index', ['tab' => $payment->payment_type === 'collective' ? 'collective' : 'my_activity']) }}"
                                   class="w-full py-2.5 px-4 rounded-full bg-white hover:bg-slate-100 border border-slate-300 text-slate-700 font-bold text-xs sm:text-sm text-center block transition-colors">
                                    Lihat Pesanan
                                </a>
                            </div>
                        </form>
                    @else
                        <div class="rounded-3xl bg-white border border-slate-200/90 p-5 sm:p-6 space-y-4 shadow-[0_2px_12px_rgba(15,23,42,0.04)]">
                            <p class="text-xs text-slate-600">Menunggu pembeli menyelesaikan konfirmasi pembayaran.</p>
                            <a href="{{ route('farmbridge.index', ['tab' => $payment->payment_type === 'collective' ? 'collective' : 'my_activity']) }}"
                               class="w-full py-2.5 px-4 rounded-full bg-white hover:bg-slate-100 border border-slate-300 text-slate-700 font-bold text-sm text-center block transition-colors">
                                Lihat Pesanan
                            </a>
                        </div>
                    @endif
                @else
                    <!-- Kartu Ringkasan Bukti Pembayaran Tersimpan di Database -->
                    <div class="rounded-3xl bg-white border border-slate-200/90 p-5 sm:p-6 space-y-4 shadow-[0_2px_12px_rgba(15,23,42,0.04)] max-w-2xl mx-auto">
                        <div class="flex items-center justify-between text-xs border-b border-slate-100 pb-3">
                            <span class="text-slate-500 font-semibold">Status Pembayaran</span>
                            <span class="px-3 py-1 rounded-full font-bold uppercase {{ $isPaid ? 'bg-emerald-100 text-[#075C46]' : 'bg-rose-100 text-rose-700' }}">
                                {{ $isPaid ? 'LUNAS (ESCROW)' : strtoupper($payment->status) }}
                            </span>
                        </div>

                        <div class="space-y-2.5 text-xs">
                            <div class="flex justify-between gap-2">
                                <span class="text-slate-500">Metode</span>
                                <strong class="text-[#0F172A]">{{ $payment->payment_method_label }}</strong>
                            </div>
                            <div class="flex justify-between gap-2">
                                <span class="text-slate-500">Referensi</span>
                                <strong class="font-mono text-[#0F172A]">{{ $payment->payment_reference }}</strong>
                            </div>
                            @if($payment->proof_note)
                                <div class="p-3 rounded-2xl bg-[#F8FAFC] border border-slate-200 text-slate-700">
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block mb-0.5">Catatan Bukti</span>
                                    {{ $payment->proof_note }}
                                </div>
                            @endif
                        </div>

                        @if($payment->proof_image_path)
                            <div class="space-y-2">
                                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Bukti Pembayaran Tersimpan</div>
                                <a href="{{ asset($payment->proof_image_path) }}" target="_blank" class="block rounded-2xl overflow-hidden border border-slate-200 bg-[#F8FAFC] p-3">
                                    <img src="{{ asset($payment->proof_image_path) }}" alt="Bukti Pembayaran {{ $payment->payment_reference }}" class="max-h-64 mx-auto rounded-xl object-contain">
                                </a>
                            </div>
                        @endif

                        <a href="{{ route('farmbridge.index', ['tab' => $payment->payment_type === 'collective' ? 'collective' : 'my_activity']) }}"
                           class="w-full py-2.5 px-4 rounded-full bg-[#075C46] hover:bg-[#054434] text-white font-bold text-sm text-center block transition-colors">
                            Lihat Pesanan
                        </a>
                    </div>
                @endif
            </div>

            <!-- CHILD 3 (Mobile di Bawah Konfirmasi, Desktop di Bawah QRIS di Kiri): Panduan Cara Pembayaran -->
            @if($isPending)
                <div class="lg:col-span-5 rounded-3xl bg-white border border-slate-200/90 p-5 space-y-2.5 text-xs text-slate-600 shadow-[0_2px_12px_rgba(15,23,42,0.04)]">
                    <h3 class="font-extrabold text-sm text-[#0F172A]">Cara Pembayaran {{ $payment->payment_method_label }}</h3>
                    <ol class="list-decimal list-inside space-y-1.5 leading-relaxed">
                        @if($payment->payment_method === 'qris')
                            <li>Ketuk <strong>"Simpan kode QR"</strong> atau pindai langsung kode QR di layar.</li>
                            <li>Buka aplikasi <strong>GoPay, DANA, OVO, atau m-Banking</strong> — nominal <strong>Rp{{ number_format($payment->amount, 0, ',', '.') }}</strong> sudah terisi otomatis, langsung konfirmasi bayar.</li>
                            <li>Unggah bukti pembayaran di formulir konfirmasi lalu klik <strong>"Selesaikan Pembayaran"</strong>.</li>
                        @else
                            <li>Salin kode pembayaran <strong>{{ $paymentCode }}</strong>.</li>
                            <li>Transfer sesuai nominal <strong>Rp{{ number_format($payment->amount, 0, ',', '.') }}</strong>.</li>
                            <li>Unggah bukti pembayaran dan klik <strong>"Selesaikan Pembayaran"</strong>.</li>
                        @endif
                    </ol>
                </div>
            @endif
        </div>
    </div>
</body>
</html>
