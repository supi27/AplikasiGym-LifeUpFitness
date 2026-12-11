@extends('layouts.dashboard')
@section('title', 'Kelola Pemberitahuan')
@section('page-title', 'Kelola Pemberitahuan')
@section('page-subtitle', 'Kelola pengumuman aktif serta arsip pengumuman yang sudah kedaluwarsa.')
@section('page-actions')
    <a href="{{ route('admin.pengumuman.arsip.cetak', ['bulan' => $bulan, 'tahun' => $tahun, 'tanggal' => $tanggal]) }}" target="_blank" class="sketch-btn sketch-btn-white px-3.5 py-2 text-xs sm:text-sm">
        Cetak Laporan Arsip (PDF)
    </a>
    <button type="button" @click="$dispatch('open-create-modal')" class="sketch-btn sketch-btn-orange px-3.5 py-2 text-xs sm:text-sm">
        + Tambah Pengumuman
    </button>
@endsection

@section('content')
<div class="space-y-6" x-data="{ tab: '{{ $tab }}', modalOpen: false, editItem: null }" @open-create-modal.window="editItem = null; modalOpen = true">

    {{-- Filter Otomatis Berdasarkan Bulan, Tahun & Tanggal (Tanpa Tombol Terapkan) --}}
    <form method="GET" action="{{ route('admin.pengumuman.index') }}" class="sketch-card p-4 space-y-3">
        <input type="hidden" name="tab" :value="tab">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
            <div>
                <label class="block text-xs font-extrabold uppercase mb-1">Filter Bulan</label>
                <select name="bulan" onchange="this.form.submit()" class="sketch-input text-sm font-bold">
                    <option value="semua" @selected($bulan === 'semua')>Semua Bulan</option>
                    @for ($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}" @selected((string) $bulan === (string) $m)>{{ \Carbon\Carbon::create()->month($m)->translatedFormat('F') }}</option>
                    @endfor
                </select>
            </div>
            <div>
                <label class="block text-xs font-extrabold uppercase mb-1">Filter Tahun</label>
                <select name="tahun" onchange="this.form.submit()" class="sketch-input text-sm font-bold">
                    <option value="semua" @selected($tahun === 'semua')>Semua Tahun</option>
                    @for ($y = (int) date('Y') + 1; $y >= (int) date('Y') - 2; $y--)
                        <option value="{{ $y }}" @selected((string) $tahun === (string) $y)>{{ $y }}</option>
                    @endfor
                </select>
            </div>
            <div>
                <label class="block text-xs font-extrabold uppercase mb-1">Filter Tanggal Spesifik</label>
                <input type="date" name="tanggal" value="{{ $tanggal }}" onchange="this.form.submit()" class="sketch-input text-sm font-bold">
            </div>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] font-semibold text-gray-600">
            <span>ℹ️ Arsip tahun sebelumnya otomatis dibersihkan pada <strong>3 Januari (H+2 tahun baru)</strong> agar laporan 1 Jan – 31 Des tetap dapat dicetak.</span>
            @if ($bulan !== 'semua' || $tahun !== 'semua' || $tanggal !== '')
                <a href="{{ route('admin.pengumuman.index') }}" class="font-extrabold text-[#C25400] hover:underline">Reset Filter ✕</a>
            @endif
        </div>
    </form>

    {{-- Tabs --}}
    <div class="flex gap-2">
        <button type="button" @click="tab = 'aktif'" :class="tab === 'aktif' ? 'sketch-btn-dark' : 'sketch-btn-white'" class="sketch-btn px-4 py-2 text-sm">
            Pengumuman Aktif ({{ $pengumumanAktif->count() }})
        </button>
        <button type="button" @click="tab = 'arsip'" :class="tab === 'arsip' ? 'sketch-btn-dark' : 'sketch-btn-white'" class="sketch-btn px-4 py-2 text-sm">
            Riwayat / Arsip Expired ({{ $pengumumanArsip->count() }})
        </button>
    </div>

    {{-- Tab Aktif --}}
    <div x-show="tab === 'aktif'" class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @forelse ($pengumumanAktif as $item)
            <div class="sketch-card p-5 flex flex-col justify-between gap-4">
                <div>
                    <div class="flex items-start justify-between gap-2">
                        <h3 class="font-display font-bold text-lg text-[#111111]">{{ $item->judul }}</h3>
                        <span class="sketch-badge bg-[#FFC400]">Aktif</span>
                    </div>
                    <p class="text-xs font-bold text-[#C25400] mt-1">
                        Berlaku: {{ $item->tanggal_mulai->translatedFormat('d M Y') }} – {{ $item->tanggal_berakhir->translatedFormat('d M Y') }}
                    </p>
                    <p class="text-sm text-gray-800 mt-3 whitespace-pre-line">{{ $item->isi }}</p>
                </div>
                <div class="flex items-center justify-end gap-2 pt-3 border-t border-gray-200">
                    <button type="button"
                            @click="editItem = {{ Js::from([
                                'id' => $item->id,
                                'judul' => $item->judul,
                                'isi' => $item->isi,
                                'tanggal_mulai' => $item->tanggal_mulai->format('Y-m-d'),
                                'tanggal_berakhir' => $item->tanggal_berakhir->format('Y-m-d'),
                                'url' => route('admin.pengumuman.update', $item),
                            ]) }}; modalOpen = true"
                            class="sketch-btn sketch-btn-yellow px-3 py-1.5 text-xs">Edit</button>
                    <form method="POST" action="{{ route('admin.pengumuman.arsipkan', $item) }}" data-confirm="Pindahkan pengumuman ini ke Arsip sekarang?">
                        @csrf @method('PATCH')
                        <button type="submit" class="sketch-btn sketch-btn-orange px-3 py-1.5 text-xs">Arsipkan</button>
                    </form>
                    <form method="POST" action="{{ route('admin.pengumuman.destroy', $item) }}" data-confirm="Hapus pengumuman ini secara permanen?">
                        @csrf @method('DELETE')
                        <button type="submit" class="sketch-btn sketch-btn-white px-3 py-1.5 text-xs text-[#C25400]">Hapus</button>
                    </form>
                </div>
            </div>
        @empty
            <div class="sketch-card p-8 text-center md:col-span-2 text-gray-600 font-semibold">Belum ada pengumuman aktif.</div>
        @endforelse
    </div>

    {{-- Tab Arsip --}}
    <div x-show="tab === 'arsip'" x-cloak class="sketch-card p-5">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead>
                    <tr class="border-b-2 border-[#111111] bg-[#FFF4CC]">
                        <th class="py-2.5 px-3 font-extrabold">Judul</th>
                        <th class="py-2.5 px-3 font-extrabold">Isi</th>
                        <th class="py-2.5 px-3 font-extrabold">Periode</th>
                        <th class="py-2.5 px-3 font-extrabold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse ($pengumumanArsip as $item)
                        <tr>
                            <td class="py-2.5 px-3 font-bold">{{ $item->judul }}</td>
                            <td class="py-2.5 px-3 text-xs text-gray-700 max-w-md">{{ Str::limit($item->isi, 120) }}</td>
                            <td class="py-2.5 px-3 text-xs font-semibold">{{ $item->tanggal_mulai->format('d/m/Y') }} – {{ $item->tanggal_berakhir->format('d/m/Y') }}</td>
                            <td class="py-2.5 px-3">
                                <form method="POST" action="{{ route('admin.pengumuman.destroy', $item) }}" data-confirm="Hapus arsip ini?">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="sketch-btn sketch-btn-white px-2.5 py-1 text-xs text-[#C25400]">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-6 text-center text-gray-500">Belum ada arsip pengumuman.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal Tambah/Edit --}}
    <div x-show="modalOpen"
         x-cloak
         x-transition.opacity.duration.150ms
         @keydown.escape.window="modalOpen = false"
         class="fixed inset-0 z-[70] flex items-center justify-center bg-black/60 backdrop-blur-xs p-3 sm:p-4">
        <div class="sketch-modal w-full max-w-lg max-h-[82dvh] flex flex-col overflow-hidden" @click.away="modalOpen = false">
            <div class="bg-[#FFC400] px-4 py-3 border-b-[2.5px] border-[#111111] flex items-center justify-between shrink-0">
                <h3 class="font-display font-bold text-base sm:text-lg text-[#111111]" x-text="editItem ? 'Edit Pengumuman' : 'Tambah Pengumuman'"></h3>
                <button type="button"
                        @click="modalOpen = false"
                        title="Tutup"
                        class="w-8 h-8 rounded-xl bg-white/85 hover:bg-[#111111] hover:text-[#FFC400] text-[#111111] border-2 border-[#111111] flex items-center justify-center transition shrink-0 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form method="POST" :action="editItem ? editItem.url : '{{ route('admin.pengumuman.store') }}'" class="flex flex-col flex-1 min-h-0">
                @csrf
                <template x-if="editItem"><input type="hidden" name="_method" value="PUT"></template>

                <div class="p-4 space-y-3 overflow-y-auto flex-1 min-h-0" data-lenis-prevent>
                    <div>
                        <label class="block text-[11px] font-extrabold uppercase mb-1">Judul</label>
                        <input type="text" name="judul" :value="editItem?.judul ?? ''" required class="sketch-input py-1.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-[11px] font-extrabold uppercase mb-1">Isi Pengumuman</label>
                        <textarea name="isi" rows="3" required class="sketch-input py-1.5 text-sm" x-text="editItem?.isi ?? ''"></textarea>
                    </div>
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="block text-[11px] font-extrabold uppercase mb-1">Tanggal Mulai</label>
                            <input type="date" name="tanggal_mulai" :value="editItem?.tanggal_mulai ?? '{{ date('Y-m-d') }}'" required class="sketch-input py-1.5 text-sm">
                        </div>
                        <div>
                            <label class="block text-[11px] font-extrabold uppercase mb-1">Tanggal Berakhir</label>
                            <input type="date" name="tanggal_berakhir" :value="editItem?.tanggal_berakhir ?? '{{ now()->addDays(14)->format('Y-m-d') }}'" required class="sketch-input py-1.5 text-sm">
                        </div>
                    </div>
                </div>

                <div class="px-4 py-3 border-t-2 border-[#111111] bg-[#FFFBF0] flex items-center justify-end gap-2 shrink-0">
                    <button type="button" @click="modalOpen = false" class="sketch-btn sketch-btn-white px-4 py-1.5 text-xs sm:text-sm">Batal</button>
                    <button type="submit" class="sketch-btn sketch-btn-orange px-5 py-1.5 text-xs sm:text-sm">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
