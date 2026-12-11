<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kartu Identitas {{ $user->username }}</title>
    <style>
        @page { margin: 0; }
        html, body {
            margin: 0;
            padding: 0;
            font-family: DejaVu Sans, sans-serif;
            background: #FFC400;
            color: #111111;
        }
        .card-page {
            width: 352pt;
            height: 217pt;
            border: 4pt solid #111111;
            background: #FFC400;
            overflow: hidden;
            position: relative;
        }
        .page-break {
            page-break-after: always;
        }
        .top-bar {
            background: #111111;
            color: #FFC400;
            padding: 8pt 14pt;
            border-bottom: 2.5pt solid #FF7A00;
        }
        .top-table { width: 100%; border-collapse: collapse; }
        .brand { font-size: 13pt; font-weight: bold; letter-spacing: 0.4pt; }
        .sub { font-size: 7pt; color: #FFFFFF; margin-top: 1.5pt; }
        .role-pill {
            display: inline-block;
            background: #FFC400;
            color: #111111;
            font-size: 8pt;
            font-weight: bold;
            padding: 2.5pt 8pt;
            border-radius: 99pt;
            text-transform: uppercase;
        }
        .body-wrap { padding: 11pt 14pt; }
        .content-table { width: 100%; border-collapse: collapse; }
        .avatar-box {
            width: 68pt;
            height: 68pt;
            border-radius: 10pt;
            border: 2.5pt solid #111111;
            background: #FFFFFF;
            text-align: center;
            vertical-align: middle;
            overflow: hidden;
        }
        .avatar-box img {
            width: 68pt;
            height: 68pt;
            object-fit: cover;
        }
        .avatar-initial {
            font-size: 26pt;
            font-weight: bold;
            color: #111111;
            line-height: 68pt;
        }
        .id-code {
            display: inline-block;
            background: #111111;
            color: #FFC400;
            padding: 2.5pt 8pt;
            font-size: 11pt;
            font-weight: bold;
            border-radius: 5pt;
            letter-spacing: 0.8pt;
        }
        .name {
            font-size: 13.5pt;
            font-weight: bold;
            margin: 5pt 0 3pt;
            color: #111111;
        }
        .meta {
            font-size: 8.5pt;
            line-height: 1.48;
            color: #111111;
        }
        .footer-strip {
            position: absolute;
            left: 14pt;
            right: 14pt;
            bottom: 9pt;
            padding-top: 5pt;
            border-top: 1.2pt dashed #111111;
            font-size: 7pt;
            color: #111111;
        }

        /* Sisi Belakang */
        .back-top-bar {
            background: #111111;
            color: #FFC400;
            padding: 5.5pt 12pt;
            border-bottom: 2pt solid #FF7A00;
        }
        .back-body { padding: 5pt 10pt 0; }
        .stamp-grid {
            width: 100%;
            border-collapse: separate;
            border-spacing: 3pt;
        }
        .stamp-cell {
            width: 25%;
            height: 24pt;
            border-radius: 5pt;
            text-align: center;
            vertical-align: middle;
            padding: 1.5pt;
        }
        .stamp-filled {
            background: #111111;
            color: #FFC400;
            border: 1.2pt solid #111111;
        }
        .stamp-empty {
            background: #FFFBF0;
            color: #888888;
            border: 1pt dashed #111111;
        }
        .stamp-milestone {
            background: #FFF4CC;
            color: #C25400;
            border: 1.2pt dashed #FF7A00;
        }
        .stamp-num { font-size: 5.8pt; font-weight: bold; display: block; line-height: 1.1; }
        .stamp-mark { font-size: 7.5pt; font-weight: bold; display: block; line-height: 1.1; }
        .stamp-date { font-size: 5.5pt; color: #FFFFFF; display: block; line-height: 1.1; }
        .reward-box {
            margin: 3pt 3pt 0;
            background: #FFFBF0;
            border: 1.2pt solid #111111;
            border-radius: 5pt;
            padding: 3.5pt 6pt;
            font-size: 6.2pt;
            line-height: 1.3;
        }
        .info-panel {
            background: #FFFBF0;
            border: 1.8pt solid #111111;
            border-radius: 8pt;
            padding: 8pt 10pt;
            font-size: 8pt;
            line-height: 1.5;
        }
        .info-panel ul {
            margin: 4pt 0 0;
            padding-left: 14pt;
        }
        .info-panel li {
            margin-bottom: 2.5pt;
        }
    </style>
</head>
<body>
    @php
        $logoFile = public_path('images/logo-lifeup-fitness.png');
        $logoBase64 = is_file($logoFile) ? 'data:image/png;base64,'.base64_encode(file_get_contents($logoFile)) : null;
        $gymName = strtoupper($tentangKami->nama_gym ?? 'LIFEUP FITNESS');
        $loyaltyData = $loyalty ?? ['total' => 0, 'siklus' => 1, 'terisi' => 0, 'penuh' => false, 'stamps' => []];
    @endphp

    {{-- ================= HALAMAN 1: SISI DEPAN ================= --}}
    <div class="card-page page-break">
        <div class="top-bar">
            <table class="top-table">
                <tr>
                    @if ($logoBase64)
                    <td style="width: 30pt; vertical-align: middle; padding-right: 7pt;">
                        <img src="{{ $logoBase64 }}" alt="Logo" style="width: 26pt; height: 26pt; border-radius: 5pt; border: 1.5pt solid #FFC400; display: block;">
                    </td>
                    @endif
                    <td style="vertical-align: middle;">
                        <div class="brand">{{ $gymName }}</div>
                        <div class="sub">KARTU IDENTITAS RESMI</div>
                    </td>
                    <td style="text-align: right; vertical-align: middle;">
                        <span class="role-pill">{{ $user->isAdmin() ? strtoupper($user->title_label) : strtoupper($user->role) }}</span>
                    </td>
                </tr>
            </table>
        </div>

        <div class="body-wrap">
            <table class="content-table">
                <tr>
                    <td style="width: 76pt; vertical-align: top;">
                        <div class="avatar-box">
                            @if ($fotoBase64)
                                <img src="{{ $fotoBase64 }}" alt="{{ $user->nama_lengkap }}">
                            @else
                                <div class="avatar-initial">{{ strtoupper(substr($user->nama_lengkap, 0, 1)) }}</div>
                            @endif
                        </div>
                    </td>
                    <td style="vertical-align: top; padding-left: 9pt;">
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
                                <strong>Jabatan:</strong> {{ $user->title_label }}<br>
                                <strong>Status:</strong> Aktif
                            @endif
                        </div>
                    </td>
                </tr>
            </table>
        </div>

        <div class="footer-strip">
            {{ $tentangKami->alamat ?? 'Lifeup Fitness Center' }} &bull; {{ $tentangKami->kontak ?? '' }}
        </div>
    </div>

    {{-- ================= HALAMAN 2: SISI BELAKANG ================= --}}
    <div class="card-page">
        <div class="back-top-bar">
            <table class="top-table">
                <tr>
                    <td style="vertical-align: middle;">
                        @if ($user->isMember())
                            <div class="brand" style="font-size: 9.5pt; white-space: nowrap;">LOYALITAS 12x PERPANJANGAN</div>
                            <div class="sub" style="font-size: 6.3pt;">1 Tahun Langganan &bull; Reset Otomatis Setelah 12/12</div>
                        @elseif ($user->isTrainer())
                            <div class="brand" style="font-size: 9.5pt; white-space: nowrap;">KARTU STAF PERSONAL TRAINER</div>
                            <div class="sub" style="font-size: 6.3pt;">Identitas Resmi Pengampu Kelas &amp; Sesi Latihan</div>
                        @else
                            <div class="brand" style="font-size: 9.5pt; white-space: nowrap;">KARTU OTORITAS ADMINISTRATOR</div>
                            <div class="sub" style="font-size: 6.3pt;">Pengelola Resmi {{ $tentangKami->nama_gym ?? 'Lifeup Fitness' }}</div>
                        @endif
                    </td>
                    <td style="text-align: right; vertical-align: middle; white-space: nowrap;">
                        @if ($user->isMember())
                            <span class="role-pill" style="font-size: 7pt; padding: 2pt 7pt; white-space: nowrap; {{ $loyaltyData['penuh'] ? 'background:#FF7A00;color:#111111;' : '' }}">
                                {{ $loyaltyData['penuh'] ? '12/12 SIAP KLAIM!' : 'SIKLUS #'.$loyaltyData['siklus'].' • '.$loyaltyData['terisi'].'/12' }}
                            </span>
                        @else
                            <span class="role-pill" style="font-size: 7pt; padding: 2pt 7pt;">{{ $user->username }}</span>
                        @endif
                    </td>
                </tr>
            </table>
        </div>

        <div class="back-body">
            @if ($user->isMember())
                <table class="stamp-grid">
                    @for ($row = 0; $row < 3; $row++)
                        <tr>
                            @for ($col = 0; $col < 4; $col++)
                                @php
                                    $slot = $row * 4 + $col + 1;
                                    $filled = $slot <= $loyaltyData['terisi'];
                                    $stampDate = $loyaltyData['stamps'][$slot - 1] ?? null;
                                    $milestoneLabel = match ($slot) {
                                        3 => 'GRATIS AIR',
                                        6 => '1x KELAS',
                                        12 => 'MERCH',
                                        default => null,
                                    };
                                @endphp
                                <td class="stamp-cell {{ $filled ? 'stamp-filled' : ($milestoneLabel ? 'stamp-milestone' : 'stamp-empty') }}">
                                    @if ($filled)
                                        <span class="stamp-num">BLN {{ str_pad((string) $slot, 2, '0', STR_PAD_LEFT) }}{{ $milestoneLabel ? ' ★' : '' }}</span>
                                        <span class="stamp-mark">&#10003; LUNAS</span>
                                        <span class="stamp-date">{{ $stampDate }}</span>
                                    @else
                                        <span class="stamp-num">BLN {{ str_pad((string) $slot, 2, '0', STR_PAD_LEFT) }}</span>
                                        <span style="font-size: 6.2pt; font-weight: bold;">{{ $milestoneLabel ?? '—' }}</span>
                                    @endif
                                </td>
                            @endfor
                        </tr>
                    @endfor
                </table>

                <div class="reward-box">
                    <strong>Bonus Loyalitas (Klaim di Kasir):</strong>
                    <strong>Bln 3</strong> Gratis 1x Air Minum &bull;
                    <strong>Bln 6</strong> Gratis 1x Kelas Berbayar &bull;
                    <strong>Bln 12</strong> Gratis Merchandise Resmi Lifeup Fitness.
                    Otomatis reset ke Bln 01 pada siklus berikutnya.
                </div>
            @elseif ($user->isTrainer())
                <div class="info-panel">
                    <strong>Ketentuan Personal Trainer Resmi:</strong>
                    <ul>
                        <li>Kartu ini membuktikan pemegang adalah Trainer resmi <strong>{{ $tentangKami->nama_gym ?? 'Lifeup Fitness' }}</strong> ({{ $user->spesialisasi ?: 'Personal Trainer' }}).</li>
                        <li>Seluruh jadwal kelas &amp; pemesanan sesi privat tercatat melalui sistem resmi Lifeup Fitness.</li>
                        <li>Kartu wajib dibawa saat bertugas dan tidak dapat dipindahtangankan.</li>
                    </ul>
                </div>
            @else
                <div class="info-panel">
                    <strong>Keterangan Otoritas Staf Admin ({{ $user->title_label }}):</strong>
                    <ul>
                        <li>Pemegang kartu adalah pengelola resmi <strong>{{ $tentangKami->nama_gym ?? 'Lifeup Fitness' }}</strong> dengan jabatan <strong>{{ $user->title_label }}</strong>.</li>
                        <li>Berwenang melakukan verifikasi transaksi, pengelolaan data member/trainer, serta operasional gym.</li>
                        <li>Kartu ini bersifat pribadi dan tidak dapat dipindahtangankan.</li>
                    </ul>
                </div>
            @endif
        </div>

        <div class="footer-strip">
            ID: <strong>{{ $user->username }}</strong> &bull; Dicetak: {{ now()->timezone('Asia/Makassar')->format('d/m/Y') }} &bull; Kartu tidak dapat dipindahtangankan
        </div>
    </div>
</body>
</html>
