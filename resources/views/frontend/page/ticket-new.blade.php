@extends('frontend.index')
@section('title', $ticket->event . ' - GOTIK')

@push('meta')
    <meta property="og:title" content="{{ $ticket->event }}">
    <meta property="og:description" content="{{ Str::limit(strip_tags($ticket->deskripsi), 160) }}">
    <meta property="og:image" content="{{ asset('storage/cover/' . $ticket->cover) }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:type" content="website">

    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $ticket->event }}">
    <meta name="twitter:description" content="{{ Str::limit(strip_tags($ticket->deskripsi), 160) }}">
    <meta name="twitter:image" content="{{ asset('storage/cover/' . $ticket->cover) }}">
@endpush

@section('content')
    <link rel="stylesheet" href="{{ asset('landing/css/ticket.css') }}?v={{ file_exists(public_path('landing/css/ticket.css')) ? filemtime(public_path('landing/css/ticket.css')) : '1.0' }}">

    <style>
        .ticket-top-spacer { height: 50px; }
        .ticket-mobile-back { display: none; }
        @media (max-width: 960px) {
            .ticket-top-spacer { height: 76px; }
            .ticket-mobile-back { display: block; }
        }
        .event-info .section-label,
        .location-card .section-label {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .event-info .section-label::before,
        .location-card .section-label::before {
            display: none !important;
            content: none !important;
        }
    </style>
    <div class="ticket-top-spacer"></div>
    <div class="ticket-mobile-back" style="max-width:1280px;margin:0 auto 12px;padding:0 20px;">
        <button type="button"
            aria-label="Kembali"
            title="Kembali"
            onclick="if (window.history.length > 1 && document.referrer.indexOf(window.location.host) !== -1) { window.history.back(); } else { window.location.href = '{{ url('/') }}'; }"
            style="width:40px;height:40px;border-radius:999px;border:1px solid var(--border, rgba(108,92,231,0.2));background:var(--surface2, #f1f3f9);color:var(--text, #171324);display:inline-flex;align-items:center;justify-content:center;cursor:pointer;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="m12 19-7-7 7-7"/>
                <path d="M19 12H5"/>
            </svg>
        </button>
    </div>
    <!-- HERO -->
    <div class="hero ">
        <div class="hero-visual">
            <!-- Using a gradient + art placeholder since no external img -->
            <div
                style="width:100%;height:100%;background:linear-gradient(135deg,#1a0050 0%,#3b006b 30%,#0d3b8c 60%,#0a2060 100%);display:flex;align-items:center;justify-content:center;position:relative;">
                <img src="{{ asset('/storage/cover/' . $ticket->cover) }}" alt="" class="hero-img ">
            </div>

        </div>

        <!-- TICKET PANEL -->

        <div class="ticket-panel gap-2">
            <div class="panel-header">✦ Ticket Kategori</div>

            @if (session('error'))
                <div class="alert alert-danger">
                    {{ session('error') }}
                </div>
            @endif

            <form action="{{ url('/checkout') }}" method="post" class="ticket-purchase-form">
                @csrf
                <input type="hidden" name="event_uid" value="{{ $ticket->uid }}">

                @if (! empty($activePartner))
                    <div style="margin:0 16px 14px;padding:12px 14px;border-radius:12px;background:rgba(79,70,229,0.1);border:1px solid rgba(79,70,229,0.28);font-size:13px;">
                        <div style="font-weight:800;color:#4f46e5;">
                            🤝 Link Resmi Partner: {{ $activePartner->name }}
                        </div>
                        @if ($activePartner->hasActiveDiscount())
                            <div style="font-size:12px;opacity:0.85;margin-top:2px;">
                                Potongan khusus
                                <strong>{{ $activePartner->discount_type === 'persen' ? $activePartner->discount_value . '%' : 'Rp ' . number_format($activePartner->discount_value, 0, ',', '.') }}</strong>
                                otomatis diterapkan saat checkout.
                            </div>
                        @endif
                    </div>
                @endif

                @if ($list->count() > 0)
                    <div class="panel-body" style="overflow-y: auto; max-height: 430px; padding-right: 6px;">
                        @foreach ($list as $key => $hargaItem)
                            @php
                                $kategori = $hargaItem->kategori;
                                $qty = $hargaItem->qty;
                                $sold = $jmlhQty[$kategori] ?? 0;
                                $remaining = max(0, $qty - $sold);
                                $effectiveMax = min($hargaItem->maxOrderQty(), $remaining);
                            @endphp

                            <div class="ticket-tier">
                                <div class="tier-info">
                                    <div class="tier-name">
                                        {{ $hargaItem->kategori }}
                                    </div>
                                    @if (!empty($hargaItem->description))
                                        <div class="tier-description">
                                            {{ $hargaItem->description }}
                                        </div>
                                    @endif
                                    @if ($hargaItem->hasActivePromo())
                                        <div class="tier-promo-meta" style="display:flex;align-items:center;gap:6px;margin-top:4px;">
                                            <span class="tier-price-original" style="font-size:12px;text-decoration:line-through;opacity:0.6;">
                                                Rp {{ number_format($hargaItem->harga, 0, ',', '.') }}
                                            </span>
                                            <span class="tier-promo-badge" style="display:inline-flex;align-items:center;padding:2px 7px;border-radius:999px;background:#ef4444;color:#ffffff;font-size:11px;font-weight:800;line-height:1.2;">
                                                -{{ $hargaItem->promoDiscountPercent() }}%
                                            </span>
                                        </div>
                                    @endif
                                    <div class="tier-price">
                                        <span class="currency">Rp</span>
                                        {{ number_format($hargaItem->effectivePrice(), 0, ',', '.') }}
                                    </div>
                                </div>


                                @if ($sold < $qty && $hargaItem->status === 'active' && $ticket->status === 'active')
                                    <div class="qty-control ticket-quantity-control input-wrapper"
                                        data-target="quantity{{ $loop->index }}" data-price="{{ $hargaItem->effectivePrice() }}"
                                        data-max="{{ $effectiveMax }}">

                                        <input type="hidden" name="tickets[{{ $loop->index }}][harga_id]"
                                            value="{{ $hargaItem->id }}">

                                        <button type="button" class="qty-btn btn-minus"
                                            data-target="quantity{{ $loop->index }}" aria-label="Kurangi jumlah">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" aria-hidden="true">
                                                <path d="M5 12h14"/>
                                            </svg>
                                        </button>

                                        <input type="text"
                                            class="form-control qty-num p-0 qty-input text-center border-0 bg-transparent quantity{{ $loop->index }}"
                                            value="0" max="{{ $effectiveMax }}" step="1"
                                            name="tickets[{{ $loop->index }}][quantity]" readonly>

                                        <input type="hidden" name="tickets[{{ $loop->index }}][orderBy]"
                                            value="{{ $loop->index + 1 }}">

                                        <button type="button" class="qty-btn btn-plus"
                                            data-target="quantity{{ $loop->index }}" aria-label="Tambah jumlah">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" aria-hidden="true">
                                                <path d="M12 5v14M5 12h14"/>
                                            </svg>
                                        </button>
                                    </div>
                                @else
                                    <div class="sold-out-badge">Sold Out</div>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    <div class="panel-total text-muted">
                        <div>
                            <div class="total-label">Total</div>
                            <div class=" total">Rp 0</div>
                        </div>
                        <button type="submit" class="btn-checkout checkButton" disabled>
                            Checkout →
                        </button>
                    </div>
                @else
                    <p>Ticket Belum Tersedia...</p>
                @endif
            </form>

        </div>

    </div>

    <!-- CONTENT -->
    <div class="content-area">
        <div class="event-info">

            <!-- TITLE -->
            <div class="section-block">
                <div
                    style="display:flex;align-items:flex-center;justify-content:space-between;gap:16px;margin-bottom:14px;">
                    <h1 class="event-title">{{ $ticket->event }}</h1>
                    <div style="padding-top:12px;">
                        <div class="status-pill">{{ $ticket->status === 'active' ? 'Active' : 'Close' }}</div>
                    </div>
                </div>
                <div class="event-meta">
                    <div class="meta-item">
                        <div class="meta-icon" style="flex-shrink:0;"><i data-lucide="calendar" style="width:16px;height:16px;stroke-width:1.9;"></i></div>
                        <span>{{ date('Y-m-d H:i', strtotime($ticket->tanggal)) }}</span>
                    </div>
                    <div class="meta-item">
                        <div class="meta-icon" style="flex-shrink:0;"><i data-lucide="map-pin" style="width:16px;height:16px;stroke-width:1.9;"></i></div>
                        <span>{{ $ticket->alamat }}</span>
                    </div>
                    @if ($ticket->category)
                        <div class="meta-item">
                            <div class="meta-icon" style="flex-shrink:0;"><i data-lucide="tag" style="width:16px;height:16px;stroke-width:1.9;"></i></div>
                            <span>{{ $ticket->category->name }}</span>
                        </div>
                    @endif
                </div>
                <a href="{{ $ticket->map }}" class="btn-location" style="display:inline-flex;align-items:center;gap:6px;">
                    <i data-lucide="map" style="width:15px;height:15px;stroke-width:1.9;"></i>
                    <span>View Location</span>
                </a>
            </div>

            <style>
            </style>

            <!-- DESCRIPTION -->
            @if (filled(trim(strip_tags((string) ($ticket->deskripsi ?? '')))))
                <div class="section-block">
                    <div class="section-label">
                        <i data-lucide="file-text" style="width:18px;height:18px;color:var(--accent);flex-shrink:0;"></i>
                        <span>Deskripsi</span>
                    </div>


                    <div class="description-text" id="descText">
                        {!! $ticket->deskripsi !!}
                    </div>


                    <button class="read-more" id="readMoreBtn" onclick="toggleDescription()">
                        Baca Selengkapnya ↓
                    </button>
                </div>
            @endif

            {{-- <p class="description-highlight">
                PURNAMA BERSANTAI 2026 is back — we won't stop, we will continue the journey to be your favorite
                next-level Music Festival in Medan!!!
            </p> --}}

            <!-- TALENT -->
            @if (!empty($tickets) && $tickets->count() > 0)
                <div class="talent-section">
                    <div class="section-label">
                        <i data-lucide="mic-2" style="width:18px;height:18px;color:var(--accent);flex-shrink:0;"></i>
                        <span>Lineup Talent</span>
                    </div>
                    <div class="talent-grid">
                        @foreach ($tickets as $talent)
                            <div class="talent-card">
                                <img src="{{ asset('/storage/talent/' . $talent->gambar) }}" class="talent-avatar"
                                    style="width: 100px; height:100px; object-fit: cover" alt="{{ $talent->talent }}">

                                <div>
                                    <div class="talent-name">{{ $talent->talent }}</div>
                                    {{-- <div class="talent-tag">Pop · Indie</div> --}}
                                </div>
                            </div>
                        @endforeach


                    </div>
                </div>
            @endif

            @if ($ticket->fasilitas && $ticket->fasilitas->count() > 0)
                <!-- FASILITAS -->
                <div class="talent-section" style="margin-top: 32px;">
                    <div class="section-label">
                        <i data-lucide="sparkles" style="width:18px;height:18px;color:var(--accent);flex-shrink:0;"></i>
                        <span>Fasilitas Event</span>
                    </div>
                    <div class="talent-grid">
                        @foreach ($ticket->fasilitas as $fas)
                            <div class="talent-card" style="padding: 12px; border-radius: 14px;">
                                <div class="talent-avatar"
                                    style="width: 44px; height: 44px; flex-shrink: 0; background: var(--surface2); border-radius: 10px; display: flex; align-items: center; justify-content: center; overflow: hidden;">
                                    @if ($fas->icon)
                                        <img src="{{ asset('storage/' . $fas->icon) }}" alt="{{ $fas->name }}"
                                            style="width: 100%; height: 100%; object-fit: contain; padding: 8px;">
                                    @else
                                        <span style="font-size: 16px; opacity: 0.5;">✦</span>
                                    @endif
                                </div>
                                <div>
                                    <div class="talent-name" style="font-size: 14px;">{{ $fas->name }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

        </div>

        <div class="location-card">
            <div class="section-label">
                <i data-lucide="map-pin" style="width:18px;height:18px;color:var(--accent);flex-shrink:0;"></i>
                <span>Lokasi Event</span>
            </div>
            <div class="map-placeholder">
                @if ($ticket->map)
                    <iframe src="https://www.google.com/maps?q={{ urlencode($ticket->alamat) }}&output=embed"
                        loading="lazy" allowfullscreen>
                    </iframe>
                @else
                    🗺️
                @endif
            </div>
            <div class="talent-name" style="margin-bottom:4px;">{{ $ticket->alamat }}</div>
            <a href="{{ $ticket->map }}" class="map-label">Lihat di Google Map →</a>
        </div>

        {{-- <div class="location-card">
            <div class="section-label">Informasi Event</div>
            <div style="display:flex;flex-direction:column;gap:14px;margin-top:4px;">
                <div style="display:flex;justify-content:space-between;align-items:center;">
                    <span style="color:var(--muted);font-size:13px;">Tanggal</span>
                    <span style="font-family:'Space Mono',monospace;font-size:12px;color:var(--text);">21 Agu
                        2026</span>
                </div>
                <div style="display:flex;justify-content:space-between;align-items:center;">
                    <span style="color:var(--muted);font-size:13px;">Waktu Mulai</span>
                    <span style="font-family:'Space Mono',monospace;font-size:12px;color:var(--text);">15:00 WIB</span>
                </div>
                <div style="display:flex;justify-content:space-between;align-items:center;">
                    <span style="color:var(--muted);font-size:13px;">Kategori</span>
                    <span style="font-family:'Space Mono',monospace;font-size:12px;color:var(--gold);">Music
                        Festival</span>
                </div>
                <div style="display:flex;justify-content:space-between;align-items:center;">
                    <span style="color:var(--muted);font-size:13px;">Status</span>
                    <div class="status-pill">● Active</div>
                </div>
            </div>
        </div> --}}
    </div>
    </div>

    <!-- MOBILE BOTTOM BAR -->
    <div class="mobile-buy-bar">
        <div class="price-info">
            <div class="price-from">Mulai dari</div>
            <div class="price-value">
                @if (!is_null($lowestTicketPrice))
                    Rp {{ number_format($lowestTicketPrice, 0, ',', '.') }}
                @else
                    Belum tersedia
                @endif
            </div>
        </div>
        <button class="btn-beli" onclick="openModal()">Beli Tiket</button>
    </div>

    <!-- BOTTOM SHEET MODAL -->
    <div class="modal-overlay" id="ticketModal" onclick="handleOverlayClick(event)">
        <div class="modal-sheet" id="modalSheet">
            <div class="sheet-handle"></div>

            <div class="sheet-header">
                <div class="sheet-title">Beli Tiket</div>
                <button class="sheet-close" onclick="closeModal()">×</button>
            </div>

            <div class="offcanvas-body small text-start" style="flex:1;min-height:0;display:flex;flex-direction:column;">
                <form action="{{ url('/checkout') }}" method="post" class="ticket-purchase-form" style="flex:1;min-height:0;display:flex;flex-direction:column;">
                    <input type="hidden" name="event_uid" value="{{ $ticket->uid }}">

                    @if ($lists->count() > 0)
                        @csrf

                        <div class="sheet-tiers-scroll" style="flex:1;min-height:0;overflow-y:auto;padding-bottom:16px;-webkit-overflow-scrolling:touch;">
                        @foreach ($lists as $key => $hargaItemMobile)
                            @php
                                $kategoriMob = $hargaItemMobile->kategori;
                                $qtyMob = $hargaItemMobile->qty;
                                $soldMob = $jmlhQty[$kategoriMob] ?? 0;
                                $remainingMob = max(0, $qtyMob - $soldMob);
                                $effectiveMaxMob = min($hargaItemMobile->maxOrderQty(), $remainingMob);
                            @endphp

                            <div class="sheet-tier">
                                <div class="tier-info">
                                    <div class="tier-name">
                                        {{ $hargaItemMobile->kategori }}
                                    </div>
                                    @if (!empty($hargaItemMobile->description))
                                        <div class="tier-description">
                                            {{ $hargaItemMobile->description }}
                                        </div>
                                    @endif
                                    @if ($hargaItemMobile->hasActivePromo())
                                        <div class="tier-promo-meta" style="display:flex;align-items:center;gap:6px;margin-top:4px;">
                                            <span class="tier-price-original" style="font-size:12px;text-decoration:line-through;opacity:0.6;">
                                                Rp {{ number_format($hargaItemMobile->harga, 0, ',', '.') }}
                                            </span>
                                            <span class="tier-promo-badge" style="display:inline-flex;align-items:center;padding:2px 7px;border-radius:999px;background:#ef4444;color:#ffffff;font-size:11px;font-weight:800;line-height:1.2;">
                                                -{{ $hargaItemMobile->promoDiscountPercent() }}%
                                            </span>
                                        </div>
                                    @endif
                                    <div class="tier-price">
                                        <span class="currency">Rp</span>
                                        {{ number_format($hargaItemMobile->effectivePrice(), 0, ',', '.') }}
                                    </div>
                                </div>

                                @if ($soldMob < $qtyMob && $hargaItemMobile->status === 'active' && $ticket->status === 'active')
                                    <div class="qty-control ticket-quantity-control input-wrapper"
                                        data-target="quantity{{ $loop->index }}"
                                        data-price="{{ $hargaItemMobile->effectivePrice() }}" data-max="{{ $effectiveMaxMob }}">

                                        <input type="hidden" name="tickets[{{ $loop->index }}][harga_id]"
                                            value="{{ $hargaItemMobile->id }}">

                                        <button type="button" class="qty-btn btn-minus"
                                            data-target="quantity{{ $loop->index }}" aria-label="Kurangi jumlah">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" aria-hidden="true">
                                                <path d="M5 12h14"/>
                                            </svg>
                                        </button>

                                        <input type="text"
                                            class="qty-num qty-input text-center border-0 bg-transparent quantity{{ $loop->index }}"
                                            min="0" max="{{ $effectiveMaxMob }}" step="1" value="0"
                                            name="tickets[{{ $loop->index }}][quantity]" readonly>

                                        <input type="hidden" name="tickets[{{ $loop->index }}][orderBy]"
                                            value="{{ $loop->index + 1 }}">

                                        <button type="button" class="qty-btn btn-plus"
                                            data-target="quantity{{ $loop->index }}" aria-label="Tambah jumlah">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" aria-hidden="true">
                                                <path d="M12 5v14M5 12h14"/>
                                            </svg>
                                        </button>
                                    </div>
                                @else
                                    <div class="sold-out-badge">Sold Out</div>
                                @endif
                            </div>
                        @endforeach
                        </div>

                        <div class="sheet-total" style="flex-shrink:0;padding:14px 0 4px;margin-top:0;border-top:1px solid var(--border);">
                            <div>
                                <div class="sheet-total-label">Total</div>
                                <div class="sheet-total-amount total">Rp 0</div>
                            </div>
                            <button type="submit" class="btn-checkout checkButton" disabled style="padding:14px 24px;">
                                Check Out →
                            </button>
                        </div>
                    @else
                        <p>Ticket Belum Tersedia...</p>
                    @endif
                </form>


            </div>
        </div>
    </div>

    <div class="footer-space"></div>

    <script>
        function openModal() {
            const modal = document.getElementById('ticketModal');
            const sheet = document.getElementById('modalSheet');
            sheet.style.transition = '';
            sheet.style.transform = '';
            sheet.style.animation = '';
            modal.style.transition = '';
            modal.style.opacity = '';
            modal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
            // small timeout for animation
            setTimeout(() => modal.classList.add('open'), 10);
        }

        function closeModal(fromSwipe = false) {
            const modal = document.getElementById('ticketModal');
            const sheet = document.getElementById('modalSheet');
            if (fromSwipe) {
                sheet.style.transition = 'transform 0.24s cubic-bezier(0.32,0.72,0,1)';
                sheet.style.transform = 'translateY(100%)';
                modal.style.transition = 'opacity 0.24s ease';
                modal.style.opacity = '0';
            } else {
                sheet.style.animation = 'slideDown 0.25s cubic-bezier(0.32,0.72,0,1) both';
            }
            setTimeout(() => {
                modal.style.display = 'none';
                modal.classList.remove('open');
                modal.style.transition = '';
                modal.style.opacity = '';
                sheet.style.animation = '';
                sheet.style.transition = '';
                sheet.style.transform = '';
                document.body.style.overflow = '';
            }, 250);
        }

        (function initSheetSwipeDismiss() {
            const modal = document.getElementById('ticketModal');
            const sheet = document.getElementById('modalSheet');
            if (!modal || !sheet) return;

            let startY = 0;
            let startTime = 0;
            let currentDelta = 0;
            let isDragging = false;
            let canDrag = false;

            const getScrollableContainer = () => sheet.querySelector('.sheet-tiers-scroll') || sheet.querySelector('.offcanvas-body') || sheet;

            sheet.addEventListener('touchstart', (e) => {
                if (e.touches.length !== 1) return;
                const target = e.target;
                const handleOrHeader = target.closest('.sheet-handle, .sheet-header');
                const scroller = getScrollableContainer();
                const atTop = (scroller.scrollTop || 0) <= 0 && (sheet.scrollTop || 0) <= 0;

                canDrag = Boolean(handleOrHeader || atTop);
                if (!canDrag) return;

                startY = e.touches[0].clientY;
                startTime = Date.now();
                currentDelta = 0;
                isDragging = false;
            }, { passive: true });

            sheet.addEventListener('touchmove', (e) => {
                if (!canDrag || e.touches.length !== 1) return;
                const deltaY = e.touches[0].clientY - startY;

                if (deltaY <= 0) {
                    if (isDragging) {
                        currentDelta = 0;
                        sheet.style.transform = 'translateY(0)';
                        modal.style.opacity = '';
                    }
                    return;
                }

                if (!isDragging && deltaY > 6) {
                    isDragging = true;
                    sheet.style.animation = 'none';
                    sheet.style.transition = 'none';
                    modal.style.transition = 'none';
                }

                if (isDragging) {
                    if (e.cancelable) e.preventDefault();
                    currentDelta = deltaY;
                    sheet.style.transform = `translateY(${deltaY}px)`;
                    modal.style.opacity = String(Math.max(0.25, 1 - deltaY / 420));
                }
            }, { passive: false });

            const endDrag = () => {
                if (!canDrag) return;
                canDrag = false;
                if (!isDragging) return;
                isDragging = false;

                const elapsed = Math.max(1, Date.now() - startTime);
                const velocity = currentDelta / elapsed;

                if (currentDelta > 110 || velocity > 0.55) {
                    closeModal(true);
                } else {
                    sheet.style.transition = 'transform 0.25s cubic-bezier(0.32,0.72,0,1)';
                    sheet.style.transform = 'translateY(0)';
                    modal.style.transition = 'opacity 0.25s ease';
                    modal.style.opacity = '';
                    setTimeout(() => {
                        sheet.style.transition = '';
                        sheet.style.transform = '';
                        modal.style.transition = '';
                    }, 260);
                }
                currentDelta = 0;
            };

            sheet.addEventListener('touchend', endDrag, { passive: true });
            sheet.addEventListener('touchcancel', endDrag, { passive: true });
        })();

        function handleOverlayClick(e) {
            if (e.target === document.getElementById('ticketModal')) closeModal();
        }

        function toggleMenu() {
            // simple mobile menu toggle placeholder
            alert('Menu navigasi\n\n• Beranda\n• Jelajahi Event\n• Sign In\n• Sign Up');
        }

        // Inject slideDown animation
        const style = document.createElement('style');
        style.textContent =
            `@keyframes slideDown { from { transform: translateY(0); } to { transform: translateY(100%); } }`;
        document.head.appendChild(style);


        // pertga total       document.addEventListener("DOMContentLoaded", function() {
        // Ambil semua elemen total dan tombol checkout (baik Desktop maupun Mobile)
        const totalDisplays = document.querySelectorAll(".total");
        const checkButtons = document.querySelectorAll(".checkButton");

        // 🔥 FUNGSI HITUNG TOTAL
        function calculateGrandTotal() {
            let grandTotal = 0;
            let totalQty = 0;

            const categories = new Map();

            document.querySelectorAll(".qty-input").forEach(input => {
                const classList = Array.from(input.classList);
                const targetClass = classList.find(c => c.startsWith('quantity'));

                if (targetClass) {
                    const qty = parseInt(input.value) || 0;
                    const wrapper = input.closest(".input-wrapper");
                    const price = wrapper ? parseFloat(wrapper.getAttribute("data-price")) : 0;

                    categories.set(targetClass, {
                        qty,
                        price
                    });
                }
            });

            categories.forEach(item => {
                grandTotal += (item.qty * item.price);
                totalQty += item.qty;
            });

            const formattedTotal = "Rp " + grandTotal.toLocaleString("id-ID");
            totalDisplays.forEach(el => {
                el.textContent = formattedTotal;
            });

            checkButtons.forEach(btn => {
                btn.disabled = (grandTotal <= 0);
            });

            // Update state tombol plus berdasarkan limit kategori masing-masing (data-max per wrapper)
            document.querySelectorAll(".input-wrapper").forEach(wrapper => {
                const targetClass = wrapper.getAttribute("data-target");
                const input = wrapper.querySelector("." + targetClass);
                const plusBtn = wrapper.querySelector(".btn-plus");
                const max = parseInt(wrapper.getAttribute("data-max")) || 0;
                const qty = input ? (parseInt(input.value) || 0) : 0;

                if (plusBtn) {
                    if (qty >= max) {
                        plusBtn.classList.add("opacity-50", "cursor-not-allowed");
                    } else {
                        plusBtn.classList.remove("opacity-50", "cursor-not-allowed");
                    }
                }
            });

            return totalQty;
        }

        // 🔥 EVENT LISTENER UNTUK KLIK (DELEGASI)
        document.addEventListener("click", function(e) {
            const btnPlus = e.target.closest(".btn-plus");
            const btnMinus = e.target.closest(".btn-minus");

            if (btnPlus) {
                const targetId = btnPlus.getAttribute("data-target");
                const inputs = document.querySelectorAll("." + targetId);
                const wrapper = btnPlus.closest(".input-wrapper");
                const max = wrapper ? (parseInt(wrapper.getAttribute("data-max")) || 0) : 0;

                let currentQty = parseInt(inputs[0].value) || 0;

                if (currentQty < max) {
                    currentQty++;
                    inputs.forEach(input => input.value = currentQty);
                    calculateGrandTotal();
                }
            }

            if (btnMinus) {
                const targetId = btnMinus.getAttribute("data-target");
                const inputs = document.querySelectorAll("." + targetId);

                let currentQty = parseInt(inputs[0].value) || 0;

                if (currentQty > 0) {
                    currentQty--;
                    inputs.forEach(input => input.value = currentQty);
                    calculateGrandTotal();
                }
            }
        });

        // 🛡️ PENGECEKAN TRANSAKSI UNPAID
        const hasUnpaid = {{ $hasUnpaid ? 'true' : 'false' }};
        const unpaidUid = "{{ $unpaidUid }}";
        const unpaidUrl = @json($unpaidUrl ?? '/transaksi');
        const csrfToken = @json(csrf_token());

        const checkoutForms = document.querySelectorAll('.ticket-purchase-form');
        const checkBtns = document.querySelectorAll('.checkButton');

        function showUnpaidWarning(e) {
            if (hasUnpaid) {
                e.preventDefault();
                e.stopPropagation();

                const currentForm = e.target.closest('form');

                Swal.fire({
                    title: 'Transaksi Tertunda!',
                    text: 'Anda masih memiliki tiket yang belum dibayar. Pilih aksi untuk melanjutkan.',
                    icon: 'warning',
                    showDenyButton: true,
                    showCancelButton: true,
                    confirmButtonText: 'Lanjut Bayar Tiket Lama',
                    denyButtonText: 'Batalkan & Buat Baru',
                    cancelButtonText: 'Tutup',
                    confirmButtonColor: '#6366f1', // Indigo
                    denyButtonColor: '#ef4444', // Rose
                    background: '#16152a',
                    color: '#fff',
                    customClass: {
                        popup: 'rounded-[2rem] border border-white/10 shadow-2xl',
                        title: 'text-xl font-bold',
                        htmlContainer: 'text-slate-400'
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        // Lanjut ke halaman transaksi / pembayaran tiket lama
                        window.location.href = unpaidUrl || '/transaksi';
                    } else if (result.isDenied) {
                        // Batalkan transaksi lama & lanjut checkout baru setelah server mengonfirmasi.
                        Swal.fire({
                            title: 'Memproses...',
                            html: 'Membatalkan transaksi lama Anda',
                            allowOutsideClick: false,
                            didOpen: () => {
                                Swal.showLoading();
                            },
                            background: '#16152a',
                            color: '#fff'
                        });

                        fetch(`/transactions/${encodeURIComponent(unpaidUid)}/cancel`, {
                            method: 'DELETE',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken
                            }
                        })
                            .then(async response => {
                                const payload = await response.json().catch(() => ({}));

                                if (!response.ok) {
                                    const errMsg = payload.message || (payload.errors && payload.errors.transaction ? payload.errors.transaction[0] : null) || 'Transaksi tidak dapat dibatalkan';
                                    throw new Error(errMsg);
                                }

                                if (currentForm) {
                                    if (markCheckoutSubmitting(currentForm)) {
                                        currentForm.submit();
                                    }
                                }
                            })
                            .catch(err => {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Tidak dapat dibatalkan',
                                    text: err.message || 'Terjadi kesalahan saat membatalkan transaksi.',
                                    background: '#16152a',
                                    color: '#fff',
                                    confirmButtonColor: '#6366f1'
                                });
                            });
                    }
                });

                return false;
            }
        }

        function markCheckoutSubmitting(form) {
            if (form.dataset.submitting === '1') {
                return false;
            }

            form.dataset.submitting = '1';
            form.querySelectorAll('.checkButton').forEach(btn => {
                btn.disabled = true;
                btn.textContent = 'Memproses...';
            });

            return true;
        }

        // Daftarkan listener ke semua tombol checkout (Desktop & Mobile)
        checkBtns.forEach(btn => {
            btn.addEventListener('click', showUnpaidWarning);
        });

        // Daftarkan listener ke semua form checkout (Desktop & Mobile)
        checkoutForms.forEach(form => {
            form.addEventListener('submit', function(e) {
                if (hasUnpaid) {
                    return showUnpaidWarning(e);
                }

                if (!markCheckoutSubmitting(form)) {
                    e.preventDefault();
                    return false;
                }
            });
        });

        // Inisialisasi awal
        calculateGrandTotal();
    </script>
@endsection
