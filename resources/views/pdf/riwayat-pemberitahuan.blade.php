<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Riwayat Pemberitahuan {{ $user->username }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111111; }
        .header { border-bottom: 3px solid #111111; padding-bottom: 10px; margin-bottom: 16px; }
        .header h1 { margin: 0; font-size: 17px; }
        h2 { font-size: 13px; margin: 16px 0 6px; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        th, td { border: 1px solid #111111; padding: 6px 8px; text-align: left; vertical-align: top; }
        th { background: #FFC400; }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $tentangKami->nama_gym ?? 'Lifeup Fitness' }} — Riwayat Pemberitahuan &amp; Notifikasi</h1>
        <p style="margin:4px 0 0;">Pengguna: <strong>{{ $user->nama_lengkap }} ({{ $user->username }} — {{ ucfirst($user->role) }})</strong> | Dicetak: {{ now()->format('d/m/Y H:i') }}</p>
    </div>

    <h2>1. Riwayat Notifikasi Akun</h2>
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Waktu</th>
                <th>Judul</th>
                <th>Pesan</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($notifikasi as $i => $n)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $n->created_at->format('d/m/Y H:i') }}</td>
                    <td><strong>{{ $n->data['judul'] ?? 'Notifikasi' }}</strong></td>
                    <td>{{ $n->data['pesan'] ?? '' }}</td>
                    <td>{{ $n->read_at ? 'Sudah Dibaca' : 'Belum Dibaca' }}</td>
                </tr>
            @empty
                <tr><td colspan="5" style="text-align:center;">Tidak ada riwayat notifikasi akun.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>2. Arsip Pengumuman Gym</h2>
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Judul</th>
                <th>Isi Pengumuman</th>
                <th>Periode</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($riwayatPengumuman as $i => $item)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td><strong>{{ $item->judul }}</strong></td>
                    <td>{{ $item->isi }}</td>
                    <td>{{ $item->tanggal_mulai->format('d/m/Y') }} – {{ $item->tanggal_berakhir->format('d/m/Y') }}</td>
                </tr>
            @empty
                <tr><td colspan="4" style="text-align:center;">Tidak ada arsip pengumuman.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
