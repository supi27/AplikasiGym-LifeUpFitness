@extends('layouts.dashboard')
@section('title', 'Paket Gym')
@section('page-title', 'Paket Gym & Perpanjangan')
@section('page-subtitle', 'Pilih paket lalu bayar menggunakan QRIS. Masa aktif diperpanjang otomatis secara realtime.')
@section('page-actions')
    <span class="sketch-badge bg-[#FFC400] px-3.5 py-1.5 text-xs sm:text-sm">
        Sisa Aktif: {{ $member->sisa_hari }} Hari ({{ $member->tanggal_berakhir->translatedFormat('d M Y') }})
    </span>
@endsection

@section('content')
<div class="space-y-6" x-data="paketPerpanjangan()">

    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        @forelse ($pakets as $paket)
            <div class="sketch-card sketch-card-hover p-6 flex flex-col justify-between gap-4 gsap-reveal">
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="sketch-badge bg-[#FFF4CC]">{{ $paket->durasi_hari }} Hari</span>
                        @if ($member->paket_id === $paket->id)
                            <span class="sketch-badge bg-[#111111] text-[#FFC400]">Paket Anda</span>
                        @endif
                    </div>
                    <h3 class="font-display font-bold text-xl text-[#111111] mt-3">{{ $paket->nama_paket }}</h3>
                    <p class="font-display font-bold text-3xl text-[#111111] mt-2">Rp {{ number_format((float) $paket->harga, 0, ',', '.') }}</p>
                    <p class="text-sm text-gray-700 mt-3">{{ $paket->deskripsi ?: 'Akses penuh fasilitas Lifeup Fitness.' }}</p>

                    <div class="mt-4 pt-3 border-t border-dashed border-gray-300">
                        <p class="text-[11px] font-extrabold uppercase tracking-wider text-gray-700 mb-2">
                            Kelas yang Bisa Diikuti ({{ $paket->jadwalKelas->count() }})
                        </p>
                        @if ($paket->jadwalKelas->isNotEmpty())
                            <div class="flex flex-wrap gap-1.5">
                                @foreach ($paket->jadwalKelas as $k)
                                    <a href="{{ route('member.jadwal.index') }}"
                                       title="Lihat {{ $k->nama_kelas }} di Jadwal Kelas"
                                       class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-[#FFF4CC] border-[1.5px] border-[#111111] text-[11px] font-bold text-[#111111] hover:bg-[#FFC400] transition-colors">
                                        <span>✓</span>
                                        <span>{{ $k->nama_kelas }}</span>
                                        <span class="text-[10px] font-semibold text-gray-600">({{ $k->hari }})</span>
                                    </a>
                                @endforeach
                            </div>
                        @else
                            <p class="text-xs text-gray-500 italic">Tidak termasuk kelas berbayar khusus (akses alat gym &amp; kelas gratis).</p>
                        @endif
                    </div>
                </div>
                <button type="button"
                        @click="beliPaket('{{ route('member.paket.beli', $paket) }}')"
                        :disabled="busy"
                        class="w-full sketch-btn sketch-btn-orange py-2.5 text-sm">
                    Perpanjang &amp; Bayar QR
                </button>
            </div>
        @empty
            <div class="sketch-card p-8 text-center md:col-span-3 text-gray-600">Belum ada paket tersedia.</div>
        @endforelse
    </div>
</div>
@endsection

@push('scripts')
<script>
    function paketPerpanjangan() {
        return {
            busy: false,
            async beliPaket(url) {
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
                        window.appAlert(data.message || 'Gagal membuat tagihan QR.');
                    }
                } finally {
                    this.busy = false;
                }
            }
        };
    }
</script>
@endpush
