@extends('layouts.dashboard')
@section('title', 'Tentang Kami')
@section('page-title', 'Tentang Kami')
@section('page-subtitle', 'Profil resmi, lokasi, kontak, dan jam operasional Lifeup Fitness.')

@section('content')
<div class="space-y-4">
    <div class="sketch-card-yellow p-5 sm:p-6 gsap-reveal">
        <span class="sketch-badge bg-[#111111] text-[#FFC400] text-[11px]">PROFIL GYM</span>
        <h1 class="font-display font-bold text-2xl sm:text-3xl text-[#111111] mt-2">{{ $tentangKami->nama_gym ?? 'Lifeup Fitness' }}</h1>
        <div class="text-sm sm:text-base text-[#111111]/90 font-medium mt-2 leading-relaxed [&_ul]:list-disc [&_ul]:pl-5 [&_ol]:list-decimal [&_ol]:pl-5">
            {!! $tentangKami->deskripsi ?? 'Pusat kebugaran modern Lifeup Fitness.' !!}
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="sketch-card p-5 space-y-2.5 gsap-reveal">
            <h2 class="font-display font-bold text-lg text-[#111111]">Lokasi &amp; Kontak</h2>
            <div>
                <p class="text-xs font-extrabold uppercase text-gray-500">Alamat</p>
                <p class="text-sm font-bold text-[#111111] mt-0.5">{{ $tentangKami->alamat ?? '-' }}</p>
            </div>
            <div>
                <p class="text-xs font-extrabold uppercase text-gray-500">Kontak / WhatsApp / Email</p>
                @php
                    $rawKontak = (string) ($tentangKami->kontak ?? '');
                    $kontakParts = array_values(array_filter(array_map('trim', preg_split('/\s*[|\n;]\s*/', $rawKontak) ?: [])));
                @endphp
                @if (empty($kontakParts))
                    <p class="text-sm font-bold text-[#C25400] mt-0.5">-</p>
                @else
                    <div class="flex flex-wrap gap-2 mt-1.5">
                        @foreach ($kontakParts as $part)
                            @if (filter_var($part, FILTER_VALIDATE_EMAIL))
                                <a href="mailto:{{ $part }}"
                                   class="sketch-btn sketch-btn-white px-3 py-1.5 text-xs inline-flex items-center gap-1.5 text-[#111111]">
                                    <svg class="w-3.5 h-3.5 text-[#FF7A00] shrink-0" fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                    </svg>
                                    <span>{{ $part }}</span>
                                </a>
                            @elseif (preg_match('/(\+?62|0)[0-9\-\s]{7,}/', $part))
                                @php
                                    $waDigits = preg_replace('/[^0-9]/', '', $part);
                                    if (str_starts_with($waDigits, '0')) {
                                        $waDigits = '62'.substr($waDigits, 1);
                                    }
                                @endphp
                                <a href="https://wa.me/{{ $waDigits }}" target="_blank" rel="noopener"
                                   class="sketch-btn sketch-btn-yellow px-3 py-1.5 text-xs inline-flex items-center gap-1.5 text-[#111111]">
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                                    </svg>
                                    <span>{{ $part }} ↗</span>
                                </a>
                            @else
                                <span class="text-sm font-bold text-[#C25400]">{{ $part }}</span>
                            @endif
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <div class="sketch-card p-5 space-y-2.5 gsap-reveal">
            <h2 class="font-display font-bold text-lg text-[#111111]">Waktu Operasional</h2>
            @php $jam = $tentangKami->jam_operasional ?? []; @endphp
            @if (isset($jam['html']) && is_string($jam['html']))
                <div class="text-sm text-[#111111] leading-relaxed [&_ul]:list-disc [&_ul]:pl-5 [&_ol]:list-decimal [&_ol]:pl-5">
                    {!! $jam['html'] !!}
                </div>
            @else
                <div class="divide-y divide-gray-200">
                    @foreach ($jam as $hari => $waktu)
                        <div class="py-2 flex items-center justify-between text-sm">
                            <span class="font-bold text-[#111111]">{{ $hari }}</span>
                            <span class="sketch-badge bg-[#FFF4CC]">{{ $waktu }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
