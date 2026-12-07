@extends('frontend.index')
@section('content')
<style>
    .mytickets-page {
        min-height: 82vh;
        padding: 112px 20px 80px;
        background: var(--bg);
        color: var(--text);
    }
    .mytickets-wrap {
        max-width: 960px;
        margin: 0 auto;
    }
    .ticket-row {
        background: var(--bg2);
        border: 1px solid var(--border);
        border-radius: 18px;
        padding: 18px 20px;
        margin-bottom: 14px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 16px;
        flex-wrap: wrap;
    }
    .ticket-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 9px 15px;
        border-radius: 10px;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
        border: 1px solid var(--border);
        background: var(--surface2);
        color: var(--text);
    }
    .ticket-btn.primary {
        background: var(--teal);
        border-color: transparent;
        color: #091315;
    }
</style>

<div class="mytickets-page">
    <div class="mytickets-wrap">
        <div style="display:flex;justify-content:space-between;align-items:flex-end;gap:12px;flex-wrap:wrap;margin-bottom:26px;">
            <div>
                <div style="font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--accent);margin-bottom:6px;">Akun · E-Ticket</div>
                <h1 style="font-size:clamp(24px,4vw,32px);font-weight:800;margin:0;">Tiket Saya</h1>
            </div>
            <a href="{{ url('/transaksi') }}" class="ticket-btn">Lihat Semua Riwayat Transaksi</a>
        </div>

        <h2 style="font-size:17px;font-weight:700;margin-bottom:12px;">Tiket Aktif ({{ count($upcomingTickets) }})</h2>
        @forelse ($upcomingTickets as $ticket)
            @php
                $eventDate = $ticket->event?->tanggal ? \Carbon\Carbon::parse($ticket->event->tanggal) : null;
                $gcalUrl = $eventDate
                    ? 'https://calendar.google.com/calendar/render?action=TEMPLATE&text=' . urlencode($ticket->event->event ?? 'Event GoTik')
                        . '&dates=' . $eventDate->format('Ymd\THis') . '/' . $eventDate->copy()->addHours(3)->format('Ymd\THis')
                        . '&location=' . urlencode($ticket->event->alamat ?? '')
                    : null;
            @endphp
            <div class="ticket-row">
                <div>
                    <div style="font-size:16px;font-weight:700;margin-bottom:4px;">
                        {{ $ticket->event->event ?? 'Event GoTik' }}
                        @if ($ticket->isGuest())
                            <span style="display:inline-flex;align-items:center;padding:2px 8px;border-radius:999px;font-size:10px;font-weight:700;letter-spacing:0.05em;background:rgba(16,185,129,0.14);color:#10b981;border:1px solid rgba(16,185,129,0.3);margin-left:6px;vertical-align:middle;">GUEST</span>
                        @endif
                    </div>
                    <div style="font-size:13px;color:var(--muted);display:flex;gap:14px;flex-wrap:wrap;">
                        <span>Invoice: <strong style="color:var(--text);">{{ $ticket->invoice }}</strong></span>
                        <span>Qty: <strong style="color:var(--text);">{{ $ticket->total_quantity }} Tiket</strong></span>
                        @if ($eventDate)
                            <span>Tanggal: <strong style="color:var(--text);">{{ $eventDate->format('d M Y, H:i') }}</strong></span>
                        @endif
                    </div>
                </div>
                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                    @if ($ticket->signed_ticket_url)
                        <a href="{{ $ticket->signed_ticket_url }}" target="_blank" rel="noopener" class="ticket-btn primary">Buka QR E-Ticket</a>
                    @endif
                    @if ($gcalUrl)
                        <a href="{{ $gcalUrl }}" target="_blank" rel="noopener" class="ticket-btn">+ Kalender</a>
                    @endif
                    <a href="{{ url('/detail-ticket/' . $ticket->uid . '/' . Auth::user()->uid) }}" class="ticket-btn">Detail</a>
                </div>
            </div>
        @empty
            <div class="ticket-row" style="justify-content:center;color:var(--muted);">
                Belum ada tiket aktif saat ini. <a href="{{ url('/search') }}" style="color:var(--accent);font-weight:700;margin-left:6px;">Cari Event →</a>
            </div>
        @endforelse

        @if ($pastTickets->isNotEmpty())
            <h2 style="font-size:17px;font-weight:700;margin:28px 0 12px;">Riwayat / Sudah Digunakan ({{ count($pastTickets) }})</h2>
            @foreach ($pastTickets as $ticket)
                <div class="ticket-row" style="opacity:0.8;">
                    <div>
                        <div style="font-size:15px;font-weight:700;">
                            {{ $ticket->event->event ?? 'Event GoTik' }}
                            @if ($ticket->isGuest())
                                <span style="display:inline-flex;align-items:center;padding:2px 8px;border-radius:999px;font-size:10px;font-weight:700;letter-spacing:0.05em;background:rgba(16,185,129,0.14);color:#10b981;border:1px solid rgba(16,185,129,0.3);margin-left:6px;vertical-align:middle;">GUEST</span>
                            @endif
                        </div>
                        <div style="font-size:12.5px;color:var(--muted);">
                            Invoice: {{ $ticket->invoice }} · {{ $ticket->total_quantity }} Tiket · {{ $ticket->scanned_at ? 'Sudah Check-in' : 'Selesai' }}
                        </div>
                    </div>
                    <a href="{{ url('/detail-ticket/' . $ticket->uid . '/' . Auth::user()->uid) }}" class="ticket-btn">Detail</a>
                </div>
            @endforeach
        @endif
    </div>
</div>
@endsection
