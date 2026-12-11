@extends('layouts.dashboard')
@section('title', 'Pemberitahuan')
@section('page-title', 'Pemberitahuan & Riwayat Notifikasi')
@section('page-subtitle', 'Informasi terbaru dari Admin Lifeup Fitness beserta riwayat notifikasi akun Anda.')
@section('page-actions')
    <a href="{{ route('pemberitahuan.riwayat.cetak') }}" target="_blank" class="sketch-btn sketch-btn-orange px-3.5 py-2 text-xs sm:text-sm">
        Cetak Riwayat (PDF)
    </a>
    @if ($notifikasiBaru->count() > 0)
        <form method="POST" action="{{ route('pemberitahuan.notifikasi.read-all') }}">
            @csrf
            <button type="submit" class="sketch-btn sketch-btn-yellow px-3.5 py-2 text-xs sm:text-sm">
                ✓ Tandai Semua Dibaca
            </button>
        </form>
    @endif
    @if ($riwayatNotifikasi->count() > 0)
        <form method="POST" action="{{ route('pemberitahuan.notifikasi.destroy-all') }}" data-confirm="Hapus seluruh riwayat notifikasi akun Anda?">
            @csrf @method('DELETE')
            <button type="submit" class="sketch-btn sketch-btn-white px-3.5 py-2 text-xs sm:text-sm text-[#C25400]">
                Hapus Semua Riwayat
            </button>
        </form>
    @endif
@endsection

