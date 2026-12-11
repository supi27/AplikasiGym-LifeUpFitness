@extends('layouts.dashboard')
@section('title', 'Pemesanan Trainer')
@section('page-title', 'Pemesanan Personal Trainer')
@section('page-subtitle', 'Ajukan sesi ke trainer pilihan Anda. Setelah dikonfirmasi trainer, bayar via QRIS.')
@section('page-actions')
    <a href="{{ route('member.trainer.cetak') }}" target="_blank" class="sketch-btn sketch-btn-white px-3.5 py-2 text-xs sm:text-sm">
        Cetak Riwayat (PDF)
    </a>
    <button type="button" @click="$dispatch('open-create-modal')" class="sketch-btn sketch-btn-orange px-4 py-2 text-xs sm:text-sm">
        + Ajukan Sesi Trainer
    </button>
@endsection

@section('content')
<div class="space-y-6" x-data="pemesananTrainer()" @open-create-modal.window="formModal = true">

    {{-- Daftar Trainer --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        @foreach ($trainers as $t)
            <div class="sketch-card p-4 flex items-center justify-between gap-3 gsap-reveal">
                <div>
                    <h3 class="font-display font-bold text-base text-[#111111]">{{ $t->nama_lengkap }}</h3>
                    <p class="text-xs text-gray-600">{{ $t->spesialisasi ?: 'Personal Trainer' }}</p>
                    <p class="text-sm font-extrabold text-[#C25400] mt-1">Rp {{ number_format((float) $t->tarif_sesi, 0, ',', '.') }} / sesi</p>
                </div>
                <button type="button" @click="selectedTrainer = '{{ $t->id }}'; formModal = true" class="sketch-btn sketch-btn-yellow px-3 py-1.5 text-xs shrink-0">Pilih</button>
            </div>
        @endforeach
    </div>

    {{-- Daftar Pengajuan Member --}}
    <div class="sketch-card p-5 gsap-reveal">
        <h2 class="font-display font-bold text-lg mb-4">Riwayat Pengajuan Sesi Anda</h2>
        <div class="space-y-3">
            @forelse ($pengajuans as $p)
                <div class="p-4 rounded-2xl bg-[#FFFBF0] border-2 border-[#111111] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-display font-bold text-base text-[#111111]">{{ $p->trainer?->nama_lengkap ?? '-' }}</span>
                            @php
                                $badgeClass = match($p->status) {
                                    'sukses' => 'bg-[#FFC400]',
                                    'menunggu_konfirmasi' => 'bg-[#FFF4CC]',
                                    'menunggu_pembayaran' => 'bg-blue-100',
                                    'pending' => 'bg-orange-200',
                                    default => 'bg-gray-200',
                                };
                            @endphp
                            <span class="sketch-badge {{ $badgeClass }}">{{ $p->status_label }}</span>
                        </div>
                        <p class="text-xs font-bold text-gray-700 mt-1">
                            {{ $p->tanggal_sesi->translatedFormat('d M Y') }} • Jam {{ substr($p->jam_mulai, 0, 5) }} • <strong>{{ $p->jumlah_sesi ?? 1 }} Sesi</strong> • Total: Rp {{ number_format((float) $p->harga, 0, ',', '.') }}
                        </p>
                        @if ($p->catatan)
                            <p class="text-xs text-gray-600 mt-0.5">Catatan: {{ $p->catatan }}</p>
                        @endif
                        @if ($p->status === 'ditolak' && $p->alasan_penolakan)
                            <p class="text-xs font-bold text-[#C25400] mt-0.5">Alasan ditolak: {{ $p->alasan_penolakan }}</p>
                        @endif
                    </div>

                    <div class="flex flex-wrap gap-2 shrink-0">
                        @if ($p->status === 'menunggu_pembayaran')
                            <button type="button" @click="bayarSesi('{{ route('member.trainer.bayar', $p) }}')" :disabled="busy" class="sketch-btn sketch-btn-orange px-4 py-2 text-xs">
                                Bayar QR Sekarang
                            </button>
                            <form method="POST" action="{{ route('member.trainer.batalkan', $p) }}" data-confirm="Batalkan pengajuan sesi ini?">
                                @csrf
                                <button type="submit" class="sketch-btn sketch-btn-white px-3.5 py-2 text-xs text-[#C25400]">Batalkan</button>
                            </form>
                        @elseif ($p->status === 'pending')
                            <button type="button" @click="bayarSesi('{{ route('member.trainer.bayar', $p) }}')" :disabled="busy" class="sketch-btn sketch-btn-yellow px-4 py-2 text-xs">
                                Bayar Ulang (QR)
                            </button>
                            <form method="POST" action="{{ route('member.trainer.batalkan', $p) }}" data-confirm="Batalkan pengajuan sesi ini?">
                                @csrf
                                <button type="submit" class="sketch-btn sketch-btn-white px-3.5 py-2 text-xs text-[#C25400]">Batalkan Pengajuan</button>
                            </form>
                        @elseif ($p->status === 'menunggu_konfirmasi')
                            <form method="POST" action="{{ route('member.trainer.batalkan', $p) }}" data-confirm="Batalkan pengajuan sesi ini?">
                                @csrf
                                <button type="submit" class="sketch-btn sketch-btn-white px-3.5 py-2 text-xs text-[#C25400]">Batalkan</button>
                            </form>
                        @elseif ($p->status === 'sukses')
                            <a href="{{ route('chat.trainer.index', ['partner' => $p->trainer_id]) }}" class="sketch-btn sketch-btn-yellow px-4 py-2 text-xs">
                                💬 Chat Konsultasi
                            </a>
                        @elseif ($p->status === 'selesai')
                            <a href="{{ route('chat.trainer.index', ['partner' => $p->trainer_id]) }}" class="sketch-btn sketch-btn-white px-4 py-2 text-xs">
                                Riwayat Chat
                            </a>
                        @endif
                    </div>
                </div>
            @empty
                <p class="text-sm text-gray-600 text-center py-6">Anda belum memiliki pengajuan sesi trainer.</p>
            @endforelse
        </div>
    </div>

    {{-- Modal Form Pengajuan Sesi --}}
    <div x-show="formModal"
         x-cloak
         x-transition.opacity.duration.150ms
         @keydown.escape.window="formModal = false"
         class="fixed inset-0 z-[70] flex items-center justify-center bg-black/60 backdrop-blur-xs p-3 sm:p-4">
        <div class="sketch-modal w-full max-w-md max-h-[82dvh] flex flex-col overflow-hidden" @click.away="formModal = false">
            <div class="bg-[#FFC400] px-4 py-3 border-b-[2.5px] border-[#111111] flex items-center justify-between shrink-0">
                <h3 class="font-display font-bold text-base sm:text-lg text-[#111111]">Ajukan Sesi Trainer</h3>
                <button type="button"
                        @click="formModal = false"
                        title="Tutup"
                        class="w-8 h-8 rounded-xl bg-white/85 hover:bg-[#111111] hover:text-[#FFC400] text-[#111111] border-2 border-[#111111] flex items-center justify-center transition shrink-0 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form method="POST" action="{{ route('member.trainer.store') }}" class="flex flex-col flex-1 min-h-0">
                @csrf
                <div class="p-4 space-y-2.5 overflow-y-auto flex-1 min-h-0" data-lenis-prevent>
                    <div>
                        <label class="block text-[11px] font-extrabold uppercase mb-1">Pilih Trainer</label>
                        <select name="trainer_id" x-model="selectedTrainer" required class="sketch-input py-1.5 text-sm">
                            <option value="">-- Pilih Trainer --</option>
                            @foreach ($trainers as $t)
                                <option value="{{ $t->id }}" data-tarif="{{ (float) $t->tarif_sesi }}">{{ $t->nama_lengkap }} — Rp {{ number_format((float) $t->tarif_sesi, 0, ',', '.') }} / sesi</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-extrabold uppercase mb-1">Jumlah Sesi</label>
                        <div class="flex flex-wrap items-center gap-1.5 mb-1.5">
                            @foreach ([1, 2, 4, 8, 12] as $presetSesi)
                                <button type="button"
                                        @click="jumlahSesi = {{ $presetSesi }}"
                                        :class="Number(jumlahSesi) === {{ $presetSesi }} ? 'bg-[#111111] text-[#FFC400]' : 'bg-[#FFF4CC] text-[#111111] hover:bg-[#FFC400]'"
                                        class="px-2 py-0.5 rounded-lg border-2 border-[#111111] text-[11px] font-extrabold transition cursor-pointer">
                                    {{ $presetSesi }} Sesi
                                </button>
                            @endforeach
                        </div>
                        <input type="number" name="jumlah_sesi" x-model="jumlahSesi" min="1" max="30" required placeholder="1" class="sketch-input py-1.5 text-sm font-bold">
                    </div>
                    <div class="px-3 py-2 rounded-xl bg-[#FFF4CC] border-2 border-[#111111] flex items-center justify-between gap-2 text-xs font-bold"
                         x-show="selectedTarif > 0" x-cloak>
                        <span>Total (<span x-text="safeJumlahSesi"></span> sesi × Rp <span x-text="formatRp(selectedTarif)"></span>)</span>
                        <span class="font-display font-bold text-sm sm:text-base text-[#111111] shrink-0">Rp <span x-text="formatRp(totalHarga)"></span></span>
                    </div>
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="block text-[11px] font-extrabold uppercase mb-1">Tanggal Sesi</label>
                            <input type="date" name="tanggal_sesi" min="{{ date('Y-m-d') }}" value="{{ date('Y-m-d') }}" required class="sketch-input py-1.5 text-sm">
                        </div>
                        <div>
                            <label class="block text-[11px] font-extrabold uppercase mb-1">Jam Mulai</label>
                            <input type="time" name="jam_mulai" value="17:00" required class="sketch-input py-1.5 text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="block text-[11px] font-extrabold uppercase mb-1">Catatan (Opsional)</label>
                        <textarea name="catatan" rows="2" placeholder="Contoh: Fokus latihan upper body & koreksi postur" class="sketch-input py-1.5 text-sm"></textarea>
                    </div>
                </div>
                <div class="px-4 py-3 border-t-2 border-[#111111] bg-[#FFFBF0] flex items-center justify-end gap-2 shrink-0">
                    <button type="button" @click="formModal = false" class="sketch-btn sketch-btn-white px-4 py-1.5 text-xs sm:text-sm">Batal</button>
                    <button type="submit" class="sketch-btn sketch-btn-orange px-5 py-1.5 text-xs sm:text-sm">Kirim Pengajuan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function pemesananTrainer() {
        return {
            formModal: false,
            selectedTrainer: '',
            jumlahSesi: 1,
            tarifMap: {
                @foreach ($trainers as $t)
                    '{{ $t->id }}': {{ (float) $t->tarif_sesi }},
                @endforeach
            },
            busy: false,
            get selectedTarif() {
                return Number(this.tarifMap[String(this.selectedTrainer)] || 0);
            },
            get safeJumlahSesi() {
                const n = parseInt(this.jumlahSesi, 10);
                return n > 0 ? Math.min(30, n) : 1;
            },
            get totalHarga() {
                return this.selectedTarif * this.safeJumlahSesi;
            },
            formatRp(val) {
                return new Intl.NumberFormat('id-ID').format(Math.round(val || 0));
            },
            async bayarSesi(url) {
                this.busy = true;
                try {
                    const res = await fetch(url, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        }
                    });
                    const data = await res.json();
                    if (res.ok && data.ok) {
                        window.dispatchEvent(new CustomEvent('open-qr-modal', { detail: data }));
                    } else {
                        window.appAlert(data.message || 'Gagal membuka QR pembayaran.');
                    }
                } finally {
                    this.busy = false;
                }
            }
        };
    }
</script>
@endpush
