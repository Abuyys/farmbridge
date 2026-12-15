@php
    $authUserId = $currentUser?->id ?? auth()->id();
    $chatThreadsList = $chatThreads ?? [];
    $chatUserMap = collect($chatContacts ?? [])->mapWithKeys(function ($u) use ($chatThreadsList, $authUserId) {
        $label = $u->role === 'farmer'
            ? ($u->farmerProfile?->farm_name ?: $u->name)
            : ($u->role === 'buyer' ? ($u->buyerProfile?->business_name ?: $u->name) : $u->name);
        $city = $u->role === 'farmer'
            ? ($u->farmerProfile?->city ?? '')
            : ($u->role === 'buyer' ? ($u->buyerProfile?->city ?? '') : '');
        $thread = $chatThreadsList[$u->id] ?? [];
        $last = !empty($thread) ? end($thread) : null;
        $unread = collect($thread)->where('receiver_id', $authUserId)->whereNull('read_at')->count();
        return [
            $u->id => [
                'id' => $u->id,
                'name' => $u->name,
                'label' => $label,
                'role' => $u->role,
                'city' => $city,
                'unread' => $unread,
                'last_message' => $last?->message ?? '',
                'last_time' => $last?->created_at?->format('H:i') ?? '',
                'messages' => collect($thread)->map(fn ($m) => [
                    'id' => $m->id,
                    'sender_id' => $m->sender_id,
                    'receiver_id' => $m->receiver_id,
                    'sender_name' => $m->sender?->name ?? 'User',
                    'message' => $m->message,
                    'created_label' => $m->created_at?->format('H:i') ?? '',
                    'date_label' => $m->created_at?->format('d M Y') ?? '',
                ])->values()->all(),
            ],
        ];
    })->all();
    $initialChatPartner = $activeChatPartnerId ?? (collect($chatContacts ?? [])->first()?->id ?? null);
@endphp

