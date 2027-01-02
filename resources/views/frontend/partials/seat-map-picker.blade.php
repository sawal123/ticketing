<div class="seat-map-wrapper" style="display:flex;flex-direction:column;gap:12px;">
    <div style="padding:8px 12px;border-radius:10px;background:rgba(15,23,42,0.88);color:#ffffff;text-align:center;font-size:11px;font-weight:800;letter-spacing:0.22em;text-transform:uppercase;">
        PANGGUNG / STAGE
    </div>

    <div style="display:flex;flex-wrap:wrap;gap:10px;font-size:11px;opacity:0.85;align-items:center;">
        <span style="display:inline-flex;align-items:center;gap:5px;"><span class="seat-legend-dot is-available"></span> Tersedia</span>
        <span style="display:inline-flex;align-items:center;gap:5px;"><span class="seat-legend-dot is-selected"></span> Dipilih</span>
        <span style="display:inline-flex;align-items:center;gap:5px;"><span class="seat-legend-dot is-locked"></span> Terisi / Terkunci</span>
        <span style="display:inline-flex;align-items:center;gap:5px;"><span class="seat-legend-dot is-disabled"></span> Nonaktif</span>
    </div>

    <div class="seat-selection-summary" style="padding:10px 12px;border-radius:10px;background:rgba(99,102,241,0.1);border:1px solid rgba(99,102,241,0.28);font-size:12px;">
        <span style="font-weight:700;">Kursi dipilih:</span>
        <span class="selected-seats-preview">Belum memilih kursi</span>
    </div>

    @foreach ($seatSections as $sectionName => $sectionSeats)
        @php
            $sectionHarga = $sectionSeats->first()?->harga;
            $effectivePrice = $sectionHarga ? $sectionHarga->effectivePrice() : 0;
            $maxOrderQty = $sectionHarga ? $sectionHarga->effectiveMaxOrderQty() : 1;
            $rowsGrouped = $sectionSeats->groupBy('row_label');
            $availableCount = $sectionSeats->where('status', \App\Models\EventSeat::STATUS_AVAILABLE)->count();
        @endphp
        <div class="seat-section-card"
            data-section-harga-id="{{ $sectionHarga?->id }}"
            style="padding:12px;border-radius:12px;border:1px solid var(--border, rgba(148,163,184,0.25));background:var(--surface2, rgba(255,255,255,0.03));display:flex;flex-direction:column;gap:8px;">
            <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:6px;">
                <div>
                    <div style="font-weight:800;font-size:13px;">{{ $sectionName }}</div>
                    @if ($sectionHarga)
                        <div style="font-size:11px;opacity:0.8;">
                            {{ $sectionHarga->kategori }} · Rp {{ number_format($effectivePrice, 0, ',', '.') }}
                        </div>
                    @endif
                </div>
                <span style="font-size:11px;font-weight:700;opacity:0.75;">{{ $availableCount }} tersedia</span>
            </div>

            <div style="display:flex;flex-direction:column;gap:6px;overflow-x:auto;padding-bottom:2px;">
                @foreach ($rowsGrouped as $rowLabel => $rowSeats)
                    <div style="display:flex;align-items:center;gap:6px;">
                        <span style="width:22px;flex-shrink:0;font-size:11px;font-weight:800;opacity:0.7;">{{ $rowLabel }}</span>
                        <div style="display:flex;flex-wrap:nowrap;gap:5px;">
                            @foreach ($rowSeats as $seat)
                                @php
                                    $isSelectable = $seat->status === \App\Models\EventSeat::STATUS_AVAILABLE
                                        && $sectionHarga
                                        && $sectionHarga->status === 'active'
                                        && $ticket->isTicketPurchaseOpen();
                                    $stateClass = match ($seat->status) {
                                        \App\Models\EventSeat::STATUS_AVAILABLE => $isSelectable ? 'is-available' : 'is-locked',
                                        \App\Models\EventSeat::STATUS_DISABLED => 'is-disabled',
                                        default => 'is-locked',
                                    };
                                @endphp
                                <button type="button"
                                    class="seat-btn {{ $stateClass }}"
                                    data-seat-id="{{ $seat->id }}"
                                    data-seat-code="{{ $seat->seat_code }}"
                                    data-harga-id="{{ $seat->harga_id }}"
                                    data-price="{{ $effectivePrice }}"
                                    data-max="{{ $maxOrderQty }}"
                                    data-available="{{ $isSelectable ? '1' : '0' }}"
                                    @disabled(! $isSelectable)
                                    title="{{ $seat->seat_code }} - Rp {{ number_format($effectivePrice, 0, ',', '.') }}">
                                    {{ $seat->row_label }}{{ $seat->seat_number }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach
</div>
