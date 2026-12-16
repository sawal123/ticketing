@extends('frontend.index')
@section('content')
<style>
    .sell-page {
        min-height: 85vh;
        padding: 112px 20px 84px;
        background: var(--bg);
        color: var(--text);
    }
    .sell-wrap {
        max-width: 1100px;
        margin: 0 auto;
    }
    .sell-hero {
        background: linear-gradient(135deg, rgba(108, 92, 231, 0.16), rgba(61, 217, 196, 0.1));
        border: 1px solid var(--border);
        border-radius: 26px;
        padding: 40px 32px;
        margin-bottom: 36px;
    }
    .sell-eyebrow {
        display: inline-flex;
        padding: 4px 12px;
        border-radius: 999px;
        background: rgba(108, 92, 231, 0.16);
        color: var(--accent);
        font-size: 11.5px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        margin-bottom: 14px;
    }
    .sell-title {
        font-size: clamp(28px, 4.5vw, 42px);
        font-weight: 800;
        line-height: 1.15;
        margin-bottom: 12px;
        letter-spacing: -0.02em;
    }
    .sell-sub {
        color: var(--muted);
        font-size: 15.5px;
        line-height: 1.65;
        max-width: 680px;
        margin-bottom: 24px;
    }
    .sell-cta-row {
        display: flex;
        gap: 12px;
        flex-wrap: wrap;
    }
    .sell-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        height: 46px;
        padding: 0 22px;
        border-radius: 12px;
        font-size: 14px;
        font-weight: 700;
        border: 1px solid var(--border);
        background: var(--surface2);
        color: var(--text);
        cursor: pointer;
        text-decoration: none;
    }
    .sell-btn.primary {
        background: var(--indigo);
        border-color: transparent;
        color: #ffffff;
    }
    .sell-btn.primary:hover { color: #ffffff; opacity: 0.92; }
    .sell-features {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(290px, 1fr));
        gap: 16px;
        margin-bottom: 40px;
    }
    .sell-feature-card {
        background: var(--bg2);
        border: 1px solid var(--border);
        border-radius: 18px;
        padding: 22px;
    }
    .sell-feature-icon {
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
    .sell-feature-icon svg {
        width: 20px;
        height: 20px;
        stroke-width: 1.9;
    }
    .sell-steps {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
        gap: 14px;
        margin-bottom: 40px;
    }
    .sell-step {
        background: var(--bg2);
        border: 1px solid var(--border);
        border-radius: 16px;
        padding: 18px;
    }
    .sell-step-num {
        display: inline-flex;
        width: 28px;
        height: 28px;
        border-radius: 9px;
        background: var(--indigo);
        color: #fff;
        font-size: 13px;
        font-weight: 800;
        align-items: center;
        justify-content: center;
        margin-bottom: 10px;
    }
    .sell-form-card {
        background: var(--bg2);
        border: 1px solid var(--border);
        border-radius: 24px;
        padding: 32px;
    }
    .sell-form-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
    }
    @media (max-width: 700px) {
        .sell-form-grid { grid-template-columns: 1fr; }
    }
    .sell-label {
        display: block;
        font-size: 13px;
        font-weight: 600;
        margin-bottom: 6px;
    }
    .sell-input, .sell-textarea {
        width: 100%;
        padding: 11px 14px;
        border-radius: 12px;
        border: 1px solid var(--border);
        background: var(--surface2);
        color: var(--text);
        font-size: 14px;
    }
    .sell-textarea { min-height: 100px; resize: vertical; }
</style>

