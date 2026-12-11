{{-- Modal Preview & Cetak Kartu Identitas (Global untuk Admin, Trainer, Member) --}}
<div x-data="idCardPreviewModal()"
     x-on:open-id-card.window="openCard($event.detail)"
     x-show="open"
     x-cloak
     data-lenis-prevent
     class="fixed inset-0 z-[70] flex items-center justify-center bg-black/65 backdrop-blur-xs p-4"
     @keydown.escape.window="if (photoZoom) { photoZoom = false } else if (open) { open = false }">
    <div class="sketch-modal w-full max-w-lg max-h-[88dvh] flex flex-col overflow-hidden" @click.away="if (!photoZoom) open = false">
        <div class="bg-[#FFC400] px-5 py-3.5 border-b-[2.5px] border-[#111111] flex items-center justify-between shrink-0">
            <h3 class="font-display font-bold text-lg text-[#111111]">Kartu Identitas Lifeup Fitness</h3>
            <button type="button"
                    @click="photoZoom = false; open = false"
                    title="Tutup"
                    class="w-8 h-8 rounded-xl bg-white/85 hover:bg-[#111111] hover:text-[#FFC400] text-[#111111] border-2 border-[#111111] flex items-center justify-center transition shrink-0 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <div class="p-5 sm:p-6 space-y-5 overflow-y-auto" data-lenis-prevent>
            {{-- Visual Card Preview --}}
            <div class="rounded-2xl border-[3px] border-[#111111] bg-[#FFC400] shadow-[6px_6px_0px_#111111] overflow-hidden">
                {{-- Card Header --}}
                <div class="bg-[#111111] text-[#FFC400] px-4 py-3 border-b-[3px] border-[#FF7A00] flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <div class="w-9 h-9 rounded-lg bg-[#FFFBF0] border-2 border-[#FFC400] overflow-hidden flex items-center justify-center shrink-0">
                            <img src="{{ asset('images/logo-lifeup-fitness.png') }}" alt="Lifeup Fitness" class="w-full h-full object-cover">
                        </div>
                        <div class="leading-tight">
                            <span class="font-display font-bold text-sm tracking-wide block">LIFEUP FITNESS</span>
                            <span class="text-[10px] text-white/80 font-semibold block">KARTU IDENTITAS RESMI</span>
                        </div>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-full bg-[#FFC400] text-[#111111] font-extrabold text-[10px] uppercase tracking-wider" x-text="card.role"></span>
                </div>

                {{-- Card Body --}}
                <div class="p-4 flex flex-col sm:flex-row items-center sm:items-start gap-4">
                    <button type="button"
                            @click="if (card.foto) photoZoom = true"
                            :title="card.foto ? 'Klik untuk melihat foto profil lebih besar' : ''"
                            :class="card.foto ? 'cursor-zoom-in group hover:scale-105 transition-transform' : 'cursor-default'"
                            class="relative w-20 h-20 rounded-xl border-[2.5px] border-[#111111] bg-white overflow-hidden flex items-center justify-center shrink-0 p-0">
                        <template x-if="card.foto">
                            <img :src="card.foto" :alt="card.nama_lengkap" class="w-full h-full object-cover">
                        </template>
                        <template x-if="card.foto">
                            <span class="absolute inset-0 bg-black/0 group-hover:bg-black/30 transition-colors flex items-center justify-center">
                                <svg class="w-6 h-6 text-white opacity-0 group-hover:opacity-100 transition-opacity drop-shadow" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0zM11 8v6m-3-3h6"/>
                                </svg>
                            </span>
                        </template>
                        <template x-if="!card.foto">
                            <span class="font-display font-bold text-3xl text-[#111111]" x-text="(card.nama_lengkap || 'L').charAt(0).toUpperCase()"></span>
                        </template>
                    </button>

                    <div class="flex-1 text-center sm:text-left min-w-0">
                        <span class="inline-block px-2.5 py-0.5 rounded-md bg-[#111111] text-[#FFC400] font-display font-bold text-xs tracking-wider" x-text="card.username"></span>
                        <h4 class="font-display font-bold text-lg text-[#111111] mt-1 truncate" x-text="card.nama_lengkap"></h4>
                        <p class="text-xs font-bold text-[#111111]/85 mt-0.5" x-text="card.jenis_kelamin + ' • ' + card.no_hp"></p>

                        <div class="mt-2 pt-2 border-t border-dashed border-[#111111]/40 text-xs font-bold text-[#111111] space-y-0.5">
                            <p x-show="card.info_1" x-text="card.info_1"></p>
                            <p x-show="card.info_2" x-text="card.info_2"></p>
                        </div>
                    </div>

                    <div class="p-1.5 bg-white rounded-lg border-2 border-[#111111] shrink-0">
                        <canvas id="id-card-qr-canvas" class="w-16 h-16"></canvas>
                    </div>
                </div>
            </div>

            {{-- Action Buttons --}}
            <div class="flex items-center justify-end gap-2.5">
                <button type="button" @click="photoZoom = false; open = false" class="sketch-btn sketch-btn-white px-4 py-2 text-sm">Tutup</button>
                <a :href="card.print_url" target="_blank" class="sketch-btn sketch-btn-orange px-5 py-2 text-sm">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                    </svg>
                    Cetak Kartu (PDF)
                </a>
            </div>
        </div>
    </div>

    {{-- Lightbox Preview Foto Profil ala Instagram --}}
    <div x-show="photoZoom"
         x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @click="photoZoom = false"
         class="fixed inset-0 z-[90] flex flex-col items-center justify-center bg-black/85 backdrop-blur-md p-6 cursor-zoom-out">
        <button type="button"
                @click.stop="photoZoom = false"
                title="Tutup pratinjau"
                class="absolute top-5 right-5 w-10 h-10 rounded-full bg-white/15 hover:bg-[#FFC400] hover:text-[#111111] text-white border-2 border-white/40 flex items-center justify-center transition cursor-pointer">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>

        <div @click.stop
             x-show="photoZoom"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-75"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-75"
             class="flex flex-col items-center gap-4 cursor-default">
            <div class="w-64 h-64 sm:w-80 sm:h-80 rounded-full border-4 border-[#FFC400] shadow-[0_0_40px_rgba(255,196,0,0.35)] overflow-hidden bg-[#111111]">
                <img :src="card.foto" :alt="card.nama_lengkap" class="w-full h-full object-cover">
            </div>
            <div class="text-center">
                <p class="font-display font-bold text-lg text-white" x-text="card.nama_lengkap"></p>
                <span class="inline-block mt-1 px-3 py-0.5 rounded-full bg-[#FFC400] text-[#111111] font-display font-bold text-xs tracking-wider" x-text="card.username + ' • ' + (card.role || '')"></span>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function idCardPreviewModal() {
        return {
            open: false,
            photoZoom: false,
            card: {},
            openCard(data) {
                this.card = data || {};
                this.photoZoom = false;
                this.open = true;
                this.$nextTick(() => {
                    const canvas = document.getElementById('id-card-qr-canvas');
                    if (canvas && window.QRCode && this.card.username) {
                        window.QRCode.toCanvas(canvas, `LIFEUP:${this.card.username}:${this.card.role}`, {
                            width: 72,
                            margin: 1,
                            color: { dark: '#111111', light: '#FFFFFF' },
                        });
                    }
                });
            }
        };
    }
</script>
@endpush
