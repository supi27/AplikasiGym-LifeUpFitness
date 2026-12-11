<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $judulLaporan }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111111; }
        .header { border-bottom: 3px solid #111111; padding-bottom: 10px; margin-bottom: 16px; }
        .header h1 { margin: 0; font-size: 17px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #111111; padding: 6px 8px; text-align: left; vertical-align: top; }
        th { background: #FFC400; }
        .right { text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $tentangKami->nama_gym ?? 'Lifeup Fitness' }} — {{ $judulLaporan }}</h1>
        <p style="margin:4px 0 0;">Dicetak: {{ now()->format('d/m/Y H:i') }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Member</th>
                <th>Trainer</th>
                <th>Tanggal &amp; Jam Sesi</th>
                <th>Catatan</th>
                <th class="right">Tarif</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($pengajuans as $i => $p)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $p->member?->nama_lengkap ?? '-' }} ({{ $p->member?->username ?? '-' }})</td>
                    <td>{{ $p->trainer?->nama_lengkap ?? '-' }} ({{ $p->trainer?->username ?? '-' }})</td>
                    <td>{{ $p->tanggal_sesi->format('d/m/Y') }} {{ substr($p->jam_mulai, 0, 5) }}</td>
                    <td>{{ $p->catatan ?: '-' }}</td>
                    <td class="right">Rp {{ number_format((float) $p->harga, 0, ',', '.') }}</td>
                    <td>{{ $p->status_label }}</td>
                </tr>
            @empty
                <tr><td colspan="7" style="text-align:center;">Belum ada riwayat pengajuan sesi.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
