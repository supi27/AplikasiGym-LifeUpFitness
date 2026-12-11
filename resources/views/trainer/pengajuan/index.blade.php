@extends('layouts.dashboard')
@section('title', 'Pengajuan Member')
@section('page-title', 'Pengajuan Sesi dari Member')
@section('page-subtitle', 'Konfirmasi permintaan sesi agar member segera menerima pemberitahuan pembayaran QR.')
@section('page-actions')
    <a href="{{ route('trainer.pengajuan.cetak') }}" target="_blank" class="sketch-btn sketch-btn-orange px-3.5 py-2 text-xs sm:text-sm">
        Cetak Riwayat Pengajuan (PDF)
    </a>
@endsection

@section('content')
<div class="space-y-6" x-data="{ rejectModal: false, rejectUrl: '' }">

    <div class="sketch-card p-5 gsap-reveal">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead>
                    <tr class="border-b-2 border-[#111111] bg-[#FFF4CC]">
                        <th class="py-2.5 px-3 font-extrabold">Member</th>
                        <th class="py-2.5 px-3 font-extrabold">Tanggal &amp; Jam</th>
                        <th class="py-2.5 px-3 font-extrabold">Catatan</th>
                        <th class="py-2.5 px-3 font-extrabold">Tarif</th>
                        <th class="py-2.5 px-3 font-extrabold">Status</th>
                        <th class="py-2.5 px-3 font-extrabold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse ($pengajuans as $p)
                        <tr class="hover:bg-[#FFFBF0]">
                            <td class="py-3 px-3">
                                <p class="font-bold">{{ $p->member?->nama_lengkap ?? '-' }}</p>
                                <p class="text-xs text-gray-600">{{ $p->member?->username }} • {{ $p->member?->no_hp }}</p>
                            </td>
                            <td class="py-3 px-3 font-bold">
                                {{ $p->tanggal_sesi->translatedFormat('d M Y') }}<br>
                                <span class="text-xs text-[#C25400]">Jam {{ substr($p->jam_mulai, 0, 5) }}</span>
                            </td>
                            <td class="py-3 px-3 text-xs text-gray-700 max-w-xs">{{ $p->catatan ?: '-' }}</td>
                            <td class="py-3 px-3 font-bold">Rp {{ number_format((float) $p->harga, 0, ',', '.') }}</td>
                            <td class="py-3 px-3">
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
                            </td>
                            <td class="py-3 px-3 text-right whitespace-nowrap space-x-1">
                                @if ($p->status === 'menunggu_konfirmasi')
                                    <form method="POST" action="{{ route('trainer.pengajuan.konfirmasi', $p) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="sketch-btn sketch-btn-orange px-3 py-1.5 text-xs">Konfirmasi</button>
                                    </form>
                                    <button type="button"
                                            @click="rejectUrl = '{{ route('trainer.pengajuan.tolak', $p) }}'; rejectModal = true"
                                            class="sketch-btn sketch-btn-white px-3 py-1.5 text-xs text-[#C25400]">Tolak</button>
                                @elseif ($p->status === 'sukses')
                                    <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                        <a href="{{ route('chat.trainer.index', ['partner' => $p->member_id]) }}" class="sketch-btn sketch-btn-yellow px-3 py-1.5 text-xs">
                                            💬 Chat
                                        </a>
                                        <form method="POST" action="{{ route('trainer.pengajuan.selesaikan', $p) }}" data-confirm="Akhiri seluruh {{ $p->jumlah_sesi ?? 1 }} sesi PT bersama {{ $p->member?->nama_lengkap }}?" class="inline">
                                            @csrf
                                            <button type="submit" class="sketch-btn sketch-btn-orange px-3 py-1.5 text-xs">✓ Akhiri Sesi</button>
                                        </form>
                                    </div>
                                @elseif ($p->status === 'selesai')
                                    <a href="{{ route('chat.trainer.index', ['partner' => $p->member_id]) }}" class="sketch-btn sketch-btn-white px-3 py-1.5 text-xs">
                                        Riwayat Chat
                                    </a>
                                @else
                                    <span class="text-xs text-gray-500 font-semibold">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-8 text-center text-gray-500">Belum ada pengajuan sesi dari member.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal Tolak --}}
    <div x-show="rejectModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4">
        <div class="sketch-modal w-full max-w-md overflow-hidden" @click.away="rejectModal = false">
            <div class="bg-[#FFC400] px-5 py-3.5 border-b-[2.5px] border-[#111111] flex items-center justify-between">
                <h3 class="font-display font-bold text-lg">Tolak Pengajuan Sesi</h3>
                <button type="button" @click="rejectModal = false" class="font-bold text-2xl leading-none cursor-pointer">&times;</button>
            </div>
            <form method="POST" :action="rejectUrl" class="p-5 space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-extrabold uppercase mb-1">Alasan Penolakan (Opsional)</label>
                    <input type="text" name="alasan_penolakan" placeholder="Contoh: Jadwal bentrok dengan kelas lain" class="sketch-input">
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="rejectModal = false" class="sketch-btn sketch-btn-white px-4 py-2 text-sm">Batal</button>
                    <button type="submit" class="sketch-btn sketch-btn-orange px-4 py-2 text-sm">Tolak Pengajuan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
