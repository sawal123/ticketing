<!-- ══ BUYER SERVICES: CARA BELI, TRUST & PEMBAYARAN ══ -->
<section class="buyer-services-wrap reveal">
    <div class="buyer-services-inner">
        <div class="bs-grid-top">
            <div class="bs-card">
                <div class="bs-eyebrow">Mudah &amp; Instan</div>
                <h3 class="bs-heading">Cara Beli Tiket di GoTik</h3>
                <div class="bs-steps">
                    <div class="bs-step">
                        <span class="bs-step-num">1</span>
                        <div>
                            <div class="bs-step-title">Pilih Event</div>
                            <div class="bs-step-desc">Temukan konser atau acara favorit dan pilih kategori tiket.</div>
                        </div>
                    </div>
                    <div class="bs-step">
                        <span class="bs-step-num">2</span>
                        <div>
                            <div class="bs-step-title">Checkout Cepat</div>
                            <div class="bs-step-desc">Bisa beli dengan akun atau tamu, cukup isi email aktif.</div>
                        </div>
                    </div>
                    <div class="bs-step">
                        <span class="bs-step-num">3</span>
                        <div>
                            <div class="bs-step-title">Bayar Aman</div>
                            <div class="bs-step-desc">Dukung QRIS, Virtual Account Bank, hingga E-Wallet.</div>
                        </div>
                    </div>
                    <div class="bs-step">
                        <span class="bs-step-num">4</span>
                        <div>
                            <div class="bs-step-title">Scan E-Ticket</div>
                            <div class="bs-step-desc">QR Code unik dikirim otomatis ke email untuk masuk venue.</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bs-card">
                <div class="bs-eyebrow">Terpercaya &amp; Terenkripsi</div>
                <h3 class="bs-heading">Pembayaran Resmi &amp; Jaminan Pembeli</h3>
                <div class="bs-pay-badges">
                    <span class="bs-pay-pill">QRIS</span>
                    <span class="bs-pay-pill">Virtual Account</span>
                    <span class="bs-pay-pill">E-Wallet</span>
                    <span class="bs-pay-pill">Transfer Bank</span>
                </div>
                <ul class="bs-trust-list">
                    <li><strong>QR Unik Anti-Duplikasi:</strong> Setiap tiket terbit dengan token keamanan unik satu kali scan.</li>
                    <li><strong>Konfirmasi Real-Time:</strong> Status pembayaran terverifikasi otomatis tanpa tunggu manual.</li>
                    <li><strong>Layanan Mandiri 24/7:</strong> Lacak pesanan atau kirim ulang E-Ticket kapan saja.</li>
                </ul>
                <div class="bs-actions">
                    <a href="{{ route('orders.lookup') }}" class="bs-btn primary">Cek Pesanan / E-Ticket</a>
                    <a href="{{ route('tickets.verify') }}" class="bs-btn">Cek Keaslian Tiket</a>
                    <a href="{{ route('buyer.help') }}" class="bs-btn">Pusat Bantuan &amp; FAQ</a>
                    <a href="{{ route('events.verify') }}" class="bs-btn">Verifikasi Event</a>
                </div>
            </div>
        </div>
    </div>
</section>

<style>
.buyer-services-wrap {
    max-width: 1280px;
    margin: 24px auto 64px;
    padding: 0 24px;
}
.bs-grid-top {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 20px;
}
@media (max-width: 900px) {
    .bs-grid-top { grid-template-columns: 1fr; }
}
.bs-card {
    background: var(--bg2);
    border: 1px solid var(--border);
    border-radius: 22px;
    padding: 26px;
}
.bs-eyebrow {
    font-size: 11px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    color: var(--accent);
    margin-bottom: 6px;
}
.bs-heading {
    font-size: 20px;
    font-weight: 800;
    color: var(--text);
    margin-bottom: 18px;
}
.bs-steps {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 14px;
}
@media (max-width: 540px) {
    .bs-steps { grid-template-columns: 1fr; }
}
.bs-step {
    display: flex;
    gap: 10px;
    align-items: flex-start;
    background: var(--surface2);
    border: 1px solid var(--border);
    border-radius: 14px;
    padding: 12px;
}
.bs-step-num {
    width: 24px;
    height: 24px;
    border-radius: 8px;
    background: var(--indigo);
    color: #fff;
    font-size: 12px;
    font-weight: 800;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.bs-step-title {
    font-size: 13.5px;
    font-weight: 700;
    color: var(--text);
    margin-bottom: 2px;
}
.bs-step-desc {
    font-size: 12px;
    color: var(--muted);
    line-height: 1.45;
}
.bs-pay-badges {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 16px;
}
.bs-pay-pill {
    padding: 6px 12px;
    border-radius: 999px;
    background: var(--surface2);
    border: 1px solid var(--border);
    font-size: 12px;
    font-weight: 700;
    color: var(--text);
}
.bs-trust-list {
    list-style: none;
    padding: 0;
    margin: 0 0 18px;
    display: grid;
    gap: 8px;
    font-size: 13px;
    color: var(--muted);
    line-height: 1.5;
}
.bs-trust-list strong {
    color: var(--text);
}
.bs-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}
.bs-btn {
    display: inline-flex;
    align-items: center;
    padding: 9px 14px;
    border-radius: 10px;
    border: 1px solid var(--border);
    background: var(--surface2);
    color: var(--text);
    font-size: 12.5px;
    font-weight: 700;
    transition: border-color 0.2s ease;
}
.bs-btn:hover {
    border-color: var(--indigo);
    color: var(--accent);
}
.bs-btn.primary {
    background: var(--indigo);
    border-color: transparent;
    color: #fff;
}
.bs-btn.primary:hover {
    color: #fff;
    opacity: 0.92;
}
</style>
