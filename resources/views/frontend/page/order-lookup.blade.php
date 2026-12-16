@extends('frontend.index')
@section('content')
<style>
    .lookup-page {
        min-height: 82vh;
        padding: 112px 20px 80px;
        background: var(--bg);
        color: var(--text);
    }
    .lookup-container {
        max-width: 860px;
        margin: 0 auto;
    }
    .lookup-hero {
        margin-bottom: 28px;
    }
    .lookup-eyebrow {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        color: var(--accent);
        margin-bottom: 8px;
    }
    .lookup-title {
        font-size: clamp(24px, 4vw, 34px);
        font-weight: 800;
        margin-bottom: 8px;
        letter-spacing: -0.02em;
    }
    .lookup-sub {
        color: var(--muted);
        font-size: 15px;
        line-height: 1.6;
    }
    .lookup-card {
        background: var(--bg2);
        border: 1px solid var(--border);
        border-radius: 20px;
        padding: 26px;
        margin-bottom: 24px;
        box-shadow: var(--card-base-shadow);
    }
    .lookup-alert {
        padding: 13px 16px;
        border-radius: 12px;
        font-size: 14px;
        margin-bottom: 18px;
        border: 1px solid transparent;
    }
    .lookup-alert.info {
        background: rgba(108, 92, 231, 0.12);
        border-color: rgba(108, 92, 231, 0.3);
        color: var(--text);
    }
    .lookup-alert.success {
        background: rgba(46, 204, 113, 0.12);
        border-color: rgba(46, 204, 113, 0.35);
        color: var(--green);
    }
    .lookup-alert.error {
        background: rgba(232, 84, 122, 0.12);
        border-color: rgba(232, 84, 122, 0.35);
        color: var(--rose);
    }
    .lookup-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 14px;
    }
    @media (max-width: 640px) {
        .lookup-grid { grid-template-columns: 1fr; }
    }
    .lookup-label {
        display: block;
        font-size: 13px;
        font-weight: 600;
        margin-bottom: 6px;
        color: var(--text);
    }
    .lookup-input {
        width: 100%;
        height: 44px;
        padding: 0 14px;
        border-radius: 12px;
        border: 1px solid var(--border);
        background: var(--surface2);
        color: var(--text);
        font-size: 14px;
    }
    .lookup-input:focus {
        outline: none;
        border-color: var(--indigo);
    }
    .lookup-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        height: 44px;
        padding: 0 20px;
        border-radius: 12px;
        border: 0;
        background: var(--indigo);
        color: #ffffff;
        font-size: 14px;
        font-weight: 700;
        cursor: pointer;
        text-decoration: none;
        transition: opacity 0.2s ease;
    }
    .lookup-btn:hover { opacity: 0.92; color: #ffffff; }
    .lookup-btn.secondary {
        background: var(--surface2);
        color: var(--text);
        border: 1px solid var(--border);
    }
    .lookup-btn.teal {
        background: var(--teal);
        color: #091315;
    }
    .order-item {
        background: var(--bg2);
        border: 1px solid var(--border);
        border-radius: 18px;
        padding: 20px;
        margin-bottom: 14px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 16px;
        flex-wrap: wrap;
    }
    .order-status {
        display: inline-flex;
        align-items: center;
        padding: 4px 10px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
    }
    .order-status.success { background: rgba(46, 204, 113, 0.16); color: var(--green); }
    .order-status.pending { background: rgba(245, 200, 66, 0.16); color: var(--gold); }
    .order-status.other { background: rgba(139, 132, 168, 0.16); color: var(--muted); }
</style>

<div class="lookup-page">
    <div class="lookup-container">
        <div class="lookup-hero">
            <div class="lookup-eyebrow">Layanan Pembeli · Self-Service</div>
            <h1 class="lookup-title">Cek Pesanan &amp; Kirim Ulang E-Ticket</h1>
            <p class="lookup-sub">
                Beli tiket sebagai tamu atau lupa link pembayaran? Verifikasi email Anda dengan kode OTP 6 digit untuk melihat status pesanan, melanjutkan pembayaran, atau mengirim ulang E-Ticket.
            </p>
        </div>

        @if (session('lookup_info'))
            <div class="lookup-alert info">{{ session('lookup_info') }}</div>
        @endif
        @if (session('lookup_success'))
            <div class="lookup-alert success">{{ session('lookup_success') }}</div>
        @endif
        @if (session('lookup_error'))
            <div class="lookup-alert error">{{ session('lookup_error') }}</div>
        @endif
        @if ($errors->any())
            <div class="lookup-alert error">{{ $errors->first() }}</div>
        @endif

        @if ($verifiedEmail === null)
            <div class="lookup-card">
                <h2 style="font-size:18px;font-weight:700;margin-bottom:14px;">1. Kirim Kode OTP ke Email Pembeli</h2>
                <form action="{{ route('orders.lookup.send-otp') }}" method="POST">
                    @csrf
                    <div class="lookup-grid">
                        <div>
                            <label class="lookup-label" for="lookupEmail">Email Pembeli</label>
                            <input id="lookupEmail" type="email" name="email" class="lookup-input"
                                value="{{ old('email', $pendingEmail) }}" placeholder="contoh@email.com" required>
                        </div>
                        <div>
                            <label class="lookup-label" for="lookupInvoice">Nomor Invoice (Opsional)</label>
                            <input id="lookupInvoice" type="text" name="invoice" class="lookup-input"
                                value="{{ old('invoice', $invoiceFilter) }}" placeholder="INV-...">
                        </div>
                    </div>
                    <div style="margin-top:16px;">
                        <button type="submit" class="lookup-btn">Kirim Kode OTP</button>
                    </div>
                </form>
            </div>

            <div class="lookup-card">
                <h2 style="font-size:18px;font-weight:700;margin-bottom:14px;">2. Masukkan Kode OTP 6 Digit</h2>
                <form action="{{ route('orders.lookup.verify-otp') }}" method="POST">
                    @csrf
                    <div class="lookup-grid">
                        <div>
                            <label class="lookup-label" for="verifyEmail">Email Pembeli</label>
                            <input id="verifyEmail" type="email" name="email" class="lookup-input"
                                value="{{ old('email', $pendingEmail) }}" placeholder="contoh@email.com" required>
                        </div>
                        <div>
                            <label class="lookup-label" for="verifyOtp">Kode OTP (6 Digit)</label>
                            <input id="verifyOtp" type="text" name="otp" inputmode="numeric" maxlength="6"
                                class="lookup-input" placeholder="123456" required>
                        </div>
                    </div>
                    <div style="margin-top:16px;">
                        <button type="submit" class="lookup-btn teal">Verifikasi &amp; Lihat Pesanan</button>
                    </div>
                </form>
            </div>
        @else
            <div class="lookup-card" style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
                <div>
                    <div style="font-size:12px;color:var(--muted);">Terverifikasi sebagai</div>
                    <div style="font-size:16px;font-weight:700;">{{ $verifiedEmail }}</div>
                </div>
                <form action="{{ route('orders.lookup.reset') }}" method="POST">
                    @csrf
                    <button type="submit" class="lookup-btn secondary">Ganti Email</button>
                </form>
            </div>

            @forelse ($orders as $order)
                @php
                    $statusUpper = strtoupper((string) $order->status);
                    $statusClass = $statusUpper === 'SUCCESS' ? 'success' : (in_array($statusUpper, ['UNPAID', 'PENDING', 'RESERVED'], true) ? 'pending' : 'other');
                @endphp
                <div class="order-item">
                    <div>
                        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:6px;">
                            <span style="font-size:16px;font-weight:700;">{{ $order->event->event ?? 'Event GoTik' }}</span>
                            <span class="order-status {{ $statusClass }}">{{ $statusUpper }}</span>
                        </div>
                        <div style="font-size:13px;color:var(--muted);display:flex;gap:14px;flex-wrap:wrap;">
                            <span>Invoice: <strong style="color:var(--text);">{{ $order->invoice }}</strong></span>
                            <span>Qty: <strong style="color:var(--text);">{{ $order->total_quantity }} Tiket</strong></span>
                            <span>Total: <strong style="color:var(--text);">Rp {{ number_format($order->computed_total ?? 0, 0, ',', '.') }}</strong></span>
                        </div>
                    </div>

                    <div style="display:flex;gap:8px;flex-wrap:wrap;">
                        @if ($order->continue_payment_url)
                            <a href="{{ $order->continue_payment_url }}" class="lookup-btn">Lanjutkan Bayar</a>
                        @endif

                        @if ($order->can_cancel ?? false)
                            <form action="{{ route('transactions.cancel', $order->uid) }}" method="POST" style="margin:0;">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="lookup-btn secondary" style="color:var(--rose);border-color:rgba(232,84,122,0.35);">
                                    Batalkan
                                </button>
                            </form>
                        @endif

                        @if ($order->signed_ticket_url)
                            <a href="{{ $order->signed_ticket_url }}" target="_blank" rel="noopener" class="lookup-btn teal">Buka E-Ticket</a>
                        @endif

                        @if ($statusUpper === 'SUCCESS' && $order->payment_type !== 'cash' && ! $order->scanned_at && (string) $order->konfirmasi !== '1')
                            <form action="{{ route('orders.lookup.resend', $order->uid) }}" method="POST" style="margin:0;">
                                @csrf
                                <button type="submit" class="lookup-btn secondary">Kirim Ulang Email</button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <div class="lookup-card" style="text-align:center;">
                    <p style="color:var(--muted);margin:0;">Belum ada pesanan ditemukan untuk email ini.</p>
                </div>
            @endforelse
        @endif
    </div>
</div>
@endsection
