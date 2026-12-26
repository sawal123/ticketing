<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pengingat Acara — GoTik</title>
</head>
<body style="margin:0; padding:0; background-color:#eef1f5; font-family:Arial, Helvetica, sans-serif; color:#1f2937;">
    <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="background-color:#eef1f5; padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="max-width:600px; background-color:#ffffff; border:1px solid #d9dee7; border-radius:16px;">
                    <tr>
                        <td style="padding:28px 32px 16px; border-bottom:1px solid #e5e7eb;">
                            <div style="font-size:26px; font-weight:700; color:#111827;">GOTIK</div>
                            <div style="margin-top:4px; font-size:12px; letter-spacing:0.8px; text-transform:uppercase; color:#6b7280;">Pengingat Jadwal Acara</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px 32px;">
                            <div style="font-size:22px; font-weight:700; color:#111827;">Halo, {{ $buyerName }}!</div>
                            <p style="margin:12px 0 20px; font-size:15px; line-height:24px; color:#4b5563;">
                                Jangan lupa, acara <strong>{{ $event->event }}</strong> akan segera berlangsung. Siapkan E-Ticket Anda sebelum menuju lokasi.
                            </p>

                            <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="background-color:#f9fafb; border:1px solid #e5e7eb; border-radius:12px;">
                                <tr>
                                    <td style="padding:18px 20px; font-size:14px; line-height:22px; color:#374151;">
                                        <div><strong>Event:</strong> {{ $event->event }}</div>
                                        <div><strong>Jadwal:</strong> {{ $event->tanggal }}</div>
                                        @if (filled($event->venue_name ?? $event->alamat))
                                            <div><strong>Lokasi:</strong> {{ $event->venue_name ?? $event->alamat }}</div>
                                        @endif
                                        <div><strong>Invoice:</strong> {{ $invoice }}</div>
                                    </td>
                                </tr>
                            </table>

                            <div style="margin-top:24px; text-align:center;">
                                <a href="{{ $ticketUrl }}" style="display:inline-block; padding:14px 28px; background-color:#4f46e5; color:#ffffff; text-decoration:none; font-size:15px; font-weight:700; border-radius:10px;">
                                    Buka E-Ticket &amp; Barcode
                                </a>
                            </div>

                            @if (! empty($googleCalendarUrl))
                                <div style="margin-top:12px; text-align:center;">
                                    <a href="{{ $googleCalendarUrl }}" style="display:inline-block; padding:10px 20px; border:1px solid #cbd5e1; color:#1f2937; text-decoration:none; font-size:13px; font-weight:600; border-radius:8px;">
                                        Tambahkan ke Google Calendar
                                    </a>
                                </div>
                            @endif

                            @if (! empty($manualCode))
                                <div style="margin-top:20px; padding:16px; background-color:#f8fafc; border:1px solid #cbd5e1; border-radius:12px; text-align:center;">
                                    <div style="font-size:11px; text-transform:uppercase; letter-spacing:0.8px; color:#6b7280; font-weight:700;">Kode Manual Check-In</div>
                                    <div style="margin-top:6px; font-size:24px; font-weight:700; letter-spacing:5px; color:#0f172a;">{{ $manualCode }}</div>
                                </div>
                            @endif
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
