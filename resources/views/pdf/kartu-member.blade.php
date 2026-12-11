<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kartu Member {{ $member->username }}</title>
    <style>
        @page { margin: 0; }
        body { margin: 0; font-family: DejaVu Sans, sans-serif; background: #FFC400; color: #111111; }
        .card { width: 100%; height: 100%; box-sizing: border-box; border: 4px solid #111111; }
        .header { background: #111111; color: #FFC400; padding: 12px 18px; }
        .header h1 { margin: 0; font-size: 16px; letter-spacing: 1px; }
        .header p { margin: 2px 0 0; font-size: 9px; color: #FFFFFF; }
        .body { padding: 16px 18px; }
        .id-badge { display: inline-block; background: #111111; color: #FFC400; padding: 4px 10px; font-size: 14px; font-weight: bold; border-radius: 6px; }
        .name { font-size: 18px; font-weight: bold; margin: 10px 0 4px; }
        .meta { font-size: 10px; line-height: 1.6; }
    </style>
</head>
<body>
    <div class="card">
        <div class="header">
            @php
                $logoFile = public_path('images/logo-lifeup-fitness.png');
                $logoBase64 = is_file($logoFile) ? 'data:image/png;base64,'.base64_encode(file_get_contents($logoFile)) : null;
            @endphp
            <table style="width:100%; border-collapse:collapse;">
                <tr>
                    @if ($logoBase64)
                    <td style="width:34px; vertical-align:middle; padding-right:8px;">
                        <img src="{{ $logoBase64 }}" alt="Logo" style="width:28px; height:28px; border-radius:6px; border:1.5px solid #FFC400; display:block;">
                    </td>
                    @endif
                    <td style="vertical-align:middle;">
                        <h1>{{ strtoupper($tentangKami->nama_gym ?? 'LIFEUP FITNESS') }}</h1>
                        <p>KARTU KEANGGOTAAN RESMI</p>
                    </td>
                </tr>
            </table>
        </div>
        <div class="body">
            <span class="id-badge">{{ $member->username }}</span>
            <div class="name">{{ $member->nama_lengkap }}</div>
            <div class="meta">
                <strong>Paket:</strong> {{ $member->paket?->nama_paket ?? '-' }}<br>
                <strong>No HP:</strong> {{ $member->no_hp }}<br>
                <strong>Berlaku s.d.:</strong> {{ $member->tanggal_berakhir->format('d-m-Y') }}
            </div>
        </div>
    </div>
</body>
</html>
