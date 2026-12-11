<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kartu Member {{ $member->username }}</title>
    <style>
        @page { margin: 0; }
        html, body { margin: 0; padding: 0; font-family: DejaVu Sans, sans-serif; background: #FFC400; color: #111111; }
        .card-page { width: 352pt; height: 217pt; border: 4pt solid #111111; background: #FFC400; overflow: hidden; position: relative; }
        .page-break { page-break-after: always; }
        .header { background: #111111; color: #FFC400; padding: 8pt 14pt; border-bottom: 2.5pt solid #FF7A00; }
        .header h1 { margin: 0; font-size: 13pt; letter-spacing: 0.5pt; }
        .header p { margin: 1.5pt 0 0; font-size: 7pt; color: #FFFFFF; }
        .role-pill { display: inline-block; background: #FFC400; color: #111111; font-size: 8pt; font-weight: bold; padding: 2.5pt 8pt; border-radius: 99pt; text-transform: uppercase; }
        .body { padding: 14pt 16pt; }
        .id-badge { display: inline-block; background: #111111; color: #FFC400; padding: 3pt 9pt; font-size: 12pt; font-weight: bold; border-radius: 5pt; }
        .name { font-size: 16pt; font-weight: bold; margin: 8pt 0 4pt; }
        .meta { font-size: 9pt; line-height: 1.55; }
        .footer-strip { position: absolute; left: 14pt; right: 14pt; bottom: 9pt; padding-top: 5pt; border-top: 1.2pt dashed #111111; font-size: 7pt; color: #111111; }
        .back-header { background: #111111; color: #FFC400; padding: 5.5pt 12pt; border-bottom: 2pt solid #FF7A00; }
        .back-header h1 { margin: 0; font-size: 9.5pt; letter-spacing: 0.4pt; white-space: nowrap; }
        .back-header p { margin: 1pt 0 0; font-size: 6.3pt; color: #FFFFFF; }
        .back-body { padding: 5pt 10pt 0; }
        .stamp-grid { width: 100%; border-collapse: separate; border-spacing: 3pt; }
        .stamp-cell { width: 25%; height: 24pt; border-radius: 5pt; text-align: center; vertical-align: middle; padding: 1.5pt; }
        .stamp-filled { background: #111111; color: #FFC400; border: 1.2pt solid #111111; }
        .stamp-empty { background: #FFFBF0; color: #888888; border: 1pt dashed #111111; }
        .stamp-milestone { background: #FFF4CC; color: #C25400; border: 1.2pt dashed #FF7A00; }
        .stamp-num { font-size: 5.8pt; font-weight: bold; display: block; line-height: 1.1; }
        .stamp-mark { font-size: 7.5pt; font-weight: bold; display: block; line-height: 1.1; }
        .stamp-date { font-size: 5.5pt; color: #FFFFFF; display: block; line-height: 1.1; }
        .reward-box { margin: 3pt 3pt 0; background: #FFFBF0; border: 1.2pt solid #111111; border-radius: 5pt; padding: 3.5pt 6pt; font-size: 6.2pt; line-height: 1.3; }
    </style>
</head>
<body>
    @php
        $logoFile = public_path('images/logo-lifeup-fitness.png');
        $logoBase64 = is_file($logoFile) ? 'data:image/png;base64,'.base64_encode(file_get_contents($logoFile)) : null;
        $loyaltyData = $loyalty ?? $member->loyaltyProgress();
    @endphp

    {{-- HALAMAN 1: SISI DEPAN --}}
    <div class="card-page page-break">
        <div class="header">
            <table style="width:100%; border-collapse:collapse;">
                <tr>
                    @if ($logoBase64)
                    <td style="width:30pt; vertical-align:middle; padding-right:7pt;">
                        <img src="{{ $logoBase64 }}" alt="Logo" style="width:26pt; height:26pt; border-radius:5pt; border:1.5pt solid #FFC400; display:block;">
                    </td>
                    @endif
                    <td style="vertical-align:middle;">
                        <h1>{{ strtoupper($tentangKami->nama_gym ?? 'LIFEUP FITNESS') }}</h1>
                        <p>KARTU KEANGGOTAAN RESMI</p>
                    </td>
                    <td style="text-align:right; vertical-align:middle;">
                        <span class="role-pill">MEMBER</span>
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
        <div class="footer-strip">
            {{ $tentangKami->alamat ?? 'Lifeup Fitness Center' }} &bull; {{ $tentangKami->kontak ?? '' }}
        </div>
    </div>

    {{-- HALAMAN 2: SISI BELAKANG (LOYALITAS 12x PERPANJANGAN) --}}
    <div class="card-page">
        <div class="back-header">
            <table style="width:100%; border-collapse:collapse;">
                <tr>
                    <td style="vertical-align:middle;">
                        <h1>LOYALITAS 12x PERPANJANGAN</h1>
                        <p>1 Tahun Langganan &bull; Reset Otomatis Setelah 12/12</p>
                    </td>
                    <td style="text-align:right; vertical-align:middle; white-space:nowrap;">
                        <span class="role-pill" style="font-size:7pt; padding:2pt 7pt; white-space:nowrap; {{ $loyaltyData['penuh'] ? 'background:#FF7A00;color:#111111;' : '' }}">
                            {{ $loyaltyData['penuh'] ? '12/12 SIAP KLAIM!' : 'SIKLUS #'.$loyaltyData['siklus'].' • '.$loyaltyData['terisi'].'/12' }}
                        </span>
                    </td>
                </tr>
            </table>
        </div>
        <div class="back-body">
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
        </div>
        <div class="footer-strip">
            ID: <strong>{{ $member->username }}</strong> &bull; Dicetak: {{ now()->timezone('Asia/Makassar')->format('d/m/Y') }} &bull; Kartu tidak dapat dipindahtangankan
        </div>
    </div>
</body>
</html>
