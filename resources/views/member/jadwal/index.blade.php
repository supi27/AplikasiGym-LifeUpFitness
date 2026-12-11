@extends('layouts.dashboard')
@section('title', 'Jadwal Kelas')
@section('page-title', 'Jadwal Kelas Lifeup Fitness')
@section('page-subtitle', 'Lihat jadwal latihan dan kelas mingguan yang telah ditentukan oleh Admin.')

@section('content')
<div class="space-y-6" x-data="kelasBooking()">

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        @forelse ($jadwals as $j)
            @php
                $meta = $jadwalMeta[$j->id] ?? null;
                $sesiTanggal = $meta['tanggal_sesi'] ?? $j->sesiAktifTanggal();
                $pesertaAktif = $meta['peserta_aktif'] ?? $j->pesertaSesiAktifCount();
                $sudahBerakhir = $meta['sudah_berakhir'] ?? $j->sudahBerakhir();
                $status = $meta['status'] ?? $j->statusMember($member->id);
                $terdaftar = $status['registered_active'];
                $forumReadOnly = ! $terdaftar && $status['forum_access'] === 'read_only';
                $termasukPaket = in_array($j->id, $includedIds ?? [], true);
                $gratisAkses = (float) $j->biaya <= 0 || $termasukPaket;
            @endphp
            <div class="sketch-card sketch-card-hover p-5 flex flex-col justify-between gap-4 gsap-reveal">
                <div>
                    <div class="flex items-center justify-between gap-2 flex-wrap">
                        <span class="sketch-badge bg-[#FFC400]">{{ $j->hari }}, {{ $sesiTanggal->translatedFormat('d M Y') }}</span>
                        <span class="text-xs font-extrabold text-[#C25400]">{{ substr($j->jam_mulai, 0, 5) }} – {{ substr($j->jam_selesai, 0, 5) }}</span>
                    </div>
                    <h3 class="font-display font-bold text-xl text-[#111111] mt-3">{{ $j->nama_kelas }}</h3>
                    <p class="text-sm font-semibold text-gray-700 mt-1">Trainer: {{ $j->trainer?->nama_lengkap ?? '-' }}</p>
                    <p class="text-xs text-gray-600 mt-1">
                        Peserta sesi ini: <strong>{{ $pesertaAktif }} / {{ $j->kapasitas ?? '∞' }}</strong>
                        • {{ $j->tanggal ? 'Event Khusus' : 'Rutin Mingguan' }}
                    </p>
                    <div class="mt-2">
                        @if ($termasukPaket)
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-lg bg-emerald-100 border-[1.5px] border-[#111111] text-[11px] font-extrabold text-emerald-950">
                                    ✓ Termasuk Paket ({{ $member->paket?->nama_paket }})
                                </span>
                                @if ((float) $j->biaya > 0)
                                    <span class="text-xs text-gray-400 line-through font-bold">Rp {{ number_format((float) $j->biaya, 0, ',', '.') }}</span>
                                @endif
                            </div>
                        @else
                            <p class="font-display font-bold text-base text-[#111111]">
                                {{ (float) $j->biaya > 0 ? 'Rp '.number_format((float) $j->biaya, 0, ',', '.') : 'Gratis' }}
                            </p>
                        @endif
                    </div>
                </div>

                @if ($terdaftar)
                    <div class="flex flex-wrap gap-2">
                        <span class="sketch-btn sketch-btn-dark py-2 px-3 text-xs cursor-default flex-1">✓ Terdaftar</span>
                        <a href="{{ route('forum.kelas.show', $j) }}" class="sketch-btn sketch-btn-yellow py-2 px-3 text-xs flex-1">💬 Forum Kelas</a>
                    </div>
                @elseif ($sudahBerakhir)
                    <div class="space-y-2">
                        <span class="w-full sketch-btn sketch-btn-white py-2 px-3 text-xs text-gray-500 cursor-default">Sesi Kelas Selesai</span>
                        @if ($forumReadOnly)
                            <a href="{{ route('forum.kelas.show', $j) }}" class="w-full sketch-btn sketch-btn-yellow py-2 px-3 text-xs">
                                📖 Baca Arsip Forum (Read-Only 24j)
                            </a>
                        @endif
                    </div>
                @else
                    <div class="space-y-2">
                        <button type="button"
                                @click="daftarKelas('{{ route('member.jadwal.daftar', $j) }}')"
                                :disabled="busy"
                                class="w-full sketch-btn {{ $gratisAkses ? 'sketch-btn-yellow' : 'sketch-btn-orange' }} py-2 text-xs">
                            {{ $termasukPaket ? 'Ikuti Kelas (Gratis Paket)' : ((float) $j->biaya > 0 ? 'Daftar & Bayar QR' : 'Ikuti Kelas Ini') }}
                        </button>
                        @if ($forumReadOnly)
                            <a href="{{ route('forum.kelas.show', $j) }}" class="w-full sketch-btn sketch-btn-white py-1.5 px-3 text-[11px]">
                                📖 Baca Forum Sesi Sebelumnya (Read-Only 24j)
                            </a>
                        @endif
                    </div>
                @endif
            </div>
        @empty
            <div class="sketch-card p-8 text-center md:col-span-3 text-gray-600">Belum ada jadwal kelas tersedia.</div>
        @endforelse
    </div>
</div>
@endsection

@push('scripts')
<script>
    function kelasBooking() {
        return {
            busy: false,
            async daftarKelas(url) {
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
                    if (!res.ok) {
                        window.appAlert(data.message || 'Gagal mendaftar kelas.');
                        return;
                    }
                    if (data.free) {
                        window.location.reload();
                    } else {
                        window.dispatchEvent(new CustomEvent('open-qr-modal', { detail: data }));
                    }
                } finally {
                    this.busy = false;
                }
            }
        };
    }
</script>
@endpush
