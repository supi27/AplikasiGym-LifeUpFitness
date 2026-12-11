<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Kritik, Saran &amp; Pengaduan</title>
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
        <h1>{{ $tentangKami->nama_gym ?? 'Lifeup Fitness' }} — Laporan Kritik, Saran &amp; Pengaduan</h1>
        <p style="margin:4px 0 0;">Filter Kategori: {{ ucfirst($kategori) }} | Status: {{ ucfirst($status) }} | Periode: {{ $periodeLabel ?? 'Semua Periode' }} | Dicetak: {{ now()->format('d/m/Y H:i') }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Tanggal</th>
                <th>Pengirim</th>
                <th>Kategori</th>
                <th>Subjek &amp; Isi</th>
                <th>Status</th>
                <th>Tanggapan Admin</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($aspirasis as $i => $item)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $item->created_at->format('d/m/Y H:i') }}</td>
                    <td>{{ $item->nama_tampil }}</td>
                    <td>{{ $item->kategori_label }}</td>
                    <td><strong>{{ $item->subjek }}</strong><br>{{ $item->isi }}</td>
                    <td>{{ $item->status_label }}</td>
                    <td>{{ $item->tanggapan_admin ?: '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="7" style="text-align:center;">Belum ada data kritik, saran, atau pengaduan.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
