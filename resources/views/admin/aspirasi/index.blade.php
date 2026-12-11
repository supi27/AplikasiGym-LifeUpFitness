@extends('layouts.dashboard')
@section('title', 'Kritik, Saran & Pengaduan')
@section('page-title', 'Kritik, Saran & Pengaduan')
@section('page-subtitle', 'Daftar masukan dari Member & Trainer (mendukung identitas pengirim maupun Anonim).')
@section('page-actions')
    <a href="{{ route('admin.aspirasi.cetak', array_filter([
            'kategori' => $kategori,
            'status' => $status,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'tanggal' => $tanggal,
        ], fn ($v) => $v !== null && $v !== '')) }}" target="_blank" class="sketch-btn sketch-btn-orange px-4 py-2 text-xs sm:text-sm">
        Cetak Laporan PDF
    </a>
@endsection

@section('content')
@php
    $namaBulan = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
    $adaFilter = $kategori !== 'semua' || $status !== 'semua' || $bulan !== '' || $tahun !== '' || $tanggal !== '';
@endphp
<div class="space-y-6" x-data="{ modalOpen: false, activeItem: null }">
    {{-- Filter Otomatis (Langsung Terapkan Saat Dipilih) --}}
    <div class="sketch-card p-4 space-y-3 gsap-reveal">
        <form method="GET" action="{{ route('admin.aspirasi.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
            <div>
                <label class="block text-xs font-extrabold uppercase mb-1">Kategori</label>
                <select name="kategori" onchange="this.form.submit()" class="sketch-input">
                    <option value="semua" @selected($kategori === 'semua')>Semua Kategori</option>
                    <option value="kritik" @selected($kategori === 'kritik')>Kritik</option>
                    <option value="saran" @selected($kategori === 'saran')>Saran</option>
                    <option value="pengaduan" @selected($kategori === 'pengaduan')>Pengaduan</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-extrabold uppercase mb-1">Status</label>
                <select name="status" onchange="this.form.submit()" class="sketch-input">
                    <option value="semua" @selected($status === 'semua')>Semua Status</option>
                    <option value="baru" @selected($status === 'baru')>Baru</option>
                    <option value="dibaca" @selected($status === 'dibaca')>Sudah Dibaca</option>
                    <option value="ditindaklanjuti" @selected($status === 'ditindaklanjuti')>Ditindaklanjuti</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-extrabold uppercase mb-1">Bulan</label>
                <select name="bulan" onchange="this.form.tanggal.value=''; this.form.submit()" class="sketch-input">
                    <option value="">Semua Bulan</option>
                    @foreach ($namaBulan as $num => $label)
                        <option value="{{ $num }}" @selected((string) $bulan === (string) $num)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-extrabold uppercase mb-1">Tahun</label>
                <select name="tahun" onchange="this.form.tanggal.value=''; this.form.submit()" class="sketch-input">
                    <option value="">Semua Tahun</option>
                    @foreach ($daftarTahun as $thn)
                        <option value="{{ $thn }}" @selected((string) $tahun === (string) $thn)>{{ $thn }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-extrabold uppercase mb-1">Tanggal Spesifik</label>
                <input type="date" name="tanggal" value="{{ $tanggal }}" onchange="this.form.bulan.value=''; this.form.tahun.value=''; this.form.submit()" class="sketch-input">
            </div>
        </form>

        <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-dashed border-gray-300 text-xs">
            <p class="text-gray-600 font-medium">
                ℹ️ Arsip tahun sebelumnya yang sudah <strong>Ditindaklanjuti / Sesi Selesai</strong> terhapus otomatis mulai <strong>3 Januari (H+2 Tahun Baru)</strong> agar laporan tahunan (1 Jan – 31 Des) tetap bisa dicetak pada 1–2 Januari.
            </p>
            @if ($adaFilter)
                <a href="{{ route('admin.aspirasi.index') }}" class="sketch-btn sketch-btn-white px-3 py-1 text-xs shrink-0">Reset Filter</a>
            @endif
        </div>
    </div>

    {{-- Daftar Masukan --}}
    <div class="space-y-4">
        @forelse ($aspirasis as $item)
            <div class="sketch-card p-5 space-y-3 gsap-reveal">
                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="sketch-badge bg-[#FFC400]">{{ $item->kategori_label }}</span>
                            @if ($item->is_anonymous)
                                <span class="sketch-badge bg-[#111111] text-[#FFC400]">Anonim (Identitas Disembunyikan)</span>
                            @else
                                <span class="sketch-badge bg-white">
                                    {{ $item->nama_pengirim }} ({{ $item->username_pengirim }}) • {{ ucfirst($item->pengirim_role) }}
                                </span>
                            @endif
                            <span class="sketch-badge {{ $item->status === 'ditindaklanjuti' ? 'bg-green-200' : ($item->status === 'dibaca' ? 'bg-blue-100' : 'bg-[#FFF4CC]') }}">
                                {{ $item->status_label }}
                            </span>
                        </div>
                        <h3 class="font-display font-bold text-lg text-[#111111] pt-1">{{ $item->subjek }}</h3>
                        <p class="text-xs font-semibold text-gray-600">Dikirim: {{ $item->created_at->translatedFormat('d M Y H:i') }}</p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <a href="{{ route('aspirasi.chat.show', $item) }}" class="sketch-btn sketch-btn-yellow px-3 py-1.5 text-xs">
                            {{ $item->sesi_selesai_pada ? 'Riwayat Chat' : '💬 Chat' }}
                        </a>
                        <button type="button"
                                @click="activeItem = {{ Js::from([
                                    'subjek' => $item->subjek,
                                    'pengirim' => $item->nama_tampil,
                                    'status' => $item->status,
                                    'tanggapan_admin' => $item->tanggapan_admin ?? '',
                                    'url' => route('admin.aspirasi.tanggapi', $item),
                                ]) }}; modalOpen = true"
                                class="sketch-btn sketch-btn-yellow px-3 py-1.5 text-xs">
                            Tanggapi / Status
                        </button>
                        <form method="POST" action="{{ route('admin.aspirasi.destroy', $item) }}" data-confirm="Hapus masukan ini?">
                            @csrf @method('DELETE')
                            <button type="submit" class="sketch-btn sketch-btn-white px-3 py-1.5 text-xs text-[#C25400]">Hapus</button>
                        </form>
                    </div>
                </div>

                <p class="text-sm text-gray-800 whitespace-pre-line bg-[#FFFBF0] p-3.5 rounded-xl border border-[#111111]/25">{{ $item->isi }}</p>

                @if ($item->tanggapan_admin)
                    <div class="p-3 rounded-xl bg-[#FFF4CC] border-2 border-[#111111] text-xs space-y-1">
                        <p class="font-extrabold text-[#111111]">Tanggapan Admin ({{ $item->ditanggapi_pada?->translatedFormat('d M Y H:i') }}):</p>
                        <p class="text-gray-800 whitespace-pre-line">{{ $item->tanggapan_admin }}</p>
                    </div>
                @endif
            </div>
        @empty
            <div class="sketch-card p-8 text-center text-gray-600 font-semibold">Belum ada kritik, saran, atau pengaduan yang masuk.</div>
        @endforelse
    </div>

    {{-- Modal Tanggapi Admin --}}
    <div x-show="modalOpen" x-cloak class="fixed inset-0 z-[70] flex items-center justify-center bg-black/60 backdrop-blur-xs p-4">
        <div class="sketch-modal w-full max-w-md max-h-[85dvh] flex flex-col overflow-hidden" @click.away="modalOpen = false">
            <div class="bg-[#FFC400] px-5 py-3.5 border-b-[2.5px] border-[#111111] flex items-center justify-between shrink-0">
                <h3 class="font-display font-bold text-lg">Tanggapi Masukan</h3>
                <button type="button"
                        @click="modalOpen = false"
                        title="Tutup"
                        class="w-8 h-8 rounded-xl bg-white/85 hover:bg-[#111111] hover:text-[#FFC400] text-[#111111] border-2 border-[#111111] flex items-center justify-center transition shrink-0 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form method="POST" :action="activeItem?.url" class="p-5 space-y-4">
                @csrf @method('PUT')
                <div class="text-xs bg-[#FFFBF0] p-3 rounded-xl border border-[#111111]">
                    <p class="font-bold text-[#111111]" x-text="activeItem?.subjek"></p>
                    <p class="text-gray-600 mt-0.5" x-text="'Pengirim: ' + (activeItem?.pengirim || '')"></p>
                </div>
                <div>
                    <label class="block text-xs font-extrabold uppercase mb-1">Status</label>
                    <select name="status" class="sketch-input" :value="activeItem?.status">
                        <option value="baru" :selected="activeItem?.status === 'baru'">Baru</option>
                        <option value="dibaca" :selected="activeItem?.status === 'dibaca'">Sudah Dibaca</option>
                        <option value="ditindaklanjuti" :selected="activeItem?.status === 'ditindaklanjuti'">Ditindaklanjuti</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-extrabold uppercase mb-1">Tanggapan Admin (Opsional)</label>
                    <textarea name="tanggapan_admin" rows="4" class="sketch-input" placeholder="Tulis balasan atau tindak lanjut dari admin..." x-text="activeItem?.tanggapan_admin"></textarea>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="modalOpen = false" class="sketch-btn sketch-btn-white px-4 py-2 text-sm">Batal</button>
                    <button type="submit" class="sketch-btn sketch-btn-orange px-5 py-2 text-sm">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
