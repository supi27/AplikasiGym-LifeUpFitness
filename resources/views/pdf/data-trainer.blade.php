<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Data Trainer</title>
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
        <h1>{{ $tentangKami->nama_gym ?? 'Lifeup Fitness' }} — Laporan Data Trainer</h1>
        <p class="meta">Dicetak: {{ now()->format('d/m/Y H:i') }} | Total Trainer: {{ $trainers->count() }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 30px;">No</th>
                <th style="width: 80px;">ID Trainer</th>
                <th>Nama Lengkap</th>
                <th style="width: 85px;">Jenis Kelamin</th>
                <th style="width: 115px;">No HP / WA</th>
                <th>Spesialisasi</th>
                <th style="width: 120px;">Tarif per Sesi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($trainers as $i => $t)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td><strong>{{ $t->username }}</strong></td>
                    <td>{{ $t->nama_lengkap }}</td>
                    <td>{{ $t->jenis_kelamin_label }}</td>
                    <td>{{ $t->no_hp }}</td>
                    <td>{{ $t->spesialisasi ?: '-' }}</td>
                    <td><strong>Rp {{ number_format((float) $t->tarif_sesi, 0, ',', '.') }}</strong></td>
                </tr>
            @empty
                <tr><td colspan="7" style="text-align:center;">Belum ada data trainer.</td></tr>
            @endforelse
        </tbody>
    </table>

    <p class="footer">Dokumen resmi dicetak dari Sistem Informasi Manajemen Gym {{ $tentangKami->nama_gym ?? 'Lifeup Fitness' }}.</p>
</body>
</html>
