<!-- ══ EVENTS ══ -->
<section class="events-wrap" id="temukan-acaramu">
    <div class="section-top reveal">
        <div>
            <h2>Temukan Acaramu</h2>
            <p>Temukan acara favorit Anda, dan mari bersenang-senang</p>
        </div>
    </div>

    @php
        $isAllActive = ($activeCategory ?? '') === '' && ($activeFilter ?? 'all') === 'all';
        $isUpcomingActive = ($activeCategory ?? '') === '' && ($activeFilter ?? 'all') === 'upcoming';
        $isPromoActive = ($activeCategory ?? '') === '' && ($activeFilter ?? 'all') === 'promo';
    @endphp

    <div class="landing-filter-panel reveal" aria-label="Filter Event">
        <div class="lf-group">
            <div class="lf-chips">
                <a href="{{ url('/#temukan-acaramu') }}"
                    id="allFilterBtn"
                    onclick="return applyLandingFilter(this, event);"
                    class="lf-chip {{ $isAllActive ? 'active' : '' }}"
                    data-server-active="{{ $isAllActive ? '1' : '0' }}">
                    Semua
                </a>
                <a href="{{ url('/?filter=upcoming#temukan-acaramu') }}"
                    onclick="return applyLandingFilter(this, event);"
                    class="lf-chip {{ $isUpcomingActive ? 'active' : '' }}"
                    data-server-active="{{ $isUpcomingActive ? '1' : '0' }}">
                    <svg viewBox="0 0 16 16" fill="none" aria-hidden="true">
                        <rect x="2" y="3" width="12" height="11" rx="2" stroke="currentColor" stroke-width="1.4" />
                        <path d="M5 1.75v2.5M11 1.75v2.5M2 6.75h12" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" />
                    </svg>
                    <span>Akan Datang</span>
                </a>
                <a href="{{ url('/?filter=promo#temukan-acaramu') }}"
                    onclick="return applyLandingFilter(this, event);"
                    class="lf-chip {{ $isPromoActive ? 'active' : '' }}"
                    data-server-active="{{ $isPromoActive ? '1' : '0' }}">
                    <svg viewBox="0 0 16 16" fill="none" aria-hidden="true">
                        <path d="M2.5 8.2V3.5a1 1 0 0 1 1-1h4.7l5.3 5.3a1.2 1.2 0 0 1 0 1.7l-4 4a1.2 1.2 0 0 1-1.7 0L2.5 8.2Z" stroke="currentColor" stroke-width="1.35" stroke-linejoin="round" />
                        <circle cx="5.5" cy="5.5" r="0.9" fill="currentColor" />
                    </svg>
                    <span>Sedang Promo</span>
                </a>
                <button type="button" class="lf-chip" id="savedFilterBtn" onclick="toggleSavedFilter(this)">
                    <svg viewBox="0 0 16 16" fill="none" aria-hidden="true">
                        <path d="M8 13.4s-5-3.2-5-7a3 3 0 0 1 5-2.2A3 3 0 0 1 13 6.4c0 3.8-5 7-5 7Z" stroke="currentColor" stroke-width="1.35" stroke-linejoin="round" />
                    </svg>
                    <span>Tersimpan</span>
                    <span class="lf-count" id="savedCountBadge" style="display:none;">0</span>
                </button>
            </div>
        </div>

        @if (($categories ?? collect())->isNotEmpty())
            <div class="lf-group lf-group--categories">
                <div class="lf-chips">
                    @foreach ($categories as $cat)
                        @php
                            $isCatActive = ($activeCategory ?? '') === $cat->slug;
                        @endphp
                        <a href="{{ url('/?kategori=' . $cat->slug . '#temukan-acaramu') }}"
                            onclick="return applyLandingFilter(this, event);"
                            class="lf-chip lf-chip--cat {{ $isCatActive ? 'active' : '' }}"
                            data-server-active="{{ $isCatActive ? '1' : '0' }}">
                            {{ $cat->name }}
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    @if (session('waitlist_success'))
        <div style="padding:12px 16px;border-radius:12px;background:rgba(46,204,113,0.12);border:1px solid rgba(46,204,113,0.35);color:var(--green);font-size:13.5px;margin-bottom:16px;">
            {{ session('waitlist_success') }}
        </div>
    @endif

    <div class="event-grid" id="landingEventGrid">
        @include('frontend.page.home.partials.event-cards', ['events' => $events])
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
        #temukan-acaramu.events-wrap {
            scroll-margin-top: 84px;
            padding-top: 48px;
        }
        #temukan-acaramu .section-top {
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            margin-bottom: 24px;
            gap: 12px;
        }
        .landing-filter-panel {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 12px;
            padding: 16px 18px;
            margin-bottom: 26px;
            border-radius: 18px;
            background: var(--surface);
            border: 1px solid var(--border);
            box-shadow: var(--card-base-shadow);
        }
        .lf-group {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            min-width: 0;
        }
        .lf-group--categories {
            padding-top: 12px;
            border-top: 1px solid var(--border);
        }
        .lf-chips {
            display: flex;
            flex-wrap: nowrap;
            align-items: center;
            gap: 8px;
            width: fit-content;
            max-width: 100%;
            margin: 0 auto;
            overflow-x: auto;
            overflow-y: hidden;
            -webkit-overflow-scrolling: touch;
            scroll-snap-type: x proximity;
            scrollbar-width: none;
            padding: 2px 1px;
        }
        .lf-chips::-webkit-scrollbar {
            display: none;
        }
        .lf-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            flex-shrink: 0;
            scroll-snap-align: start;
            white-space: nowrap;
            height: 36px;
            padding: 0 14px;
            border-radius: 999px;
            border: 1px solid var(--border);
            background: var(--surface2);
            color: var(--muted);
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: background-color 0.18s ease, border-color 0.18s ease, color 0.18s ease, box-shadow 0.18s ease, transform 0.18s ease;
        }
        .lf-chip svg {
            width: 14px;
            height: 14px;
            flex-shrink: 0;
        }
        .lf-chip--cat {
            background: var(--surface);
        }
        .lf-chip:hover {
            background: rgba(108, 92, 231, 0.08);
            border-color: var(--indigo);
            color: var(--indigo);
        }
        .lf-chip.active,
        .lf-chip.active:hover {
            background: linear-gradient(135deg, #6c5ce7 0%, #5b4cdb 100%);
            border-color: var(--indigo);
            color: #ffffff;
            font-weight: 700;
            box-shadow: 0 6px 16px rgba(108, 92, 231, 0.25);
        }
        .lf-count {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 18px;
            height: 18px;
            padding: 0 5px;
            border-radius: 999px;
            background: rgba(108, 92, 231, 0.14);
            color: var(--indigo);
            font-size: 11px;
            font-weight: 700;
            line-height: 1;
        }
        .lf-chip.active .lf-count {
            background: rgba(255, 255, 255, 0.22);
            color: #ffffff;
        }
        .landing-empty-state {
            grid-column: 1 / -1;
            width: 100%;
            text-align: center;
            padding: 36px 20px;
            background: var(--surface);
            border: 1px dashed var(--border);
            border-radius: 18px;
            color: var(--muted);
            font-size: 14px;
        }
        .landing-empty-title {
            margin-bottom: 6px;
        }
        .landing-empty-link {
            color: var(--indigo);
            font-weight: 700;
            text-decoration: none;
        }
        .landing-empty-link:hover {
            text-decoration: underline;
        }
        @media (max-width: 768px) {
            #temukan-acaramu.events-wrap {
                padding-top: 32px;
            }
            #temukan-acaramu .section-top {
                align-items: center;
                text-align: center;
            }
            .landing-filter-panel {
                padding: 12px 14px;
            }
            .lf-group {
                justify-content: center;
            }
        }
        #landingEventGrid.is-loading {
            opacity: 0.55;
            pointer-events: none;
            transition: opacity 0.15s ease;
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
            var badge = document.getElementById('savedCountBadge');
            if (badge) {
                badge.textContent = String(saved.length);
                badge.style.display = saved.length > 0 ? 'inline-flex' : 'none';
            }
        }
        function toggleSavedEvent(slug, btn) {
            var saved = getSavedEvents();
            var idx = saved.indexOf(slug);
            if (idx === -1) saved.push(slug); else saved.splice(idx, 1);
            localStorage.setItem('gotik_saved_events', JSON.stringify(saved));
            syncSavedButtons();
        }
        function toggleSavedFilter(btn) {
            if (!btn) return;
            var active = !btn.classList.contains('active');
            btn.classList.toggle('active', active);

            document.querySelectorAll('[data-server-active="1"]').forEach(function (el) {
                el.classList.toggle('active', !active);
            });

            var saved = getSavedEvents();
            var visibleCount = 0;
            document.querySelectorAll('#landingEventGrid .event-card').forEach(function (card) {
                var slug = card.getAttribute('data-event-slug');
                var show = (!active || saved.indexOf(slug) !== -1);
                card.style.display = show ? '' : 'none';
                if (show) visibleCount++;
            });

            var savedEmpty = document.getElementById('savedEmptyState');
            if (savedEmpty) {
                savedEmpty.style.display = (active && visibleCount === 0) ? 'block' : 'none';
            }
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
        var landingFilterAbort = null;
        function centerChipInTrack(chip) {
            var track = chip ? chip.closest('.lf-chips') : null;
            if (!track) return;
            var left = chip.offsetLeft - Math.max(0, (track.clientWidth - chip.clientWidth) / 2);
            track.scrollTo({ left: Math.max(0, left), behavior: 'smooth' });
        }
        function applyLandingFilter(link, e) {
            if (e && (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0)) {
                return true;
            }
            if (e) e.preventDefault();
            if (!link) return false;

            document.querySelectorAll('.landing-filter-panel .lf-chip').forEach(function (chip) {
                var isCurrent = chip === link;
                chip.classList.toggle('active', isCurrent);
                if (chip.hasAttribute('data-server-active')) {
                    chip.setAttribute('data-server-active', isCurrent ? '1' : '0');
                }
            });
            centerChipInTrack(link);

            var grid = document.getElementById('landingEventGrid');
            if (!grid) {
                window.location.href = link.href;
                return false;
            }

            if (landingFilterAbort) {
                landingFilterAbort.abort();
            }
            landingFilterAbort = typeof AbortController !== 'undefined' ? new AbortController() : null;

            var fetchUrl = new URL(link.href, window.location.origin);
            fetchUrl.hash = '';
            fetchUrl.searchParams.set('ajax_events', '1');

            var historyUrl = new URL(link.href, window.location.origin);
            historyUrl.hash = '';

            grid.classList.add('is-loading');

            fetch(fetchUrl.toString(), {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                signal: landingFilterAbort ? landingFilterAbort.signal : undefined
            })
                .then(function (res) {
                    if (!res.ok) throw new Error('HTTP ' + res.status);
                    return res.json();
                })
                .then(function (payload) {
                    grid.innerHTML = payload.html || '';
                    grid.querySelectorAll('.reveal').forEach(function (el) {
                        el.classList.add('in');
                    });
                    syncSavedButtons();
                    if (window.history && typeof window.history.replaceState === 'function') {
                        window.history.replaceState({}, '', historyUrl.pathname + historyUrl.search);
                    }
                })
                .catch(function (err) {
                    if (err && err.name === 'AbortError') return;
                    window.location.href = link.href;
                })
                .finally(function () {
                    grid.classList.remove('is-loading');
                });

            return false;
        }
        function resetLandingFilter(e) {
            var allBtn = document.getElementById('allFilterBtn');
            if (allBtn) {
                return applyLandingFilter(allBtn, e);
            }
            return true;
        }
        function initFilterSliders() {
            document.querySelectorAll('.landing-filter-panel .lf-chips').forEach(function (track) {
                var activeChip = track.querySelector('[data-server-active="1"]');
                if (activeChip) {
                    var left = activeChip.offsetLeft - Math.max(0, (track.clientWidth - activeChip.clientWidth) / 2);
                    track.scrollLeft = Math.max(0, left);
                }

                track.addEventListener('wheel', function (e) {
                    if (track.scrollWidth > track.clientWidth && Math.abs(e.deltaY) > Math.abs(e.deltaX)) {
                        e.preventDefault();
                        track.scrollLeft += e.deltaY;
                    }
                }, { passive: false });
            });
        }
        document.addEventListener('DOMContentLoaded', function () {
            syncSavedButtons();
            initFilterSliders();
        });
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
