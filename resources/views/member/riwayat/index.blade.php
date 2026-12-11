@extends('layouts.dashboard')
@section('title', 'Riwayat Transaksi')
@section('page-title', 'Riwayat Transaksi')
@section('page-subtitle', 'Seluruh catatan pembelian paket, pemesanan sesi trainer, dan kelas Anda.')
@section('page-actions')
    <a href="{{ route('member.riwayat.cetak') }}" target="_blank" class="sketch-btn sketch-btn-orange px-4 py-2 text-xs sm:text-sm">
        Cetak Riwayat (PDF)
    </a>
@endsection

@section('content')
<div class="space-y-5"
     x-data="{
         q: @js($search),
         sort: '{{ $sort }}',
         dir: '{{ $dir }}',
         dateFrom: '',
         dateTo: '',
         applyFilter() { window.applyLiveTable(this.$root, this.q, this.sort, this.dir, this.dateFrom, this.dateTo); },
         resetFilters() { this.q = ''; this.dateFrom = ''; this.dateTo = ''; this.sort = 'created_at'; this.dir = 'desc'; this.applyFilter(); }
     }"
     x-init="$nextTick(() => applyFilter())">

    {{-- Pencarian Otomatis, Filter Tanggal & Pengurutan (Tanpa Tombol Terapkan) --}}
    <div class="sketch-card p-3.5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2.5 items-end">
        <div class="lg:col-span-4">
            <label class="block text-[11px] font-extrabold uppercase text-gray-700 mb-1">Cari Transaksi (Kode / Paket / Jenis)</label>
            <div class="relative">
                <input type="text" x-model="q" @input="applyFilter()" placeholder="Ketik Kode TRX, nama paket, atau jenis..." class="sketch-input py-2 pr-8 text-xs">
                <button type="button" x-show="q !== ''" x-cloak @click="q = ''; applyFilter()" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-500 hover:text-[#111111] font-extrabold text-sm cursor-pointer" title="Bersihkan">&times;</button>
            </div>
        </div>
        <div class="lg:col-span-2">
            <label class="block text-[11px] font-extrabold uppercase text-gray-700 mb-1">Dari Tanggal</label>
            <input type="date" x-model="dateFrom" @change="applyFilter()" class="sketch-input py-2 text-xs">
        </div>
        <div class="lg:col-span-2">
            <label class="block text-[11px] font-extrabold uppercase text-gray-700 mb-1">Sampai Tanggal</label>
            <input type="date" x-model="dateTo" @change="applyFilter()" class="sketch-input py-2 text-xs">
        </div>
        <div class="lg:col-span-2">
            <label class="block text-[11px] font-extrabold uppercase text-gray-700 mb-1">Urutkan</label>
            <select x-model="sort" @change="applyFilter()" class="sketch-input py-2 text-xs">
                <option value="created_at">Tanggal</option>
                <option value="nominal">Nominal</option>
                <option value="kode_transaksi">Kode TRX</option>
            </select>
        </div>
        <div class="lg:col-span-2 flex gap-1.5 items-end">
            <div class="flex-1">
                <label class="block text-[11px] font-extrabold uppercase text-gray-700 mb-1">Urutan</label>
                <select x-model="dir" @change="applyFilter()" class="sketch-input py-2 text-xs">
                    <option value="desc">↓ Desc</option>
                    <option value="asc">↑ Asc</option>
                </select>
            </div>
            <button type="button" x-show="q !== '' || dateFrom !== '' || dateTo !== ''" x-cloak @click="resetFilters()"
                    class="sketch-btn sketch-btn-white px-2.5 py-2 text-xs shrink-0" title="Reset Filter">↺</button>
        </div>
    </div>

    <div class="sketch-card p-5 gsap-reveal">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead>
                    <tr class="border-b-2 border-[#111111] bg-[#FFF4CC]">
                        <th class="py-2.5 px-3 font-extrabold">Tanggal</th>
                        <th class="py-2.5 px-3 font-extrabold">Kode Transaksi</th>
                        <th class="py-2.5 px-3 font-extrabold">Jenis</th>
                        <th class="py-2.5 px-3 font-extrabold">Detail</th>
                        <th class="py-2.5 px-3 font-extrabold">Nominal</th>
                        <th class="py-2.5 px-3 font-extrabold">Status</th>
                        <th class="py-2.5 px-3 font-extrabold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody data-live-tbody="riwayat" class="divide-y divide-gray-200">
                    @forelse ($transaksi as $trx)
                        @php
                            $detailTxt = $trx->paket?->nama_paket ?? ($trx->pengajuan?->trainer?->nama_lengkap ?? ($trx->jadwal?->nama_kelas ?? ''));
                            $trxDate = ($trx->dibayar_pada ?? $trx->created_at)?->format('Y-m-d') ?? '';
                        @endphp
                        <tr class="hover:bg-[#FFFBF0]"
                            data-search="{{ strtolower($trx->kode_transaksi.' '.$trx->order_id.' '.$trx->jenis.' '.$trx->jenis_label.' '.$detailTxt) }}"
                            data-date="{{ $trxDate }}"
                            data-created_at="{{ $trx->created_at?->timestamp ?? 0 }}"
                            data-nominal="{{ (float) $trx->nominal }}"
                            data-kode_transaksi="{{ strtolower($trx->kode_transaksi) }}">
                            <td class="py-2.5 px-3 text-xs font-semibold">{{ $trx->created_at->translatedFormat('d M Y H:i') }}</td>
                            <td class="py-2.5 px-3 font-bold">{{ $trx->kode_transaksi }}</td>
                            <td class="py-2.5 px-3">{{ $trx->jenis_label }}</td>
                            <td class="py-2.5 px-3 text-xs text-gray-700">
                                @if ($trx->paket) {{ $trx->paket->nama_paket }}
                                @elseif ($trx->pengajuan) Sesi: {{ $trx->pengajuan->trainer?->nama_lengkap }}
                                @elseif ($trx->jadwal) Kelas: {{ $trx->jadwal->nama_kelas }}
                                @else - @endif
                            </td>
                            <td class="py-2.5 px-3 font-bold">Rp {{ number_format((float) $trx->nominal, 0, ',', '.') }}</td>
                            <td class="py-2.5 px-3">
                                <span class="sketch-badge {{ $trx->status === 'berhasil' ? 'bg-[#FFC400]' : ($trx->status === 'pending' ? 'bg-orange-200' : 'bg-gray-200') }}">{{ ucfirst($trx->status) }}</span>
                            </td>
                            <td class="py-2.5 px-3 text-right">
                                @if ($trx->status === 'berhasil')
                                    <a href="{{ route('member.riwayat.struk', $trx) }}" target="_blank"
                                       class="sketch-btn sketch-btn-yellow px-2.5 py-1 text-xs whitespace-nowrap">
                                        🧾 Struk PDF
                                    </a>
                                @elseif ($trx->status === 'pending')
                                    <form method="POST" action="{{ route('member.transaksi.batalkan', ['orderId' => $trx->order_id]) }}" data-confirm="Batalkan transaksi pending ini? Status akan otomatis menjadi Gagal.">
                                        @csrf
                                        <button type="submit" class="sketch-btn sketch-btn-white px-2.5 py-1 text-xs text-[#C25400]">Batalkan</button>
                                    </form>
                                @else
                                    <span class="text-xs text-gray-400">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-8 text-center text-gray-500">Belum ada riwayat transaksi.</td></tr>
                    @endforelse
                    <tr data-empty-row style="display:none;"><td colspan="7" class="py-8 text-center text-gray-500">Tidak ada transaksi yang cocok dengan pencarian.</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
