@extends('layouts.dashboard')
@section('title', 'Dashboard Trainer')
@section('page-title', 'Dashboard Trainer')
@section('page-subtitle', 'Spesialisasi: '.($trainer->spesialisasi ?: 'Personal Trainer').' • Tarif Sesi: Rp '.number_format((float) $trainer->tarif_sesi, 0, ',', '.'))

@section('content')
<div class="space-y-6">

    {{-- Stat Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="sketch-card-yellow p-5 gsap-reveal">
            <p class="text-xs font-extrabold uppercase">Pengajuan Menunggu</p>
            <p class="font-display font-bold text-3xl mt-1">{{ $pengajuanMenunggu }}</p>
            <a href="{{ route('trainer.pengajuan.index') }}" class="sketch-btn sketch-btn-dark px-3 py-1.5 text-xs mt-3">Kelola Pengajuan →</a>
        </div>
        <div class="sketch-card-orange p-5 gsap-reveal">
            <p class="text-xs font-extrabold uppercase text-gray-600">Sesi Terkonfirmasi Lunas</p>
            <p class="font-display font-bold text-3xl mt-1">{{ $sesiSukses }}</p>
            <p class="text-xs font-bold text-[#C25400] mt-2">Siap dilatih</p>
        </div>
        <div class="sketch-card p-5 gsap-reveal">
            <p class="text-xs font-extrabold uppercase text-gray-600">Total Member Terdaftar</p>
            <p class="font-display font-bold text-3xl mt-1">{{ $totalMember }}</p>
            <a href="{{ route('trainer.member.index') }}" class="sketch-btn sketch-btn-yellow px-3 py-1.5 text-xs mt-3">Lihat Daftar Member →</a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Jadwal Mengajar --}}
        <div class="sketch-card p-5 gsap-reveal">
            <div class="flex items-center justify-between mb-3">
                <h2 class="font-display font-bold text-lg">Jadwal Mengajar Anda</h2>
                <a href="{{ route('trainer.jadwal.index') }}" class="sketch-btn sketch-btn-yellow px-3 py-1.5 text-xs">Semua →</a>
            </div>
            <div class="space-y-2.5">
                @forelse ($jadwalMengajar as $j)
                    <div class="p-3 rounded-xl bg-[#FFFBF0] border-2 border-[#111111] flex items-center justify-between">
                        <div>
                            <p class="font-bold text-sm">{{ $j->nama_kelas }}</p>
                            <p class="text-xs text-gray-700">{{ substr($j->jam_mulai, 0, 5) }} – {{ substr($j->jam_selesai, 0, 5) }}</p>
                        </div>
                        <span class="sketch-badge bg-[#FFC400]">{{ $j->hari }}</span>
                    </div>
                @empty
                    <p class="text-sm text-gray-600 text-center py-6">Belum ada jadwal kelas yang ditugaskan.</p>
                @endforelse
            </div>
        </div>

        {{-- Pengajuan Terbaru --}}
        <div class="sketch-card p-5 gsap-reveal">
            <div class="flex items-center justify-between mb-3">
                <h2 class="font-display font-bold text-lg">Pengajuan Sesi Terbaru</h2>
                <a href="{{ route('trainer.pengajuan.index') }}" class="sketch-btn sketch-btn-yellow px-3 py-1.5 text-xs">Kelola →</a>
            </div>
            <div class="space-y-2.5">
                @forelse ($pengajuanTerbaru as $p)
                    <div class="p-3 rounded-xl bg-[#FFFBF0] border-2 border-[#111111] flex items-center justify-between gap-2">
                        <div>
                            <p class="font-bold text-sm">{{ $p->member?->nama_lengkap ?? '-' }}</p>
                            <p class="text-xs text-gray-700">{{ $p->tanggal_sesi->translatedFormat('d M Y') }} • {{ substr($p->jam_mulai, 0, 5) }}</p>
                        </div>
                        <span class="sketch-badge bg-[#FFF4CC]">{{ $p->status_label }}</span>
                    </div>
                @empty
                    <p class="text-sm text-gray-600 text-center py-6">Belum ada pengajuan sesi dari member.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
