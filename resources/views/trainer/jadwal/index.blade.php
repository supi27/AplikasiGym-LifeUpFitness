@extends('layouts.dashboard')
@section('title', 'Jadwal Mengajar')
@section('page-title', 'Jadwal Mengajar')
@section('page-subtitle', 'Daftar jadwal kelas yang ditugaskan oleh Admin Lifeup Fitness kepada Anda.')

@section('content')
<div class="space-y-6">

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        @forelse ($jadwals as $j)
            <div class="sketch-card sketch-card-hover p-5 space-y-2 gsap-reveal">
                <div class="flex items-center justify-between">
                    <span class="sketch-badge bg-[#FFC400]">{{ $j->hari }}</span>
                    <span class="text-xs font-extrabold text-[#C25400]">{{ substr($j->jam_mulai, 0, 5) }} – {{ substr($j->jam_selesai, 0, 5) }}</span>
                </div>
                <h3 class="font-display font-bold text-xl text-[#111111] pt-1">{{ $j->nama_kelas }}</h3>
                <p class="text-xs font-semibold text-gray-700">Peserta terdaftar: <strong>{{ $j->peserta_count }} / {{ $j->kapasitas ?? '∞' }}</strong></p>
                <div class="pt-2">
                    <a href="{{ route('forum.kelas.show', $j) }}" class="w-full sketch-btn sketch-btn-orange py-2 text-xs text-center">
                        💬 Buka Forum Kelas →
                    </a>
                </div>
            </div>
        @empty
            <div class="sketch-card p-8 text-center md:col-span-3 text-gray-600">Belum ada jadwal mengajar yang ditetapkan admin.</div>
        @endforelse
    </div>
</div>
@endsection
