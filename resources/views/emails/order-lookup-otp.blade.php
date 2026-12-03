<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kode OTP Cek Pesanan</title>
</head>
<body style="font-family: 'Segoe UI', Arial, sans-serif; background: #f4f4f8; padding: 24px; color: #171324;">
    <div style="max-width: 520px; margin: 0 auto; background: #ffffff; border-radius: 16px; padding: 28px; border: 1px solid #e5e7eb;">
        <h2 style="margin: 0 0 12px; font-size: 20px; color: #171324;">Verifikasi Cek Pesanan GoTik</h2>
        <p style="margin: 0 0 18px; font-size: 14px; line-height: 1.6; color: #475569;">
            Gunakan kode OTP berikut untuk melihat daftar pesanan dan mengirim ulang E-Ticket Anda:
        </p>
        <div style="background: #f1f0ff; border: 1px dashed #6c5ce7; border-radius: 12px; padding: 16px; text-align: center; margin-bottom: 18px;">
            <span style="font-size: 28px; font-weight: 800; letter-spacing: 6px; color: #6c5ce7;">{{ $otp }}</span>
        </div>
        <p style="margin: 0; font-size: 13px; color: #64748b; line-height: 1.5;">
            Kode ini berlaku selama {{ $expiresMinutes }} menit. Jangan bagikan kode ini kepada siapa pun.
        </p>
    </div>
</body>
</html>
