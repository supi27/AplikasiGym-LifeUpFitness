@extends('layouts.dashboard')
@section('title', 'Forum Diskusi Kelas')
@section('page-title', 'Forum Diskusi Kelas')
@section('page-subtitle', 'Ruang diskusi khusus Trainer pengampu dan seluruh Member yang terdaftar pada kelas.')

@section('content')
<div class="space-y-5">
    @if ($kelasList->isEmpty())
        <div class="sketch-card p-8 text-center space-y-3">
            <div class="w-14 h-14 mx-auto rounded-2xl bg-[#FFF4CC] border-2 border-[#111111] flex items-center justify-center text-2xl">💬</div>
            <h2 class="font-display font-bold text-lg text-[#111111]">Belum Ada Forum Kelas Tersedia</h2>
            <p class="text-sm text-gray-600 max-w-md mx-auto">
                @if (auth()->user()->isMember())
                    Forum kelas akan otomatis terbuka setelah Anda mengikuti kelas gratis atau melunasi kelas berbayar melalui menu <strong>Jadwal Kelas</strong>.
                @elseif (auth()->user()->isTrainer())
                    Anda belum ditugaskan sebagai pengampu kelas apa pun. Forum akan otomatis aktif begitu Admin menugaskan kelas kepada Anda.
                @else
                    Belum ada jadwal kelas yang terdaftar di sistem.
                @endif
            </p>
            @if (auth()->user()->isMember())
                <a href="{{ route('member.jadwal.index') }}" class="sketch-btn sketch-btn-yellow px-5 py-2 text-sm inline-flex">Lihat Jadwal Kelas →</a>
            @endif
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach ($kelasList as $kelas)
                <div class="sketch-card p-5 flex flex-col justify-between gap-4">
                    <div class="space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="sketch-badge bg-[#FFC400]">{{ $kelas->hari }}</span>
                            <span class="text-xs font-extrabold text-gray-600">
                                {{ substr($kelas->jam_mulai, 0, 5) }} – {{ substr($kelas->jam_selesai, 0, 5) }}
                            </span>
                        </div>
                        <h3 class="font-display font-bold text-lg text-[#111111]">{{ $kelas->nama_kelas }}</h3>
                        <p class="text-xs font-bold text-gray-700">
                            Trainer: <span class="text-[#C25400]">{{ $kelas->trainer?->nama_lengkap ?? '-' }}</span>
                        </p>
                        <div class="flex flex-wrap gap-1.5 pt-1">
                            <span class="sketch-badge bg-white text-[11px]">👥 {{ $kelas->peserta_count }} Peserta</span>
                            <span class="sketch-badge bg-[#FFF4CC] text-[11px]">💬 {{ $kelas->forum_pesan_count }} Pesan</span>
                        </div>
                    </div>

                    <a href="{{ route('forum.kelas.show', $kelas) }}" class="w-full sketch-btn sketch-btn-orange py-2 text-xs text-center">
                        Buka Forum Diskusi →
                    </a>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
