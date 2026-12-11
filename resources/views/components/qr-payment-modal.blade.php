{{-- Reusable QRIS Payment Modal untuk Member (Perpanjangan Paket, Sesi Trainer, Kelas) --}}
<div x-data="memberQrModal()"
     x-on:open-qr-modal.window="openModal($event.detail)"
     x-show="open"
     x-cloak
     data-lenis-prevent
     class="fixed inset-0 z-[70] flex items-center justify-center bg-black/65 backdrop-blur-xs p-3 sm:p-4">
    <div class="sketch-modal w-full max-w-md max-h-[85dvh] flex flex-col overflow-hidden" @click.away="closeModal()">
        <div class="bg-[#FFC400] px-4 py-3 border-b-[2.5px] border-[#111111] flex items-center justify-between shrink-0">
            <h3 class="font-display font-bold text-base sm:text-lg text-[#111111]">Pembayaran QRIS</h3>
            <button type="button"
                    @click="closeModal()"
                    title="Tutup"
                    class="w-8 h-8 rounded-xl bg-white/85 hover:bg-[#111111] hover:text-[#FFC400] text-[#111111] border-2 border-[#111111] flex items-center justify-center transition shrink-0 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <div class="p-4 sm:p-5 text-center space-y-3 overflow-y-auto" data-lenis-prevent>
            <div>
                <p class="text-sm font-bold text-gray-700" x-text="label"></p>
                <p class="font-display font-bold text-2xl text-[#111111] mt-0.5" x-text="nominalFormatted"></p>
            </div>

            <template x-if="status === 'pending'">
                <div class="space-y-3">
                    <div class="inline-block p-3 bg-white border-[2.5px] border-[#111111] rounded-2xl shadow-[4px_4px_0px_#FFC400]">
                        <canvas id="member-qr-canvas" class="mx-auto"></canvas>
                    </div>
                    <div>
                        <button type="button"
                                @click="downloadQr()"
                                class="sketch-btn sketch-btn-white px-4 py-1.5 text-xs inline-flex items-center gap-1.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5m0 0l5-5m-5 5V3"/>
                            </svg>
                            Unduh QRIS (PNG)
                        </button>
                    </div>
                    <p class="text-xs font-semibold text-gray-600">Pindai QRIS dengan aplikasi bank atau e-wallet Anda (batas waktu 30 menit).</p>
                    <div class="flex flex-wrap items-center justify-center gap-2">
                        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#FFF4CC] border-2 border-[#111111] text-xs font-bold">
                            <span class="w-2 h-2 rounded-full bg-[#FF7A00] animate-ping"></span>
                            Menunggu pembayaran...
                        </div>
                        <div x-show="countdownText" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#111111] text-[#FFC400] border-2 border-[#111111] text-xs font-display font-bold tabular-nums">
                            <span>⏱</span>
                            <span x-text="countdownText"></span>
                        </div>
                    </div>

                    {{-- Sandbox Simulator Controls --}}
                    <div class="pt-3 border-t-2 border-dashed border-gray-300 space-y-2">
                        <p class="text-[11px] font-extrabold uppercase tracking-wider text-gray-500">Mode Sandbox Payment Gateway</p>
                        <div class="flex flex-wrap gap-2 justify-center">
                            <button type="button" @click="simulate('settlement')" :disabled="busy" class="sketch-btn sketch-btn-yellow px-3.5 py-2 text-xs">
                                Simulasi Bayar Berhasil
                            </button>
                            <button type="button" @click="cancelTransaction()" :disabled="busy" class="sketch-btn sketch-btn-white px-3.5 py-2 text-xs text-[#C25400]">
                                Batalkan Pembayaran (Gagal)
                            </button>
                        </div>
                    </div>
                </div>
            </template>

            <template x-if="status === 'berhasil'">
                <div class="py-4 space-y-3">
                    <div class="w-16 h-16 mx-auto rounded-full bg-[#FFC400] border-[3px] border-[#111111] flex items-center justify-center">
                        <svg class="w-9 h-9 text-[#111111]" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    </div>
                    <h4 class="font-display font-bold text-xl text-[#111111]">Pembayaran Berhasil!</h4>
                    <p class="text-sm text-gray-700">Status telah diperbarui secara realtime.</p>
                    <button type="button" @click="window.location.reload()" class="sketch-btn sketch-btn-orange px-6 py-2.5 text-sm">
                        Selesai &amp; Muat Data Terbaru
                    </button>
                </div>
            </template>

            <template x-if="status === 'gagal' || status === 'kedaluwarsa'">
                <div class="py-4 space-y-3">
                    <div class="w-16 h-16 mx-auto rounded-full bg-[#FFF4CC] border-[3px] border-[#C25400] flex items-center justify-center text-[#C25400] font-display font-bold text-3xl">!</div>
                    <h4 class="font-display font-bold text-xl text-[#C25400]">Pembayaran Gagal / Kedaluwarsa</h4>
                    <p class="text-sm text-gray-700">Silakan coba bayar ulang atau batalkan pengajuan Anda.</p>
                    <button type="button" @click="window.location.reload()" class="sketch-btn sketch-btn-white px-5 py-2 text-sm">
                        Tutup
                    </button>
                </div>
            </template>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function memberQrModal() {
        return {
            open: false,
            orderId: '',
            label: '',
            nominalFormatted: '',
            statusUrl: '',
            cancelUrl: '',
            simulateUrl: '',
            status: 'pending',
            pollTimer: null,
            countdownTimer: null,
            expiresAtMs: 0,
            countdownText: '',
            busy: false,

            openModal(data) {
                this.open = true;
                this.orderId = data.order_id;
                this.label = data.label;
                this.nominalFormatted = data.nominal_formatted;
                this.statusUrl = data.status_url;
                this.cancelUrl = data.cancel_url || '';
                this.simulateUrl = data.simulate_url;
                this.status = 'pending';
                this.busy = false;
                this.expiresAtMs = data.expires_at ? Date.parse(data.expires_at) : (Date.now() + 30 * 60 * 1000);

                this.$nextTick(() => {
                    window.renderQrCanvas('member-qr-canvas', data.qr_payload);
                });

                clearInterval(this.pollTimer);
                clearInterval(this.countdownTimer);
                this.updateCountdown();
                this.countdownTimer = setInterval(() => this.updateCountdown(), 1000);
                this.pollTimer = setInterval(() => this.checkStatus(), 2500);
            },

            updateCountdown() {
                const remainSec = Math.max(0, Math.floor((this.expiresAtMs - Date.now()) / 1000));
                const mm = String(Math.floor(remainSec / 60)).padStart(2, '0');
                const ss = String(remainSec % 60).padStart(2, '0');
                this.countdownText = `${mm}:${ss}`;
                if (remainSec <= 0 && this.status === 'pending') {
                    clearInterval(this.countdownTimer);
                    this.checkStatus();
                }
            },

            closeModal() {
                clearInterval(this.pollTimer);
                clearInterval(this.countdownTimer);
                this.open = false;
            },

            downloadQr() {
                window.downloadQrCanvas('member-qr-canvas', {
                    label: this.label,
                    nominal: this.nominalFormatted,
                    orderId: this.orderId,
                });
            },

            async checkStatus() {
                if (!this.statusUrl || this.status !== 'pending') return;
                try {
                    const res = await fetch(this.statusUrl, {
                        headers: { 'Accept': 'application/json', 'X-Realtime-Poll': '1' }
                    });
                    if (!res.ok) return;
                    const data = await res.json();
                    if (data.status && data.status !== 'pending') {
                        this.status = data.status;
                        clearInterval(this.pollTimer);
                    }
                } catch (e) {}
            },

            async cancelTransaction() {
                this.busy = true;
                try {
                    if (this.cancelUrl) {
                        await fetch(this.cancelUrl, {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            },
                        });
                    }
                    await this.checkStatus();
                } finally {
                    this.busy = false;
                }
            },

            async simulate(simStatus) {
                this.busy = true;
                try {
                    await fetch(this.simulateUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        },
                        body: JSON.stringify({ order_id: this.orderId, status: simStatus })
                    });
                    await this.checkStatus();
                } finally {
                    this.busy = false;
                }
            }
        };
    }
</script>
@endpush
