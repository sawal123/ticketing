@extends('frontend.index')
@section('content')
<link rel="stylesheet" href="{{ asset('landing/css/list-transaksi.css') }}?v={{ file_exists(public_path('landing/css/list-transaksi.css')) ? filemtime(public_path('landing/css/list-transaksi.css')) : '1.0' }}">

    <div class="" style="height: 150px; "></div>
    <!-- PAGE -->

    <div class="page-wraping">

        <!-- HEADER -->
        <div class="page-header">
            <div>
                <div class="page-eyebrow">Akun · Riwayat</div>
                <h1 class="page-title">Riwayat Transaksi</h1>
            </div>
            <div class="header-meta">
                <div class="count-pill">
                    <strong id="txCount">{{ count($transaksi) }}</strong> Transaksi
                </div>
            </div>
        </div>

        <!-- FILTER -->
        <div class="filter-bar">
            <span class="filter-label">Filter</span>
            <div class="filter-chips">
                <button class="chip all active" onclick="filterTx('all', this)">Semua</button>
                <button class="chip paid" onclick="filterTx('paid', this)">Lunas</button>
                <button class="chip unpaid" onclick="filterTx('unpaid', this)">Belum Bayar</button>
                <button class="chip pending" onclick="filterTx('pending', this)">Pending</button>
            </div>
        </div>

        <!-- TRANSACTION LIST -->
        <div class="tx-list" id="txList">

            @forelse ($transaksi as $item)
                <div class="tx-card" data-status="{{ strtolower($item->status) }}">
                    <div class="tx-card-inner">

                        <!-- THUMB -->
                        <div class="tx-thumb">
                            <img src="{{ asset('storage/cover/' . $item->cover) }}"
                                style="width:100%;height:100%;object-fit:cover;border-radius:12px;">
                        </div>

                        <!-- INFO -->
                        <div class="tx-info">
                            <div class="tx-top">
                                <span class="tx-event-name">{{ $item->event_name ?? 'Event Tidak Diketahui' }}</span>

                                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                                    @if ($item->isGuest())
                                        <span style="display:inline-flex;align-items:center;padding:3px 9px;border-radius:999px;font-size:10px;font-weight:700;letter-spacing:0.06em;text-transform:uppercase;background:rgba(16,185,129,0.14);color:#10b981;border:1px solid rgba(16,185,129,0.3);" title="Transaksi dibuat tanpa login (Guest)">GUEST</span>
                                    @endif
                                    <span class="tx-status {{ strtolower($item->status) }}">
                                        {{ ucfirst(strtolower($item->status)) }}
                                    </span>
                                </div>
                            </div>

                            <div class="tx-meta">
                                <div class="tx-meta-item">
                                    <span class="tx-meta-label">Invoice</span>
                                    <span class="tx-meta-value invoice">{{ $item->invoice }}</span>
                                </div>

                                <div class="tx-meta-item">
                                    <span class="tx-meta-label">Tanggal</span>
                                    <span class="tx-meta-value">
                                        {{ \Carbon\Carbon::parse($item->created_at)->locale('id')->isoFormat('dddd, D MMMM Y') }}
                                    </span>
                                </div>

                                <div class="tx-meta-item">
                                    <span class="tx-meta-label">Qty</span>
                                    <span class="tx-meta-value">
                                        {{ $item->total_quantity }} Tiket
                                    </span>
                                </div>

                                <div class="tx-meta-item">
                                    <span class="tx-meta-label">Total</span>
                                    <span class="tx-meta-value total">
                                        Rp {{ number_format($item->total_harga ?? 0) }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- ACTION -->
                        <div class="tx-actions">

                            {{-- BUTTON BAYAR --}}
                            @if (
                                in_array(strtoupper((string) $item->status), [
                                    \App\Models\Cart::STATUS_UNPAID,
                                    \App\Models\Cart::STATUS_RESERVED,
                                    \App\Models\Cart::STATUS_PENDING,
                                ], true) && ($item->expires_at === null || $item->expires_at->isFuture())
                            )
                                <a href="{{ $item->detail_url ?? url('/detail-ticket/' . $item->uid . '/' . Auth::user()->uid) }}" class="btn-pay">
                                    Bayar
                                </a>
                            @endif

                            {{-- DETAIL --}}
                            <a href="{{ $item->detail_url ?? url('/detail-ticket/' . $item->uid . '/' . Auth::user()->uid) }}"
                                class="btn-detail">
                                Detail
                            </a>

                            {{-- CANCEL --}}
                            @if (in_array($item->status, \App\Models\Cart::ACTIVE_RESERVATION_STATUSES, true))
                                <form method="POST" action="{{ route('transactions.cancel', $item->uid) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="button" onclick="confirmCancel(this.form)" class="btn-delete">
                                        Batalkan
                                    </button>
                                </form>
                            @endif

                        </div>

                    </div>
                </div>

            @empty
                <div class="empty-state" id="emptyState">
                    <div class="empty-icon">🎫</div>
                    <div class="empty-title">Tidak ada transaksi</div>
                    <div class="empty-sub">Belum ada transaksi yang tersedia.</div>
                </div>
            @endforelse

        </div>

    </div>

    <script>
        // ================= DROPDOWN =================




        // ================= FILTER =================
        let currentFilter = 'all';

        function filterTx(status, el) {
            currentFilter = status;

            // update active chip
            document.querySelectorAll('.chip').forEach(c => c.classList.remove('active'));
            if (el) el.classList.add('active');

            applyFilter();
        }

        function applyFilter() {
            const cards = document.querySelectorAll('.tx-card');
            let visible = 0;
            const statusMatches = {
                all: () => true,
                paid: (status) => status === 'success' || status === 'paid',
                unpaid: (status) => status === 'unpaid' || status === 'reserved',
                pending: (status) => status === 'pending',
            };
            const matcher = statusMatches[currentFilter] || statusMatches.all;

            cards.forEach(card => {
                const cardStatus = card.dataset.status || '';
                const show = matcher(cardStatus);

                if (show) {
                    card.style.display = '';
                    visible++;
                } else {
                    card.style.display = 'none';
                }
            });

            // update counter
            const counter = document.getElementById('txCount');
            if (counter) counter.textContent = visible;

            // empty state
            const empty = document.getElementById('emptyState');
            if (empty) {
                empty.style.display = visible === 0 ? 'flex' : 'none';
            }
        }


        // ================= CANCEL =================
        function confirmCancel(form) {
            const isLight = document.documentElement.getAttribute('data-theme') === 'light';
            Swal.fire({
                title: 'Batalkan Transaksi?',
                text: "Reservasi tiket akan dilepas dan transaksi tetap tersimpan di riwayat.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ff4d4d',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Ya, Batalkan',
                cancelButtonText: 'Batal',
                background: isLight ? '#ffffff' : '#1a1625',
                color: isLight ? '#171324' : '#ffffff'
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            })
        }


        // ================= INIT =================
        document.addEventListener('DOMContentLoaded', function() {
            applyFilter(); // initial load

            // Session Success / Error Handler
            @if (session('deleteList') || session('delete') || session('success'))
                const isLight = document.documentElement.getAttribute('data-theme') === 'light';
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: "{{ session('deleteList') ?? (session('delete') ?? session('success')) }}",
                    showConfirmButton: false,
                    timer: 2000,
                    background: isLight ? '#ffffff' : '#1a1625',
                    color: isLight ? '#171324' : '#ffffff'
                });
            @elseif (session('error'))
                const isLight = document.documentElement.getAttribute('data-theme') === 'light';
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal',
                    text: @js(session('error')),
                    background: isLight ? '#ffffff' : '#1a1625',
                    color: isLight ? '#171324' : '#ffffff'
                });
            @endif
        });
    </script>
@endsection
