<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Struk Pembayaran {{ $transaksi->kode_transaksi }}</title>
    <style>
        @page { margin: 18px 22px; }
        body {
            font-family: DejaVu Sans, sans-serif;
            color: #111111;
            font-size: 11px;
            line-height: 1.45;
            margin: 0;
            padding: 0;
        }
        .receipt {
            border: 2.5px solid #111111;
            border-radius: 12px;
            overflow: hidden;
        }
        .header {
            background: #111111;
            color: #FFC400;
            padding: 14px 18px;
            border-bottom: 4px solid #FFC400;
        }
        .header-title {
            font-size: 17px;
            font-weight: bold;
            letter-spacing: 0.5px;
            margin: 0;
        }
        .header-sub {
            font-size: 10px;
            color: #FFFBF0;
            margin-top: 2px;
        }
        .badge-lunas {
            display: inline-block;
            background: #22C55E;
            color: #111111;
            font-weight: bold;
            font-size: 10px;
            padding: 3px 10px;
            border-radius: 999px;
            border: 1.5px solid #111111;
            letter-spacing: 0.5px;
        }
        .body {
            padding: 16px 18px;
            background: #FFFFFF;
        }
        .section-title {
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #555555;
            margin: 12px 0 6px 0;
            border-bottom: 1.5px dashed #CCCCCC;
            padding-bottom: 3px;
        }
        table.meta {
            width: 100%;
            border-collapse: collapse;
        }
        table.meta td {
            padding: 3.5px 0;
            vertical-align: top;
        }
        table.meta td.label {
            color: #555555;
            width: 40%;
        }
        table.meta td.val {
            font-weight: bold;
            text-align: right;
            width: 60%;
        }
        .total-box {
            margin-top: 14px;
            background: #FFC400;
            border: 2px solid #111111;
            border-radius: 8px;
            padding: 10px 14px;
        }
        .total-table {
            width: 100%;
            border-collapse: collapse;
        }
        .total-label {
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .total-amount {
            font-size: 18px;
            font-weight: bold;
            text-align: right;
        }
        .footer {
            background: #FFFBF0;
            border-top: 1.5px dashed #111111;
            padding: 10px 18px;
            font-size: 9.5px;
            color: #444444;
            text-align: center;
        }
    </style>
</head>
<body>
@php
    $member = $transaksi->member;
    $detailItem = $transaksi->paket?->nama_paket
        ?? ($transaksi->pengajuan ? 'Sesi Personal Trainer — '.($transaksi->pengajuan->trainer?->nama_lengkap ?? '-') : null)
        ?? ($transaksi->jadwal ? 'Kelas Gym — '.$transaksi->jadwal->nama_kelas : '-');
    $waktuBayar = ($transaksi->dibayar_pada ?? $transaksi->created_at)?->translatedFormat('d M Y, H:i') ?? '-';
    $alamatGym = strip_tags((string) ($tentangKami?->alamat ?? 'Jl. Ahmad Yani No. 88, Indonesia'));
    $kontakGym = strip_tags((string) ($tentangKami?->kontak ?? ''));
@endphp

<div class="receipt">
    <div class="header">
        @php
            $logoFile = public_path('images/logo-lifeup-fitness.png');
            $logoBase64 = is_file($logoFile) ? 'data:image/png;base64,'.base64_encode(file_get_contents($logoFile)) : null;
        @endphp
        <table style="width:100%; border-collapse:collapse;">
            <tr>
                @if ($logoBase64)
                <td style="width: 44px; vertical-align: middle; padding-right: 10px;">
                    <img src="{{ $logoBase64 }}" alt="Logo" style="width: 38px; height: 38px; border-radius: 8px; border: 1.5px solid #FFC400; display: block;">
                </td>
                @endif
                <td style="vertical-align: middle;">
                    <p class="header-title">{{ strtoupper($tentangKami?->nama_gym ?? 'LIFEUP FITNESS') }}</p>
                    <div class="header-sub">STRUK BUKTI PEMBAYARAN RESMI</div>
                </td>
                <td style="text-align:right; vertical-align:middle;">
                    <span class="badge-lunas">LUNAS / BERHASIL</span>
                </td>
            </tr>
        </table>
    </div>

    <div class="body">
        <div class="section-title" style="margin-top:0;">Informasi Transaksi</div>
        <table class="meta">
            <tr>
                <td class="label">Kode Transaksi</td>
                <td class="val">{{ $transaksi->kode_transaksi }}</td>
            </tr>
            <tr>
                <td class="label">Order ID</td>
                <td class="val">{{ $transaksi->order_id }}</td>
            </tr>
            <tr>
                <td class="label">Referensi Pembayaran</td>
                <td class="val">{{ $transaksi->gateway_ref ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">Tanggal &amp; Waktu Bayar</td>
                <td class="val">{{ $waktuBayar }} WITA</td>
            </tr>
            <tr>
                <td class="label">Metode Pembayaran</td>
                <td class="val">{{ strtoupper($transaksi->metode ?? 'QRIS') }}</td>
            </tr>
        </table>

        <div class="section-title">Identitas Member</div>
        <table class="meta">
            <tr>
                <td class="label">ID / Username Member</td>
                <td class="val">{{ $member?->username ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">Nama Lengkap</td>
                <td class="val">{{ $member?->nama_lengkap ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">No HP / WhatsApp</td>
                <td class="val">{{ $member?->no_hp ?? '-' }}</td>
            </tr>
        </table>

        <div class="section-title">Rincian Pembayaran</div>
        <table class="meta">
            <tr>
                <td class="label">Jenis Transaksi</td>
                <td class="val">{{ $transaksi->jenis_label }}</td>
            </tr>
            <tr>
                <td class="label">Item / Layanan</td>
                <td class="val">{{ $detailItem }}</td>
            </tr>
            @if ($transaksi->paket)
                <tr>
                    <td class="label">Durasi Paket</td>
                    <td class="val">{{ $transaksi->paket->durasi_hari }} Hari</td>
                </tr>
            @endif
            @if ($member && in_array($transaksi->jenis, ['registrasi', 'perpanjangan'], true) && $member->tanggal_berakhir)
                <tr>
                    <td class="label">Masa Aktif Berlaku s.d.</td>
                    <td class="val">{{ $member->tanggal_berakhir->translatedFormat('d M Y') }}</td>
                </tr>
            @endif
        </table>

        <div class="total-box">
            <table class="total-table">
                <tr>
                    <td class="total-label">Total Dibayar</td>
                    <td class="total-amount">Rp {{ number_format((float) $transaksi->nominal, 0, ',', '.') }}</td>
                </tr>
            </table>
        </div>
    </div>

    <div class="footer">
        <strong>Terima kasih telah bergabung bersama {{ $tentangKami?->nama_gym ?? 'Lifeup Fitness' }}!</strong><br>
        {{ $alamatGym }}@if ($kontakGym) • {{ $kontakGym }}@endif<br>
        Struk ini diterbitkan otomatis oleh sistem dan sah sebagai bukti pembayaran resmi.
    </div>
</div>
</body>
</html>