<div class="sell-page">
    <div class="sell-wrap">
        <div class="sell-hero">
            <div class="sell-eyebrow">Kemitraan Event Organizer · GoTik</div>
            <h1 class="sell-title">Jual Tiket Event Kamu Lebih Cepat, Aman, &amp; Terpantau Real-Time</h1>
            <p class="sell-sub">
                Mulai dari konser musik, festival, seminar, hingga event olahraga &amp; kompetisi. Kelola penjualan tiket online, kasir tunai (POS), check-in QR Code, hingga pencairan dana dalam satu dashboard.
            </p>
            <div class="sell-cta-row">
                <a href="#form-kerjasama" class="sell-btn primary">Ajukan Kerja Sama Sekarang</a>
                @if (Auth::check() && Auth::user()->role === 'penyewa')
                    <a href="{{ route('dashboard.event.create') }}" class="sell-btn">Buat Event di Dashboard →</a>
                @else
                    <a href="{{ url('/signin') }}" class="sell-btn">Sudah Punya Akun EO? Masuk</a>
                @endif
            </div>
        </div>

        <div class="sell-features">
            <div class="sell-feature-card">
                <div class="sell-feature-icon"><i data-lucide="credit-card"></i></div>
                <h3 style="font-size:16.5px;font-weight:800;margin-bottom:6px;">Pembayaran Otomatis &amp; Cash POS</h3>
                <p style="font-size:13.5px;color:var(--muted);line-height:1.6;margin:0;">Terima pembayaran QRIS, Virtual Account, dan E-Wallet secara otomatis, plus modul kasir tunai (POS) untuk penjualan on-the-spot.</p>
            </div>
            <div class="sell-feature-card">
                <div class="sell-feature-icon"><i data-lucide="qr-code"></i></div>
                <h3 style="font-size:16.5px;font-weight:800;margin-bottom:6px;">QR Check-In &amp; Manajemen Staff</h3>
                <p style="font-size:13.5px;color:var(--muted);line-height:1.6;margin:0;">Setiap tiket memiliki QR unik anti-duplikasi. Tambahkan akun staff scanner untuk validasi cepat di pintu masuk venue.</p>
            </div>
            <div class="sell-feature-card">
                <div class="sell-feature-icon"><i data-lucide="bar-chart-3"></i></div>
                <h3 style="font-size:16.5px;font-weight:800;margin-bottom:6px;">Laporan Omzet &amp; Pencairan Transparan</h3>
                <p style="font-size:13.5px;color:var(--muted);line-height:1.6;margin:0;">Pantau tiket terjual, promo, komisi partner referral, ekspor laporan PDF/Excel, dan ajukan penarikan dana kapan saja.</p>
            </div>
            <div class="sell-feature-card">
                <div class="sell-feature-icon"><i data-lucide="clipboard-list"></i></div>
                <h3 style="font-size:16.5px;font-weight:800;margin-bottom:6px;">Mode Ticketing &amp; Registrasi Peserta</h3>
                <p style="font-size:13.5px;color:var(--muted);line-height:1.6;margin:0;">Mendukung penjualan tiket reguler maupun pendaftaran peserta individu/tim dengan field formulir dinamis.</p>
            </div>
            <div class="sell-feature-card">
                <div class="sell-feature-icon"><i data-lucide="tag"></i></div>
                <h3 style="font-size:16.5px;font-weight:800;margin-bottom:6px;">Voucher, Promo &amp; Partner Referral</h3>
                <p style="font-size:13.5px;color:var(--muted);line-height:1.6;margin:0;">Atur harga promo presale, kode voucher eksklusif, dan link komisi untuk media partner atau promotor lapangan.</p>
            </div>
            <div class="sell-feature-card">
                <div class="sell-feature-icon"><i data-lucide="shield-check"></i></div>
                <h3 style="font-size:16.5px;font-weight:800;margin-bottom:6px;">MoU Digital Resmi &amp; Event Unlisted</h3>
                <p style="font-size:13.5px;color:var(--muted);line-height:1.6;margin:0;">Legalitas kerja sama terdokumentasi lewat MoU digital, serta dukungan event privat/unlisted via tautan khusus.</p>
            </div>
        </div>

        <h2 style="font-size:22px;font-weight:800;margin-bottom:16px;">Alur Kerja Sama di GoTik</h2>
        <div class="sell-steps">
            <div class="sell-step">
                <div class="sell-step-num">1</div>
                <div style="font-weight:700;margin-bottom:4px;">Ajukan Proposal Singkat</div>
                <div style="font-size:13px;color:var(--muted);">Isi formulir data penyelenggara dan rencana event di bawah ini.</div>
            </div>
            <div class="sell-step">
                <div class="sell-step-num">2</div>
                <div style="font-weight:700;margin-bottom:4px;">Verifikasi &amp; Aktivasi Akun</div>
                <div style="font-size:13px;color:var(--muted);">Tim kami menghubungi Anda &amp; mengaktifkan akun Dashboard EO.</div>
            </div>
            <div class="sell-step">
                <div class="sell-step-num">3</div>
                <div style="font-weight:700;margin-bottom:4px;">Setup Event &amp; MoU</div>
                <div style="font-size:13px;color:var(--muted);">Unggah detail event, kategori tiket, dan lengkapi verifikasi MoU.</div>
            </div>
            <div class="sell-step">
                <div class="sell-step-num">4</div>
                <div style="font-weight:700;margin-bottom:4px;">Live &amp; Jual Tiket!</div>
                <div style="font-size:13px;color:var(--muted);">Event tayang di GoTik dan siap menerima pembayaran secara instan.</div>
            </div>
        </div>

        <div class="sell-form-card" id="form-kerjasama">
            <h2 style="font-size:22px;font-weight:800;margin-bottom:6px;">Formulir Pengajuan Kerja Sama Event</h2>
            <p style="font-size:14px;color:var(--muted);margin-bottom:22px;">Lengkapi data berikut, tim kemitraan GoTik akan menghubungi Anda maksimal 1×24 jam kerja.</p>

            @if (session('partnership_success'))
                <div style="padding:14px 18px;border-radius:12px;background:rgba(46,204,113,0.14);border:1px solid rgba(46,204,113,0.4);color:var(--green);font-weight:600;margin-bottom:20px;">
                    {{ session('partnership_success') }}
                </div>
            @endif
            @if ($errors->any())
                <div style="padding:14px 18px;border-radius:12px;background:rgba(232,84,122,0.14);border:1px solid rgba(232,84,122,0.4);color:var(--rose);font-weight:600;margin-bottom:20px;">
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('organizer.partnership.store') }}" method="POST">
                @csrf
                <div style="position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden;" aria-hidden="true">
                    <label for="partnershipWebsite">Website</label>
                    <input id="partnershipWebsite" type="text" name="website" value="" tabindex="-1" autocomplete="off">
                </div>
                <div class="sell-form-grid">
                    <div>
                        <label class="sell-label" for="organizerName">Nama Organizer / Komunitas *</label>
                        <input id="organizerName" type="text" name="organizer_name" class="sell-input" value="{{ old('organizer_name') }}" placeholder="Contoh: Nusantara Live Production" required>
                    </div>
                    <div>
                        <label class="sell-label" for="picName">Nama Penanggung Jawab (PIC) *</label>
                        <input id="picName" type="text" name="pic_name" class="sell-input" value="{{ old('pic_name') }}" placeholder="Nama lengkap PIC" required>
                    </div>
                    <div>
                        <label class="sell-label" for="orgEmail">Email Aktif *</label>
                        <input id="orgEmail" type="email" name="email" class="sell-input" value="{{ old('email', Auth::user()->email ?? '') }}" placeholder="eo@domain.com" required>
                    </div>
                    <div>
                        <label class="sell-label" for="orgPhone">No. WhatsApp / HP *</label>
                        <input id="orgPhone" type="text" name="phone" class="sell-input" value="{{ old('phone') }}" placeholder="0812xxxxxxxx" required>
                    </div>
                    <div>
                        <label class="sell-label" for="eventName">Nama Event *</label>
                        <input id="eventName" type="text" name="event_name" class="sell-input" value="{{ old('event_name') }}" placeholder="Contoh: Medan Sound Festival 2026" required>
                    </div>
                    <div>
                        <label class="sell-label" for="eventCategory">Kategori Event *</label>
                        <select id="eventCategory" name="event_category" class="sell-input" required>
                            @foreach (['Konser & Festival', 'Olahraga & Lari', 'Seminar & Workshop', 'Wisata & Wahana', 'Kompetisi & Esports', 'Lainnya'] as $cat)
                                <option value="{{ $cat }}" {{ old('event_category') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="sell-label" for="eventCity">Kota / Lokasi Pelaksanaan *</label>
                        <input id="eventCity" type="text" name="city" class="sell-input" value="{{ old('city') }}" placeholder="Contoh: Medan / Jakarta" required>
                    </div>
                    <div>
                        <label class="sell-label" for="eventDate">Estimasi Tanggal Event</label>
                        <input id="eventDate" type="date" name="event_date" class="sell-input" value="{{ old('event_date') }}">
                    </div>
                    <div>
                        <label class="sell-label" for="estTickets">Estimasi Jumlah Tiket / Peserta</label>
                        <input id="estTickets" type="number" min="1" name="estimated_tickets" class="sell-input" value="{{ old('estimated_tickets') }}" placeholder="Contoh: 1000">
                    </div>
                    <div style="grid-column: 1 / -1;">
                        <label class="sell-label" for="orgNotes">Catatan Tambahan / Link Instagram Event</label>
                        <textarea id="orgNotes" name="notes" class="sell-textarea" placeholder="Ceritakan singkat konsep event, target peserta, atau link media sosial...">{{ old('notes') }}</textarea>
                    </div>
                    <div style="grid-column: 1 / -1; padding:16px; border-radius:14px; background:var(--surface2); border:1px solid var(--border);">
                        <label class="sell-label" for="captchaAnswer" style="margin-bottom:8px; display:block;">
                            Verifikasi Keamanan (Anti-Bot) *
                        </label>
                        <div style="display:flex; align-items:center; gap:12px; flex-wrap:wrap;">
                            <span style="display:inline-flex; align-items:center; gap:6px; padding:10px 14px; border-radius:10px; background:rgba(108, 92, 231, 0.14); border:1px solid rgba(108, 92, 231, 0.35); color:var(--text); font-weight:800; font-size:15px; letter-spacing:0.02em;">
                                {{ $captchaQuestion ?? session('partnership_captcha_question') }} = ?
                            </span>
                            <input
                                id="captchaAnswer"
                                type="number"
                                inputmode="numeric"
                                name="captcha_answer"
                                class="sell-input"
                                style="max-width:190px;"
                                placeholder="Masukkan hasil"
                                autocomplete="off"
                                required
                            >
                        </div>
                        @error('captcha_answer')
                            <div style="margin-top:8px; font-size:13px; color:var(--rose); font-weight:600;">
                                {{ $message }}
                            </div>
                        @enderror
                    </div>
                </div>
                <div style="margin-top:20px;">
                    <button type="submit" class="sell-btn primary">Kirim Pengajuan Kerja Sama</button>
                </div>
            </form>
        </div>
    </div>
</div>

@if (session('partnership_success'))
    <div
        id="partnershipSuccessModal"
        x-data="{ open: true }"
        x-show="open"
        x-on:keydown.escape.window="open = false"
        role="dialog"
        aria-modal="true"
        aria-labelledby="partnershipSuccessModalTitle"
        style="position:fixed;inset:0;z-index:1060;display:flex;align-items:center;justify-content:center;padding:20px;background:rgba(10,6,18,0.65);backdrop-filter:blur(6px);"
    >
        <div
            x-on:click.outside="open = false"
            style="width:100%;max-width:440px;background:var(--bg2);color:var(--text);border:1px solid var(--border);border-radius:24px;padding:28px 24px;text-align:center;box-shadow:0 24px 60px rgba(0,0,0,0.28);position:relative;"
        >
            <button
                type="button"
                x-on:click="open = false"
                aria-label="Tutup modal"
                style="position:absolute;top:16px;right:16px;width:34px;height:34px;border-radius:10px;border:1px solid var(--border);background:var(--surface2);color:var(--muted);font-size:18px;line-height:1;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;"
            >&times;</button>

            <div style="width:60px;height:60px;border-radius:18px;background:rgba(34,197,94,0.16);color:#16a34a;display:inline-flex;align-items:center;justify-content:center;margin:0 auto 16px;">
                <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                    <polyline points="22 4 12 14.01 9 11.01"></polyline>
                </svg>
            </div>

            <h3 id="partnershipSuccessModalTitle" style="font-size:21px;font-weight:800;margin:0 0 10px;color:var(--text);">
                Pengajuan Berhasil Dikirim!
            </h3>

            <p style="font-size:14.5px;line-height:1.6;color:var(--muted);margin:0 0 22px;">
                {{ session('partnership_success') }}
            </p>

            <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap;">
                <button
                    type="button"
                    x-on:click="open = false"
                    class="sell-btn secondary"
                    style="min-width:120px;cursor:pointer;"
                >
                    Tutup
                </button>
                <a href="{{ url('/') }}" class="sell-btn primary" style="min-width:150px;">
                    Kembali ke Beranda
                </a>
            </div>
        </div>
    </div>
@endif
@endsection
