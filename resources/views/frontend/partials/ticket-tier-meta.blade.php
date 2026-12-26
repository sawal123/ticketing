@php
    $activeTier = $item->activePricingTier();
    $comparePrice = $item->comparisonPrice();
    $discountPct = $item->discountPercent();
    $flashRemaining = $item->remainingFlashSaleQuota();
    $earlyRemaining = $item->remainingEarlyBirdQuota();
@endphp

<div class="tier-info">
    <div class="tier-name" style="display:flex;flex-wrap:wrap;align-items:center;gap:6px;">
        <span>{{ $item->kategori }}</span>
        @if ($item->isBundlePackage())
            <span style="display:inline-flex;align-items:center;padding:2px 8px;border-radius:999px;background:rgba(79,70,229,0.16);color:#4f46e5;font-size:10px;font-weight:800;line-height:1.3;">
                PAKET {{ $item->bundleSize() }} TIKET
            </span>
        @endif
        @if ($activeTier === \App\Models\Harga::TIER_FLASH_SALE)
            <span style="display:inline-flex;align-items:center;padding:2px 8px;border-radius:999px;background:#e11d48;color:#ffffff;font-size:10px;font-weight:800;line-height:1.3;">
                FLASH SALE
            </span>
        @elseif ($activeTier === \App\Models\Harga::TIER_EARLY_BIRD)
            <span style="display:inline-flex;align-items:center;padding:2px 8px;border-radius:999px;background:#059669;color:#ffffff;font-size:10px;font-weight:800;line-height:1.3;">
                EARLY BIRD
            </span>
        @elseif ($item->hasUpcomingFlashSale())
            <span style="display:inline-flex;align-items:center;padding:2px 8px;border-radius:999px;background:rgba(245,158,11,0.16);color:#b45309;font-size:10px;font-weight:800;line-height:1.3;">
                FLASH SALE {{ $item->flash_sale_starts_at->timezone('Asia/Jakarta')->format('d M H:i') }} WIB
            </span>
        @endif
    </div>

    @if (! empty($item->description))
        <div class="tier-description">
            {{ $item->description }}
        </div>
    @endif

    @if ($activeTier === \App\Models\Harga::TIER_FLASH_SALE)
        <div style="font-size:11px;font-weight:700;color:#e11d48;margin-top:4px;">
            @if ($item->flash_sale_ends_at)
                Berakhir dalam <span class="campaign-countdown" data-countdown-until="{{ $item->flash_sale_ends_at->toIso8601String() }}">...</span>
            @endif
            @if ($flashRemaining !== null)
                {{ $item->flash_sale_ends_at ? ' · ' : '' }}Sisa {{ $flashRemaining }} kuota Flash Sale
            @endif
        </div>
    @elseif ($activeTier === \App\Models\Harga::TIER_EARLY_BIRD)
        <div style="font-size:11px;font-weight:700;color:#059669;margin-top:4px;">
            @if ($earlyRemaining !== null)
                Tersisa {{ $earlyRemaining }} kuota Early Bird
            @endif
            @if ($item->early_bird_ends_at)
                {{ $earlyRemaining !== null ? ' · ' : '' }}s.d. {{ $item->early_bird_ends_at->timezone('Asia/Jakarta')->format('d M H:i') }} WIB
            @endif
        </div>
    @endif

    @if ($comparePrice !== null && $discountPct > 0)
        <div class="tier-promo-meta" style="display:flex;align-items:center;gap:6px;margin-top:4px;">
            <span class="tier-price-original" style="font-size:12px;text-decoration:line-through;opacity:0.6;">
                Rp {{ number_format($comparePrice, 0, ',', '.') }}
            </span>
            <span class="tier-promo-badge" style="display:inline-flex;align-items:center;padding:2px 7px;border-radius:999px;background:#ef4444;color:#ffffff;font-size:11px;font-weight:800;line-height:1.2;">
                -{{ $discountPct }}%
            </span>
        </div>
    @endif

    <div class="tier-price">
        <span class="currency">Rp</span>
        {{ number_format($item->effectivePrice(), 0, ',', '.') }}
    </div>
</div>
