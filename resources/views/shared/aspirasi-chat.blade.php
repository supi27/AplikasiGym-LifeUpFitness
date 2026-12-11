@extends('layouts.dashboard')
@section('title', 'Chat Pengaduan: '.$aspirasi->subjek)
@section('page-title', 'Chat Pengaduan / Masukan')
@section('page-subtitle', $aspirasi->kategori_label.' • '.$aspirasi->subjek)
@section('page-actions')
    <a href="{{ $backUrl }}" class="sketch-btn sketch-btn-white px-4 py-2 text-xs sm:text-sm">← Kembali</a>
@endsection

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-5"
     x-data="aspirasiChatApp({
         isClosed: {{ $isClosed ? 'true' : 'false' }},
         initialMessages: {{ Js::from($initialMessages) }},
         fetchUrl: '{{ route('aspirasi.chat.messages', $aspirasi) }}',
         storeUrl: '{{ route('aspirasi.chat.store', $aspirasi) }}',
         csrf: '{{ csrf_token() }}'
     })">

    {{-- Info Ringkas Pengaduan --}}
    <div class="lg:col-span-4 space-y-4">
        <div class="sketch-card-yellow p-5 space-y-2.5">
            <div class="flex flex-wrap items-center gap-1.5">
                <span class="sketch-badge bg-[#111111] text-[#FFC400]">{{ $aspirasi->kategori_label }}</span>
                <span class="sketch-badge bg-white" x-text="isClosed ? 'Sesi Selesai' : '{{ $aspirasi->status_label }}'"></span>
            </div>
            <h2 class="font-display font-bold text-lg text-[#111111]">{{ $aspirasi->subjek }}</h2>
            <p class="text-xs font-semibold text-[#111111]/85 whitespace-pre-line">{{ $aspirasi->isi }}</p>
            <p class="text-[11px] font-bold text-[#111111]/75 pt-2 border-t border-[#111111]/20">
                Pengirim: {{ $aspirasi->nama_tampil }}<br>
                Dikirim: {{ $aspirasi->created_at->translatedFormat('d M Y, H:i') }} WITA
            </p>
        </div>

        @if (auth()->user()->isAdmin() && ! $isClosed)
            <form method="POST"
                  action="{{ route('aspirasi.chat.akhiri', $aspirasi) }}"
                  data-confirm="Akhiri sesi chat pengaduan ini? Pengguna tidak dapat mengirim pesan lagi setelah sesi ditutup.">
                @csrf
                <button type="submit" class="w-full sketch-btn sketch-btn-orange py-2.5 text-sm">
                    ✓ Akhiri Sesi Pengaduan
                </button>
            </form>
        @endif
    </div>

    {{-- Ruang Chat Pengaduan Realtime --}}
    <div class="lg:col-span-8 sketch-card overflow-hidden flex flex-col h-[calc(100dvh-16.5rem)] min-h-[340px] max-h-[540px]">
        <div class="bg-[#111111] text-[#FFC400] px-4 sm:px-5 py-3 border-b-[2.5px] border-[#FFC400] flex items-center justify-between gap-2 shrink-0">
            <div class="flex items-center gap-2 min-w-0">
                <span class="w-2.5 h-2.5 rounded-full shrink-0" :class="isClosed ? 'bg-gray-400' : 'bg-emerald-400 animate-pulse'"></span>
                <span class="font-display font-bold text-sm truncate">Chat Pengaduan dengan Admin</span>
            </div>
            <span class="text-[11px] font-bold text-white/80 shrink-0" x-text="isClosed ? 'Sesi Ditutup' : 'Realtime'"></span>
        </div>

        <div x-ref="chatScroll" data-lenis-prevent class="flex-1 overflow-y-auto overscroll-contain p-4 sm:p-5 space-y-3 bg-[#FFFBF0]">
            <template x-if="messages.length === 0">
                <div class="py-14 text-center text-sm font-semibold text-gray-500">
                    Belum ada percakapan lanjutan. Mulai chat dengan Admin di bawah ini.
                </div>
            </template>

            <template x-for="m in messages" :key="m.id">
                <div class="flex" :class="m.is_me ? 'justify-end' : 'justify-start'">
                    <div class="max-w-[82%] sm:max-w-[74%] rounded-2xl border-2 border-[#111111] px-3.5 py-2.5 shadow-[3px_3px_0px_#111111]"
                         :class="m.is_me ? 'bg-[#FFC400] text-[#111111]' : (m.role === 'admin' ? 'bg-[#111111] text-white' : 'bg-white text-[#111111]')">
                        <p class="font-display font-bold text-[11px] mb-1 opacity-85" x-text="m.nama"></p>
                        <p class="text-sm whitespace-pre-wrap break-words leading-relaxed" x-text="m.pesan"></p>
                        <span class="block text-[10px] font-semibold mt-1 opacity-70 text-right" x-text="m.waktu"></span>
                    </div>
                </div>
            </template>
        </div>

        <template x-if="!isClosed">
            <form @submit.prevent="sendMessage()" class="p-3.5 bg-white border-t-[2.5px] border-[#111111] flex items-center gap-2 shrink-0">
                <input type="text"
                       x-model="draft"
                       maxlength="1000"
                       placeholder="Tulis balasan pengaduan..."
                       class="sketch-input flex-1 text-sm font-medium">
                <button type="submit" :disabled="sending || !draft.trim()" class="sketch-btn sketch-btn-orange px-5 py-2.5 text-xs sm:text-sm shrink-0 disabled:opacity-50">
                    <span x-text="sending ? '...' : 'Kirim'"></span>
                </button>
            </form>
        </template>

        <template x-if="isClosed">
            <div class="p-3.5 bg-[#FFF4CC] border-t-[2.5px] border-[#111111] text-center text-xs font-bold text-[#111111] shrink-0">
                Sesi chat pengaduan telah diakhiri oleh Admin.
            </div>
        </template>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function aspirasiChatApp(cfg) {
        return {
            isClosed: cfg.isClosed,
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
                    if (typeof data.is_closed === 'boolean') {
                        this.isClosed = data.is_closed;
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
                if (!text || this.sending || this.isClosed) return;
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
