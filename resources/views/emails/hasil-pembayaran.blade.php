<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Hasil Pembayaran — Lifeup Fitness</title>
</head>
<body style="margin:0;padding:24px;background:#FFFBF0;font-family:Arial,Helvetica,sans-serif;color:#111111;">
    @php $isSuccess = $status === 'berhasil'; @endphp
    <table width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;margin:0 auto;background:#FFFFFF;border:3px solid #111111;border-radius:16px;overflow:hidden;">
        <tr>
            <td style="background:#111111;padding:20px 24px;border-bottom:4px solid #FFC400;">
                <table width="100%" cellpadding="0" cellspacing="0">
                    <tr>
                        <td>
                            <h1 style="margin:0;color:#FFC400;font-size:20px;letter-spacing:0.5px;">LIFEUP FITNESS</h1>
                            <p style="margin:4px 0 0;color:#FFFFFF;font-size:12px;">Notifikasi Hasil Pembayaran QRIS</p>
                        </td>
                        <td align="right">
                            <span style="display:inline-block;padding:6px 12px;border-radius:999px;font-size:11px;font-weight:bold;background:{{ $isSuccess ? '#22C55E' : '#FF7A00' }};color:#111111;">
                                {{ $isSuccess ? 'LUNAS / BERHASIL' : strtoupper($status) }}
                            </span>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
        <tr>
            <td style="padding:24px;">
                <p style="margin:0 0 12px;font-size:14px;">Halo <strong>{{ $namaLengkap }}</strong>{{ $username ? " ({$username})" : '' }},</p>
                <p style="margin:0 0 16px;font-size:14px;line-height:1.6;">
                    @if ($isSuccess)
                        Pembayaran <strong>{{ $jenisLabel }}</strong> Anda telah berhasil diverifikasi otomatis oleh sistem.
                    @else
                        Pembayaran <strong>{{ $jenisLabel }}</strong> Anda berstatus <strong>{{ strtoupper($status) }}</strong>. Anda dapat melakukan pemesanan atau pembayaran ulang kapan saja melalui aplikasi.
                    @endif
                </p>

                <table width="100%" cellpadding="8" cellspacing="0" style="background:#FFF8DC;border:2px solid #111111;border-radius:10px;font-size:13px;margin-bottom:16px;">
                    @if ($kodeTransaksi)
                    <tr>
                        <td style="font-weight:bold;width:44%;border-bottom:1px solid #E5D9B6;">Kode Transaksi</td>
                        <td style="border-bottom:1px solid #E5D9B6;">{{ $kodeTransaksi }}</td>
                    </tr>
                    @endif
                    <tr>
                        <td style="font-weight:bold;width:44%;border-bottom:1px solid #E5D9B6;">Order ID</td>
                        <td style="border-bottom:1px solid #E5D9B6;">{{ $orderId }}</td>
                    </tr>
                    @if ($gatewayRef)
                    <tr>
                        <td style="font-weight:bold;border-bottom:1px solid #E5D9B6;">Referensi Gateway</td>
                        <td style="border-bottom:1px solid #E5D9B6;">{{ $gatewayRef }}</td>
                    </tr>
                    @endif
                    @if ($username)
                    <tr>
                        <td style="font-weight:bold;border-bottom:1px solid #E5D9B6;">Username / ID Member</td>
                        <td style="border-bottom:1px solid #E5D9B6;"><strong>{{ $username }}</strong></td>
                    </tr>
                    @endif
                    <tr>
                        <td style="font-weight:bold;border-bottom:1px solid #E5D9B6;">Layanan / Item</td>
                        <td style="border-bottom:1px solid #E5D9B6;">{{ $itemLabel }}</td>
                    </tr>
                    <tr>
                        <td style="font-weight:bold;border-bottom:1px solid #E5D9B6;">Metode</td>
                        <td style="border-bottom:1px solid #E5D9B6;">QRIS</td>
                    </tr>
                    <tr>
                        <td style="font-weight:bold;border-bottom:1px solid #E5D9B6;">Total Nominal</td>
                        <td style="border-bottom:1px solid #E5D9B6;"><strong>{{ $nominalFormatted }}</strong></td>
                    </tr>
                    <tr>
                        <td style="font-weight:bold;">Waktu</td>
                        <td>{{ $waktuWita }}</td>
                    </tr>
                </table>

                @if ($catatan)
                    <p style="margin:0 0 12px;font-size:13px;background:#FFF4CC;border:1.5px solid #111111;border-radius:8px;padding:10px 12px;">
                        {{ $catatan }}
                    </p>
                @endif

                <p style="margin:0;font-size:12px;color:#555555;line-height:1.5;">
                    Simpan email ini sebagai bukti transaksi resmi Anda. Anda juga dapat mencetak Struk PDF kapan saja melalui Dashboard Member.
                </p>
            </td>
        </tr>
        <tr>
            <td style="background:#FFF4CC;padding:12px 24px;border-top:2px solid #111111;font-size:11px;color:#444444;text-align:center;">
                Email ini dikirim otomatis oleh sistem Lifeup Fitness × Steel Fitness.
            </td>
        </tr>
    </table>
</body>
</html>
