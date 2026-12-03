<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Akun Event Organizer Aktif</title></head>
<body style="font-family: 'Segoe UI', Arial, sans-serif; background: #f4f4f8; padding: 24px; color: #171324;">
    <div style="max-width: 560px; margin: 0 auto; background: #ffffff; border-radius: 16px; padding: 28px; border: 1px solid #e5e7eb;">
        <h2 style="margin: 0 0 12px; font-size: 20px;">Selamat Bergabung di GoTik, {{ $application->pic_name }}!</h2>
        <p style="font-size: 14px; line-height: 1.6; color: #475569;">
            Pengajuan kerja sama untuk <strong>{{ $application->event_name }}</strong> telah disetujui. Akun Event Organizer Anda sudah aktif dan siap digunakan untuk membuat event serta mulai menjual tiket.
        </p>
        <div style="background: #f1f0ff; border: 1px dashed #6c5ce7; border-radius: 12px; padding: 16px; margin: 18px 0; font-size: 13.5px;">
            <div><strong>Email Login:</strong> {{ $application->email }}</div>
            @if ($temporaryPassword)
                <div style="margin-top:6px;"><strong>Password Sementara:</strong> <code>{{ $temporaryPassword }}</code></div>
                <div style="margin-top:6px;font-size:12px;color:#64748b;">Segera ganti password Anda setelah login pertama kali melalui menu Pengaturan Dashboard.</div>
            @else
                <div style="margin-top:6px;font-size:12px;color:#64748b;">Gunakan password akun GoTik Anda yang sudah terdaftar untuk masuk.</div>
            @endif
        </div>
        <a href="{{ url('/signin') }}" style="display:inline-block;padding:11px 20px;border-radius:10px;background:#6c5ce7;color:#ffffff;font-weight:700;text-decoration:none;font-size:14px;">
            Masuk ke Dashboard EO
        </a>
    </div>
</body>
</html>
