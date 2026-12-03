<!-- ══ EVENTS ══ -->
<section class="events-wrap">
    <div class="section-top reveal">
        <div>
            <div class="section-label">Event Terbaru</div>
            <h2>Temukan Acaramu</h2>
            <p>Temukan acara favorit Anda, dan mari bersenang-senang</p>
        </div>
        <a href="/search" class="btn-viewall">
            View All Events
            <svg viewBox="0 0 16 16" fill="none">
                <path d="M3 8h10M9 4l4 4-4 4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                    stroke-linejoin="round" />
            </svg>
        </a>
    </div>

    <div class="landing-filter-bar reveal" aria-label="Filter Event">
        <a href="{{ url('/') }}" class="lf-chip {{ ($activeCategory ?? '') === '' && ($activeFilter ?? 'all') === 'all' ? 'active' : '' }}">Semua</a>
        <a href="{{ url('/?filter=upcoming') }}" class="lf-chip {{ ($activeFilter ?? '') === 'upcoming' ? 'active' : '' }}">Akan Datang</a>
        <a href="{{ url('/?filter=promo') }}" class="lf-chip {{ ($activeFilter ?? '') === 'promo' ? 'active' : '' }}">Sedang Promo</a>
        <button type="button" class="lf-chip" id="savedFilterBtn" onclick="toggleSavedFilter(this)">Tersimpan</button>
        @foreach (($categories ?? collect()) as $cat)
            <a href="{{ url('/?kategori=' . $cat->slug) }}" class="lf-chip {{ ($activeCategory ?? '') === $cat->slug ? 'active' : '' }}">
                {{ $cat->name }}
            </a>
        @endforeach
    </div>

    @if (session('waitlist_success'))
        <div style="padding:12px 16px;border-radius:12px;background:rgba(46,204,113,0.12);border:1px solid rgba(46,204,113,0.35);color:var(--green);font-size:13.5px;margin-bottom:16px;">
            {{ session('waitlist_success') }}
        </div>
    @endif

    <div class="event-grid" id="landingEventGrid">

        @forelse ($events as $key => $event)
            <a href="{{ url('/ticket/' . $event->slug) }}" class="event-card {{ $key == 0 ? 'featured' : '' }} reveal"
                data-event-slug="{{ $event->slug }}"
                style="transition-delay:{{ 0.05 + $key * 0.05 }}s">

                <div class="card-img">
                    {{-- Background / Image --}}
                    @if ($event->cover)
                        <img src="{{ asset('storage/cover/' . $event->cover) }}" class="img-bg" alt="cover"
                            style="object-fit:cover; height: 100% !important; {{ $event->status === 'close' ? 'filter: grayscale(1); opacity: 0.8;' : '' }}">
                    @else
                        <div class="img-bg bg-{{ ($key % 3) + 1 }}" style="{{ $event->status === 'close' ? 'filter: grayscale(1); opacity: 0.8;' : '' }}"></div>
                    @endif

                    <div class="img-glow"></div>

                    {{-- STATUS --}}
                    <span class="card-status {{ $event->status === 'close' ? 'status-close' : 'status-open' }}">
                        {{ $event->status === 'close' ? 'Close' : 'On Sale' }}
                    </span>

                    <button type="button"
                        class="card-save-btn"
                        data-save-slug="{{ $event->slug }}"
                        onclick="event.preventDefault(); event.stopPropagation(); toggleSavedEvent('{{ $event->slug }}', this);"
                        aria-label="Simpan event"
                        title="Simpan event">
                        ♡
                    </button>

                    {{-- LOCATION --}}
                    <div class="card-loc">
                        <svg viewBox="0 0 16 16" fill="none">
                            <path
                                d="M8 1.5C5.5 1.5 3.5 3.5 3.5 6c0 3.5 4.5 8.5 4.5 8.5S12.5 9.5 12.5 6c0-2.5-2-4.5-4.5-4.5z"
                                stroke="currentColor" stroke-width="1.4" />
                            <circle cx="8" cy="6" r="1.5" stroke="currentColor" stroke-width="1.4" />
                        </svg>
                        {{ implode(' ', array_slice(explode(' ', $event->alamat), 0, 3)) . '...' }}
                    </div>
                </div>

                <div class="card-body">
                    <div class="card-title">{{ $event->event }}</div>

                    <div class="card-meta">
                        <div class="meta-row">
                            <svg viewBox="0 0 16 16" fill="none">
                                <path
                                    d="M8 1.5C5.5 1.5 3.5 3.5 3.5 6c0 3.5 4.5 8.5 4.5 8.5S12.5 9.5 12.5 6c0-2.5-2-4.5-4.5-4.5z"
                                    stroke="currentColor" stroke-width="1.4" />
                                <circle cx="8" cy="6" r="1.5" stroke="currentColor"
                                    stroke-width="1.4" />
                            </svg>
                            {{ implode(' ', array_slice(explode(' ', $event->alamat), 0, 3)) . '...' }}
                        </div>

                        <div class="meta-row">
                            <svg viewBox="0 0 16 16" fill="none">
                                <rect x="2" y="3" width="12" height="11" rx="2" stroke="currentColor"
                                    stroke-width="1.3" />
                                <path d="M5 1.5v3M11 1.5v3M2 7h12" stroke="currentColor" stroke-width="1.3"
                                    stroke-linecap="round" />
                            </svg>
                            {{ date('Y-m-d H:i', strtotime($event->tanggal)) }}
                        </div>
                    </div>

                    <div class="card-footer">
                        @php
                            $displayHarga = ($event->relationLoaded('hargas') && $event->hargas->isNotEmpty())
                                ? $event->hargas->sortBy(fn ($h) => $h->effectivePrice())->first()
                                : $event->harga;
                        @endphp
                        <div>
                            <div class="price-from">Start From</div>

                            @if ($displayHarga)
                                @if ($displayHarga->hasActivePromo())
                                    <div style="display:flex;align-items:center;gap:6px;margin-top:2px;">
                                        <span style="font-size:12px;text-decoration:line-through;opacity:0.6;">
                                            Rp {{ number_format($displayHarga->harga, 0, ',', '.') }}
                                        </span>
                                        <span style="display:inline-flex;align-items:center;padding:2px 7px;border-radius:999px;background:#ef4444;color:#ffffff;font-size:10px;font-weight:800;line-height:1.2;">
                                            -{{ $displayHarga->promoDiscountPercent() }}%
                                        </span>
                                    </div>
                                @endif
                                <div class="price-val">
                                    Rp {{ number_format($displayHarga->effectivePrice(), 0, ',', '.') }}
                                </div>
                            @else
                                <div class="price-na">Ticket Belum Tersedia</div>
                            @endif

                            <div class="card-by">By: {{ $event->user->name ?? 'Unknown' }}</div>
                        </div>

                        @if (!$displayHarga && $event->status !== 'close')
                            <button type="button"
                                class="btn-beli"
                                style="background:var(--surface2);border:1px solid var(--border);color:var(--text);"
                                onclick="event.preventDefault(); event.stopPropagation(); openWaitlistModal('{{ $event->slug }}', @js($event->event));">
                                Ingatkan Saya
                            </button>
                        @else
                            <span class="btn-beli {{ $event->status === 'close' ? 'disabled' : '' }}">
                                {{ $event->status === 'close' ? 'Close' : 'Beli' }}
                                <svg viewBox="0 0 16 16" fill="none">
                                    <path d="M3 8h10M9 4l4 4-4 4" stroke="currentColor" stroke-width="1.8"
                                        stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </span>
                        @endif
                    </div>
                </div>

            </a>
        @empty
            <div style="grid-column:1 / -1;text-align:center;padding:36px 20px;background:var(--bg2);border:1px solid var(--border);border-radius:18px;color:var(--muted);">
                Belum ada event yang sesuai dengan filter ini. <a href="{{ url('/') }}" style="color:var(--accent);font-weight:700;">Lihat Semua Event</a>
            </div>
        @endforelse

    </div>

    <div id="waitlistModal" style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(10,6,18,0.72);align-items:center;justify-content:center;padding:16px;">
        <div style="width:100%;max-width:420px;background:var(--bg2);border:1px solid var(--border);border-radius:20px;padding:24px;color:var(--text);">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                <h4 style="margin:0;font-size:17px;font-weight:800;">Ingatkan Saya</h4>
                <button type="button" onclick="closeWaitlistModal()" style="background:transparent;border:0;color:var(--muted);font-size:18px;cursor:pointer;">✕</button>
            </div>
            <p id="waitlistEventLabel" style="font-size:13px;color:var(--muted);margin-bottom:14px;"></p>
            <form id="waitlistForm" method="POST">
                @csrf
                <input type="email" name="email" required placeholder="Masukkan email aktif Anda"
                    style="width:100%;height:42px;padding:0 12px;border-radius:10px;border:1px solid var(--border);background:var(--surface2);color:var(--text);margin-bottom:12px;">
                <button type="submit" style="width:100%;height:42px;border-radius:10px;border:0;background:var(--indigo);color:#fff;font-weight:700;cursor:pointer;">
                    Daftar Pengingat
                </button>
            </form>
        </div>
    </div>

    <style>
        .landing-filter-bar {
            display: flex;
            flex-wrap: nowrap;
            gap: 8px;
            margin-bottom: 22px;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            scrollbar-width: none;
            padding-bottom: 4px;
        }
        .landing-filter-bar::-webkit-scrollbar {
            display: none;
        }
        .lf-chip {
            display: inline-flex;
            align-items: center;
            flex-shrink: 0;
            white-space: nowrap;
            height: 36px;
            padding: 0 14px;
            border-radius: 999px;
            border: 1px solid var(--border);
            background: var(--surface2);
            color: var(--muted);
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .lf-chip:hover,
        .lf-chip.active {
            background: var(--indigo);
            border-color: var(--indigo);
            color: #ffffff;
        }
        .card-save-btn {
            position: absolute;
            top: 12px;
            right: 12px;
            z-index: 3;
            width: 34px;
            height: 34px;
            border-radius: 50%;
            border: 1px solid rgba(255, 255, 255, 0.24);
            background: rgba(17, 14, 29, 0.65);
            color: #ffffff;
            font-size: 16px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            backdrop-filter: blur(6px);
        }
        .card-save-btn.is-saved {
            background: var(--rose);
            border-color: var(--rose);
        }
    </style>

    <script>
        function getSavedEvents() {
            try {
                return JSON.parse(localStorage.getItem('gotik_saved_events') || '[]');
            } catch (e) {
                return [];
            }
        }
        function syncSavedButtons() {
            var saved = getSavedEvents();
            document.querySelectorAll('[data-save-slug]').forEach(function (btn) {
                var isSaved = saved.indexOf(btn.getAttribute('data-save-slug')) !== -1;
                btn.classList.toggle('is-saved', isSaved);
                btn.textContent = isSaved ? '♥' : '♡';
            });
        }
        function toggleSavedEvent(slug, btn) {
            var saved = getSavedEvents();
            var idx = saved.indexOf(slug);
            if (idx === -1) saved.push(slug); else saved.splice(idx, 1);
            localStorage.setItem('gotik_saved_events', JSON.stringify(saved));
            syncSavedButtons();
        }
        function toggleSavedFilter(btn) {
            var active = !btn.classList.contains('active');
            btn.classList.toggle('active', active);
            var saved = getSavedEvents();
            document.querySelectorAll('#landingEventGrid .event-card').forEach(function (card) {
                var slug = card.getAttribute('data-event-slug');
                card.style.display = (!active || saved.indexOf(slug) !== -1) ? '' : 'none';
            });
        }
        function openWaitlistModal(slug, eventName) {
            var modal = document.getElementById('waitlistModal');
            var form = document.getElementById('waitlistForm');
            var label = document.getElementById('waitlistEventLabel');
            form.action = '/event/' + encodeURIComponent(slug) + '/waitlist';
            label.textContent = 'Kami akan memberi tahu Anda via email saat tiket "' + eventName + '" sudah dibuka.';
            modal.style.display = 'flex';
        }
        function closeWaitlistModal() {
            document.getElementById('waitlistModal').style.display = 'none';
        }
        document.addEventListener('DOMContentLoaded', syncSavedButtons);
    </script>

    <div class="events-footer reveal">
        <a href="/search" class="btn-view-all-big">
            View All Events
            <svg viewBox="0 0 16 16" fill="none">
                <path d="M3 8h10M9 4l4 4-4 4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                    stroke-linejoin="round" />
            </svg>
        </a>
    </div>
</section>
