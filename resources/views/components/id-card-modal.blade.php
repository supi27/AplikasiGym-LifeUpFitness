{{-- Modal Preview & Cetak Kartu Identitas (Global untuk Admin, Trainer, Member) --}}
<div x-data="idCardPreviewModal()"
     x-on:open-id-card.window="openCard($event.detail)"
     x-show="open"
     x-cloak
     data-lenis-prevent
     class="fixed inset-0 z-50 flex items-center justify-center bg-black/65 backdrop-blur-xs p-4"
     @keydown.escape.window="open = false">
    <div class="sketch-modal w-full max-w-lg overflow-hidden" @click.away="open = false">
        <div class="bg-[#FFC400] px-5 py-3.5 border-b-[2.5px] border-[#111111] flex items-center justify-between">
            <h3 class="font-display font-bold text-lg text-[#111111]">Kartu Identitas Lifeup Fitness</h3>
            <button type="button" @click="open = false" class="font-bold text-2xl leading-none cursor-pointer">&times;</button>
        </div>

        <div class="p-6 space-y-5">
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
                    <div class="w-20 h-20 rounded-xl border-[2.5px] border-[#111111] bg-white overflow-hidden flex items-center justify-center shrink-0">
                        <template x-if="card.foto">
                            <img :src="card.foto" :alt="card.nama_lengkap" class="w-full h-full object-cover">
                        </template>
                        <template x-if="!card.foto">
                            <span class="font-display font-bold text-3xl text-[#111111]" x-text="(card.nama_lengkap || 'L').charAt(0).toUpperCase()"></span>
                        </template>
                    </div>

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
                <button type="button" @click="open = false" class="sketch-btn sketch-btn-white px-4 py-2 text-sm">Tutup</button>
                <a :href="card.print_url" target="_blank" class="sketch-btn sketch-btn-orange px-5 py-2 text-sm">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                    </svg>
                    Cetak Kartu (PDF)
                </a>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function idCardPreviewModal() {
        return {
            open: false,
            card: {},
            openCard(data) {
                this.card = data || {};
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
