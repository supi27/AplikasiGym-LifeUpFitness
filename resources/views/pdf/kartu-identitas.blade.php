<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kartu Identitas {{ $user->username }}</title>
    <style>
        @page { margin: 0; }
        body {
            margin: 0;
            font-family: DejaVu Sans, sans-serif;
            background: #FFC400;
            color: #111111;
        }
        .card {
            width: 100%;
            height: 100%;
            box-sizing: border-box;
            border: 4px solid #111111;
            background: #FFC400;
        }
        .top-bar {
            background: #111111;
            color: #FFC400;
            padding: 10px 16px;
            border-bottom: 3px solid #FF7A00;
        }
        .top-table { width: 100%; border-collapse: collapse; }
        .brand { font-size: 15px; font-weight: bold; letter-spacing: 0.5px; }
        .sub { font-size: 8px; color: #FFFFFF; margin-top: 2px; }
        .role-pill {
            display: inline-block;
            background: #FFC400;
            color: #111111;
            font-size: 9px;
            font-weight: bold;
            padding: 3px 9px;
            border-radius: 99px;
            text-transform: uppercase;
        }
        .body-wrap { padding: 14px 16px; }
        .content-table { width: 100%; border-collapse: collapse; }
        .avatar-box {
            width: 72px;
            height: 72px;
            border-radius: 12px;
            border: 3px solid #111111;
            background: #FFFFFF;
            text-align: center;
            vertical-align: middle;
            overflow: hidden;
        }
        .avatar-box img {
            width: 72px;
            height: 72px;
            object-fit: cover;
        }
        .avatar-initial {
            font-size: 28px;
            font-weight: bold;
            color: #111111;
            line-height: 72px;
        }
        .id-code {
            display: inline-block;
            background: #111111;
            color: #FFC400;
            padding: 3px 9px;
            font-size: 12px;
            font-weight: bold;
            border-radius: 6px;
            letter-spacing: 1px;
        }
        .name {
            font-size: 15px;
            font-weight: bold;
            margin: 6px 0 4px;
            color: #111111;
        }
        .meta {
            font-size: 9.5px;
            line-height: 1.55;
            color: #111111;
        }
        .footer-strip {
            margin-top: 10px;
            padding-top: 6px;
            border-top: 1.5px dashed #111111;
            font-size: 8px;
            color: #111111;
        }
    </style>
</head>
<body>
    <div class="card">
        <div class="top-bar">
            @php
                $logoFile = public_path('images/logo-lifeup-fitness.png');
                $logoBase64 = is_file($logoFile) ? 'data:image/png;base64,'.base64_encode(file_get_contents($logoFile)) : null;
            @endphp
            <table class="top-table">
                <tr>
                    @if ($logoBase64)
                    <td style="width: 34px; vertical-align: middle; padding-right: 8px;">
                        <img src="{{ $logoBase64 }}" alt="Logo" style="width: 30px; height: 30px; border-radius: 6px; border: 1.5px solid #FFC400; display: block;">
                    </td>
                    @endif
                    <td style="vertical-align: middle;">
                        <div class="brand">{{ strtoupper($tentangKami->nama_gym ?? 'LIFEUP FITNESS') }}</div>
                        <div class="sub">KARTU IDENTITAS RESMI</div>
                    </td>
                    <td style="text-align: right;">
                        <span class="role-pill">{{ strtoupper($user->role) }}</span>
                    </td>
                </tr>
            </table>
        </div>

        <div class="body-wrap">
            <table class="content-table">
                <tr>
                    <td style="width: 86px; vertical-align: top;">
                        <div class="avatar-box">
                            @if ($fotoBase64)
                                <img src="{{ $fotoBase64 }}" alt="{{ $user->nama_lengkap }}">
                            @else
                                <div class="avatar-initial">{{ strtoupper(substr($user->nama_lengkap, 0, 1)) }}</div>
                            @endif
                        </div>
                    </td>
                    <td style="vertical-align: top; padding-left: 10px;">
                        <span class="id-code">{{ $user->username }}</span>
                        <div class="name">{{ $user->nama_lengkap }}</div>
                        <div class="meta">
                            <strong>JK / No HP:</strong> {{ $user->jenis_kelamin_label }} &bull; {{ $user->no_hp }}<br>
                            @if ($user->isMember())
                                <strong>Paket:</strong> {{ $user->paket?->nama_paket ?? '-' }}<br>
                                <strong>Berlaku s.d.:</strong> {{ $user->tanggal_berakhir->format('d-m-Y') }} ({{ ucfirst($user->status) }})
                            @elseif ($user->isTrainer())
                                <strong>Spesialisasi:</strong> {{ $user->spesialisasi ?: 'Personal Trainer' }}<br>
                                <strong>Tarif Sesi:</strong> Rp {{ number_format((float) $user->tarif_sesi, 0, ',', '.') }}
                            @else
                                <strong>Jabatan:</strong> Administrator Resmi<br>
                                <strong>Status:</strong> Aktif
                            @endif
                        </div>
                    </td>
                </tr>
            </table>

            <div class="footer-strip">
                {{ $tentangKami->alamat ?? 'Lifeup Fitness Center' }} &bull; {{ $tentangKami->kontak ?? '' }}
            </div>
        </div>
    </div>
</body>
</html>