<div x-data="{
        contacts: @js($chatUserMap),
        selectedPartnerId: @js($initialChatPartner),
        contactSearch: '',
        draftMessage: '',
        sending: false,
        pollTimer: null,
        init() {
            window.addEventListener('fb-open-chat', (e) => {
                if (e.detail && e.detail.partnerId) {
                    this.selectPartner(Number(e.detail.partnerId));
                }
            });
            if (this.selectedPartnerId) {
                this.loadMessages(this.selectedPartnerId);
            }
            this.pollTimer = setInterval(() => {
                if (typeof activeTab !== 'undefined' ? activeTab === 'chat' : true) {
                    if (this.selectedPartnerId) {
                        this.loadMessages(this.selectedPartnerId);
                    }
                }
            }, 5000);
        },
        get contactList() {
            const q = (this.contactSearch || '').trim().toLowerCase();
            return Object.values(this.contacts).filter(c => {
                if (!q) return true;
                return (c.name || '').toLowerCase().includes(q) || (c.label || '').toLowerCase().includes(q) || (c.city || '').toLowerCase().includes(q);
            });
        },
        get activePartner() {
            return this.selectedPartnerId ? (this.contacts[this.selectedPartnerId] || null) : null;
        },
        get activeMessages() {
            return this.activePartner ? (this.activePartner.messages || []) : [];
        },
        selectPartner(id) {
            this.selectedPartnerId = id;
            if (this.contacts[id]) {
                this.contacts[id].unread = 0;
            }
            this.loadMessages(id);
        },
        async loadMessages(partnerId) {
            if (!partnerId) return;
            try {
                const res = await fetch(`{{ route('farmbridge.chat.messages') }}?partner_id=${partnerId}`, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                if (!res.ok) return;
                const data = await res.json();
                if (data.ok && this.contacts[partnerId]) {
                    this.contacts[partnerId].messages = data.messages || [];
                    this.contacts[partnerId].unread = 0;
                    if (data.messages && data.messages.length > 0) {
                        const last = data.messages[data.messages.length - 1];
                        this.contacts[partnerId].last_message = last.message;
                        this.contacts[partnerId].last_time = last.created_label;
                    }
                    this.$nextTick(() => {
                        const box = this.$refs.chatScrollBox;
                        if (box) box.scrollTop = box.scrollHeight;
                    });
                }
            } catch (_) {}
        },
        async sendMessage() {
            const text = (this.draftMessage || '').trim();
            if (!text || !this.selectedPartnerId || this.sending) return;
            this.sending = true;
            try {
                const res = await fetch(`{{ route('farmbridge.chat.send') }}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({
                        receiver_id: this.selectedPartnerId,
                        message: text
                    })
                });
                if (res.ok) {
                    const data = await res.json();
                    if (data.ok && data.message && this.contacts[this.selectedPartnerId]) {
                        this.contacts[this.selectedPartnerId].messages.push(data.message);
                        this.contacts[this.selectedPartnerId].last_message = data.message.message;
                        this.contacts[this.selectedPartnerId].last_time = data.message.created_label;
                        this.draftMessage = '';
                        this.$nextTick(() => {
                            const box = this.$refs.chatScrollBox;
                            if (box) box.scrollTop = box.scrollHeight;
                        });
                    }
                }
            } catch (_) {
            } finally {
                this.sending = false;
            }
        }
     }"
     class="bg-surface rounded-3xl border border-line/80 shadow-[0_2px_10px_rgba(15,23,42,0.03)] overflow-hidden grid grid-cols-1 lg:grid-cols-3 min-h-[480px]">
    <!-- Daftar Kontak -->
    <div class="border-b lg:border-b-0 lg:border-r border-line/80 flex flex-col bg-ground/35">
        <div class="p-4 border-b border-line/70 space-y-2.5 bg-surface">
            <h2 class="font-display font-extrabold text-base text-ink">Chat Petani &amp; Pembeli</h2>
            <input type="text" x-model="contactSearch" placeholder="Cari nama atau kota..."
                   class="w-full px-3.5 py-2 rounded-xl border border-line bg-ground text-xs text-ink focus:bg-surface">
        </div>
        <div class="flex-1 overflow-y-auto divide-y divide-line/60 max-h-60 lg:max-h-[460px]">
            <template x-for="c in contactList" :key="c.id">
                <button type="button" @click="selectPartner(c.id)"
                        :class="selectedPartnerId == c.id ? 'bg-brand-soft/80 border-l-4 border-l-brand' : 'hover:bg-ground/80'"
                        class="w-full text-left px-4 py-3 flex items-start justify-between gap-2 transition-colors cursor-pointer">
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5">
                            <span class="font-bold text-xs text-ink truncate" x-text="c.label"></span>
                            <span class="px-1.5 py-0.5 rounded-full text-[9px] font-bold uppercase bg-ground text-ink-muted" x-text="c.role === 'farmer' ? 'Petani' : (c.role === 'buyer' ? 'Pembeli' : c.role)"></span>
                        </div>
                        <div class="text-[11px] text-ink-muted truncate mt-0.5" x-text="c.last_message || (c.name + (c.city ? ' · ' + c.city : ''))"></div>
                    </div>
                    <div class="flex flex-col items-end gap-1 shrink-0">
                        <span x-show="c.last_time" x-text="c.last_time" class="text-[10px] text-ink-muted font-mono"></span>
                        <span x-show="c.unread > 0" x-text="c.unread" class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-brand text-white"></span>
                    </div>
                </button>
            </template>
            <template x-if="contactList.length === 0">
                <div class="p-6 text-center text-xs text-ink-muted">Kontak tidak ditemukan.</div>
            </template>
        </div>
    </div>

    <!-- Area Percakapan -->
    <div class="lg:col-span-2 flex flex-col bg-surface min-h-[380px]">
        <template x-if="activePartner">
            <div class="flex flex-col flex-1 h-full">
                <div class="px-5 py-3.5 border-b border-line/70 flex items-center justify-between gap-3 bg-surface">
                    <div class="min-w-0">
                        <div class="font-display font-bold text-sm text-ink truncate" x-text="activePartner.label"></div>
                        <div class="text-[11px] text-ink-muted truncate" x-text="activePartner.name + (activePartner.city ? ' · ' + activePartner.city : '') + ' (' + (activePartner.role === 'farmer' ? 'Petani' : (activePartner.role === 'buyer' ? 'Pembeli' : activePartner.role)) + ')'"></div>
                    </div>
                    <button type="button" @click="loadMessages(activePartner.id)"
                            class="px-3 py-1 rounded-full text-[11px] font-bold bg-ground hover:bg-brand-soft text-ink hover:text-brand cursor-pointer">
                        Muat Ulang
                    </button>
                </div>

                <div x-ref="chatScrollBox" class="flex-1 overflow-y-auto p-4 space-y-2.5 bg-ground/40 max-h-[360px] min-h-[260px]">
                    <template x-if="activeMessages.length === 0">
                        <div class="py-12 text-center text-xs text-ink-muted">Mulai obrolan dengan <strong x-text="activePartner.label"></strong> tentang stok panen, patokan lokasi kirim, atau pasokan kolektif.</div>
                    </template>
                    <template x-for="m in activeMessages" :key="m.id">
                        <div class="flex" :class="Number(m.sender_id) === {{ (int) ($currentUser?->id ?? 0) }} ? 'justify-end' : 'justify-start'">
                            <div class="max-w-[80%] rounded-2xl px-3.5 py-2 text-xs shadow-2xs space-y-1"
                                 :class="Number(m.sender_id) === {{ (int) ($currentUser?->id ?? 0) }} ? 'bg-brand text-white rounded-br-xs' : 'bg-surface border border-line/80 text-ink rounded-bl-xs'">
                                <div class="whitespace-pre-line break-words leading-relaxed" x-text="m.message"></div>
                                <div class="text-[10px] opacity-75 text-right font-mono" x-text="m.created_label"></div>
                            </div>
                        </div>
                    </template>
                </div>

                <form action="{{ route('farmbridge.chat.send') }}" method="POST"
                      @submit.prevent="sendMessage()"
                      class="p-3.5 border-t border-line/70 bg-surface flex items-center gap-2">
                    @csrf
                    <input type="hidden" name="receiver_id" :value="activePartner.id">
                    <input type="text" name="message" x-model="draftMessage" placeholder="Tulis pesan..."
                           class="flex-1 px-4 py-2.5 rounded-full border border-line bg-ground text-xs text-ink focus:bg-surface focus:ring-2 focus:ring-brand/25 focus:border-brand" required>
                    <button type="submit" :disabled="sending || !draftMessage.trim()"
                            class="px-5 py-2.5 rounded-full bg-brand hover:bg-brand-hover text-white text-xs font-bold cursor-pointer disabled:opacity-50 shrink-0">
                        <span x-text="sending ? '...' : 'Kirim'"></span>
                    </button>
                </form>
            </div>
        </template>
        <template x-if="!activePartner">
            <div class="flex-1 flex items-center justify-center p-10 text-xs text-ink-muted">Pilih kontak untuk mulai mengobrol.</div>
        </template>
    </div>
</div>
