@extends('layouts.dashboard')
@section('title', 'Kelola Tentang Kami')
@section('page-title', 'Tentang Kami & Jam Operasional')
@section('page-subtitle', 'Ubah profil gym dan style teks operasional secara bebas (bold, warna, highlight, list).')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <form method="POST" action="{{ route('admin.tentang-kami.update') }}" class="sketch-card p-6 space-y-5 lg:col-span-2 gsap-reveal">
        @csrf @method('PUT')

        <div>
            <label class="block text-xs font-extrabold uppercase mb-1">Nama Gym</label>
            <input type="text" name="nama_gym" value="{{ old('nama_gym', $tentangKami->nama_gym) }}" required class="sketch-input">
        </div>

        <div>
            <label class="block text-xs font-extrabold uppercase mb-1">Deskripsi Gym (Bebas Style Teks)</label>
            <x-rich-editor name="deskripsi" :value="old('deskripsi', $tentangKami->deskripsi)" minHeight="140px" placeholder="Tulis deskripsi Lifeup Fitness..." />
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-extrabold uppercase mb-1">Alamat</label>
                <input type="text" name="alamat" value="{{ old('alamat', $tentangKami->alamat) }}" required class="sketch-input">
            </div>
            <div>
                <label class="block text-xs font-extrabold uppercase mb-1">Kontak / WhatsApp / Email</label>
                <input type="text" name="kontak" value="{{ old('kontak', $tentangKami->kontak) }}" required class="sketch-input">
            </div>
        </div>

        <div>
            <label class="block text-xs font-extrabold uppercase mb-1">Waktu Operasional (Bebas Style: Bold, Warna, Stabilo, List)</label>
            <x-rich-editor name="jam_operasional_html" :value="old('jam_operasional_html', $operasionalHtml)" minHeight="160px" placeholder="Contoh: Senin - Jumat: 06:00 - 22:00 WITA" />
            <p class="text-[11px] font-semibold text-gray-600 mt-1.5">Blok teks terlebih dahulu lalu klik tombol B / I / U / Warna / Stabilo di toolbar.</p>
        </div>

        <div class="pt-2 flex justify-end">
            <button type="submit" class="sketch-btn sketch-btn-orange px-6 py-2.5 text-sm">Simpan Perubahan</button>
        </div>
    </form>

    {{-- Preview & Kontrol Status Gym Mendadak --}}
    <div class="space-y-4 gsap-reveal">
        {{-- KONTROL TUTUP / BUKA MENDADAK (PERBAIKAN ALAT, TANGGAL MERAH, DLL.) --}}
        <form method="POST" action="{{ route('admin.tentang-kami.status') }}"
              x-data="{ mode: '{{ old('status_override', $statusOverride) }}', note: @js(old('catatan_status', $catatanStatus)) }"
              class="sketch-card p-5 space-y-3.5 bg-[#FFFBF0]">
            @csrf @method('PATCH')
            <div class="flex items-center justify-between gap-2">
                <h3 class="font-display font-bold text-base text-[#111111]">Kontrol Status Gym Mendadak</h3>
                <span class="px-2 py-0.5 rounded-full border border-[#111111] text-[10px] font-extrabold uppercase"
                      :class="mode === 'tutup' ? 'bg-red-500 text-white' : (mode === 'buka' ? 'bg-emerald-400 text-[#111111]' : 'bg-[#FFC400] text-[#111111]')"
                      x-text="mode === 'tutup' ? 'Tutup Mendadak' : (mode === 'buka' ? 'Buka Mendadak' : 'Otomatis')"></span>
            </div>
            <p class="text-[11px] font-medium text-gray-700 leading-snug">
                Gunakan untuk menutup atau membuka gym secara mendadak (misal: perbaikan alat, tanggal merah, atau jam tambahan).
            </p>

            <div class="grid grid-cols-3 gap-1.5">
                <label class="cursor-pointer">
                    <input type="radio" name="status_override" value="otomatis" x-model="mode" class="hidden">
                    <div :class="mode === 'otomatis' ? 'bg-[#FFC400] text-[#111111] shadow-[2px_2px_0px_#111111]' : 'bg-white text-gray-700'"
                         class="py-2 px-1.5 rounded-xl border-2 border-[#111111] text-center text-[11px] font-extrabold transition">
                        🕒 Otomatis
                    </div>
                </label>
                <label class="cursor-pointer">
                    <input type="radio" name="status_override" value="tutup" x-model="mode" class="hidden">
                    <div :class="mode === 'tutup' ? 'bg-red-500 text-white shadow-[2px_2px_0px_#111111]' : 'bg-white text-red-700'"
                         class="py-2 px-1.5 rounded-xl border-2 border-[#111111] text-center text-[11px] font-extrabold transition">
                        🔴 Tutup
                    </div>
                </label>
                <label class="cursor-pointer">
                    <input type="radio" name="status_override" value="buka" x-model="mode" class="hidden">
                    <div :class="mode === 'buka' ? 'bg-emerald-400 text-[#111111] shadow-[2px_2px_0px_#111111]' : 'bg-white text-emerald-800'"
                         class="py-2 px-1.5 rounded-xl border-2 border-[#111111] text-center text-[11px] font-extrabold transition">
                        🟢 Buka
                    </div>
                </label>
            </div>

            <div x-show="mode !== 'otomatis'" x-cloak class="space-y-2">
                <label class="block text-[10px] font-extrabold uppercase text-gray-700">Alasan / Keterangan (Opsional)</label>
                <input type="text" name="catatan_status" x-model="note" maxlength="120"
                       placeholder="Contoh: Perbaikan alat gym / Libur Tanggal Merah"
                       class="sketch-input py-1.5 text-xs">
                <div class="flex flex-wrap gap-1.5" x-show="mode === 'tutup'">
                    <button type="button" @click="note = 'Perbaikan alat gym'" class="px-2 py-0.5 rounded-lg bg-white border border-[#111111] text-[10px] font-bold hover:bg-[#FFC400] cursor-pointer">Perbaikan alat</button>
                    <button type="button" @click="note = 'Libur Tanggal Merah'" class="px-2 py-0.5 rounded-lg bg-white border border-[#111111] text-[10px] font-bold hover:bg-[#FFC400] cursor-pointer">Tanggal Merah</button>
                    <button type="button" @click="note = 'Sterilisasi & Pemeliharaan'" class="px-2 py-0.5 rounded-lg bg-white border border-[#111111] text-[10px] font-bold hover:bg-[#FFC400] cursor-pointer">Pemeliharaan</button>
                </div>
            </div>

            <button type="submit" class="w-full sketch-btn sketch-btn-black py-2 text-xs">
                Terapkan Status Gym Sekarang
            </button>
        </form>

        <div class="sketch-card-yellow p-5">
            <span class="sketch-badge bg-[#111111] text-[#FFC400] text-[10px]">PREVIEW TAMPILAN MEMBER &amp; TRAINER</span>
            <h2 class="font-display font-bold text-xl text-[#111111] mt-2">{{ $tentangKami->nama_gym }}</h2>
            <div class="text-sm text-[#111111]/90 mt-2 leading-relaxed [&_ul]:list-disc [&_ul]:pl-5 [&_ol]:list-decimal [&_ol]:pl-5">
                {!! $tentangKami->deskripsi !!}
            </div>
        </div>

        <div class="sketch-card p-5 space-y-2">
            <h3 class="font-display font-bold text-base text-[#111111]">Preview Waktu Operasional</h3>
            <div class="text-sm text-[#111111] leading-relaxed [&_ul]:list-disc [&_ul]:pl-5 [&_ol]:list-decimal [&_ol]:pl-5">
                {!! $operasionalHtml !!}
            </div>
        </div>
    </div>
</div>
@endsection
