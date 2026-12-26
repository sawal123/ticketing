@php
    $kategori = $tierItem->kategori;
    $qty = $tierItem->qty;
    $sold = $jmlhQty[$kategori] ?? 0;
    $effectiveMax = $tierItem->effectiveMaxOrderQty();
    $salesNotStarted = $ticket->status === 'active' && ! $ticket->hasEnded() && ! $ticket->hasSalesStarted();
    $canPurchaseTier = $sold < $qty && $tierItem->status === 'active' && $ticket->isTicketPurchaseOpen();
@endphp

<div class="{{ $wrapperClass ?? 'ticket-tier' }}">
    @include('frontend.partials.ticket-tier-meta', ['item' => $tierItem])

    @if ($canPurchaseTier)
        <div class="qty-control ticket-quantity-control input-wrapper"
            data-target="quantity{{ $tierIndex }}" data-price="{{ $tierItem->effectivePrice() }}"
            data-max="{{ $effectiveMax }}">

            <input type="hidden" name="tickets[{{ $tierIndex }}][harga_id]"
                value="{{ $tierItem->id }}">

            <button type="button" class="qty-btn btn-minus"
                data-target="quantity{{ $tierIndex }}" aria-label="Kurangi jumlah">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" aria-hidden="true">
                    <path d="M5 12h14"/>
                </svg>
            </button>

            <input type="text"
                class="{{ ($isMobile ?? false) ? 'qty-num qty-input text-center border-0 bg-transparent' : 'form-control qty-num p-0 qty-input text-center border-0 bg-transparent' }} quantity{{ $tierIndex }}"
                @if ($isMobile ?? false) min="0" @endif
                value="0" max="{{ $effectiveMax }}" step="1"
                name="tickets[{{ $tierIndex }}][quantity]" readonly>

            <input type="hidden" name="tickets[{{ $tierIndex }}][orderBy]"
                value="{{ $tierIndex + 1 }}">

            <button type="button" class="qty-btn btn-plus"
                data-target="quantity{{ $tierIndex }}" aria-label="Tambah jumlah">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" aria-hidden="true">
                    <path d="M12 5v14M5 12h14"/>
                </svg>
            </button>
        </div>
    @else
        <div class="sold-out-badge">{{ $salesNotStarted && $sold < $qty && $tierItem->status === 'active' ? 'Belum Dibuka' : 'Sold Out' }}</div>
    @endif
</div>
