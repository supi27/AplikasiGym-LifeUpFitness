@extends('layouts.dashboard')
@section('title', 'Jadwal Kelas')
@section('page-title', 'Jadwal Latihan & Kelas')
@section('page-subtitle', 'Tentukan jadwal kelas mingguan beserta trainer pengajarnya.')
@section('page-actions')
    <a href="{{ route('admin.jadwal.cetak') }}" target="_blank" class="sketch-btn sketch-btn-white px-4 py-2 text-xs sm:text-sm">
        Cetak Jadwal Kelas (PDF)
    </a>
    <button type="button" @click="$dispatch('open-create-modal')" class="sketch-btn sketch-btn-orange px-4 py-2 text-xs sm:text-sm">
        + Tambah Jadwal Kelas
    </button>
@endsection

@section('content')
<div class="space-y-6" x-data="{ modalOpen: false, editItem: null }" @open-create-modal.window="editItem = null; modalOpen = true">

    <div class="sketch-card p-5 gsap-reveal">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead>
                    <tr class="border-b-2 border-[#111111] bg-[#FFF4CC]">
                        <th class="py-2.5 px-3 font-extrabold">Hari &amp; Sesi</th>
                        <th class="py-2.5 px-3 font-extrabold">Waktu</th>
                        <th class="py-2.5 px-3 font-extrabold">Nama Kelas</th>
                        <th class="py-2.5 px-3 font-extrabold">Trainer</th>
                        <th class="py-2.5 px-3 font-extrabold">Peserta / Kuota</th>
                        <th class="py-2.5 px-3 font-extrabold">Biaya</th>
                        <th class="py-2.5 px-3 font-extrabold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse ($jadwals as $j)
                        @php
                            $sesiTanggal = $j->sesiAktifTanggal();
                            $pesertaAktif = $j->pesertaSesiAktifCount();
                        @endphp
                        <tr class="hover:bg-[#FFFBF0]">
                            <td class="py-2.5 px-3">
                                <div class="flex flex-col gap-0.5">
                                    <span class="sketch-badge bg-[#FFC400] w-fit">{{ $j->hari }}</span>
                                    <span class="text-[11px] font-bold text-gray-700">{{ $sesiTanggal->translatedFormat('d M Y') }}</span>
                                    <span class="text-[10px] font-semibold {{ $j->tanggal ? ($j->sudahBerakhir() ? 'text-red-600' : 'text-[#C25400]') : 'text-gray-500' }}">
                                        {{ $j->tanggal ? ($j->sudahBerakhir() ? 'Event Selesai' : 'Event Khusus') : 'Rutin Mingguan' }}
                                    </span>
                                </div>
                            </td>
                            <td class="py-2.5 px-3 font-bold">{{ substr($j->jam_mulai, 0, 5) }} – {{ substr($j->jam_selesai, 0, 5) }}</td>
                            <td class="py-2.5 px-3 font-bold">{{ $j->nama_kelas }}</td>
                            <td class="py-2.5 px-3">{{ $j->trainer?->nama_lengkap ?? '-' }}</td>
                            <td class="py-2.5 px-3">{{ $pesertaAktif }} / {{ $j->kapasitas ?? '∞' }}</td>
                            <td class="py-2.5 px-3 font-bold">{{ (float) $j->biaya > 0 ? 'Rp '.number_format((float) $j->biaya, 0, ',', '.') : 'Gratis (Member)' }}</td>
                            <td class="py-2.5 px-3 text-right space-x-1 whitespace-nowrap">
                                <button type="button"
                                        @click="editItem = {{ Js::from([
                                            'nama_kelas' => $j->nama_kelas,
                                            'trainer_id' => $j->trainer_id,
                                            'hari' => $j->hari,
                                            'tanggal' => $j->tanggal?->format('Y-m-d') ?? '',
                                            'jam_mulai' => substr($j->jam_mulai, 0, 5),
                                            'jam_selesai' => substr($j->jam_selesai, 0, 5),
                                            'kapasitas' => $j->kapasitas,
                                            'biaya' => (float) $j->biaya,
                                            'url' => route('admin.jadwal.update', $j),
                                        ]) }}; modalOpen = true"
                                        class="sketch-btn sketch-btn-yellow px-2.5 py-1 text-xs">Edit</button>
                                <form method="POST" action="{{ route('admin.jadwal.destroy', $j) }}" class="inline" data-confirm="Hapus jadwal kelas ini?">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="sketch-btn sketch-btn-white px-2.5 py-1 text-xs text-[#C25400]">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-6 text-center text-gray-500">Belum ada jadwal kelas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal Jadwal --}}
    <div x-show="modalOpen"
         x-cloak
         x-transition.opacity.duration.150ms
         @keydown.escape.window="modalOpen = false"
         class="fixed inset-0 z-[70] flex items-center justify-center bg-black/60 backdrop-blur-xs p-3 sm:p-4">
        <div class="sketch-modal w-full max-w-md max-h-[82dvh] flex flex-col overflow-hidden" @click.away="modalOpen = false">
            <div class="bg-[#FFC400] px-4 py-3 border-b-[2.5px] border-[#111111] flex items-center justify-between shrink-0">
                <h3 class="font-display font-bold text-base sm:text-lg text-[#111111]" x-text="editItem ? 'Edit Jadwal Kelas' : 'Tambah Jadwal Kelas'"></h3>
                <button type="button"
                        @click="modalOpen = false"
                        title="Tutup"
                        class="w-8 h-8 rounded-xl bg-white/85 hover:bg-[#111111] hover:text-[#FFC400] text-[#111111] border-2 border-[#111111] flex items-center justify-center transition shrink-0 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form method="POST" :action="editItem ? editItem.url : '{{ route('admin.jadwal.store') }}'" class="flex flex-col flex-1 min-h-0">
                @csrf
                <template x-if="editItem"><input type="hidden" name="_method" value="PUT"></template>

                <div class="p-4 space-y-2.5 overflow-y-auto flex-1 min-h-0" data-lenis-prevent>
                    <div>
                        <label class="block text-[11px] font-extrabold uppercase mb-1">Nama Kelas</label>
                        <input type="text" name="nama_kelas" :value="editItem?.nama_kelas ?? ''" required class="sketch-input py-1.5 text-sm">
                    </div>
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="block text-[11px] font-extrabold uppercase mb-1">Trainer Pengajar</label>
                            <select name="trainer_id" required class="sketch-input py-1.5 text-sm">
                                @foreach ($trainers as $t)
                                    <option value="{{ $t->id }}" :selected="editItem?.trainer_id == {{ $t->id }}">{{ $t->nama_lengkap }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-extrabold uppercase mb-1">Hari (Mingguan)</label>
                            <select name="hari" required class="sketch-input py-1.5 text-sm">
                                @foreach (['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'] as $h)
                                    <option value="{{ $h }}" :selected="editItem?.hari === '{{ $h }}'">{{ $h }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-[11px] font-extrabold uppercase mb-1">Tanggal Khusus (Opsional — Kosongkan untuk Rutin Mingguan)</label>
                        <input type="date" name="tanggal" :value="editItem?.tanggal ?? ''" class="sketch-input py-1.5 text-sm">
                    </div>
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="block text-[11px] font-extrabold uppercase mb-1">Jam Mulai</label>
                            <input type="time" name="jam_mulai" :value="editItem?.jam_mulai ?? '08:00'" required class="sketch-input py-1.5 text-sm">
                        </div>
                        <div>
                            <label class="block text-[11px] font-extrabold uppercase mb-1">Jam Selesai</label>
                            <input type="time" name="jam_selesai" :value="editItem?.jam_selesai ?? '09:30'" required class="sketch-input py-1.5 text-sm">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="block text-[11px] font-extrabold uppercase mb-1">Kapasitas</label>
                            <input type="number" name="kapasitas" min="1" :value="editItem?.kapasitas ?? 20" class="sketch-input py-1.5 text-sm">
                        </div>
                        <div>
                            <label class="block text-[11px] font-extrabold uppercase mb-1">Biaya (0 = Gratis)</label>
                            <input type="number" name="biaya" min="0" step="5000" :value="editItem?.biaya ?? 0" required class="sketch-input py-1.5 text-sm">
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
