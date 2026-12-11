@extends('layouts.dashboard')
@section('title', 'Chat Konsultasi PT')
@section('page-title', 'Chat Konsultasi Privat (Personal Trainer)')
@section('page-subtitle', auth()->user()->isMember() ? 'Konsultasi langsung dengan Personal Trainer dari sesi PT yang sudah Anda ambil.' : 'Konsultasi privat dengan Member yang telah mengambil jasa sesi PT bersama Anda.')

@section('content')
@if ($partners->isEmpty())
    <div class="sketch-card p-8 text-center space-y-3">
        <div class="w-14 h-14 mx-auto rounded-2xl bg-[#FFF4CC] border-2 border-[#111111] flex items-center justify-center text-2xl">💬</div>
        <h2 class="font-display font-bold text-lg text-[#111111]">Belum Ada Ruang Konsultasi Privat</h2>
        <p class="text-sm text-gray-600 max-w-md mx-auto">
            @if (auth()->user()->isMember())
                Chat konsultasi privat otomatis terbuka setelah Anda mengambil dan melunasi sesi Personal Trainer melalui menu <strong>Pemesanan Trainer</strong>.
            @else
                Belum ada Member dengan sesi PT berstatus lunas bersama Anda. Begitu Member melunasi sesi, ruang chat privat akan otomatis muncul di sini.
            @endif
        </p>
        @if (auth()->user()->isMember())
            <a href="{{ route('member.trainer.index') }}" class="sketch-btn sketch-btn-yellow px-5 py-2 text-sm inline-flex">Pesan Personal Trainer →</a>
        @endif
    </div>
