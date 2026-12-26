<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Harga extends Model
{
    use HasFactory;

    public const DEFAULT_MAX_ORDER_QTY = 5;

    public const PROMO_TYPE_RUPIAH = 'rupiah';

    public const PROMO_TYPE_PERSEN = 'persen';

    public const TIER_NORMAL = 'normal';

    public const TIER_PROMO = 'promo';

    public const TIER_BUNDLE = 'bundle';

    public const TIER_EARLY_BIRD = 'early_bird';

    public const TIER_FLASH_SALE = 'flash_sale';

    protected $fillable = [
        'uid',
        'kategori',
        'qty',
        'sold_qty',
        'reserved_qty',
        'harga',
        'is_promo',
        'promo_type',
        'promo_value',
        'status',
        'max_order_qty',
        'description',
        'is_bundle',
        'bundle_size',
        'bundle_normal_price',
        'early_bird_enabled',
        'early_bird_price',
        'early_bird_quota',
        'early_bird_ends_at',
        'flash_sale_enabled',
        'flash_sale_price',
        'flash_sale_starts_at',
        'flash_sale_ends_at',
        'flash_sale_quota',
        'flash_sale_claimed_qty',
    ];

    protected $casts = [
        'qty' => 'integer',
        'sold_qty' => 'integer',
        'reserved_qty' => 'integer',
        'harga' => 'integer',
        'is_promo' => 'boolean',
        'promo_value' => 'integer',
        'max_order_qty' => 'integer',
        'is_bundle' => 'boolean',
        'bundle_size' => 'integer',
        'bundle_normal_price' => 'integer',
        'early_bird_enabled' => 'boolean',
        'early_bird_price' => 'integer',
        'early_bird_quota' => 'integer',
        'early_bird_ends_at' => 'datetime',
        'flash_sale_enabled' => 'boolean',
        'flash_sale_price' => 'integer',
        'flash_sale_starts_at' => 'datetime',
        'flash_sale_ends_at' => 'datetime',
        'flash_sale_quota' => 'integer',
        'flash_sale_claimed_qty' => 'integer',
    ];

    public function event()
    {
        return $this->belongsTo(Event::class, 'uid', 'uid');
    }

    public function hargaCarts()
    {
        return $this->hasMany(HargaCart::class, 'harga_id', 'id');
    }

    public function remainingQty(): int
    {
        return max(0, (int) $this->qty - (int) $this->sold_qty - (int) $this->reserved_qty);
    }

    public function maxOrderQty(): int
    {
        $value = (int) $this->max_order_qty;

        return $value > 0 ? $value : self::DEFAULT_MAX_ORDER_QTY;
    }

    public function isBundlePackage(): bool
    {
        return (bool) ($this->is_bundle ?? false) && (int) ($this->bundle_size ?? 1) >= 2;
    }

    public function bundleSize(): int
    {
        return $this->isBundlePackage() ? max(2, (int) $this->bundle_size) : 1;
    }

    public function hasActiveFlashSale(?CarbonInterface $at = null): bool
    {
        if (! (bool) ($this->flash_sale_enabled ?? false)) {
            return false;
        }

        $basePrice = (int) $this->harga;
        $flashPrice = (int) ($this->flash_sale_price ?? 0);
        if ($basePrice <= 0 || $flashPrice <= 0 || $flashPrice >= $basePrice) {
            return false;
        }

        $now = $at ?? now('Asia/Jakarta');

        if ($this->flash_sale_starts_at && $now->lt($this->flash_sale_starts_at)) {
            return false;
        }

        if ($this->flash_sale_ends_at && $now->gt($this->flash_sale_ends_at)) {
            return false;
        }

        $quota = $this->flash_sale_quota !== null ? (int) $this->flash_sale_quota : null;
        if ($quota !== null && $quota > 0 && (int) ($this->flash_sale_claimed_qty ?? 0) >= $quota) {
            return false;
        }

        return true;
    }

    public function hasUpcomingFlashSale(?CarbonInterface $at = null): bool
    {
        if (! (bool) ($this->flash_sale_enabled ?? false)) {
            return false;
        }

        $basePrice = (int) $this->harga;
        $flashPrice = (int) ($this->flash_sale_price ?? 0);
        if ($basePrice <= 0 || $flashPrice <= 0 || $flashPrice >= $basePrice || ! $this->flash_sale_starts_at) {
            return false;
        }

        $now = $at ?? now('Asia/Jakarta');

        return $now->lt($this->flash_sale_starts_at)
            && (! $this->flash_sale_ends_at || $this->flash_sale_ends_at->gt($this->flash_sale_starts_at));
    }

    public function remainingFlashSaleQuota(): ?int
    {
        if (! (bool) ($this->flash_sale_enabled ?? false) || $this->flash_sale_quota === null || (int) $this->flash_sale_quota <= 0) {
            return null;
        }

        return max(0, (int) $this->flash_sale_quota - (int) ($this->flash_sale_claimed_qty ?? 0));
    }

    public function hasActiveEarlyBird(?CarbonInterface $at = null): bool
    {
        if (! (bool) ($this->early_bird_enabled ?? false)) {
            return false;
        }

        $basePrice = (int) $this->harga;
        $earlyPrice = (int) ($this->early_bird_price ?? 0);
        if ($basePrice <= 0 || $earlyPrice <= 0 || $earlyPrice >= $basePrice) {
            return false;
        }

        $now = $at ?? now('Asia/Jakarta');

        if ($this->early_bird_ends_at && $now->gt($this->early_bird_ends_at)) {
            return false;
        }

        $quota = $this->early_bird_quota !== null ? (int) $this->early_bird_quota : null;
        $used = (int) $this->sold_qty + (int) $this->reserved_qty;
        if ($quota !== null && $quota > 0 && $used >= $quota) {
            return false;
        }

        return true;
    }

    public function remainingEarlyBirdQuota(): ?int
    {
        if (! (bool) ($this->early_bird_enabled ?? false) || $this->early_bird_quota === null || (int) $this->early_bird_quota <= 0) {
            return null;
        }

        $used = (int) $this->sold_qty + (int) $this->reserved_qty;

        return max(0, (int) $this->early_bird_quota - $used);
    }

    public function hasActivePromo(): bool
    {
        if (! (bool) ($this->is_promo ?? false)) {
            return false;
        }

        $basePrice = (int) $this->harga;
        $promoValue = (int) ($this->promo_value ?? 0);
        $promoType = strtolower((string) ($this->promo_type ?? ''));

        if ($basePrice <= 0 || $promoValue <= 0) {
            return false;
        }

        if (! in_array($promoType, [self::PROMO_TYPE_RUPIAH, self::PROMO_TYPE_PERSEN], true)) {
            return false;
        }

        return $this->promoDiscountAmount() > 0 && max(0, $basePrice - $this->promoDiscountAmount()) < $basePrice;
    }

    public function promoDiscountAmount(): int
    {
        if (! (bool) ($this->is_promo ?? false)) {
            return 0;
        }

        $basePrice = max(0, (int) $this->harga);
        $promoValue = max(0, (int) ($this->promo_value ?? 0));
        $promoType = strtolower((string) ($this->promo_type ?? ''));

        if ($basePrice <= 0 || $promoValue <= 0) {
            return 0;
        }

        if ($promoType === self::PROMO_TYPE_PERSEN) {
            $percent = min(99, $promoValue);

            return min($basePrice - 1, (int) round(($basePrice * $percent) / 100));
        }

        if ($promoType === self::PROMO_TYPE_RUPIAH) {
            return min($basePrice - 1, $promoValue);
        }

        return 0;
    }

    public function activePricingTier(?CarbonInterface $at = null): string
    {
        if ($this->hasActiveFlashSale($at)) {
            return self::TIER_FLASH_SALE;
        }

        if ($this->hasActiveEarlyBird($at)) {
            return self::TIER_EARLY_BIRD;
        }

        if ($this->hasActivePromo()) {
            return self::TIER_PROMO;
        }

        if ($this->isBundlePackage()) {
            return self::TIER_BUNDLE;
        }

        return self::TIER_NORMAL;
    }

    public function effectivePrice(?CarbonInterface $at = null): int
    {
        $basePrice = max(0, (int) $this->harga);

        return match ($this->activePricingTier($at)) {
            self::TIER_FLASH_SALE => max(0, (int) $this->flash_sale_price),
            self::TIER_EARLY_BIRD => max(0, (int) $this->early_bird_price),
            self::TIER_PROMO => max(0, $basePrice - $this->promoDiscountAmount()),
            default => $basePrice,
        };
    }

    public function comparisonPrice(?CarbonInterface $at = null): ?int
    {
        $tier = $this->activePricingTier($at);
        $effective = $this->effectivePrice($at);

        if (in_array($tier, [self::TIER_FLASH_SALE, self::TIER_EARLY_BIRD, self::TIER_PROMO], true)) {
            return (int) $this->harga > $effective ? (int) $this->harga : null;
        }

        if ($this->isBundlePackage()) {
            $bundleNormal = (int) ($this->bundle_normal_price ?? 0);

            return $bundleNormal > $effective ? $bundleNormal : null;
        }

        return null;
    }

    public function discountPercent(?CarbonInterface $at = null): int
    {
        $compare = $this->comparisonPrice($at);
        if ($compare === null || $compare <= 0) {
            return 0;
        }

        $effective = $this->effectivePrice($at);
        if ($effective >= $compare) {
            return 0;
        }

        return max(1, min(99, (int) round((($compare - $effective) / $compare) * 100)));
    }

    public function promoDiscountPercent(): int
    {
        if (! $this->hasActivePromo()) {
            return $this->discountPercent();
        }

        $promoType = strtolower((string) ($this->promo_type ?? ''));
        if ($promoType === self::PROMO_TYPE_PERSEN) {
            return max(1, min(99, (int) $this->promo_value));
        }

        $basePrice = max(1, (int) $this->harga);
        $computed = (int) round(($this->promoDiscountAmount() / $basePrice) * 100);

        return max(1, min(99, $computed));
    }

    public function effectiveMaxOrderQty(?CarbonInterface $at = null): int
    {
        $max = min($this->maxOrderQty(), $this->remainingQty());
        $tier = $this->activePricingTier($at);

        if ($tier === self::TIER_FLASH_SALE && ($flashRemaining = $this->remainingFlashSaleQuota()) !== null) {
            $max = min($max, $flashRemaining);
        } elseif ($tier === self::TIER_EARLY_BIRD && ($ebRemaining = $this->remainingEarlyBirdQuota()) !== null) {
            $max = min($max, $ebRemaining);
        }

        return max(0, $max);
    }
}
