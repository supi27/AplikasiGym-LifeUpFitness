<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Jadwal Kelas</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111111; }
        .header { border-bottom: 3px solid #111111; padding-bottom: 10px; margin-bottom: 14px; }
        .header h1 { margin: 0; font-size: 17px; }
        .meta { margin: 4px 0 0; font-size: 10px; color: #444444; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #111111; padding: 6px 8px; text-align: left; vertical-align: top; }
        th { background: #FFC400; font-weight: bold; }
        .footer { margin-top: 14px; font-size: 10px; color: #555555; text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $tentangKami->nama_gym ?? 'Lifeup Fitness' }} — Jadwal Latihan & Kelas Mingguan</h1>
        <p class="meta">Dicetak: {{ now()->format('d/m/Y H:i') }} | Total Kelas: {{ $jadwals->count() }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 30px;">No</th>
                <th style="width: 80px;">Hari</th>
                <th style="width: 110px;">Waktu</th>
                <th>Nama Kelas</th>
                <th>Trainer Pengajar</th>
                <th style="width: 90px;">Peserta / Kuota</th>
                <th style="width: 110px;">Biaya</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($jadwals as $i => $j)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td><strong>{{ $j->hari }}</strong></td>
                    <td>{{ substr($j->jam_mulai, 0, 5) }} – {{ substr($j->jam_selesai, 0, 5) }}</td>
                    <td><strong>{{ $j->nama_kelas }}</strong></td>
                    <td>{{ $j->trainer?->nama_lengkap ?? '-' }} ({{ $j->trainer?->username ?? '-' }})</td>
                    <td>{{ $j->peserta_count }} / {{ $j->kapasitas ?? '∞' }}</td>
                    <td>{{ (float) $j->biaya > 0 ? 'Rp '.number_format((float) $j->biaya, 0, ',', '.') : 'Gratis (Paket)' }}</td>
                </tr>
            @empty
                <tr><td colspan="7" style="text-align:center;">Belum ada jadwal kelas.</td></tr>
            @endforelse
        </tbody>
    </table>

    <p class="footer">Dokumen resmi dicetak dari Sistem Informasi Manajemen Gym {{ $tentangKami->nama_gym ?? 'Lifeup Fitness' }}.</p>
</body>
</html>
