@extends('layouts.dashboard')
@section('title', 'Dashboard Admin')
@section('page-title', 'Dashboard Admin')
@section('page-subtitle', 'Ringkasan operasional Lifeup Fitness secara realtime.')

@section('content')
<div class="space-y-6">

    {{-- Stat Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="sketch-card-yellow p-5 gsap-reveal">
            <p class="text-xs font-extrabold uppercase tracking-wider text-[#111111]/80">Member Aktif</p>
            <p class="font-display font-bold text-3xl text-[#111111] mt-1">{{ $memberAktif }}</p>
            <p class="text-xs font-bold text-[#111111]/75 mt-1">Keanggotaan berjalan</p>
        </div>
        <div class="sketch-card p-5 gsap-reveal">
            <p class="text-xs font-extrabold uppercase tracking-wider text-gray-600">Total Trainer</p>
            <p class="font-display font-bold text-3xl text-[#111111] mt-1">{{ $totalTrainer }}</p>
            <p class="text-xs font-bold text-gray-600 mt-1">Instruktur aktif</p>
        </div>
        <div class="sketch-card-orange p-5 gsap-reveal">
            <p class="text-xs font-extrabold uppercase tracking-wider text-gray-600">Pendapatan Bulan Ini</p>
            <p class="font-display font-bold text-2xl text-[#111111] mt-1">Rp {{ number_format($pendapatanBulanIni, 0, ',', '.') }}</p>
            <p class="text-xs font-bold text-[#C25400] mt-1">Transaksi berhasil</p>
        </div>
        <div class="sketch-card p-5 gsap-reveal">
            <p class="text-xs font-extrabold uppercase tracking-wider text-gray-600">Pengajuan Sesi Baru</p>
            <p class="font-display font-bold text-3xl text-[#111111] mt-1">{{ $pengajuanMenunggu }}</p>
            <p class="text-xs font-bold text-gray-600 mt-1">{{ $pengumumanAktif }} pengumuman aktif</p>
        </div>
    </div>

    {{-- Chart + Pengajuan Terbaru --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="sketch-card p-5 lg:col-span-2 gsap-reveal">
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-display font-bold text-lg text-[#111111]">Grafik Pendapatan 6 Bulan Terakhir</h2>
                <a href="{{ route('admin.laporan.index') }}" class="sketch-btn sketch-btn-yellow px-3 py-1.5 text-xs">Lihat Laporan →</a>
            </div>
            <div class="h-64">
                <canvas id="admin-revenue-chart"
                        data-labels="{{ json_encode($chartLabels) }}"
                        data-values="{{ json_encode($chartValues) }}"></canvas>
            </div>
        </div>

        <div class="sketch-card p-5 gsap-reveal">
            <h2 class="font-display font-bold text-lg text-[#111111] mb-4">Pengajuan Sesi Terbaru</h2>
            <div class="space-y-3">
                @forelse ($pengajuanTerbaru as $p)
                    <div class="p-3 rounded-xl bg-[#FFFBF0] border-2 border-[#111111] text-xs">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-[#111111]">{{ $p->member?->nama_lengkap ?? '-' }}</span>
                            <span class="sketch-badge bg-[#FFC400] text-[10px]">{{ $p->status_label }}</span>
                        </div>
                        <p class="text-gray-700 mt-1">Trainer: <strong>{{ $p->trainer?->nama_lengkap ?? '-' }}</strong></p>
                        <p class="text-gray-600">{{ $p->tanggal_sesi->translatedFormat('d M Y') }} • {{ substr($p->jam_mulai, 0, 5) }}</p>
                    </div>
                @empty
                    <p class="text-sm text-gray-600 text-center py-8">Belum ada pengajuan sesi.</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Transaksi Terbaru --}}
    <div class="sketch-card p-5 gsap-reveal">
        <div class="flex items-center justify-between mb-4">
            <h2 class="font-display font-bold text-lg text-[#111111]">Transaksi Terbaru</h2>
            <a href="{{ route('admin.laporan.index') }}" class="sketch-btn sketch-btn-yellow px-3 py-1.5 text-xs">Semua Laporan</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead>
                    <tr class="border-b-2 border-[#111111] bg-[#FFF4CC]">
                        <th class="py-2.5 px-3 font-extrabold">Kode</th>
                        <th class="py-2.5 px-3 font-extrabold">Member</th>
                        <th class="py-2.5 px-3 font-extrabold">Jenis</th>
                        <th class="py-2.5 px-3 font-extrabold">Nominal</th>
                        <th class="py-2.5 px-3 font-extrabold">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse ($transaksiTerbaru as $trx)
                        <tr class="hover:bg-[#FFFBF0]">
                            <td class="py-2.5 px-3 font-bold">{{ $trx->kode_transaksi }}</td>
                            <td class="py-2.5 px-3">{{ $trx->member?->nama_lengkap ?? '-' }} ({{ $trx->member?->username ?? '-' }})</td>
                            <td class="py-2.5 px-3">{{ $trx->jenis_label }}</td>
                            <td class="py-2.5 px-3 font-bold">Rp {{ number_format((float) $trx->nominal, 0, ',', '.') }}</td>
                            <td class="py-2.5 px-3">
                                <span class="sketch-badge {{ $trx->status === 'berhasil' ? 'bg-[#FFC400]' : 'bg-gray-100' }}">{{ ucfirst($trx->status) }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-6 text-center text-gray-500">Belum ada transaksi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const ctx = document.getElementById('admin-revenue-chart');
        if (!ctx || !window.Chart) return;
        const labels = JSON.parse(ctx.dataset.labels || '[]');
        const values = JSON.parse(ctx.dataset.values || '[]');
        new window.Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Pendapatan (Rp)',
                    data: values,
                    backgroundColor: ['#FFC400', '#FF7A00', '#FFC400', '#FF7A00', '#FFC400', '#111111'],
                    borderColor: '#111111',
                    borderWidth: 2,
                    borderRadius: 8,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true }
                }
            }
        });
    });
</script>
@endpush
