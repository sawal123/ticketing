@extends('frontend.index')

@section('content')
@php
    $contactItems = collect($contact ?? []);
    $contactUsItems = collect($contactus ?? []);

    $whatsappItem = $contactItems->first(fn ($item) => str_contains(strtolower($item->sosmed ?? ''), 'whatsapp'));
    $instagramItem = $contactItems->first(fn ($item) => str_contains(strtolower($item->sosmed ?? ''), 'instagram'));
    $facebookItem = $contactItems->first(fn ($item) => str_contains(strtolower($item->sosmed ?? ''), 'facebook'));

    $emailItem = $contactUsItems->first(function ($item) {
        $val = trim((string) ($item->sosmed ?? ''));
        return filter_var($val, FILTER_VALIDATE_EMAIL) !== false || str_contains($val, '@');
    });

    $addressItem = $contactUsItems->first(fn ($item) => $emailItem ? $item !== $emailItem : true);

    $waUrl = $whatsappItem->link ?? 'https://wa.me/6281260408810';
    $waDisplay = '+62 812-6040-8810';
    if (! empty($whatsappItem?->link) && preg_match('/(?:wa\.me\/|phone=)(\d{9,15})/', $whatsappItem->link, $matches)) {
        $digits = $matches[1];
        if (str_starts_with($digits, '62') && strlen($digits) >= 11) {
            $rest = substr($digits, 2);
            $waDisplay = '+62 ' . substr($rest, 0, 3) . '-' . substr($rest, 3, 4) . '-' . substr($rest, 7);
        } else {
            $waDisplay = '+' . $digits;
        }
    }

    $emailText = $emailItem->sosmed ?? 'admin@go-tik.com';
    $addressText = $addressItem->sosmed ?? 'Jalan Menteng Raya Gang Perintis No. 10, Medan';
    $mapOverlayTitle = 'Gg. Mangga No. 10';
    $mapOverlayAddress = 'Jl. Menteng Raya Gg. Perintis No. 10, Binjai, Kec. Medan Denai, Kota Medan';
    $mapsLink = 'https://www.google.com/maps/search/?api=1&query=3.565890959091114,98.71027271531686';
    $igUrl = $instagramItem->link ?? 'https://instagram.com/gotik.id';
    $fbUrl = $facebookItem->link ?? 'https://facebook.com';
@endphp

