<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Transaksi Lifeup Fitness</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111111; }
        .header { border-bottom: 3px solid #111111; padding-bottom: 10px; margin-bottom: 16px; }
        .header h1 { margin: 0; font-size: 18px; }
        .meta { font-size: 10px; color: #444; margin-top: 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #111111; padding: 6px 8px; text-align: left; }
        th { background: #FFC400; font-weight: bold; }
        .right { text-align: right; }
        .total-row { background: #FFF4CC; font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $tentangKami->nama_gym ?? 'Lifeup Fitness' }} — Laporan Transaksi</h1>
        @php
            $periodePdf = match ($periode) {
                'harian' => 'Tanggal '.\Carbon\Carbon::parse($tanggal ?? now())->translatedFormat('d M Y'),
                'rentang' => \Carbon\Carbon::parse($tanggalDari ?? now())->translatedFormat('d M Y').' s.d. '.\Carbon\Carbon::parse($tanggalSampai ?? now())->translatedFormat('d M Y'),
                'tahunan' => 'Tahun '.$tahun,
                default => \Carbon\Carbon::create()->month($bulan)->translatedFormat('F').' '.$tahun,
            };
        @endphp
        <div class="meta">
            Periode: {{ $periodePdf }} |
            Jenis: {{ ucfirst($jenis) }} |
            Dicetak: {{ now()->format('d/m/Y H:i') }} WITA
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Tanggal Bayar</th>
                <th>Kode Transaksi</th>
                <th>Member</th>
                <th>Jenis</th>
                <th class="right">Nominal</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($transaksi as $i => $trx)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $trx->dibayar_pada?->format('d/m/Y H:i') ?? '-' }}</td>
                    <td>{{ $trx->kode_transaksi }}</td>
                    <td>{{ $trx->member?->nama_lengkap ?? '-' }} ({{ $trx->member?->username ?? '-' }})</td>
                    <td>{{ $trx->jenis_label }}</td>
                    <td class="right">Rp {{ number_format((float) $trx->nominal, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="6" style="text-align:center;">Tidak ada transaksi pada periode ini.</td></tr>
            @endforelse
            <tr class="total-row">
                <td colspan="5" class="right">TOTAL PENDAPATAN</td>
                <td class="right">Rp {{ number_format($totalPendapatan, 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>
</body>
</html>
