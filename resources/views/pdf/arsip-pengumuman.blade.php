<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Arsip Pengumuman</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111111; }
        .header { border-bottom: 3px solid #111111; padding-bottom: 10px; margin-bottom: 16px; }
        .header h1 { margin: 0; font-size: 17px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #111111; padding: 6px 8px; text-align: left; vertical-align: top; }
        th { background: #FFC400; }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $tentangKami->nama_gym ?? 'Lifeup Fitness' }} — Laporan Arsip Pengumuman</h1>
        <p style="margin:4px 0 0;">Dicetak: {{ now()->format('d/m/Y H:i') }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Judul</th>
                <th>Isi Pengumuman</th>
                <th>Periode Berlaku</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($arsip as $i => $item)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td><strong>{{ $item->judul }}</strong></td>
                    <td>{{ $item->isi }}</td>
                    <td>{{ $item->tanggal_mulai->format('d/m/Y') }} – {{ $item->tanggal_berakhir->format('d/m/Y') }}</td>
                </tr>
            @empty
                <tr><td colspan="4" style="text-align:center;">Belum ada arsip pengumuman.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