<style>
    .contact-page {
        min-height: 82vh;
        padding: 112px 20px 84px;
        background: var(--bg);
        color: var(--text);
    }
    .contact-container {
        max-width: 1140px;
        margin: 0 auto;
    }
    .contact-hero {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        justify-content: space-between;
        gap: 20px;
        margin-bottom: 32px;
    }
    .contact-breadcrumb {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        color: var(--muted);
        margin-bottom: 10px;
    }
    .contact-breadcrumb a {
        color: var(--muted);
        transition: color 0.15s ease;
    }
    .contact-breadcrumb a:hover {
        color: var(--accent);
    }
    .contact-breadcrumb .sep {
        opacity: 0.6;
    }
    .contact-breadcrumb .current {
        color: var(--text);
    }
    .contact-title {
        font-size: clamp(28px, 4vw, 38px);
        font-weight: 800;
        line-height: 1.15;
        letter-spacing: -0.02em;
        margin-bottom: 10px;
        color: var(--text);
    }
    .contact-subtitle {
        color: var(--muted);
        font-size: 15px;
        line-height: 1.6;
        max-width: 540px;
        margin: 0;
    }
    .contact-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 8px 16px;
        border-radius: 999px;
        background: rgba(34, 197, 94, 0.16);
        color: #15803d;
        font-size: 13px;
        font-weight: 700;
        white-space: nowrap;
        border: 1px solid rgba(34, 197, 94, 0.24);
    }
    [data-theme="dark"] .contact-status-pill {
        background: rgba(34, 197, 94, 0.14);
        color: #4ade80;
        border-color: rgba(74, 222, 128, 0.25);
    }
    .contact-status-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: #16a34a;
        flex-shrink: 0;
    }
    [data-theme="dark"] .contact-status-dot {
        background: #4ade80;
    }

    .contact-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 24px;
        align-items: stretch;
    }
    @media (max-width: 991.98px) {
        .contact-grid {
            grid-template-columns: 1fr;
        }
    }

    .contact-card {
        background: var(--bg2);
        border: 1px solid var(--border2);
        border-radius: 20px;
        overflow: hidden;
        box-shadow: var(--card-base-shadow);
        display: flex;
        flex-direction: column;
    }

    /* Map card */
    .contact-map-wrap {
        position: relative;
        flex: 1;
        min-height: 430px;
        background: var(--surface2);
    }
    .contact-map-iframe {
        width: 100%;
        height: 100%;
        min-height: 430px;
        border: 0;
        display: block;
    }
    .contact-map-overlay {
        position: absolute;
        top: 16px;
        left: 16px;
        right: 16px;
        max-width: 315px;
        background: var(--bg2);
        border: 1px solid var(--border2);
        border-radius: 16px;
        padding: 18px;
        box-shadow: 0 12px 32px rgba(15, 23, 42, 0.14);
        z-index: 2;
    }
    [data-theme="dark"] .contact-map-overlay {
        box-shadow: 0 12px 32px rgba(0, 0, 0, 0.45);
    }
    .contact-map-overlay-title {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 16px;
        font-weight: 700;
        color: var(--text);
        margin-bottom: 6px;
    }
    .contact-map-overlay-title svg {
        width: 17px;
        height: 17px;
        color: #c2410c;
        flex-shrink: 0;
    }
    [data-theme="dark"] .contact-map-overlay-title svg {
        color: #fb923c;
    }
    .contact-map-overlay-addr {
        font-size: 13px;
        line-height: 1.5;
        color: var(--muted);
        margin-bottom: 14px;
    }
    .contact-map-actions {
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .contact-btn-maps {
        flex: 1;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        padding: 9px 16px;
        border-radius: 999px;
        background: var(--indigo);
        color: #ffffff;
        font-size: 13px;
        font-weight: 600;
        border: none;
        transition: opacity 0.15s ease, transform 0.15s ease;
    }
    .contact-btn-maps:hover {
        opacity: 0.92;
        color: #ffffff;
        transform: translateY(-1px);
    }
    .contact-btn-maps svg {
        width: 15px;
        height: 15px;
    }

    .contact-btn-icon-copy {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        border: 1px solid var(--border2);
        background: var(--bg2);
        color: var(--text);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
        flex-shrink: 0;
    }
    .contact-btn-icon-copy:hover {
        background: var(--surface2);
        border-color: var(--border);
    }
    .contact-btn-icon-copy svg {
        width: 16px;
        height: 16px;
    }

    /* Card footers */
    .contact-card-footer {
        padding: 14px 24px;
        border-top: 1px solid var(--border2);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        font-size: 13px;
        background: var(--bg2);
    }
    .contact-card-footer-muted {
        color: var(--muted);
    }
    .contact-card-footer-strong {
        color: var(--text);
        font-weight: 600;
    }
    .contact-coords {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 12.5px;
        color: var(--text);
        letter-spacing: 0.01em;
    }

    /* Channels card */
    .contact-channels-header {
        padding: 22px 24px 16px;
        border-bottom: 1px solid var(--border2);
    }
    .contact-channels-title {
        font-size: 18px;
        font-weight: 700;
        color: var(--text);
        margin-bottom: 2px;
    }
    .contact-channels-sub {
        font-size: 13.5px;
        color: var(--muted);
        margin: 0;
    }
    .contact-channels-list {
        padding: 0 24px;
        flex: 1;
        display: flex;
        flex-direction: column;
    }
    .contact-channel-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        padding: 16px 0;
        border-bottom: 1px solid var(--border2);
    }
    .contact-channel-row:last-child {
        border-bottom: none;
    }
    .contact-channel-left {
        display: flex;
        align-items: center;
        gap: 14px;
        min-width: 0;
    }
    .contact-channel-icon {
        width: 40px;
        height: 40px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        background: var(--surface2);
        color: var(--text);
    }
    .contact-channel-icon svg {
        width: 18px;
        height: 18px;
    }
    .contact-channel-icon.is-wa {
        background: rgba(34, 197, 94, 0.18);
        color: #15803d;
    }
    [data-theme="dark"] .contact-channel-icon.is-wa {
        background: rgba(34, 197, 94, 0.16);
        color: #4ade80;
    }
    .contact-channel-icon.is-mail {
        background: rgba(234, 88, 12, 0.12);
        color: #c2410c;
    }
    [data-theme="dark"] .contact-channel-icon.is-mail {
        background: rgba(251, 146, 60, 0.16);
        color: #fb923c;
    }
    .contact-channel-meta {
        min-width: 0;
    }
    .contact-channel-name {
        font-size: 15px;
        font-weight: 700;
        color: var(--text);
        line-height: 1.3;
    }
    .contact-channel-desc {
        font-size: 13px;
        color: var(--muted);
        line-height: 1.4;
        word-break: break-word;
    }
    .contact-channel-desc.is-email {
        color: #c2410c;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 12.5px;
    }
    [data-theme="dark"] .contact-channel-desc.is-email {
        color: #fb923c;
    }

    .contact-btn-chat {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 7px 18px;
        border-radius: 999px;
        background: var(--indigo);
        color: #ffffff;
        font-size: 13px;
        font-weight: 600;
        white-space: nowrap;
        transition: opacity 0.15s ease, transform 0.15s ease;
        flex-shrink: 0;
    }
    .contact-btn-chat:hover {
        opacity: 0.92;
        color: #ffffff;
        transform: translateY(-1px);
    }

    .contact-btn-copy-text {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 12px;
        border-radius: 8px;
        border: 1px solid transparent;
        background: transparent;
        color: var(--text);
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        white-space: nowrap;
        flex-shrink: 0;
        transition: background-color 0.15s ease, border-color 0.15s ease;
    }
    .contact-btn-copy-text:hover {
        background: var(--surface2);
        border-color: var(--border2);
    }
    .contact-btn-copy-text svg {
        width: 15px;
        height: 15px;
    }

    .contact-btn-arrow {
        width: 34px;
        height: 34px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: var(--text);
        flex-shrink: 0;
        transition: background-color 0.15s ease, color 0.15s ease;
    }
    .contact-btn-arrow:hover {
        background: var(--surface2);
        color: var(--indigo);
    }
    .contact-btn-arrow svg {
        width: 17px;
        height: 17px;
    }
    .contact-copy-feedback {
        color: #16a34a !important;
        border-color: rgba(22, 163, 74, 0.35) !important;
    }
    [data-theme="dark"] .contact-copy-feedback {
        color: #4ade80 !important;
        border-color: rgba(74, 222, 128, 0.35) !important;
    }
