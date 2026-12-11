<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kode OTP Reset Password</title>
</head>
<body style="font-family: Arial, sans-serif; background:#FFFBF0; color:#111111; padding:24px; margin:0;">
    <div style="max-width:520px; margin:0 auto; background:#FFFFFF; border:3px solid #111111; border-radius:14px; overflow:hidden;">
        <div style="background:#111111; color:#FFC400; padding:18px 22px; border-bottom:4px solid #FFC400;">
            <h1 style="margin:0; font-size:20px;">LIFEUP FITNESS</h1>
            <p style="margin:4px 0 0; font-size:12px; color:#FFFBF0;">Permintaan Reset Password Mandiri</p>
        </div>
        <div style="padding:22px;">
            <p style="margin-top:0;">Halo <strong>{{ $namaLengkap }}</strong> ({{ $username }}),</p>
            <p>Kami menerima permintaan untuk mereset password akun Lifeup Fitness Anda. Gunakan kode OTP berikut untuk melanjutkan:</p>
            <div style="text-align:center; margin:20px 0;">
                <span style="display:inline-block; background:#FFC400; color:#111111; border:2.5px solid #111111; border-radius:10px; padding:12px 26px; font-size:30px; font-weight:bold; letter-spacing:8px;">
                    {{ $otpCode }}
                </span>
            </div>
            <p style="font-size:13px; color:#444444;">Kode OTP ini berlaku selama <strong>{{ $expiryMinutes }} menit</strong> dan bersifat rahasia. Jangan bagikan kode ini kepada siapa pun.</p>
            <p style="font-size:12px; color:#666666; margin-bottom:0;">Jika Anda tidak meminta reset password, abaikan email ini.</p>
        </div>
    </div>
</body>
</html>
