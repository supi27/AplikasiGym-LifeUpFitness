@extends('layouts.dashboard')
@section('title', 'Kritik, Saran & Pengaduan')
@section('page-title', 'Kritik, Saran & Pengaduan')
@section('page-subtitle', 'Sampaikan masukan atau pengaduan Anda kepada Admin Lifeup Fitness secara langsung atau anonim.')

@section('content')
@php $storeRoute = route(auth()->user()->role.'.aspirasi.store'); @endphp
<div class="grid grid-cols-1 lg:grid-cols-5 gap-4 items-start">
    {{-- Form Pengajuan (Compact agar pas 1 layar tanpa scroll) --}}
    <form method="POST" action="{{ $storeRoute }}" class="sketch-card p-4 sm:p-5 space-y-2.5 lg:col-span-2 gsap-reveal">
        @csrf
        <h2 class="font-display font-bold text-base sm:text-lg text-[#111111]">Ajukan Masukan Baru</h2>

        <div>
            <label class="block text-[11px] font-extrabold uppercase mb-1">Kategori</label>
            <div class="grid grid-cols-3 gap-1.5" x-data="{ kat: '{{ old('kategori', 'saran') }}' }">
                @foreach (['kritik' => 'Kritik', 'saran' => 'Saran', 'pengaduan' => 'Pengaduan'] as $val => $lbl)
                    <label class="flex items-center justify-center gap-1 py-1.5 px-2 rounded-xl border-2 border-[#111111] font-bold text-xs cursor-pointer transition"
                           :class="kat === '{{ $val }}' ? 'bg-[#FFC400]' : 'bg-white hover:bg-[#FFFBF0]'">
                        <input type="radio" name="kategori" value="{{ $val }}" x-model="kat" class="accent-[#111111]">
                        <span>{{ $lbl }}</span>
                    </label>
                @endforeach
            </div>
        </div>

        <div>
            <label class="block text-[11px] font-extrabold uppercase mb-1">Subjek / Judul</label>
            <input type="text" name="subjek" value="{{ old('subjek') }}" required maxlength="150" placeholder="Contoh: AC di area kardio kurang dingin" class="sketch-input py-1.5 text-sm">
        </div>

        <div>
            <label class="block text-[11px] font-extrabold uppercase mb-1">Isi Kritik / Saran / Pengaduan</label>
            <textarea name="isi" rows="3" required placeholder="Tuliskan detail masukan atau pengaduan Anda..." class="sketch-input py-1.5 text-sm">{{ old('isi') }}</textarea>
        </div>

        <label class="flex items-start gap-2 p-2.5 rounded-xl bg-[#FFFBF0] border-2 border-[#111111] cursor-pointer">
            <input type="checkbox" name="is_anonymous" value="1" @checked(old('is_anonymous')) class="w-4 h-4 mt-0.5 accent-[#111111] shrink-0">
            <span class="text-[11px] leading-snug">
                <strong class="block text-[#111111]">Kirim sebagai Anonim (Anonymous)</strong>
                <span class="text-gray-600">Nama dan ID Anda akan disembunyikan dari tampilan Admin.</span>
            </span>
        </label>

        <button type="submit" class="w-full sketch-btn sketch-btn-orange py-2 text-xs sm:text-sm">
            Kirim ke Admin
        </button>
    </form>

    {{-- Riwayat Masukan Pengguna (Scroll internal di desktop agar halaman tetap pas 1 layar) --}}
    <div class="sketch-card p-4 sm:p-5 lg:col-span-3 flex flex-col lg:h-[calc(100dvh-16rem)] lg:min-h-[370px] lg:max-h-[465px] gsap-reveal">
        <div class="flex items-center justify-between gap-2 mb-3 shrink-0">
            <h2 class="font-display font-bold text-base sm:text-lg text-[#111111]">Riwayat Kritik, Saran &amp; Pengaduan Anda</h2>
            <span class="sketch-badge bg-[#FFF4CC] text-[11px]">{{ $aspirasis->count() }} Data</span>
        </div>
        <div data-lenis-prevent class="space-y-3 overflow-y-auto overscroll-contain flex-1 pr-0.5">
            @forelse ($aspirasis as $item)
                <div class="p-4 rounded-2xl bg-[#FFFBF0] border-2 border-[#111111] space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="sketch-badge bg-[#FFC400]">{{ $item->kategori_label }}</span>
                            <span class="sketch-badge {{ $item->is_anonymous ? 'bg-[#111111] text-[#FFC400]' : 'bg-white' }}">
                                {{ $item->is_anonymous ? 'Anonim' : 'Dengan Nama' }}
                            </span>
                            <span class="sketch-badge {{ $item->status === 'ditindaklanjuti' ? 'bg-green-200' : ($item->status === 'dibaca' ? 'bg-blue-100' : 'bg-[#FFF4CC]') }}">
                                {{ $item->status_label }}
                            </span>
                        </div>
                        <span class="text-[11px] font-bold text-gray-600">{{ $item->created_at->translatedFormat('d M Y H:i') }}</span>
                    </div>

                    <h3 class="font-display font-bold text-base text-[#111111]">{{ $item->subjek }}</h3>
                    <p class="text-sm text-gray-800 whitespace-pre-line">{{ $item->isi }}</p>

                    @if ($item->tanggapan_admin)
                        <div class="p-3 rounded-xl bg-white border-2 border-[#FF7A00] text-xs space-y-1">
                            <p class="font-extrabold text-[#C25400]">Tanggapan Admin ({{ $item->ditanggapi_pada?->translatedFormat('d M Y H:i') }}):</p>
                            <p class="text-gray-800 whitespace-pre-line">{{ $item->tanggapan_admin }}</p>
                        </div>
                    @endif

                    <div class="pt-1 flex items-center justify-between gap-2">
                        <a href="{{ route('aspirasi.chat.show', $item) }}" class="sketch-btn {{ $item->sesi_selesai_pada ? 'sketch-btn-white' : 'sketch-btn-yellow' }} px-3.5 py-1.5 text-xs">
                            {{ $item->sesi_selesai_pada ? 'Riwayat Chat Admin' : '💬 Chat dengan Admin' }}
                        </a>
                        @if ($item->sesi_selesai_pada)
                            <span class="text-[11px] font-bold text-gray-500">Sesi pengaduan selesai</span>
                        @endif
                    </div>
                </div>
            @empty
                <p class="text-sm text-gray-600 text-center py-10">Anda belum pernah mengirimkan kritik, saran, atau pengaduan.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
