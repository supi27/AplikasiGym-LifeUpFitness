@extends('layouts.dashboard')
@section('title', 'Kategori Paket')
@section('page-title', 'Kategori Paket Gym')
@section('page-subtitle', 'Atur nama paket, harga, durasi masa aktif, kelas yang termasuk, dan status ketersediaan.')
@section('page-actions')
    <a href="{{ route('admin.paket.cetak') }}" target="_blank" class="sketch-btn sketch-btn-white px-4 py-2 text-xs sm:text-sm">
        Cetak Kategori Paket (PDF)
    </a>
    <button type="button" @click="$dispatch('open-create-modal')" class="sketch-btn sketch-btn-orange px-4 py-2 text-xs sm:text-sm">
        + Tambah Paket
    </button>
@endsection

@section('content')
@php
    $allKelasIds = $semuaKelas->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
@endphp
<div class="space-y-6"
     x-data="{
        modalOpen: false,
        editItem: null,
        selectedKelasIds: [],
        allKelasIds: {{ Js::from($allKelasIds) }},
        openCreate() {
            this.editItem = null;
            this.selectedKelasIds = [];
            this.modalOpen = true;
        },
        openEdit(item) {
            this.editItem = item;
            this.selectedKelasIds = (item.jadwal_kelas_ids || []).map(Number);
            this.modalOpen = true;
        },
        toggleAllKelas() {
            if (this.selectedKelasIds.length === this.allKelasIds.length) {
                this.selectedKelasIds = [];
            } else {
                this.selectedKelasIds = [...this.allKelasIds];
            }
        }
     }"
     @open-create-modal.window="openCreate()">

    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        @forelse ($pakets as $paket)
            <div class="sketch-card sketch-card-hover p-5 flex flex-col justify-between gap-4 gsap-reveal">
                <div>
                    <div class="flex items-start justify-between gap-2">
                        <h3 class="font-display font-bold text-xl text-[#111111]">{{ $paket->nama_paket }}</h3>
                        <span class="sketch-badge {{ $paket->aktif ? 'bg-[#FFC400]' : 'bg-gray-200' }}">{{ $paket->aktif ? 'Aktif' : 'Nonaktif' }}</span>
                    </div>
                    <p class="font-display font-bold text-2xl text-[#111111] mt-2">Rp {{ number_format((float) $paket->harga, 0, ',', '.') }}</p>
                    <p class="text-xs font-extrabold text-[#C25400] mt-0.5">Masa aktif: {{ $paket->durasi_hari }} Hari</p>
                    <p class="text-sm text-gray-700 mt-3">{{ $paket->deskripsi ?: 'Tidak ada deskripsi.' }}</p>

                    {{-- Kelas yang Termasuk dalam Paket --}}
                    <div class="mt-4 pt-3 border-t border-dashed border-gray-300">
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <span class="text-[11px] font-extrabold uppercase tracking-wider text-gray-700">
                                Kelas Termasuk ({{ $paket->jadwalKelas->count() }})
                            </span>
                            <a href="{{ route('admin.jadwal.index') }}" class="text-[11px] font-bold text-[#C25400] hover:underline">
                                Kelola Jadwal &rarr;
                            </a>
                        </div>
                        @if ($paket->jadwalKelas->isNotEmpty())
                            <div class="flex flex-wrap gap-1.5">
                                @foreach ($paket->jadwalKelas as $k)
                                    <a href="{{ route('admin.jadwal.index') }}"
                                       title="{{ $k->nama_kelas }} ({{ $k->hari }}, {{ substr($k->jam_mulai, 0, 5) }}–{{ substr($k->jam_selesai, 0, 5) }})"
                                       class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-[#FFF4CC] border-[1.5px] border-[#111111] text-[11px] font-bold text-[#111111] hover:bg-[#FFC400] transition-colors">
                                        <span>✓</span>
                                        <span>{{ $k->nama_kelas }}</span>
                                        <span class="text-[10px] font-semibold text-gray-600">({{ $k->hari }})</span>
                                    </a>
                                @endforeach
                            </div>
                        @else
                            <p class="text-xs text-gray-500 italic">Belum ada kelas yang dicentang (klik Edit untuk memilih kelas).</p>
                        @endif
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-3 border-t border-gray-200">
                    <button type="button"
                            @click="openEdit({{ Js::from([
                                'nama_paket' => $paket->nama_paket,
                                'harga' => (float) $paket->harga,
                                'durasi_hari' => $paket->durasi_hari,
                                'deskripsi' => $paket->deskripsi,
                                'aktif' => $paket->aktif,
                                'jadwal_kelas_ids' => $paket->jadwalKelas->pluck('id')->map(fn ($id) => (int) $id)->values()->all(),
                                'url' => route('admin.paket.update', $paket),
                            ]) }})"
                            class="sketch-btn sketch-btn-yellow px-3 py-1.5 text-xs">Edit</button>
                    <form method="POST" action="{{ route('admin.paket.destroy', $paket) }}" data-confirm="Hapus paket ini?">
                        @csrf @method('DELETE')
                        <button type="submit" class="sketch-btn sketch-btn-white px-3 py-1.5 text-xs text-[#C25400]">Hapus</button>
                    </form>
                </div>
            </div>
        @empty
            <div class="sketch-card p-8 text-center md:col-span-3 text-gray-600">Belum ada paket gym.</div>
        @endforelse
    </div>

    {{-- Modal Paket --}}
    <div x-show="modalOpen"
         x-cloak
         x-transition.opacity.duration.150ms
         @keydown.escape.window="modalOpen = false"
         class="fixed inset-0 z-[70] flex items-center justify-center bg-black/60 backdrop-blur-xs p-3 sm:p-4">
        <div class="sketch-modal w-full max-w-md md:max-w-2xl max-h-[82dvh] flex flex-col overflow-hidden" @click.away="modalOpen = false">
            <div class="bg-[#FFC400] px-4 py-3 border-b-[2.5px] border-[#111111] flex items-center justify-between shrink-0">
                <h3 class="font-display font-bold text-base sm:text-lg text-[#111111]" x-text="editItem ? 'Edit Paket' : 'Tambah Paket Baru'"></h3>
                <button type="button"
                        @click="modalOpen = false"
                        title="Tutup"
                        class="w-8 h-8 rounded-xl bg-white/85 hover:bg-[#111111] hover:text-[#FFC400] text-[#111111] border-2 border-[#111111] flex items-center justify-center transition shrink-0 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form method="POST" :action="editItem ? editItem.url : '{{ route('admin.paket.store') }}'" class="flex flex-col flex-1 min-h-0">
                @csrf
                <template x-if="editItem"><input type="hidden" name="_method" value="PUT"></template>

                <div class="p-4 overflow-y-auto flex-1 min-h-0" data-lenis-prevent>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5 items-start">
                        {{-- Kolom Kiri: Info Dasar Paket --}}
                        <div class="space-y-2.5">
                            <div>
                                <label class="block text-[11px] font-extrabold uppercase mb-1">Nama Paket</label>
                                <input type="text" name="nama_paket" :value="editItem?.nama_paket ?? ''" required class="sketch-input py-1.5 text-sm">
                            </div>
                            <div class="grid grid-cols-2 gap-2.5">
                                <div>
                                    <label class="block text-[11px] font-extrabold uppercase mb-1">Harga (Rp)</label>
                                    <input type="number" name="harga" min="1000" step="1000" :value="editItem?.harga ?? 250000" required class="sketch-input py-1.5 text-sm">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-extrabold uppercase mb-1">Durasi (Hari)</label>
                                    <input type="number" name="durasi_hari" min="1" :value="editItem?.durasi_hari ?? 30" required class="sketch-input py-1.5 text-sm">
                                </div>
                            </div>
                            <div>
                                <label class="block text-[11px] font-extrabold uppercase mb-1">Deskripsi</label>
                                <textarea name="deskripsi" rows="2" class="sketch-input py-1.5 text-sm" x-text="editItem?.deskripsi ?? ''"></textarea>
                            </div>
                            <label class="flex items-center gap-2 font-bold text-xs sm:text-sm cursor-pointer pt-1">
                                <input type="checkbox" name="aktif" value="1" :checked="editItem ? editItem.aktif : true" class="w-4 h-4 accent-[#111111] shrink-0">
                                <span>Paket Aktif (Tampil di Registrasi &amp; Perpanjangan)</span>
                            </label>
                        </div>

                        {{-- Kolom Kanan: Checklist Kelas dari Jadwal Kelas --}}
                        <div class="rounded-2xl border-2 border-[#111111] bg-[#FFFBF0] p-3 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <label class="block text-[11px] font-extrabold uppercase text-[#111111]">
                                        Kelas Include Paket
                                    </label>
                                    <p class="text-[10.5px] text-gray-600 leading-tight">Centang kelas yang otomatis gratis.</p>
                                </div>
                                @if ($semuaKelas->isNotEmpty())
                                    <button type="button"
                                            @click="toggleAllKelas()"
                                            class="shrink-0 px-2 py-1 rounded-lg border-2 border-[#111111] bg-white hover:bg-[#FFC400] text-[10.5px] font-extrabold cursor-pointer transition-colors"
                                            x-text="selectedKelasIds.length === allKelasIds.length ? 'Batal Semua' : 'Pilih Semua'">
                                    </button>
                                @endif
                            </div>

                            @if ($semuaKelas->isNotEmpty())
                                <div class="max-h-36 md:max-h-52 overflow-y-auto space-y-1.5 pr-0.5" data-lenis-prevent>
                                    @foreach ($semuaKelas as $k)
                                        <label class="flex items-start gap-2 p-2 rounded-xl border-[1.5px] border-[#111111] bg-white hover:bg-[#FFF4CC] cursor-pointer transition-colors">
                                            <input type="checkbox"
                                                   name="jadwal_kelas_ids[]"
                                                   value="{{ $k->id }}"
                                                   x-model.number="selectedKelasIds"
                                                   class="mt-0.5 w-4 h-4 accent-[#111111] shrink-0">
                                            <div class="min-w-0 flex-1">
                                                <div class="flex items-center justify-between gap-1.5">
                                                    <span class="font-bold text-xs text-[#111111] truncate">{{ $k->nama_kelas }}</span>
                                                    <span class="text-[10px] font-extrabold px-1.5 py-0.5 rounded bg-[#FFC400]/50 border border-[#111111] shrink-0">{{ $k->hari }}</span>
                                                </div>
                                                <p class="text-[10.5px] text-gray-600 mt-0.5 truncate">
                                                    {{ substr($k->jam_mulai, 0, 5) }}–{{ substr($k->jam_selesai, 0, 5) }}
                                                    • {{ (float) $k->biaya > 0 ? 'Rp '.number_format((float) $k->biaya, 0, ',', '.') : 'Gratis' }}
                                                </p>
                                            </div>
                                        </label>
                                    @endforeach
                                </div>
                                <p class="text-[10.5px] font-bold text-[#C25400]" x-text="selectedKelasIds.length + ' dari ' + allKelasIds.length + ' kelas dipilih'"></p>
                            @else
                                <p class="text-xs text-gray-600 italic">
                                    Belum ada kelas di Jadwal Kelas.
                                    <a href="{{ route('admin.jadwal.index') }}" class="font-bold text-[#C25400] underline">Buat jadwal kelas &rarr;</a>
                                </p>
                            @endif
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
