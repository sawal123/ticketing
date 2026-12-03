@extends('frontend.index')
@section('content')
<style>
    .help-page {
        min-height: 82vh;
        padding: 112px 20px 80px;
        background: var(--bg);
        color: var(--text);
    }
    .help-container {
        max-width: 960px;
        margin: 0 auto;
    }
    .help-header {
        margin-bottom: 32px;
    }
    .help-eyebrow {
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        color: var(--accent);
        margin-bottom: 8px;
    }
    .help-title {
        font-size: clamp(26px, 4vw, 36px);
        font-weight: 800;
        margin-bottom: 10px;
    }
    .help-sub {
        color: var(--muted);
        font-size: 15px;
        line-height: 1.6;
        max-width: 680px;
    }
    .help-quick-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 14px;
        margin-bottom: 36px;
    }
    .help-quick-card {
        background: var(--bg2);
        border: 1px solid var(--border);
        border-radius: 18px;
        padding: 20px;
        color: var(--text);
        transition: border-color 0.2s ease, transform 0.2s ease;
        display: block;
    }
    .help-quick-card:hover {
        border-color: var(--indigo);
        transform: translateY(-2px);
        color: var(--text);
    }
    .help-quick-icon {
        width: 40px;
        height: 40px;
        border-radius: 12px;
        background: rgba(108, 92, 231, 0.14);
        color: var(--accent);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 12px;
    }
    .help-quick-icon svg {
        width: 20px;
        height: 20px;
        stroke-width: 1.9;
    }
    .help-section {
        background: var(--bg2);
        border: 1px solid var(--border);
        border-radius: 20px;
        padding: 26px;
        margin-bottom: 24px;
    }
    .help-section h2 {
        font-size: 20px;
        font-weight: 800;
        margin-bottom: 16px;
    }
    .faq-item {
        border-top: 1px solid var(--border);
        padding: 14px 0;
    }
    .faq-item:first-of-type {
        border-top: 0;
        padding-top: 4px;
    }
    .faq-item summary {
        font-weight: 700;
        font-size: 15px;
        cursor: pointer;
        list-style: none;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
    }
    .faq-item p {
        margin: 10px 0 0;
        color: var(--muted);
        font-size: 14px;
        line-height: 1.65;
    }
    .step-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
        gap: 14px;
    }
    .step-box {
        background: var(--surface2);
        border: 1px solid var(--border);
        border-radius: 14px;
        padding: 16px;
    }
    .step-num {
        display: inline-flex;
        width: 26px;
        height: 26px;
        align-items: center;
        justify-content: center;
        border-radius: 8px;
        background: var(--indigo);
        color: #fff;
        font-size: 12px;
        font-weight: 800;
        margin-bottom: 10px;
    }
</style>

