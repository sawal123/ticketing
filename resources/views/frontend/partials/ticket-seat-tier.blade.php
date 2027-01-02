@php
    $availableSeatsCount = $tierSeats
        ->where('status', \App\Models\EventSeat::STATUS_AVAILABLE)
        ->count();
    $salesNotStarted = $ticket->status === 'active' && ! $ticket->hasEnded() && ! $ticket->hasSalesStarted();
    $canSelectSeats = $availableSeatsCount > 0
        && $tierItem->status === 'active'
        && $ticket->isTicketPurchaseOpen();
@endphp

<div class="{{ $wrapperClass ?? 'ticket-tier' }}">
    <div style="min-width:0;flex:1;">
        @include('frontend.partials.ticket-tier-meta', ['item' => $tierItem])
        <div style="margin-top:6px;display:flex;flex-wrap:wrap;align-items:center;gap:6px;">
            <span style="font-size:11px;font-weight:700;opacity:0.75;">
                {{ $availableSeatsCount }} kursi tersedia
            </span>
            <span class="seated-category-selection"
                data-seated-harga-preview="{{ $tierItem->id }}"
                style="display:none;font-size:11px;font-weight:700;padding:2px 8px;border-radius:999px;background:rgba(99,102,241,0.14);color:#6366f1;">
            </span>
        </div>
    </div>

    @if ($canSelectSeats)
        <button type="button"
            class="btn-buy-seat"
            data-open-seat-modal="{{ $tierItem->id }}"
            data-category-name="{{ $tierItem->kategori }}"
            aria-label="Beli {{ $tierItem->kategori }} dan pilih kursi">
            Beli
        </button>
    @else
        <div class="sold-out-badge">{{ $salesNotStarted && $availableSeatsCount > 0 && $tierItem->status === 'active' ? 'Belum Dibuka' : 'Sold Out' }}</div>
    @endif
</div>
