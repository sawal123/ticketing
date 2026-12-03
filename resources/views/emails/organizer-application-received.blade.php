<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Pengajuan Kerja Sama Diterima</title></head>
<body style="font-family: 'Segoe UI', Arial, sans-serif; background: #f4f4f8; padding: 24px; color: #171324;">
    <div style="max-width: 560px; margin: 0 auto; background: #ffffff; border-radius: 16px; padding: 28px; border: 1px solid #e5e7eb;">
        <h2 style="margin: 0 0 12px; font-size: 20px;">Terima Kasih, {{ $application->pic_name }}!</h2>
        <p style="font-size: 14px; line-height: 1.6; color: #475569;">
            Pengajuan kerja sama penjualan tiket untuk event <strong>{{ $application->event_name }}</strong> ({{ $application->organizer_name }}) telah kami terima dan sedang ditinjau oleh tim GoTik.
        </p>
        <div style="background: #f8fafc; border-radius: 12px; padding: 14px 16px; margin: 18px 0; font-size: 13.5px; color: #334155;">
            <div><strong>Kategori:</strong> {{ $application->event_category }}</div>
            <div><strong>Kota:</strong> {{ $application->city }}</div>
            @if ($application->event_date)
                <div><strong>Estimasi Tanggal:</strong> {{ $application->event_date->format('d M Y') }}</div>
            @endif
        </div>
        <p style="font-size: 13.5px; color: #64748b; margin: 0;">
            Tim kami akan segera menghubungi Anda melalui WhatsApp ({{ $application->phone }}) atau email ini untuk proses aktivasi akun Event Organizer.
        </p>
    </div>
</body>
</html>