<div class="help-page">
    <div class="help-container">
        <div class="help-header">
            <div class="help-eyebrow">Pusat Bantuan Pembeli</div>
            <h1 class="help-title">Ada yang bisa kami bantu?</h1>
            <p class="help-sub">
                Temukan jawaban seputar pembelian tiket, status pembayaran, pengiriman E-Ticket, hingga kebijakan pengembalian dana di GoTik.
            </p>
        </div>

        <div class="help-quick-grid">
            <a href="{{ route('orders.lookup') }}" class="help-quick-card">
                <div class="help-quick-icon"><i data-lucide="search"></i></div>
                <div style="font-weight:700;margin-bottom:4px;">Cek Pesanan &amp; E-Ticket</div>
                <div style="font-size:13px;color:var(--muted);">Lacak status bayar &amp; kirim ulang E-Ticket via OTP email.</div>
            </a>
            <a href="{{ route('tickets.verify') }}" class="help-quick-card">
                <div class="help-quick-icon"><i data-lucide="badge-check"></i></div>
                <div style="font-weight:700;margin-bottom:4px;">Cek Keaslian Tiket</div>
                <div style="font-size:13px;color:var(--muted);">Verifikasi QR Code atau kode manual tiket sebelum transaksi.</div>
            </a>
            <a href="{{ route('events.verify') }}" class="help-quick-card">
                <div class="help-quick-icon"><i data-lucide="shield-check"></i></div>
                <div style="font-weight:700;margin-bottom:4px;">Verifikasi Event Resmi</div>
                <div style="font-size:13px;color:var(--muted);">Pastikan event &amp; penyelenggara terdaftar resmi di GoTik.</div>
            </a>
            <a href="{{ url('/contact') }}" class="help-quick-card">
                <div class="help-quick-icon"><i data-lucide="message-circle"></i></div>
                <div style="font-weight:700;margin-bottom:4px;">Hubungi Layanan CS</div>
                <div style="font-size:13px;color:var(--muted);">Butuh bantuan langsung? Hubungi tim support kami.</div>
            </a>
        </div>

        <div class="help-section" id="cara-beli">
            <h2>Cara Beli Tiket di GoTik</h2>
            <div class="step-grid">
                <div class="step-box">
                    <div class="step-num">1</div>
                    <div style="font-weight:700;margin-bottom:4px;">Pilih Event &amp; Kategori</div>
                    <div style="font-size:13px;color:var(--muted);">Cari event favoritmu, lalu pilih kategori &amp; jumlah tiket.</div>
                </div>
                <div class="step-box">
                    <div class="step-num">2</div>
                    <div style="font-weight:700;margin-bottom:4px;">Isi Data &amp; Checkout</div>
                    <div style="font-size:13px;color:var(--muted);">Masukkan email aktif penerima tiket (bisa dengan akun atau tamu).</div>
                </div>
                <div class="step-box">
                    <div class="step-num">3</div>
                    <div style="font-weight:700;margin-bottom:4px;">Bayar Instan</div>
                    <div style="font-size:13px;color:var(--muted);">Selesaikan pembayaran via QRIS, Virtual Account, atau E-Wallet.</div>
                </div>
                <div class="step-box">
                    <div class="step-num">4</div>
                    <div style="font-weight:700;margin-bottom:4px;">Terima &amp; Scan QR</div>
                    <div style="font-size:13px;color:var(--muted);">E-Ticket QR otomatis dikirim ke email &amp; siap discan di venue.</div>
                </div>
            </div>
        </div>

        <div class="help-section" id="faq">
            <h2>Pertanyaan yang Sering Diajukan (FAQ)</h2>
            <details class="faq-item" open>
                <summary>Saya sudah bayar tapi E-Ticket belum masuk ke email?</summary>
                <p>Periksa folder Spam/Promosi pada email Anda. Jika belum ditemukan, gunakan layanan <a href="{{ route('orders.lookup') }}" style="color:var(--accent);font-weight:600;">Cek Pesanan &amp; E-Ticket</a> untuk verifikasi OTP dan kirim ulang E-Ticket secara mandiri.</p>
            </details>
            <details class="faq-item">
                <summary>Bagaimana jika saya keluar di tengah halaman pembayaran?</summary>
                <p>Selama batas waktu reservasi belum habis, Anda bisa melanjutkan pembayaran dari banner pengingat di beranda, menu <strong>Transaksi</strong> (jika login), atau melalui halaman <a href="{{ route('orders.lookup') }}" style="color:var(--accent);font-weight:600;">Cek Pesanan</a>.</p>
            </details>
            <details class="faq-item">
                <summary>Apakah satu QR Code E-Ticket bisa dipakai lebih dari satu kali?</summary>
                <p>Tidak. Setiap E-Ticket memiliki kode QR unik yang hanya berlaku untuk satu kali check-in/penukaran di venue. Jangan bagikan tangkapan layar QR Code Anda ke orang lain.</p>
            </details>
            <details class="faq-item">
                <summary>Bagaimana cara menghindari penipuan tiket / calo?</summary>
                <p>Selalu beli langsung melalui halaman resmi GoTik dan cek daftar event terverifikasi di halaman <a href="{{ route('events.verify') }}" style="color:var(--accent);font-weight:600;">Verifikasi Event Resmi</a>.</p>
            </details>
        </div>

        <div class="help-section" id="refund">
            <h2>Kebijakan Refund &amp; Perubahan Jadwal</h2>
            <p style="color:var(--muted);font-size:14px;line-height:1.7;margin-bottom:10px;">
                1. Tiket yang sudah dibeli dan terbit pada dasarnya bersifat final dan tidak dapat dibatalkan sepihak oleh pembeli.<br>
                2. Apabila event dibatalkan atau dijadwal ulang oleh penyelenggara (Event Organizer), mekanisme pengembalian dana (refund) atau penyesuaian tiket mengikuti kebijakan resmi penyelenggara event terkait.<br>
                3. Untuk kendala pembayaran ganda atau kesalahan sistem, silakan hubungi tim kami melalui halaman <a href="{{ url('/contact') }}" style="color:var(--accent);font-weight:600;">Hubungi Kami</a> dengan menyertakan nomor invoice.
            </p>
            <a href="{{ url('/term') }}" style="font-size:13px;font-weight:700;color:var(--accent);">Baca Syarat &amp; Ketentuan Lengkap →</a>
        </div>
    </div>
</div>
@endsection
