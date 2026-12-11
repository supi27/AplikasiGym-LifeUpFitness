<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Kategori Paket Gym</title>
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
        .badge-non { background: #EEEEEE; color: #666666; }
        .footer { margin-top: 14px; font-size: 10px; color: #555555; text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $tentangKami->nama_gym ?? 'Lifeup Fitness' }} — Daftar Kategori Paket Gym</h1>
        <p class="meta">Dicetak: {{ now()->format('d/m/Y H:i') }} | Total Paket: {{ $pakets->count() }} (Aktif: {{ $pakets->where('aktif', true)->count() }})</p>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 30px;">No</th>
                <th style="width: 130px;">Nama Paket</th>
                <th style="width: 95px;">Harga</th>
                <th style="width: 75px;">Durasi</th>
                <th style="width: 145px;">Kelas Termasuk</th>
                <th>Deskripsi</th>
                <th style="width: 65px;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($pakets as $i => $p)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td><strong>{{ $p->nama_paket }}</strong></td>
                    <td><strong>Rp {{ number_format((float) $p->harga, 0, ',', '.') }}</strong></td>
                    <td>{{ $p->durasi_hari }} Hari</td>
                    <td>
                        @if ($p->jadwalKelas->isNotEmpty())
                            {{ $p->jadwalKelas->map(fn ($k) => $k->nama_kelas.' ('.$k->hari.')')->implode(', ') }}
                        @else
                            -
                        @endif
                    </td>
                    <td>{{ $p->deskripsi ?: '-' }}</td>
                    <td>
                        <span class="badge {{ $p->aktif ? 'badge-aktif' : 'badge-non' }}">
                            {{ $p->aktif ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" style="text-align:center;">Belum ada kategori paket.</td></tr>
            @endforelse
        </tbody>
    </table>

    <p class="footer">Dokumen resmi dicetak dari Sistem Informasi Manajemen Gym {{ $tentangKami->nama_gym ?? 'Lifeup Fitness' }}.</p>
</body>
</html>
