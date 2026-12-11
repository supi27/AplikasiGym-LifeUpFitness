<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pengingat Masa Aktif Lifeup Fitness</title>
</head>
<body style="font-family: Arial, sans-serif; background:#FFFBF0; color:#111111; padding:24px; margin:0;">
    <div style="max-width:520px; margin:0 auto; background:#FFFFFF; border:3px solid #111111; border-radius:14px; overflow:hidden;">
        <div style="background:#111111; color:#FFC400; padding:18px 22px; border-bottom:4px solid #FFC400;">
            <h1 style="margin:0; font-size:20px;">LIFEUP FITNESS</h1>
            <p style="margin:4px 0 0; font-size:12px; color:#FFFBF0;">
                {{ $isExpired ? 'Pemberitahuan Masa Aktif Habis' : 'Pengingat Masa Aktif Keanggotaan (H-3)' }}
            </p>
        </div>
        <div style="padding:22px;">
            <p style="margin-top:0;">Halo <strong>{{ $member->nama_lengkap }}</strong> ({{ $member->username }}),</p>
            @if ($isExpired)
                <p>Masa aktif keanggotaan Lifeup Fitness Anda telah <strong>berakhir pada {{ $member->tanggal_berakhir?->translatedFormat('d M Y') }}</strong>.</p>
                <p>Silakan login ke dashboard member dan perpanjang paket melalui QRIS agar akun Anda otomatis aktif kembali.</p>
            @else
                <p>Masa aktif keanggotaan Lifeup Fitness Anda tinggal <strong>{{ $sisaHari }} hari lagi</strong> (berakhir pada <strong>{{ $member->tanggal_berakhir?->translatedFormat('d M Y') }}</strong>).</p>
                <p>Yuk perpanjang paket Anda sekarang melalui menu <strong>Paket Gym (QRIS)</strong> agar jadwal latihan Anda tetap lancar tanpa terputus!</p>
            @endif
            <div style="text-align:center; margin:20px 0;">
                <a href="{{ route('member.paket.index') }}" style="display:inline-block; background:#FF7A00; color:#111111; text-decoration:none; border:2px solid #111111; border-radius:10px; padding:10px 22px; font-weight:bold; font-size:14px;">
                    Perpanjang Paket Sekarang
                </a>
            </div>
            <p style="font-size:12px; color:#666666; margin-bottom:0;">Terima kasih telah berlatih bersama Lifeup Fitness!</p>
        </div>
    </div>
</body>
</html>
