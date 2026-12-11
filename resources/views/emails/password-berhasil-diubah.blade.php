<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Password Berhasil Diubah — Lifeup Fitness</title>
</head>
<body style="margin:0;padding:24px;background:#FFFBF0;font-family:Arial,Helvetica,sans-serif;color:#111111;">
    <table width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;margin:0 auto;background:#FFFFFF;border:3px solid #111111;border-radius:16px;overflow:hidden;">
        <tr>
            <td style="background:#111111;padding:20px 24px;border-bottom:4px solid #FFC400;">
                <h1 style="margin:0;color:#FFC400;font-size:20px;letter-spacing:0.5px;">LIFEUP FITNESS</h1>
                <p style="margin:4px 0 0;color:#FFFFFF;font-size:12px;">Notifikasi Keamanan Akun</p>
            </td>
        </tr>
        <tr>
            <td style="padding:24px;">
                <p style="margin:0 0 12px;font-size:14px;">Halo <strong>{{ $namaLengkap }}</strong> ({{ $username }}),</p>
                <p style="margin:0 0 16px;font-size:14px;line-height:1.6;">
                    Password akun Lifeup Fitness Anda baru saja <strong>berhasil diubah</strong>. Berikut rinciannya:
                </p>

                <table width="100%" cellpadding="8" cellspacing="0" style="background:#FFF8DC;border:2px solid #111111;border-radius:10px;font-size:13px;margin-bottom:18px;">
                    <tr>
                        <td style="font-weight:bold;width:42%;border-bottom:1px solid #E5D9B6;">Username / ID</td>
                        <td style="border-bottom:1px solid #E5D9B6;">{{ $username }}</td>
                    </tr>
                    <tr>
                        <td style="font-weight:bold;border-bottom:1px solid #E5D9B6;">Metode Perubahan</td>
                        <td style="border-bottom:1px solid #E5D9B6;">{{ $metode }}</td>
                    </tr>
                    <tr>
                        <td style="font-weight:bold;">Waktu Perubahan</td>
                        <td>{{ $waktuWita }}</td>
                    </tr>
                </table>

                <p style="margin:0;font-size:12px;color:#555555;line-height:1.5;">
                    Jika Anda merasa tidak melakukan perubahan password ini, segera hubungi Admin Steel Fitness / Lifeup Fitness untuk mengamankan akun Anda.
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
