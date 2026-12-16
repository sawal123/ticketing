<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Pengajuan Kerja Sama Baru</title></head>
<body style="font-family: 'Segoe UI', Arial, sans-serif; background: #f4f4f8; padding: 24px; color: #171324;">
    <div style="max-width: 580px; margin: 0 auto; background: #ffffff; border-radius: 16px; padding: 28px; border: 1px solid #e5e7eb;">
        <div style="display: inline-block; padding: 4px 10px; border-radius: 999px; background: #ede9fe; color: #5b21b6; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; margin-bottom: 12px;">
            Notifikasi Kerja Sama EO Baru
        </div>
        <h2 style="margin: 0 0 10px; font-size: 20px; color: #111827;">
            Pengajuan Event: {{ $application->event_name }}
        </h2>
        <p style="font-size: 14px; line-height: 1.6; color: #475569; margin: 0 0 18px;">
            Ada pengajuan kerja sama baru melalui halaman <strong>Jual Tiket Kamu (/jual-tiket)</strong>. Berikut ringkasan data penyelenggara:
        </p>

        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 16px 18px; margin: 0 0 18px; font-size: 13.5px; line-height: 1.75; color: #334155;">
            <div><strong>Organizer / Komunitas:</strong> {{ $application->organizer_name }}</div>
            <div><strong>Nama PIC:</strong> {{ $application->pic_name }}</div>
            <div><strong>Email:</strong> {{ $application->email }}</div>
            <div><strong>No. WhatsApp / HP:</strong> {{ $application->phone }}</div>
            <div><strong>Nama Event:</strong> {{ $application->event_name }}</div>
            <div><strong>Kategori Event:</strong> {{ $application->event_category }}</div>
            <div><strong>Kota / Lokasi:</strong> {{ $application->city }}</div>
            @if ($application->event_date)
                <div><strong>Estimasi Tanggal:</strong> {{ $application->event_date->format('d M Y') }}</div>
            @endif
            @if ($application->estimated_tickets)
                <div><strong>Estimasi Tiket:</strong> {{ number_format($application->estimated_tickets, 0, ',', '.') }}</div>
            @endif
            @if (filled($application->notes))
                <div style="margin-top: 6px;"><strong>Catatan Tambahan:</strong><br>{{ $application->notes }}</div>
            @endif
        </div>

        <div style="margin-top: 20px;">
            <a href="{{ $adminUrl }}" style="display: inline-block; background: #4f46e5; color: #ffffff; text-decoration: none; font-weight: 600; font-size: 13.5px; padding: 10px 18px; border-radius: 10px;">
                Tinjau di Panel Admin
            </a>
        </div>
    </div>
</body>
</html>