@section('content')
<div class="space-y-6" x-data="{ tab: 'terbaru' }">
    {{-- Tabs --}}
    <div class="flex flex-wrap gap-2 gsap-reveal">
        <button type="button" @click="tab = 'terbaru'" :class="tab === 'terbaru' ? 'sketch-btn-dark' : 'sketch-btn-white'" class="sketch-btn px-4 py-2 text-sm">
            Pemberitahuan Aktif ({{ $pengumuman->count() + $notifikasiBaru->count() }})
        </button>
        <button type="button" @click="tab = 'riwayat'" :class="tab === 'riwayat' ? 'sketch-btn-dark' : 'sketch-btn-white'" class="sketch-btn px-4 py-2 text-sm">
            Riwayat Notifikasi &amp; Arsip ({{ $riwayatNotifikasi->count() + ($riwayatPengumuman?->count() ?? 0) }})
        </button>
    </div>

    {{-- Tab 1: Pemberitahuan Aktif & Notifikasi Belum Dibaca --}}
    <div x-show="tab === 'terbaru'" class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="space-y-4 gsap-reveal">
            <h2 class="font-display font-bold text-lg text-[#111111]">Pengumuman Resmi Admin</h2>
            @forelse ($pengumuman as $item)
                <div class="sketch-card p-5 space-y-2">
                    <div class="flex items-start justify-between gap-2">
                        <h3 class="font-display font-bold text-base text-[#111111]">{{ $item->judul }}</h3>
                        <span class="sketch-badge bg-[#FFC400] shrink-0">Aktif</span>
                    </div>
                    <p class="text-xs font-bold text-[#C25400]">
                        {{ $item->tanggal_mulai->translatedFormat('d M Y') }} – {{ $item->tanggal_berakhir->translatedFormat('d M Y') }}
                    </p>
                    <p class="text-sm text-gray-800 whitespace-pre-line">{{ $item->isi }}</p>
                </div>
            @empty
                <div class="sketch-card p-6 text-center text-gray-600 text-sm">Belum ada pengumuman aktif saat ini.</div>
            @endforelse
        </div>

        <div class="space-y-4 gsap-reveal">
            <div class="flex items-center justify-between gap-2">
                <h2 class="font-display font-bold text-lg text-[#111111]">Notifikasi Akun Terbaru</h2>
                @if ($notifikasiBaru->count() > 0)
                    <span class="sketch-badge bg-[#FFC400] text-[11px]">{{ $notifikasiBaru->count() }} Belum Dibaca</span>
                @endif
            </div>
            @forelse ($notifikasiBaru as $n)
                @php $notifUrl = \App\Notifications\GymNotification::resolveUrlForUser(auth()->user(), $n->data['url'] ?? null, $n->data['kategori'] ?? 'umum'); @endphp
                <div class="sketch-card-yellow p-4 space-y-1.5">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <h3 class="font-display font-bold text-sm text-[#111111] truncate">{{ $n->data['judul'] ?? 'Notifikasi' }}</h3>
                            <span class="sketch-badge bg-[#111111] text-[#FFC400] text-[10px]">Baru</span>
                        </div>
                        <span class="text-[11px] font-bold text-gray-700 shrink-0">{{ $n->created_at->diffForHumans() }}</span>
                    </div>
                    <p class="text-xs text-[#111111]/90">{{ $n->data['pesan'] ?? '' }}</p>
                    <div class="flex flex-wrap items-center justify-between gap-2 pt-2">
                        <a href="{{ $notifUrl }}" class="sketch-btn sketch-btn-white px-3 py-1 text-xs">Buka Halaman →</a>
                        <div class="flex items-center gap-1.5">
                            <form method="POST" action="{{ route('pemberitahuan.notifikasi.read', $n->id) }}">
                                @csrf
                                <button type="submit" class="sketch-btn sketch-btn-dark px-3 py-1 text-xs">✓ Tandai Dibaca</button>
                            </form>
                            <form method="POST" action="{{ route('pemberitahuan.notifikasi.destroy', $n->id) }}" data-confirm="Hapus notifikasi ini?">
                                @csrf @method('DELETE')
                                <button type="submit" class="sketch-btn sketch-btn-white px-3 py-1 text-xs text-[#C25400]">Hapus</button>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <div class="sketch-card p-6 text-center text-gray-600 text-sm">
                    Semua notifikasi sudah dibaca. Lihat arsipnya pada tab <strong>Riwayat Notifikasi &amp; Arsip</strong>.
                </div>
            @endforelse
        </div>
    </div>

    {{-- Tab 2: Riwayat Notifikasi (Sudah Dibaca — Auto-Hapus 30 Hari) & Arsip Pengumuman --}}
    <div x-show="tab === 'riwayat'" x-cloak class="space-y-6">
        <div class="sketch-card p-5">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                <div>
                    <h2 class="font-display font-bold text-lg text-[#111111]">Riwayat Notifikasi Akun Anda</h2>
                    <p class="text-xs font-semibold text-gray-600">Notifikasi yang sudah ditandai dibaca otomatis berpindah ke sini dan terhapus otomatis setelah <strong>30 hari</strong>.</p>
                </div>
                <a href="{{ route('pemberitahuan.riwayat.cetak') }}" target="_blank" class="sketch-btn sketch-btn-yellow px-3 py-1.5 text-xs">Cetak PDF</a>
            </div>
            <div class="overflow-x-auto mt-3">
                <table class="w-full text-sm text-left">
                    <thead>
                        <tr class="border-b-2 border-[#111111] bg-[#FFF4CC]">
                            <th class="py-2.5 px-3 font-extrabold">Waktu</th>
                            <th class="py-2.5 px-3 font-extrabold">Judul</th>
                            <th class="py-2.5 px-3 font-extrabold">Pesan</th>
                            <th class="py-2.5 px-3 font-extrabold">Dibaca</th>
                            <th class="py-2.5 px-3 font-extrabold text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse ($riwayatNotifikasi as $n)
                            @php $notifUrl = \App\Notifications\GymNotification::resolveUrlForUser(auth()->user(), $n->data['url'] ?? null, $n->data['kategori'] ?? 'umum'); @endphp
                            <tr class="hover:bg-[#FFFBF0]">
                                <td class="py-2.5 px-3 text-xs font-semibold whitespace-nowrap">{{ $n->created_at->translatedFormat('d M Y H:i') }}</td>
                                <td class="py-2.5 px-3 font-bold">{{ $n->data['judul'] ?? 'Notifikasi' }}</td>
                                <td class="py-2.5 px-3 text-xs text-gray-700">{{ $n->data['pesan'] ?? '' }}</td>
                                <td class="py-2.5 px-3 text-xs font-semibold text-gray-600 whitespace-nowrap">
                                    {{ $n->read_at?->translatedFormat('d M Y H:i') ?? '-' }}
                                </td>
                                <td class="py-2.5 px-3 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ $notifUrl }}" class="sketch-btn sketch-btn-yellow px-2.5 py-1 text-xs">Buka →</a>
                                        <form method="POST" action="{{ route('pemberitahuan.notifikasi.destroy', $n->id) }}" data-confirm="Hapus riwayat notifikasi ini?" class="inline">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="sketch-btn sketch-btn-white px-2.5 py-1 text-xs text-[#C25400]">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-6 text-center text-gray-500">Belum ada riwayat notifikasi yang sudah dibaca.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="sketch-card p-5">
            <h2 class="font-display font-bold text-lg text-[#111111] mb-4">Riwayat Pengumuman Terdahulu (Arsip)</h2>
            <div class="space-y-3">
                @forelse ($riwayatPengumuman ?? [] as $arsip)
                    <div class="p-4 rounded-xl bg-[#FFFBF0] border-2 border-[#111111]">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="font-display font-bold text-sm text-[#111111]">{{ $arsip->judul }}</h3>
                            <span class="sketch-badge bg-gray-200 text-[11px]">Arsip</span>
                        </div>
                        <p class="text-xs font-bold text-gray-600 mt-0.5">
                            Periode: {{ $arsip->tanggal_mulai->translatedFormat('d M Y') }} – {{ $arsip->tanggal_berakhir->translatedFormat('d M Y') }}
                        </p>
                        <p class="text-xs text-gray-800 mt-1.5 whitespace-pre-line">{{ $arsip->isi }}</p>
                    </div>
                @empty
                    <p class="text-sm text-gray-500 text-center py-4">Belum ada riwayat pengumuman terdahulu.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
