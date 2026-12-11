@extends('layouts.dashboard')
@section('title', 'Forum: '.$jadwal->nama_kelas)
@section('page-title', 'Forum Kelas: '.$jadwal->nama_kelas)
@section('page-subtitle', $jadwal->hari.', '.\Carbon\Carbon::parse($sesiTanggal)->translatedFormat('d M Y').' • '.substr($jadwal->jam_mulai, 0, 5).' – '.substr($jadwal->jam_selesai, 0, 5).' • Trainer: '.($jadwal->trainer?->nama_lengkap ?? '-'))
@section('page-actions')
    <a href="{{ route('forum.kelas.index') }}" class="sketch-btn sketch-btn-white px-4 py-2 text-xs sm:text-sm">← Daftar Forum</a>
@endsection

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-5"
     x-data="forumKelasChat({
         initialMessages: {{ Js::from($initialMessages) }},
         fetchUrl: '{{ route('forum.kelas.messages', $jadwal) }}',
         storeUrl: '{{ route('forum.kelas.store', $jadwal) }}',
         deleteBaseUrl: '{{ url('/forum-kelas/'.$jadwal->id.'/messages') }}',
         csrf: '{{ csrf_token() }}'
     })">

    {{-- Kolom Kiri: Ruang Diskusi Realtime --}}
    <div class="lg:col-span-8 sketch-card overflow-hidden flex flex-col h-[calc(100dvh-16.5rem)] min-h-[340px] max-h-[540px]">
        <div class="bg-[#111111] text-[#FFC400] px-5 py-3 border-b-[2.5px] border-[#FFC400] flex items-center justify-between shrink-0">
            <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse"></span>
                <span class="font-display font-bold text-sm">Diskusi Kelas (Realtime)</span>
            </div>
            <span class="text-xs font-bold text-white/80" x-text="messages.length + ' pesan'"></span>
        </div>

        <div x-ref="chatScroll" data-lenis-prevent class="flex-1 overflow-y-auto overscroll-contain p-4 sm:p-5 space-y-3 bg-[#FFFBF0]">
            <template x-if="messages.length === 0">
                <div class="py-16 text-center text-sm font-semibold text-gray-500">
                    Belum ada pesan di forum kelas ini. Mulailah menyapa Trainer &amp; teman sekelas Anda!
                </div>
            </template>

            <template x-for="m in messages" :key="m.id">
                <div class="flex" :class="m.is_me ? 'justify-end' : 'justify-start'">
                    <div class="max-w-[85%] sm:max-w-[75%] rounded-2xl border-2 border-[#111111] px-3.5 py-2.5 shadow-[3px_3px_0px_#111111]"
                         :class="m.is_me ? 'bg-[#FFC400] text-[#111111]' : (m.role === 'trainer' ? 'bg-[#111111] text-white' : 'bg-white text-[#111111]')">
                        <div class="flex items-center justify-between gap-3 mb-1">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="font-display font-bold text-xs" x-text="m.nama"></span>
                                <span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold uppercase border"
                                      :class="m.role === 'trainer' ? 'bg-[#FF7A00] text-[#111111] border-[#111111]' : (m.role === 'admin' ? 'bg-[#FFC400] text-[#111111] border-[#111111]' : 'bg-[#FFF4CC] text-[#111111] border-[#111111]')"
                                      x-text="m.role"></span>
                            </div>
                            <template x-if="m.can_delete">
                                <button type="button" @click="deleteMessage(m.id)" title="Hapus pesan"
                                        class="text-[10px] font-extrabold opacity-70 hover:opacity-100 cursor-pointer">✕</button>
                            </template>
                        </div>
                        <p class="text-sm whitespace-pre-wrap break-words leading-relaxed" x-text="m.pesan"></p>
                        <span class="block text-[10px] font-semibold mt-1 opacity-75 text-right" x-text="m.waktu"></span>
                    </div>
                </div>
            </template>
        </div>

        @if ($canPost)
            <form @submit.prevent="sendMessage()" class="p-3.5 bg-white border-t-[2.5px] border-[#111111] flex items-center gap-2">
                <input type="text"
                       x-model="draft"
                       maxlength="1000"
                       placeholder="Tulis pesan untuk forum kelas..."
                       class="sketch-input flex-1 text-sm font-medium">
                <button type="submit" :disabled="sending || !draft.trim()" class="sketch-btn sketch-btn-orange px-5 py-2.5 text-xs sm:text-sm shrink-0 disabled:opacity-50">
                    <span x-text="sending ? '...' : 'Kirim'"></span>
                </button>
            </form>
        @else
            <div class="p-3.5 bg-[#FFF4CC] border-t-[2.5px] border-[#111111] text-xs font-bold text-[#111111] text-center">
                📖 Sesi kelas telah berakhir. Forum dalam mode <strong>Baca Saja (Read-Only)</strong>
                @if ($readOnlyUntil)
                    hingga {{ $readOnlyUntil->timezone('Asia/Makassar')->translatedFormat('d M Y, H:i') }} WITA.
                @endif
                Pesan forum otomatis terhapus 48 jam setelah kelas selesai.
            </div>
        @endif
    </div>

    {{-- Kolom Kanan: Info Pengampu & Daftar Peserta --}}
    <div class="lg:col-span-4 space-y-4">
        <div class="sketch-card-yellow p-4 space-y-2">
            <p class="text-[11px] font-extrabold uppercase tracking-wider text-[#111111]/80">Trainer Pengampu</p>
            <p class="font-display font-bold text-lg text-[#111111]">{{ $jadwal->trainer?->nama_lengkap ?? '-' }}</p>
            <p class="text-xs font-bold text-[#111111]/80">{{ $jadwal->trainer?->username ?? '' }} • {{ $jadwal->trainer?->spesialisasi ?? 'Personal Trainer' }}</p>
        </div>

        <div class="sketch-card p-4 space-y-3 flex flex-col max-h-[calc(100dvh-23rem)]">
            <div class="flex items-center justify-between shrink-0">
                <h3 class="font-display font-bold text-sm text-[#111111]">Peserta Kelas</h3>
                <span class="sketch-badge bg-[#FFF4CC] text-[11px]">{{ $jadwal->peserta->count() }} / {{ $jadwal->kapasitas }}</span>
            </div>
            <div data-lenis-prevent class="overflow-y-auto overscroll-contain divide-y divide-gray-200 flex-1">
                @forelse ($jadwal->peserta as $p)
                    <div class="py-2 flex items-center justify-between gap-2 text-xs">
                        <span class="font-bold text-[#111111] truncate">{{ $p->member?->nama_lengkap ?? '-' }}</span>
                        <span class="font-extrabold text-[#C25400] shrink-0">{{ $p->member?->username ?? '' }}</span>
                    </div>
                @empty
                    <p class="py-4 text-center text-xs text-gray-500">Belum ada member terdaftar.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function forumKelasChat(cfg) {
        return {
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
                if (!text || this.sending) return;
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
            },

            deleteMessage(id) {
                window.appConfirm('Hapus pesan ini dari forum?', async () => {
                    const res = await fetch(`${cfg.deleteBaseUrl}/${id}`, {
                        method: 'DELETE',
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': cfg.csrf },
                    });
                    if (res.ok) {
                        this.messages = this.messages.filter(m => m.id !== id);
                    }
                }, 'Hapus Pesan Forum');
            }
        };
    }
</script>
@endpush
