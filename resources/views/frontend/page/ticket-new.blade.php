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
        .seat-legend-dot {
            width: 11px;
            height: 11px;
            border-radius: 4px;
            display: inline-block;
            border: 1px solid transparent;
        }
        .seat-legend-dot.is-available,
        .seat-btn.is-available {
            background: #10b981;
            border-color: #059669;
            color: #ffffff;
        }
        .seat-legend-dot.is-selected,
        .seat-btn.is-selected {
            background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%) !important;
            border-color: #6366f1 !important;
            color: #ffffff !important;
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.35);
        }
        .seat-legend-dot.is-locked,
        .seat-btn.is-locked {
            background: rgba(148, 163, 184, 0.22);
            border-color: rgba(148, 163, 184, 0.45);
            color: #64748b;
            text-decoration: line-through;
            opacity: 0.65;
            cursor: not-allowed;
        }
        .seat-legend-dot.is-disabled,
        .seat-btn.is-disabled {
            background: rgba(148, 163, 184, 0.16);
            border-color: rgba(148, 163, 184, 0.35);
            color: #94a3b8;
            text-decoration: line-through;
            opacity: 0.6;
            cursor: not-allowed;
        }
        .seat-btn {
            min-width: 40px;
            padding: 6px 8px;
            border-radius: 8px;
            border: 1px solid;
            font-size: 11px;
            font-weight: 800;
            line-height: 1.1;
            cursor: pointer;
            transition: transform 0.15s ease, box-shadow 0.15s ease, background 0.15s ease;
        }
        .seat-btn.is-available:hover {
            transform: translateY(-1px);
            background: #059669;
            border-color: #047857;
            color: #ffffff;
        }
        .btn-buy-seat {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 9px 18px;
            border-radius: 999px;
            border: 0;
            background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);
            color: #ffffff;
            font-size: 12.5px;
            font-weight: 700;
            line-height: 1.2;
            cursor: pointer;
            white-space: nowrap;
            box-shadow: 0 4px 12px rgba(79, 70, 229, 0.25);
            transition: transform 0.15s ease, box-shadow 0.15s ease, filter 0.15s ease;
        }
        .btn-buy-seat:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(79, 70, 229, 0.35);
            filter: brightness(1.06);
        }
        .seat-picker-modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 1050;
            background: rgba(15, 23, 42, 0.72);
            backdrop-filter: blur(4px);
            align-items: center;
            justify-content: center;
            padding: 16px;
        }
        .seat-picker-modal-overlay.open {
            display: flex;
        }
        .seat-picker-modal-card {
            width: 100%;
            max-width: 720px;
            max-height: 88vh;
            display: flex;
            flex-direction: column;
            background: var(--surface, #ffffff);
            color: var(--text, #0f172a);
            border: 1px solid var(--border, rgba(148, 163, 184, 0.25));
            border-radius: 22px;
            box-shadow: 0 24px 60px rgba(15, 23, 42, 0.35);
            overflow: hidden;
        }
        .seat-picker-modal-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 16px 20px;
            border-bottom: 1px solid var(--border, rgba(148, 163, 184, 0.2));
        }
        .seat-picker-modal-body {
            flex: 1;
            min-height: 0;
            overflow-y: auto;
            padding: 18px 20px;
        }
        .seat-picker-modal-footer {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 14px 20px;
            border-top: 1px solid var(--border, rgba(148, 163, 184, 0.2));
            background: var(--surface2, rgba(148, 163, 184, 0.06));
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

        @php
            $eventSalesClosed = ! $ticket->isTicketPurchaseOpen();
            $eventSalesClosedMessage = $ticket->hasEnded()
                ? 'Penjualan tiket untuk event ini sudah berakhir.'
                : (! $ticket->hasSalesStarted()
                    ? 'Penjualan tiket untuk event ini belum dibuka.'
                    : ($ticket->status !== 'active' ? 'Penjualan tiket untuk event ini telah ditutup.' : null));
        @endphp

        <div class="ticket-panel gap-2">
            <div class="panel-header">✦ Ticket Kategori</div>

            @if (session('error'))
                <div class="alert alert-danger">
                    {{ session('error') }}
                </div>
            @elseif ($eventSalesClosed && $eventSalesClosedMessage)
                <div class="alert alert-danger" style="margin-bottom:10px;">
                    {{ $eventSalesClosedMessage }}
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

                @php
                    $hasSeatPicker = ! empty($seatMapEnabled) && ! empty($seatSections) && $seatSections->isNotEmpty();
                    $seatsByHarga = $hasSeatPicker ? $seatSections->flatten(1)->groupBy('harga_id') : collect();
                    $seatedCategoryList = $hasSeatPicker
                        ? $list->filter(fn ($item) => $seatsByHarga->has($item->id))->values()
                        : collect();
                @endphp

                @if ($hasSeatPicker)
                    <div class="seat-inputs-holder"></div>
                    <div class="panel-body" style="overflow-y: auto; max-height: 430px; padding-right: 6px;">
                        @foreach ($seatedCategoryList as $hargaItem)
                            @include('frontend.partials.ticket-seat-tier', [
                                'tierItem' => $hargaItem,
                                'tierSeats' => $seatsByHarga->get($hargaItem->id, collect()),
                                'wrapperClass' => 'ticket-tier',
                            ])
                        @endforeach

                        @if (! empty($nonSeatedList) && $nonSeatedList->isNotEmpty())
                            <div style="margin-top:16px;padding-top:14px;border-top:1px dashed var(--border, rgba(148,163,184,0.3));">
                                <div style="font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:0.08em;opacity:0.75;margin-bottom:10px;">
                                    Tiket Non-Kursi (Pilih Jumlah)
                                </div>
                                @foreach ($nonSeatedList as $hargaItem)
                                    @include('frontend.partials.ticket-qty-tier', [
                                        'tierItem' => $hargaItem,
                                        'tierIndex' => $loop->index,
                                        'wrapperClass' => 'ticket-tier',
                                        'isMobile' => false,
                                    ])
                                @endforeach
                            </div>
                        @endif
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
                @elseif ($list->count() > 0)
                    <div class="panel-body" style="overflow-y: auto; max-height: 430px; padding-right: 6px;">
                        @foreach ($list as $key => $hargaItem)
                            @include('frontend.partials.ticket-qty-tier', [
                                'tierItem' => $hargaItem,
                                'tierIndex' => $loop->index,
                                'wrapperClass' => 'ticket-tier',
                                'isMobile' => false,
                            ])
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
                @if ($eventSalesClosed && $eventSalesClosedMessage)
                    <div class="alert alert-danger" style="margin-bottom:10px;">
                        {{ $eventSalesClosedMessage }}
                    </div>
                @endif
                <form action="{{ url('/checkout') }}" method="post" class="ticket-purchase-form" style="flex:1;min-height:0;display:flex;flex-direction:column;">
                    <input type="hidden" name="event_uid" value="{{ $ticket->uid }}">

                    @if ($hasSeatPicker)
                        @csrf
                        <div class="seat-inputs-holder"></div>

                        <div class="sheet-tiers-scroll" style="flex:1;min-height:0;overflow-y:auto;padding-bottom:16px;-webkit-overflow-scrolling:touch;">
                            @foreach ($seatedCategoryList as $hargaItemMobile)
                                @include('frontend.partials.ticket-seat-tier', [
                                    'tierItem' => $hargaItemMobile,
                                    'tierSeats' => $seatsByHarga->get($hargaItemMobile->id, collect()),
                                    'wrapperClass' => 'sheet-tier',
                                ])
                            @endforeach

                            @if (! empty($nonSeatedList) && $nonSeatedList->isNotEmpty())
                                <div style="margin-top:16px;padding-top:14px;border-top:1px dashed var(--border, rgba(148,163,184,0.3));">
                                    <div style="font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:0.08em;opacity:0.75;margin-bottom:10px;">
                                        Tiket Non-Kursi (Pilih Jumlah)
                                    </div>
                                    @foreach ($nonSeatedList as $hargaItemMobile)
                                        @include('frontend.partials.ticket-qty-tier', [
                                            'tierItem' => $hargaItemMobile,
                                            'tierIndex' => $loop->index,
                                            'wrapperClass' => 'sheet-tier',
                                            'isMobile' => true,
                                        ])
                                    @endforeach
                                </div>
                            @endif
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
                    @elseif ($lists->count() > 0)
                        @csrf

                        <div class="sheet-tiers-scroll" style="flex:1;min-height:0;overflow-y:auto;padding-bottom:16px;-webkit-overflow-scrolling:touch;">
                        @foreach ($lists as $key => $hargaItemMobile)
                            @include('frontend.partials.ticket-qty-tier', [
                                'tierItem' => $hargaItemMobile,
                                'tierIndex' => $loop->index,
                                'wrapperClass' => 'sheet-tier',
                                'isMobile' => true,
                            ])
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

    @if ($hasSeatPicker)
        <!-- SEAT MAP MODAL PICKER -->
        <div id="seatMapPickerModal" class="seat-picker-modal-overlay" role="dialog" aria-modal="true" aria-labelledby="seatMapModalTitle">
            <div class="seat-picker-modal-card">
                <div class="seat-picker-modal-header">
                    <div>
                        <div id="seatMapModalTitle" style="font-size:16px;font-weight:800;">Pilih Kursi</div>
                        <div id="seatMapModalSubtitle" style="font-size:12px;opacity:0.75;margin-top:2px;">Klik kursi tersedia pada denah di bawah ini.</div>
                    </div>
                    <button type="button" onclick="closeSeatMapModal()" aria-label="Tutup denah kursi"
                        style="width:34px;height:34px;border-radius:999px;border:1px solid var(--border, rgba(148,163,184,0.3));background:transparent;color:inherit;font-size:20px;line-height:1;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;">
                        ×
                    </button>
                </div>

                <div class="seat-picker-modal-body">
                    <div id="seatMapShowAllWrap" style="display:none;margin-bottom:10px;justify-content:flex-end;">
                        <button type="button" onclick="showAllSeatSections()"
                            style="border:0;background:transparent;color:#6366f1;font-size:12px;font-weight:700;cursor:pointer;text-decoration:underline;">
                            Tampilkan semua zona kursi
                        </button>
                    </div>
                    @include('frontend.partials.seat-map-picker')
                </div>

                <div class="seat-picker-modal-footer">
                    <div>
                        <div style="font-size:11px;font-weight:700;opacity:0.7;text-transform:uppercase;letter-spacing:0.06em;">Total Kursi Dipilih</div>
                        <div style="font-size:14px;font-weight:800;">
                            <span id="seatModalCount">0</span> kursi · <span id="seatModalTotal">Rp 0</span>
                        </div>
                    </div>
                    <button type="button" onclick="closeSeatMapModal()" class="btn-buy-seat" style="padding:10px 22px;">
                        Simpan Pilihan
                    </button>
                </div>
            </div>
        </div>
    @endif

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
        const isEventSalesClosed = {{ $eventSalesClosed ? 'true' : 'false' }};
        const isSeatMapMode = {{ ! empty($seatMapEnabled) && ! empty($seatSections) && $seatSections->isNotEmpty() ? 'true' : 'false' }};
        const selectedSeatMap = new Map();
        const seatPickerModal = document.getElementById('seatMapPickerModal');

        function openSeatMapModal(targetHargaId = null, categoryName = '') {
            if (!seatPickerModal || isEventSalesClosed) {
                return;
            }

            const titleEl = document.getElementById('seatMapModalTitle');
            if (titleEl) {
                titleEl.textContent = categoryName ? `Pilih Kursi · ${categoryName}` : 'Pilih Kursi';
            }

            const sections = seatPickerModal.querySelectorAll('.seat-section-card');
            const uniqueHargaIds = new Set(
                Array.from(sections)
                    .map(sec => sec.getAttribute('data-section-harga-id'))
                    .filter(Boolean)
            );
            const showAllWrap = document.getElementById('seatMapShowAllWrap');

            if (targetHargaId && uniqueHargaIds.size > 1) {
                sections.forEach(sec => {
                    sec.style.display = sec.getAttribute('data-section-harga-id') === String(targetHargaId) ? 'flex' : 'none';
                });
                if (showAllWrap) showAllWrap.style.display = 'flex';
            } else {
                sections.forEach(sec => {
                    sec.style.display = 'flex';
                });
                if (showAllWrap) showAllWrap.style.display = 'none';
            }

            seatPickerModal.classList.add('open');
            document.body.style.overflow = 'hidden';
        }

        function showAllSeatSections() {
            if (!seatPickerModal) return;
            seatPickerModal.querySelectorAll('.seat-section-card').forEach(sec => {
                sec.style.display = 'flex';
            });
            const showAllWrap = document.getElementById('seatMapShowAllWrap');
            if (showAllWrap) showAllWrap.style.display = 'none';
        }

        function closeSeatMapModal() {
            if (!seatPickerModal) return;
            seatPickerModal.classList.remove('open');
            const ticketModal = document.getElementById('ticketModal');
            if (!ticketModal || !ticketModal.classList.contains('open')) {
                document.body.style.overflow = '';
            }
        }

        window.openSeatMapModal = openSeatMapModal;
        window.closeSeatMapModal = closeSeatMapModal;
        window.showAllSeatSections = showAllSeatSections;

        if (seatPickerModal) {
            seatPickerModal.addEventListener('click', function(e) {
                if (e.target === seatPickerModal) {
                    closeSeatMapModal();
                }
            });
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && seatPickerModal.classList.contains('open')) {
                    closeSeatMapModal();
                }
            });
        }

        function syncSeatMapUi() {
            let grandTotal = 0;
            const seatCodes = [];
            const seatsByHarga = new Map();

            selectedSeatMap.forEach(item => {
                grandTotal += item.price;
                seatCodes.push(item.seatCode);
                if (!seatsByHarga.has(item.hargaId)) {
                    seatsByHarga.set(item.hargaId, []);
                }
                seatsByHarga.get(item.hargaId).push(item.seatCode);
            });

            document.querySelectorAll(".seat-btn").forEach(btn => {
                const seatId = btn.getAttribute("data-seat-id");
                if (selectedSeatMap.has(seatId)) {
                    btn.classList.add("is-selected");
                } else {
                    btn.classList.remove("is-selected");
                }
            });

            document.querySelectorAll(".selected-seats-preview").forEach(el => {
                el.textContent = seatCodes.length > 0 ? seatCodes.join(", ") : "Belum memilih kursi";
            });

            const modalCountEl = document.getElementById('seatModalCount');
            if (modalCountEl) modalCountEl.textContent = String(selectedSeatMap.size);
            const modalTotalEl = document.getElementById('seatModalTotal');
            if (modalTotalEl) modalTotalEl.textContent = "Rp " + grandTotal.toLocaleString("id-ID");

            document.querySelectorAll("[data-seated-harga-preview]").forEach(el => {
                const hargaId = el.getAttribute("data-seated-harga-preview");
                const chosen = seatsByHarga.get(hargaId) || [];
                if (chosen.length > 0) {
                    el.textContent = "Dipilih: " + chosen.join(", ");
                    el.style.display = "inline-flex";
                } else {
                    el.textContent = "";
                    el.style.display = "none";
                }
            });

            document.querySelectorAll("[data-open-seat-modal]").forEach(btn => {
                const hargaId = btn.getAttribute("data-open-seat-modal");
                const chosen = seatsByHarga.get(hargaId) || [];
                btn.textContent = chosen.length > 0 ? `Ubah (${chosen.length})` : "Beli";
            });

            document.querySelectorAll(".seat-inputs-holder").forEach(holder => {
                holder.innerHTML = "";
                selectedSeatMap.forEach(item => {
                    const input = document.createElement("input");
                    input.type = "hidden";
                    input.name = "seat_ids[]";
                    input.value = item.seatId;
                    holder.appendChild(input);
                });
            });

            return {
                total: grandTotal,
                count: selectedSeatMap.size
            };
        }

        // 🔥 FUNGSI HITUNG TOTAL
        function calculateGrandTotal() {
            const seatSummary = isSeatMapMode ? syncSeatMapUi() : { total: 0, count: 0 };

            let grandTotal = seatSummary.total;
            let totalQty = seatSummary.count;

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
                btn.disabled = isEventSalesClosed || (totalQty <= 0);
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
            if (isEventSalesClosed) {
                return;
            }

            const openSeatBtn = e.target.closest("[data-open-seat-modal]");
            if (openSeatBtn) {
                openSeatMapModal(
                    openSeatBtn.getAttribute("data-open-seat-modal"),
                    openSeatBtn.getAttribute("data-category-name") || ""
                );
                return;
            }

            const seatBtn = e.target.closest(".seat-btn");
            if (seatBtn && seatBtn.getAttribute("data-available") === "1") {
                const seatId = seatBtn.getAttribute("data-seat-id");
                const seatCode = seatBtn.getAttribute("data-seat-code") || seatBtn.textContent.trim();
                const hargaId = seatBtn.getAttribute("data-harga-id");
                const price = parseFloat(seatBtn.getAttribute("data-price")) || 0;
                const maxOrder = parseInt(seatBtn.getAttribute("data-max")) || 1;

                if (selectedSeatMap.has(seatId)) {
                    selectedSeatMap.delete(seatId);
                } else {
                    let countInCategory = 0;
                    selectedSeatMap.forEach(item => {
                        if (item.hargaId === hargaId) {
                            countInCategory++;
                        }
                    });

                    if (countInCategory >= maxOrder) {
                        if (typeof Swal !== "undefined") {
                            Swal.fire({
                                icon: 'info',
                                title: 'Batas Pemesanan',
                                text: `Maksimal ${maxOrder} kursi dapat dipilih untuk kategori ini.`,
                                background: '#16152a',
                                color: '#fff',
                                confirmButtonColor: '#6366f1'
                            });
                        }
                        return;
                    }

                    selectedSeatMap.set(seatId, { seatId, seatCode, hargaId, price });
                }

                calculateGrandTotal();
                return;
            }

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
                if (isEventSalesClosed) {
                    e.preventDefault();
                    return false;
                }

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

        (function initCampaignCountdowns() {
            const nodes = document.querySelectorAll('.campaign-countdown[data-countdown-until]');
            if (!nodes.length) return;

            const updateCountdowns = () => {
                const nowMs = Date.now();
                nodes.forEach(el => {
                    const targetMs = Date.parse(el.getAttribute('data-countdown-until'));
                    if (Number.isNaN(targetMs)) return;
                    const diffSec = Math.max(0, Math.floor((targetMs - nowMs) / 1000));
                    if (diffSec === 0) {
                        el.textContent = 'Berakhir';
                        return;
                    }
                    const d = Math.floor(diffSec / 86400);
                    const h = Math.floor((diffSec % 86400) / 3600);
                    const m = Math.floor((diffSec % 3600) / 60);
                    const s = diffSec % 60;
                    el.textContent = (d > 0 ? `${d}h ` : '') + `${String(h).padStart(2, '0')}:${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;
                });
            };

            updateCountdowns();
            setInterval(updateCountdowns, 1000);
        })();
    </script>
@endsection