@else
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5"
         x-data="privateTrainerChat({
             partnerId: {{ $activePartner['id'] }},
             isActive: {{ $activePartner['is_active'] ? 'true' : 'false' }},
             initialMessages: {{ Js::from($initialMessages) }},
             fetchUrl: '{{ route('chat.trainer.messages', $activePartner['id']) }}',
             storeUrl: '{{ route('chat.trainer.store', $activePartner['id']) }}',
             csrf: '{{ csrf_token() }}'
         })">

        {{-- Daftar Lawan Bicara --}}
        <div class="lg:col-span-4 sketch-card overflow-hidden flex flex-col h-[calc(100dvh-16.5rem)] min-h-[340px] max-h-[540px]">
            <div class="bg-[#FFC400] px-4 py-3 border-b-[2.5px] border-[#111111] shrink-0">
                <h3 class="font-display font-bold text-sm text-[#111111]">
                    {{ auth()->user()->isMember() ? 'Personal Trainer Anda' : 'Klien PT Anda' }} ({{ $partners->count() }})
                </h3>
            </div>
            <div data-lenis-prevent class="divide-y divide-gray-200 overflow-y-auto overscroll-contain flex-1">
                @foreach ($partners as $p)
                    @php $isActiveRow = $activePartner && $activePartner['id'] === $p['id']; @endphp
                    <a href="{{ route('chat.trainer.index', ['partner' => $p['id']]) }}"
                       class="block p-3.5 transition {{ $isActiveRow ? 'bg-[#FFF4CC] border-l-4 border-[#111111]' : 'hover:bg-[#FFFBF0]' }}">
                        <div class="flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <p class="font-display font-bold text-sm text-[#111111] truncate">{{ $p['nama'] }}</p>
                                <p class="text-[11px] font-bold text-[#C25400] truncate">{{ $p['username'] }} • {{ $p['subtitle'] }}</p>
                            </div>
                            <div class="flex items-center gap-1 shrink-0">
                                @if (! $p['is_active'])
                                    <span class="px-2 py-0.5 rounded-full bg-gray-200 border border-[#111111] text-[9px] font-extrabold text-gray-700">Selesai</span>
                                @endif
                                @if ($p['unread'] > 0)
                                    <span class="px-2 py-0.5 rounded-full bg-[#FF7A00] text-[#111111] border border-[#111111] text-[10px] font-extrabold">
                                        {{ $p['unread'] }}
                                    </span>
                                @endif
                            </div>
                        </div>
                        @if ($p['last_pesan'])
                            <p class="text-xs text-gray-600 truncate mt-1">{{ $p['last_pesan'] }}</p>
                        @endif
                    </a>
                @endforeach
            </div>
        </div>

        {{-- Ruang Chat Privat Realtime --}}
        <div class="lg:col-span-8 sketch-card overflow-hidden flex flex-col h-[calc(100dvh-16.5rem)] min-h-[340px] max-h-[540px]">
            <div class="bg-[#111111] text-[#FFC400] px-4 sm:px-5 py-3 border-b-[2.5px] border-[#FFC400] flex items-center justify-between gap-2 shrink-0">
                <div class="min-w-0">
                    <p class="font-display font-bold text-sm truncate">{{ $activePartner['nama'] }} ({{ $activePartner['username'] }})</p>
                    <p class="text-[11px] text-white/80 truncate">
                        {{ $activePartner['subtitle'] }}
                        @if ($activePartner['is_active'])
                            • {{ $activePartner['active_sessions'] }} Sesi Aktif
                        @else
                            • Sesi PT Selesai
                        @endif
                    </p>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    @if (auth()->user()->isTrainer() && $activePartner['is_active'])
                        <form method="POST"
                              action="{{ route('chat.trainer.akhiri', $activePartner['id']) }}"
                              data-confirm="Akhiri seluruh sesi PT aktif bersama {{ $activePartner['nama'] }}? Chat akan berubah menjadi arsip.">
                            @csrf
                            <button type="submit" class="sketch-btn sketch-btn-orange px-3 py-1.5 text-[11px]">
                                ✓ Akhiri Sesi
                            </button>
                        </form>
                    @else
                        <span class="inline-flex items-center gap-1.5 text-[11px] font-bold {{ $activePartner['is_active'] ? 'text-emerald-400' : 'text-gray-400' }}">
                            <span class="w-2 h-2 rounded-full {{ $activePartner['is_active'] ? 'bg-emerald-400 animate-pulse' : 'bg-gray-400' }}"></span>
                            {{ $activePartner['is_active'] ? 'Realtime' : 'Arsip' }}
                        </span>
                    @endif
                </div>
            </div>

            <div x-ref="chatScroll" data-lenis-prevent class="flex-1 overflow-y-auto overscroll-contain p-4 sm:p-5 space-y-3 bg-[#FFFBF0]">
                <template x-if="messages.length === 0">
                    <div class="py-14 text-center text-sm font-semibold text-gray-500">
                        Belum ada percakapan. Silakan mulai konsultasi jadwal latihan, nutrisi, atau progres TDEE Anda!
                    </div>
                </template>

                <template x-for="m in messages" :key="m.id">
                    <div class="flex" :class="m.is_me ? 'justify-end' : 'justify-start'">
                        <div class="max-w-[82%] sm:max-w-[72%] rounded-2xl border-2 border-[#111111] px-3.5 py-2.5 shadow-[3px_3px_0px_#111111]"
                             :class="m.is_me ? 'bg-[#FFC400] text-[#111111]' : 'bg-white text-[#111111]'">
                            <p class="text-sm whitespace-pre-wrap break-words leading-relaxed" x-text="m.pesan"></p>
                            <span class="block text-[10px] font-semibold mt-1 opacity-70 text-right" x-text="m.waktu"></span>
                        </div>
                    </div>
                </template>
            </div>

            <template x-if="isActive">
                <form @submit.prevent="sendMessage()" class="p-3.5 bg-white border-t-[2.5px] border-[#111111] flex items-center gap-2 shrink-0">
                    <input type="text"
                           x-model="draft"
                           maxlength="1000"
                           placeholder="Tulis pesan konsultasi..."
                           class="sketch-input flex-1 text-sm font-medium">
                    <button type="submit" :disabled="sending || !draft.trim()" class="sketch-btn sketch-btn-orange px-5 py-2.5 text-xs sm:text-sm shrink-0 disabled:opacity-50">
                        <span x-text="sending ? '...' : 'Kirim'"></span>
                    </button>
                </form>
            </template>

            <template x-if="!isActive">
                <div class="p-3.5 bg-[#FFF4CC] border-t-[2.5px] border-[#111111] text-center text-xs font-bold text-[#111111] shrink-0">
                    Sesi PT telah selesai.
                    @if (auth()->user()->isMember())
                        <a href="{{ route('member.trainer.index') }}" class="underline text-[#C25400] ml-1">Pesan sesi baru untuk melanjutkan konsultasi →</a>
                    @else
                        Chat tersimpan sebagai riwayat arsip.
                    @endif
                </div>
            </template>
        </div>
    </div>
@endif
@endsection

@push('scripts')
<script>
    function privateTrainerChat(cfg) {
        return {
            isActive: cfg.isActive,
            messages: cfg.initialMessages || [],
            draft: '',
            sending: false,
            pollHandle: null,

            init() {
                this.$nextTick(() => this.scrollBottom());
                this.pollHandle = setInterval(() => {
                    if (!document.hidden) this.fetchNew();
                }, 3000);
            },

            scrollBottom() {
                const el = this.$refs.chatScroll;
                if (el) el.scrollTop = el.scrollHeight;
            },

            async fetchNew() {
                const lastId = this.messages.length ? this.messages[this.messages.length - 1].id : 0;
                try {
                    const res = await fetch(`${cfg.fetchUrl}?after_id=${lastId}`, {
                        headers: { 'Accept': 'application/json', 'X-Realtime-Poll': '1' }
                    });
                    if (!res.ok) return;
                    const data = await res.json();
                    if (typeof data.is_active === 'boolean') {
                        this.isActive = data.is_active;
                    }
                    if (data.messages && data.messages.length) {
                        const existing = new Set(this.messages.map(m => m.id));
                        data.messages.forEach(m => {
                            if (!existing.has(m.id)) this.messages.push(m);
                        });
                        this.$nextTick(() => this.scrollBottom());
                    }
                } catch (e) {}
            },

            async sendMessage() {
                const text = this.draft.trim();
                if (!text || this.sending || !this.isActive) return;
                this.sending = true;
                try {
                    const res = await fetch(cfg.storeUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': cfg.csrf,
                        },
                        body: JSON.stringify({ pesan: text }),
                    });
                    if (res.ok) {
                        const data = await res.json();
                        if (data.message && !this.messages.some(m => m.id === data.message.id)) {
                            this.messages.push(data.message);
                        }
                        this.draft = '';
                        this.$nextTick(() => this.scrollBottom());
                    }
                } finally {
                    this.sending = false;
                }
            }
        };
    }
</script>
@endpush
