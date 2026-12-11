@extends('layouts.dashboard')
@section('title', 'Laporan Transaksi')
@section('page-title', 'Laporan Transaksi')
@section('page-subtitle', 'Rekap transaksi registrasi, perpanjangan paket, sesi trainer, dan kelas.')
@section('page-actions')
    <a href="{{ route('admin.laporan.cetak', ['periode' => $periode, 'bulan' => $bulan, 'tahun' => $tahun, 'tanggal' => $tanggal, 'tanggal_dari' => $tanggalDari, 'tanggal_sampai' => $tanggalSampai, 'jenis' => $jenis, 'dir' => $dir]) }}"
       target="_blank"
       class="sketch-btn sketch-btn-orange px-4 py-2 text-xs sm:text-sm">
        Cetak Laporan PDF
    </a>
@endsection

@section('content')
<div class="space-y-6">

    {{-- Filter Otomatis (Harian / Rentang Tanggal / Bulanan / Tahunan + Urutan — Tanpa Tombol Terapkan) --}}
    <form method="GET" action="{{ route('admin.laporan.index') }}"
          x-data="{ periode: '{{ $periode }}' }"
          class="sketch-card p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end gsap-reveal">
        <div>
            <label class="block text-xs font-extrabold uppercase mb-1">Periode</label>
            <select name="periode" x-model="periode" @change="$nextTick(() => $el.form.submit())" class="sketch-input">
                <option value="harian">Per Tanggal</option>
                <option value="rentang">Rentang Tanggal</option>
                <option value="bulanan">Bulanan</option>
                <option value="tahunan">Tahunan</option>
            </select>
        </div>

        <div x-show="periode === 'harian'" x-cloak class="lg:col-span-2">
            <label class="block text-xs font-extrabold uppercase mb-1">Pilih Tanggal</label>
            <input type="date" name="tanggal" value="{{ $tanggal }}" onchange="this.form.submit()" class="sketch-input">
        </div>

        <div x-show="periode === 'rentang'" x-cloak>
            <label class="block text-xs font-extrabold uppercase mb-1">Dari Tanggal</label>
            <input type="date" name="tanggal_dari" value="{{ $tanggalDari }}" onchange="this.form.submit()" class="sketch-input">
        </div>
        <div x-show="periode === 'rentang'" x-cloak>
            <label class="block text-xs font-extrabold uppercase mb-1">Sampai Tanggal</label>
            <input type="date" name="tanggal_sampai" value="{{ $tanggalSampai }}" onchange="this.form.submit()" class="sketch-input">
        </div>

        <div x-show="periode === 'bulanan'" x-cloak>
            <label class="block text-xs font-extrabold uppercase mb-1">Bulan</label>
            <select name="bulan" onchange="this.form.submit()" class="sketch-input">
                @for ($m = 1; $m <= 12; $m++)
                    <option value="{{ $m }}" @selected($bulan === $m)>{{ \Carbon\Carbon::create()->month($m)->translatedFormat('F') }}</option>
                @endfor
            </select>
        </div>
        <div x-show="periode === 'bulanan' || periode === 'tahunan'" x-cloak>
            <label class="block text-xs font-extrabold uppercase mb-1">Tahun</label>
            <input type="number" name="tahun" value="{{ $tahun }}" min="2020" max="2035" onchange="this.form.submit()" class="sketch-input">
        </div>

        <div>
            <label class="block text-xs font-extrabold uppercase mb-1">Jenis Transaksi</label>
            <select name="jenis" onchange="this.form.submit()" class="sketch-input">
                <option value="semua" @selected($jenis === 'semua')>Semua Jenis</option>
                <option value="registrasi" @selected($jenis === 'registrasi')>Registrasi Member</option>
                <option value="perpanjangan" @selected($jenis === 'perpanjangan')>Perpanjangan Paket</option>
                <option value="sesi_trainer" @selected($jenis === 'sesi_trainer')>Sesi Trainer</option>
                <option value="kelas" @selected($jenis === 'kelas')>Pembayaran Kelas</option>
            </select>
        </div>
        <div>
            <label class="block text-xs font-extrabold uppercase mb-1">Urutan</label>
            <select name="dir" onchange="this.form.submit()" class="sketch-input">
                <option value="desc" @selected($dir === 'desc')>↓ Terbaru (Desc)</option>
                <option value="asc" @selected($dir === 'asc')>↑ Terlama (Asc)</option>
            </select>
        </div>
    </form>

    {{-- Summary Banner --}}
    @php
        $periodeLabel = match ($periode) {
            'harian' => 'Tanggal: '.\Carbon\Carbon::parse($tanggal)->translatedFormat('d M Y'),
            'rentang' => \Carbon\Carbon::parse($tanggalDari)->translatedFormat('d M Y').' s.d. '.\Carbon\Carbon::parse($tanggalSampai)->translatedFormat('d M Y'),
            'tahunan' => 'Tahun '.$tahun,
            default => \Carbon\Carbon::create()->month($bulan)->translatedFormat('F').' '.$tahun,
        };
    @endphp
    <div class="sketch-card-yellow p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-2 gsap-reveal">
        <div>
            <p class="text-xs font-extrabold uppercase">Total Pendapatan Terfilter ({{ $transaksi->count() }} transaksi berhasil)</p>
            <p class="font-display font-bold text-3xl text-[#111111] mt-1">Rp {{ number_format($totalPendapatan, 0, ',', '.') }}</p>
        </div>
        <span class="sketch-badge bg-white text-[#111111] self-start">{{ $periodeLabel }}</span>
    </div>

    {{-- Table --}}
    <div class="sketch-card p-5 gsap-reveal">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead>
                    <tr class="border-b-2 border-[#111111] bg-[#FFF4CC]">
                        <th class="py-2.5 px-3 font-extrabold">Tanggal Bayar</th>
                        <th class="py-2.5 px-3 font-extrabold">Kode Transaksi</th>
                        <th class="py-2.5 px-3 font-extrabold">Member</th>
                        <th class="py-2.5 px-3 font-extrabold">Jenis</th>
                        <th class="py-2.5 px-3 font-extrabold">Keterangan</th>
                        <th class="py-2.5 px-3 font-extrabold text-right">Nominal</th>
                        <th class="py-2.5 px-3 font-extrabold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse ($transaksi as $trx)
                        <tr class="hover:bg-[#FFFBF0]">
                            <td class="py-2.5 px-3 text-xs font-semibold">{{ $trx->dibayar_pada?->translatedFormat('d M Y H:i') ?? '-' }}</td>
                            <td class="py-2.5 px-3 font-bold">{{ $trx->kode_transaksi }}</td>
                            <td class="py-2.5 px-3">{{ $trx->member?->nama_lengkap ?? '-' }} <span class="text-xs text-gray-500">({{ $trx->member?->username ?? '-' }})</span></td>
                            <td class="py-2.5 px-3"><span class="sketch-badge bg-[#FFF4CC]">{{ $trx->jenis_label }}</span></td>
                            <td class="py-2.5 px-3 text-xs text-gray-700">
                                @if ($trx->paket) {{ $trx->paket->nama_paket }}
                                @elseif ($trx->pengajuan) Sesi bersama {{ $trx->pengajuan->trainer?->nama_lengkap }}
                                @elseif ($trx->jadwal) Kelas {{ $trx->jadwal->nama_kelas }}
                                @else - @endif
                            </td>
                            <td class="py-2.5 px-3 text-right font-bold">Rp {{ number_format((float) $trx->nominal, 0, ',', '.') }}</td>
                            <td class="py-2.5 px-3 text-right whitespace-nowrap">
                                <form method="POST"
                                      action="{{ route('admin.laporan.destroy', $trx) }}"
                                      class="inline"
                                      data-confirm="Hapus transaksi {{ $trx->kode_transaksi }} (Rp {{ number_format((float) $trx->nominal, 0, ',', '.') }})? Data akan dihapus dari laporan & riwayat member.">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="sketch-btn sketch-btn-white px-2.5 py-1 text-xs text-[#C25400]">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-8 text-center text-gray-500">Tidak ada transaksi berhasil pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
