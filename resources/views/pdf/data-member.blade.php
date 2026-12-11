<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Data Member</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111111; }
        .header { border-bottom: 3px solid #111111; padding-bottom: 10px; margin-bottom: 14px; }
        .header h1 { margin: 0; font-size: 17px; }
        .meta { margin: 4px 0 0; font-size: 10px; color: #444444; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #111111; padding: 6px 8px; text-align: left; vertical-align: top; }
        th { background: #FFC400; font-weight: bold; }
        .badge { display: inline-block; padding: 2px 7px; border: 1px solid #111111; border-radius: 10px; font-size: 10px; font-weight: bold; }
        .badge-aktif { background: #FFC400; }
        .badge-exp { background: #EEEEEE; color: #666666; }
        .footer { margin-top: 14px; font-size: 10px; color: #555555; text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $tentangKami->nama_gym ?? 'Lifeup Fitness' }} — Laporan Data Member</h1>
        <p class="meta">Dicetak: {{ now()->format('d/m/Y H:i') }} | Total Member: {{ $members->count() }} (Aktif: {{ $members->where('status', 'aktif')->count() }})</p>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 30px;">No</th>
                <th style="width: 75px;">ID Member</th>
                <th>Nama Lengkap</th>
                <th style="width: 75px;">Jenis Kelamin</th>
                <th style="width: 105px;">No HP / WA</th>
                <th>Paket Aktif</th>
                <th style="width: 130px;">Masa Berlaku</th>
                <th style="width: 65px;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($members as $i => $m)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td><strong>{{ $m->username }}</strong></td>
                    <td>{{ $m->nama_lengkap }}</td>
                    <td>{{ $m->jenis_kelamin_label }}</td>
                    <td>{{ $m->no_hp }}</td>
                    <td>{{ $m->paket?->nama_paket ?? '-' }}</td>
                    <td>
                        {{ $m->tanggal_mulai?->format('d/m/Y') ?? '-' }} – {{ $m->tanggal_berakhir?->format('d/m/Y') ?? '-' }}<br>
                        <small>({{ $m->sisa_hari }} hari tersisa)</small>
                    </td>
                    <td>
                        <span class="badge {{ $m->status === 'aktif' ? 'badge-aktif' : 'badge-exp' }}">
                            {{ ucfirst($m->status) }}
                        </span>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" style="text-align:center;">Belum ada data member.</td></tr>
            @endforelse
        </tbody>
    </table>

    <p class="footer">Dokumen resmi dicetak dari Sistem Informasi Manajemen Gym {{ $tentangKami->nama_gym ?? 'Lifeup Fitness' }}.</p>
</body>
</html>
