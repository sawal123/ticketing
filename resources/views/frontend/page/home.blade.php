@extends('frontend.index')
@section('content')
    @if (!empty($pendingCart) && !empty($pendingCartUrl))
        <div class="pending-pay-banner" id="pendingPayBanner">
            <div class="pending-pay-inner">
                <div class="pending-pay-info">
                    <span class="pending-pay-badge">Pembayaran Tertunda</span>
                    <span class="pending-pay-text">
                        <strong>{{ $pendingCart->event->event ?? 'Pesanan Tiket' }}</strong>
                        · Invoice {{ $pendingCart->invoice }}
                        @if ($pendingCart->expires_at)
                            · Batas waktu: <span id="pendingCountdown" data-expires="{{ $pendingCart->expires_at->toIso8601String() }}">--:--</span>
                        @endif
                    </span>
                </div>
                <a href="{{ $pendingCartUrl }}" class="pending-pay-cta">Lanjutkan Pembayaran →</a>
            </div>
        </div>
        <style>
            .pending-pay-banner {
                max-width: 1280px;
                margin: 92px auto -60px;
                padding: 0 24px;
                position: relative;
                z-index: 5;
            }
            .pending-pay-inner {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 14px;
                flex-wrap: wrap;
                padding: 12px 18px;
                border-radius: 14px;
                background: linear-gradient(90deg, rgba(108, 92, 231, 0.18), rgba(61, 217, 196, 0.14));
                border: 1px solid rgba(108, 92, 231, 0.35);
                color: var(--text);
            }
            .pending-pay-info {
                display: flex;
                align-items: center;
                gap: 10px;
                flex-wrap: wrap;
                font-size: 13.5px;
            }
            .pending-pay-badge {
                padding: 3px 10px;
                border-radius: 999px;
                background: var(--gold);
                color: #171324;
                font-size: 11px;
                font-weight: 800;
                text-transform: uppercase;
            }
            .pending-pay-cta {
                padding: 8px 16px;
                border-radius: 10px;
                background: var(--indigo);
                color: #fff;
                font-size: 13px;
                font-weight: 700;
                white-space: nowrap;
            }
            .pending-pay-cta:hover { color: #fff; opacity: 0.92; }
        </style>
        <script>
            (function () {
                var el = document.getElementById('pendingCountdown');
                if (!el) return;
                var target = new Date(el.getAttribute('data-expires')).getTime();
                function tick() {
                    var diff = Math.max(0, Math.floor((target - Date.now()) / 1000));
                    var m = String(Math.floor(diff / 60)).padStart(2, '0');
                    var s = String(diff % 60).padStart(2, '0');
                    el.textContent = m + ':' + s;
                    if (diff <= 0) {
                        var banner = document.getElementById('pendingPayBanner');
                        if (banner) banner.style.display = 'none';
                    }
                }
                tick();
                setInterval(tick, 1000);
            })();
        </script>
    @endif

    @include('frontend.page.home.slider')
    <!-- End slider section -->
    @include('frontend.page.home.menu')
    @include('frontend.page.home.buyer-services')

<script src="{{asset('landing/js/menu/home.js')}}"></script>
@endsection
