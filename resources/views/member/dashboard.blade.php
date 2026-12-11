@extends('layouts.dashboard')
@section('title', 'Dashboard Member')
@section('page-title', 'Dashboard Member')
@section('page-subtitle', 'Status keanggotaan, pengumuman terbaru, dan aktivitas latihan Anda.')

@section('content')
<div class="space-y-6">
    {{-- H-3 Warning Banner --}}
    @if ($member->isHampirHabis())
        <div class="p-4 rounded-2xl bg-[#FF7A00] text-[#111111] border-[2.5px] border-[#111111] shadow-[5px_5px_0px_#111111] flex flex-col sm:flex-row sm:items-center justify-between gap-3 gsap-reveal">
            <div>
                <p class="font-display font-bold text-lg">⚠️ Masa Aktif Hampir Habis!</p>
                <p class="text-sm font-semibold">Keanggotaan Anda tersisa <strong>{{ $member->sisa_hari }} hari</strong> lagi (berakhir {{ $member->tanggal_berakhir->translatedFormat('d M Y') }}). Perpanjang sekarang agar latihan tetap lancar!</p>
            </div>
            <a href="{{ route('member.paket.index') }}" class="sketch-btn sketch-btn-dark px-4 py-2 text-xs shrink-0">Perpanjang Sekarang</a>
        </div>
    @elseif (! $member->isAktif())
        <div class="p-4 rounded-2xl bg-white border-[2.5px] border-[#C25400] shadow-[5px_5px_0px_#C25400] flex flex-col sm:flex-row sm:items-center justify-between gap-3 gsap-reveal">
            <div>
                <p class="font-display font-bold text-lg text-[#C25400]">Masa Aktif Anda Telah Berakhir</p>
                <p class="text-sm font-semibold text-gray-800">Pilih paket gym baru dan bayar via QRIS untuk mengaktifkan kembali keanggotaan Anda.</p>
            </div>
            <a href="{{ route('member.paket.index') }}" class="sketch-btn sketch-btn-orange px-4 py-2 text-xs shrink-0">Pilih Paket Gym</a>
        </div>
    @endif

    {{-- Top Welcome + Membership Card --}}
    @php
        $totalDurasi = max(1, (int) ($member->paket?->durasi_hari ?? 30));
        $persenAktif = min(100, max(0, (int) round(($member->sisa_hari / $totalDurasi) * 100)));
    @endphp
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <div class="sketch-card-yellow p-6 lg:col-span-2 flex flex-col justify-between gap-4 gsap-reveal">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <span class="sketch-badge bg-[#111111] text-[#FFC400]">ID MEMBER: {{ auth()->user()->username }}</span>
                    <h1 class="font-display font-bold text-2xl sm:text-3xl text-[#111111] mt-2">Halo, {{ auth()->user()->nama_lengkap }}!</h1>
                    <p class="text-sm font-semibold text-[#111111]/80 mt-0.5">Paket: {{ $member->paket?->nama_paket ?? '-' }}</p>
                </div>
                <div class="flex flex-col items-end gap-2">
                    <span class="sketch-badge {{ $member->isAktif() ? 'bg-[#111111] text-[#FFC400]' : 'bg-white text-[#C25400]' }} px-3 py-1 text-xs uppercase tracking-wider">
                        {{ $member->isHampirHabis() ? '● Hampir Habis' : ($member->isAktif() ? '● Keanggotaan Aktif' : '● Kedaluwarsa') }}
                    </span>
                    <a href="{{ route('member.jadwal.index') }}" class="sketch-btn sketch-btn-white px-3 py-1.5 text-xs">
                        Lihat Jadwal Kelas →
                    </a>
                </div>
            </div>

            {{-- Progress Bar Masa Aktif --}}
            <div class="space-y-1.5">
                <div class="flex items-center justify-between text-xs font-extrabold text-[#111111]/85">
                    <span>Progres Masa Aktif</span>
                    <span>{{ $persenAktif }}% tersisa</span>
                </div>
                <div class="w-full h-3.5 rounded-full bg-white border-2 border-[#111111] overflow-hidden">
                    <div class="h-full bg-[#111111] transition-all duration-500" style="width: {{ $persenAktif }}%;"></div>
                </div>
            </div>

            <div class="flex flex-wrap items-end justify-between gap-4 pt-3 border-t-2 border-[#111111]/20">
                <div>
                    <p class="text-xs font-extrabold uppercase">Sisa Masa Aktif</p>
                    <p class="font-display font-bold text-4xl text-[#111111]">{{ $member->sisa_hari }} <span class="text-lg">Hari</span></p>
                </div>
                <div class="text-right">
                    <p class="text-xs font-extrabold uppercase">Berlaku Hingga</p>
                    <p class="font-display font-bold text-lg text-[#111111]">{{ $member->tanggal_berakhir->translatedFormat('d M Y') }}</p>
                </div>
            </div>
        </div>

        <div class="sketch-card p-5 flex flex-col justify-between gap-3.5 gsap-reveal">
            <div>
                <h2 class="font-display font-bold text-lg text-[#111111]">Aksi Cepat</h2>
                <p class="text-xs text-gray-600 mt-0.5">Pintasan layanan utama &amp; target nutrisi harian.</p>
            </div>
            <div class="space-y-2.5 flex-1 flex flex-col justify-center">
                <a href="{{ route('member.paket.index') }}" class="w-full sketch-btn sketch-btn-orange py-2.5 text-sm">Perpanjang Paket (QR)</a>
                <a href="{{ route('member.trainer.index') }}" class="w-full sketch-btn sketch-btn-yellow py-2.5 text-sm">Pesan Personal Trainer</a>
                <a href="{{ route('member.tdee.index') }}" class="w-full sketch-btn sketch-btn-dark py-2.5 text-sm">🔥 Kalkulator TDEE Pro</a>
                <div class="grid grid-cols-2 gap-2">
                    <a href="{{ route('member.riwayat.index') }}" class="sketch-btn sketch-btn-white py-2 px-2 text-xs text-center">Riwayat &amp; PDF</a>
                    <a href="{{ route('member.aspirasi.index') }}" class="sketch-btn sketch-btn-white py-2 px-2 text-xs text-center">Kritik &amp; Saran</a>
                </div>
            </div>
        </div>
    </div>

    {{-- Pengumuman + Status Pengajuan Trainer --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="sketch-card p-5 gsap-reveal">
            <div class="flex items-center justify-between mb-3">
                <h2 class="font-display font-bold text-lg">Pengumuman Terbaru</h2>
                <a href="{{ route('member.pemberitahuan.index') }}" class="sketch-btn sketch-btn-yellow px-3 py-1.5 text-xs">Semua →</a>
            </div>
            <div class="space-y-3">
                @forelse ($pengumumanAktif as $item)
                    <div class="p-3.5 rounded-xl bg-[#FFFBF0] border-2 border-[#111111]">
                        <p class="font-bold text-sm text-[#111111]">{{ $item->judul }}</p>
                        <p class="text-xs text-gray-700 mt-1">{{ Str::limit($item->isi, 110) }}</p>
                    </div>
                @empty
                    <p class="text-sm text-gray-600 text-center py-6">Belum ada pengumuman aktif.</p>
                @endforelse
            </div>
        </div>

        <div class="sketch-card p-5 gsap-reveal">
            <div class="flex items-center justify-between mb-3">
                <h2 class="font-display font-bold text-lg">Status Pemesanan Trainer</h2>
                <a href="{{ route('member.trainer.index') }}" class="sketch-btn sketch-btn-yellow px-3 py-1.5 text-xs">Kelola →</a>
            </div>
            <div class="space-y-2.5">
                @forelse ($pengajuanTerbaru as $p)
                    <div class="p-3.5 rounded-xl bg-[#FFFBF0] border-2 border-[#111111] flex items-center justify-between gap-2">
                        <div>
                            <p class="font-bold text-sm">{{ $p->trainer?->nama_lengkap ?? '-' }}</p>
                            <p class="text-xs text-gray-700">{{ $p->tanggal_sesi->translatedFormat('d M Y') }} • {{ substr($p->jam_mulai, 0, 5) }}</p>
                        </div>
                        <span class="sketch-badge bg-[#FFC400]">{{ $p->status_label }}</span>
                    </div>
                @empty
                    <p class="text-sm text-gray-600 text-center py-6">Belum ada pemesanan trainer.</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Riwayat Pembayaran Terbaru (Termasuk Registrasi + Cetak Struk) --}}
    <div class="sketch-card p-5 gsap-reveal">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
            <div>
                <h2 class="font-display font-bold text-lg text-[#111111]">Riwayat Pembayaran Terbaru</h2>
                <p class="text-xs text-gray-600">Bukti pembayaran registrasi, perpanjangan paket, sesi trainer, dan kelas Anda.</p>
            </div>
            <a href="{{ route('member.riwayat.index') }}" class="sketch-btn sketch-btn-yellow px-3 py-1.5 text-xs">Lihat Semua →</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead>
                    <tr class="border-b-2 border-[#111111] bg-[#FFF4CC] text-xs">
                        <th class="py-2 px-3 font-extrabold">Tanggal</th>
                        <th class="py-2 px-3 font-extrabold">Kode</th>
                        <th class="py-2 px-3 font-extrabold">Jenis &amp; Detail</th>
                        <th class="py-2 px-3 font-extrabold">Nominal</th>
                        <th class="py-2 px-3 font-extrabold">Status</th>
                        <th class="py-2 px-3 font-extrabold text-right">Struk</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse ($riwayatTerbaru as $trx)
                        <tr class="hover:bg-[#FFFBF0]">
                            <td class="py-2.5 px-3 text-xs font-semibold whitespace-nowrap">{{ ($trx->dibayar_pada ?? $trx->created_at)->translatedFormat('d M Y H:i') }}</td>
                            <td class="py-2.5 px-3 text-xs font-bold whitespace-nowrap">{{ $trx->kode_transaksi }}</td>
                            <td class="py-2.5 px-3 text-xs">
                                <span class="font-bold text-[#111111]">{{ $trx->jenis_label }}</span>
                                <span class="text-gray-600">
                                    @if ($trx->paket) — {{ $trx->paket->nama_paket }}
                                    @elseif ($trx->pengajuan) — {{ $trx->pengajuan->trainer?->nama_lengkap }}
                                    @elseif ($trx->jadwal) — {{ $trx->jadwal->nama_kelas }}
                                    @endif
                                </span>
                            </td>
                            <td class="py-2.5 px-3 text-xs font-extrabold whitespace-nowrap">Rp {{ number_format((float) $trx->nominal, 0, ',', '.') }}</td>
                            <td class="py-2.5 px-3">
                                <span class="sketch-badge {{ $trx->status === 'berhasil' ? 'bg-[#FFC400]' : ($trx->status === 'pending' ? 'bg-orange-200' : 'bg-gray-200') }}">{{ ucfirst($trx->status) }}</span>
                            </td>
                            <td class="py-2.5 px-3 text-right">
                                @if ($trx->status === 'berhasil')
                                    <a href="{{ route('member.riwayat.struk', $trx) }}" target="_blank"
                                       class="sketch-btn sketch-btn-dark px-2.5 py-1 text-xs whitespace-nowrap">
                                        🧾 Struk
                                    </a>
                                @else
                                    <span class="text-xs text-gray-400">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-6 text-center text-sm text-gray-500">Belum ada riwayat pembayaran.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