</style>

<section class="contact-page">
    <div class="contact-container">
        <div class="contact-hero">
            <div>
                <div class="contact-breadcrumb">
                    <a href="{{ url('/help') }}">Bantuan</a>
                    <span class="sep">&rsaquo;</span>
                    <span class="current">Hubungi Kami</span>
                </div>
                <h1 class="contact-title">Hubungi Kami</h1>
                <p class="contact-subtitle">
                    Ada kendala tiket, pembayaran, atau pertanyaan kerja sama event? Tim kami siap membantu Anda setiap hari.
                </p>
            </div>
            <div class="contact-status-pill">
                <span class="contact-status-dot" aria-hidden="true"></span>
                <span>Layanan Aktif &bull; 09.00&ndash;21.00 WIB</span>
            </div>
        </div>

        <div class="contact-grid">
            <!-- Left: Map Card -->
            <div class="contact-card">
                <div class="contact-map-wrap">
                    <iframe
                        class="contact-map-iframe"
                        src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3982.0937596428107!2d98.71027271531686!3d3.565890959091114!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x303130f12d391d9f%3A0xfd33802c14dff7eb!2sGg.%20Mangga%20No.10%2C%20Binjai%2C%20Kec.%20Medan%20Denai%2C%20Kota%20Medan%2C%20Sumatera%20Utara%2020226!5e0!3m2!1sen!2sid!4v1702439015336!5m2!1sen!2sid"
                        title="Lokasi Kantor Gotik - Gg. Mangga No. 10, Medan"
                        allowfullscreen=""
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade">
                    </iframe>

                    <div class="contact-map-overlay">
                        <div class="contact-map-overlay-title">
                            <i data-lucide="map-pin"></i>
                            <span>{{ $mapOverlayTitle }}</span>
                        </div>
                        <p class="contact-map-overlay-addr">{{ $mapOverlayAddress }}</p>
                        <div class="contact-map-actions">
                            <a href="{{ $mapsLink }}" target="_blank" rel="noopener noreferrer" class="contact-btn-maps">
                                <i data-lucide="external-link"></i>
                                <span>Buka di Maps</span>
                            </a>
                            <button
                                type="button"
                                class="contact-btn-icon-copy"
                                data-copy-text="{{ $mapOverlayAddress }}"
                                aria-label="Salin alamat lengkap"
                                title="Salin alamat">
                                <i data-lucide="copy"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="contact-card-footer">
                    <span class="contact-card-footer-muted">Kunjungan kantor dengan janji temu</span>
                    <span class="contact-coords">3.5672&deg; N, 98.7124&deg; E</span>
                </div>
            </div>

            <!-- Right: Official Channels Card -->
            <div class="contact-card">
                <div class="contact-channels-header">
                    <h2 class="contact-channels-title">Saluran Resmi</h2>
                    <p class="contact-channels-sub">Pilih kanal yang paling nyaman untuk Anda</p>
                </div>

                <div class="contact-channels-list">
                    <!-- WhatsApp -->
                    <div class="contact-channel-row">
                        <div class="contact-channel-left">
                            <div class="contact-channel-icon is-wa">
                                <i data-lucide="message-square"></i>
                            </div>
                            <div class="contact-channel-meta">
                                <div class="contact-channel-name">WhatsApp</div>
                                <div class="contact-channel-desc">{{ $waDisplay }}</div>
                            </div>
                        </div>
                        <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" class="contact-btn-chat">
                            Chat
                        </a>
                    </div>

                    <!-- Email -->
                    <div class="contact-channel-row">
                        <div class="contact-channel-left">
                            <div class="contact-channel-icon is-mail">
                                <i data-lucide="mail"></i>
                            </div>
                            <div class="contact-channel-meta">
                                <div class="contact-channel-name">Email</div>
                                <div class="contact-channel-desc is-email">{{ $emailText }}</div>
                            </div>
                        </div>
                        <button
                            type="button"
                            class="contact-btn-copy-text"
                            data-copy-text="{{ $emailText }}"
                            data-copy-label="Salin"
                            aria-label="Salin email">
                            <i data-lucide="copy"></i>
                            <span class="copy-label-text">Salin</span>
                        </button>
                    </div>

                    <!-- Alamat Kantor -->
                    <div class="contact-channel-row">
                        <div class="contact-channel-left">
                            <div class="contact-channel-icon">
                                <i data-lucide="building-2"></i>
                            </div>
                            <div class="contact-channel-meta">
                                <div class="contact-channel-name">Alamat Kantor</div>
                                <div class="contact-channel-desc">{{ $addressText }}</div>
                            </div>
                        </div>
                        <button
                            type="button"
                            class="contact-btn-icon-copy"
                            data-copy-text="{{ $addressText }}"
                            aria-label="Salin alamat kantor"
                            title="Salin alamat kantor">
                            <i data-lucide="copy"></i>
                        </button>
                    </div>

                    <!-- Instagram -->
                    <div class="contact-channel-row">
                        <div class="contact-channel-left">
                            <div class="contact-channel-icon">
                                <i data-lucide="instagram"></i>
                            </div>
                            <div class="contact-channel-meta">
                                <div class="contact-channel-name">Instagram</div>
                                <div class="contact-channel-desc">@gotik.id &bull; Info event &amp; promo</div>
                            </div>
                        </div>
                        <a href="{{ $igUrl }}" target="_blank" rel="noopener noreferrer" class="contact-btn-arrow" aria-label="Buka Instagram Gotik">
                            <i data-lucide="arrow-up-right"></i>
                        </a>
                    </div>

                    <!-- Facebook -->
                    <div class="contact-channel-row">
                        <div class="contact-channel-left">
                            <div class="contact-channel-icon">
                                <i data-lucide="globe"></i>
                            </div>
                            <div class="contact-channel-meta">
                                <div class="contact-channel-name">Facebook</div>
                                <div class="contact-channel-desc">Go-Tik Indonesia &bull; Komunitas</div>
                            </div>
                        </div>
                        <a href="{{ $fbUrl }}" target="_blank" rel="noopener noreferrer" class="contact-btn-arrow" aria-label="Buka Facebook Go-Tik Indonesia">
                            <i data-lucide="arrow-up-right"></i>
                        </a>
                    </div>
                </div>

                <div class="contact-card-footer">
                    <span class="contact-card-footer-muted">Rata-rata waktu balas</span>
                    <span class="contact-card-footer-strong">Di bawah 15 menit</span>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('[data-copy-text]').forEach(function(button) {
            button.addEventListener('click', function() {
                var text = button.getAttribute('data-copy-text') || '';
                if (!text) return;

                var finishCopy = function() {
                    var labelEl = button.querySelector('.copy-label-text');
                    var defaultLabel = button.getAttribute('data-copy-label');
                    button.classList.add('contact-copy-feedback');
                    if (labelEl && defaultLabel) {
                        labelEl.textContent = 'Tersalin';
                    }
                    setTimeout(function() {
                        button.classList.remove('contact-copy-feedback');
                        if (labelEl && defaultLabel) {
                            labelEl.textContent = defaultLabel;
                        }
                    }, 1800);
                };

                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(text).then(finishCopy).catch(finishCopy);
                } else {
                    var temp = document.createElement('textarea');
                    temp.value = text;
                    temp.style.position = 'fixed';
                    temp.style.opacity = '0';
                    document.body.appendChild(temp);
                    temp.select();
                    try {
                        document.execCommand('copy');
                    } catch (e) {}
                    document.body.removeChild(temp);
                    finishCopy();
                }
            });
        });
    });
</script>
@endsection
