<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class Event extends Model
{
    use HasFactory, SoftDeletes;

    public const REGISTRATION_MODE_TICKETING = 'ticketing';

    public const REGISTRATION_MODE_INDIVIDUAL = 'individual';

    public const REGISTRATION_MODE_TEAM = 'team';

    public const CASH_FEE_MODE_GLOBAL = 'global';

    public const CASH_FEE_MODE_MANUAL = 'manual';

    public const MOU_TIER_LITE = 'lite';

    public const MOU_TIER_FULL = 'full';

    public const REGISTRATION_MODES = [
        self::REGISTRATION_MODE_TICKETING,
        self::REGISTRATION_MODE_INDIVIDUAL,
        self::REGISTRATION_MODE_TEAM,
    ];

    protected $fillable = [
        'category_id',
        'uid',
        'user_uid',
        'event',
        'alamat',
        'tanggal',
        'event_end',
        'venue_name',
        'venue_address',
        'venue_city',
        'venue_province',
        'venue_province_code',
        'venue_regency_code',
        'venue_district_code',
        'venue_district',
        'venue_village_code',
        'venue_village',
        'status',
        'cover',
        'fee',
        'deskripsi',
        'map',
        'pajak',
        'start_sale',
        'slug',
        'konfirmasi',
        'payment_otp_enabled',
        'registration_mode',
        'seat_map_enabled',
        'team_min_members',
        'team_max_members',
        'cash_fee_mode',
        'cash_fee_fixed',
        'cash_fee_percent',
        'show_on_landing',
        'mou_tier',
        'lite_max_tickets_override',
        'lite_quota_override_reason',
        'lite_agreement_accepted_at',
        'lite_agreement_accepted_by',
        'lite_agreement_ip',
    ];

    protected $casts = [
        'payment_otp_enabled' => 'boolean',
        'seat_map_enabled' => 'boolean',
        'team_min_members' => 'integer',
        'team_max_members' => 'integer',
        'cash_fee_fixed' => 'integer',
        'cash_fee_percent' => 'decimal:2',
        'show_on_landing' => 'boolean',
        'lite_max_tickets_override' => 'integer',
        'lite_agreement_accepted_at' => 'datetime',
    ];

    public function scopeVisibleOnLanding($query)
    {
        if (Schema::hasColumn('events', 'show_on_landing')) {
            $query->where('show_on_landing', true);
        }

        return $query;
    }

    public function isVisibleOnLanding(): bool
    {
        return (bool) ($this->show_on_landing ?? true);
    }

    public function hasEnded(): bool
    {
        if (blank($this->event_end)) {
            return false;
        }

        try {
            return Carbon::parse((string) $this->event_end)->isPast();
        } catch (\Throwable) {
            return false;
        }
    }

    public function hasSalesStarted(): bool
    {
        if (blank($this->start_sale)) {
            return true;
        }

        try {
            return ! Carbon::parse((string) $this->start_sale)->isFuture();
        } catch (\Throwable) {
            return true;
        }
    }

    public function isTicketPurchaseOpen(): bool
    {
        return $this->status === 'active'
            && $this->hasSalesStarted()
            && ! $this->hasEnded();
    }

    public static function globalLiteMouConfig(): array
    {
        try {
            if (! Schema::hasTable('landings') || ! Schema::hasColumn('landings', 'lite_mou_enabled')) {
                return ['enabled' => true, 'max_tickets' => 100];
            }

            $landing = Landing::query()
                ->select(['lite_mou_enabled', 'lite_mou_max_tickets'])
                ->first();

            return [
                'enabled' => $landing ? (bool) ($landing->lite_mou_enabled ?? true) : true,
                'max_tickets' => $landing && (int) ($landing->lite_mou_max_tickets ?? 0) > 0
                    ? (int) $landing->lite_mou_max_tickets
                    : 100,
            ];
        } catch (\Throwable) {
            return ['enabled' => true, 'max_tickets' => 100];
        }
    }

    public function isLiteMou(): bool
    {
        return ($this->mou_tier ?? self::MOU_TIER_FULL) === self::MOU_TIER_LITE;
    }

    public function effectiveLiteMaxTickets(): int
    {
        if ((int) ($this->lite_max_tickets_override ?? 0) > 0) {
            return (int) $this->lite_max_tickets_override;
        }

        return self::globalLiteMouConfig()['max_tickets'];
    }

    public function totalActiveTicketQuota(?int $excludeHargaId = null): int
    {
        return (int) Harga::query()
            ->where('uid', $this->uid)
            ->where('status', 'active')
            ->when($excludeHargaId !== null, fn ($q) => $q->where('id', '!=', $excludeHargaId))
            ->sum('qty');
    }

    public function hasVerifiedFullMou(): bool
    {
        $agreement = Agreement::query()
            ->where('event_uid', $this->uid)
            ->where('status', Agreement::STATUS_COMPLETED)
            ->orderByRaw("CASE WHEN type = 'addendum' THEN 2 ELSE 1 END DESC")
            ->orderByDesc('version')
            ->first();

        return $agreement !== null
            && $agreement->signed_review_status === Agreement::SIGNED_REVIEW_VERIFIED
            && filled($agreement->signed_pdf_path)
            && Storage::disk('local')->exists($agreement->signed_pdf_path);
    }

    public function effectiveCashFeeConfig(): array
    {
        $mode = $this->cash_fee_mode;

        if ($mode === null) {
            $hasEventManualFee = (int) ($this->cash_fee_fixed ?? 0) > 0 || (float) ($this->cash_fee_percent ?? 0) > 0;
            $mode = $hasEventManualFee ? self::CASH_FEE_MODE_MANUAL : self::CASH_FEE_MODE_GLOBAL;
        }

        if ($mode === self::CASH_FEE_MODE_MANUAL) {
            return [
                'mode' => self::CASH_FEE_MODE_MANUAL,
                'fixed' => max(0, (int) ($this->cash_fee_fixed ?? 0)),
                'percent' => max(0.0, (float) ($this->cash_fee_percent ?? 0)),
            ];
        }

        $global = self::globalCashMasterConfig();

        return [
            'mode' => self::CASH_FEE_MODE_GLOBAL,
            'fixed' => $global['fixed'],
            'percent' => $global['percent'],
        ];
    }

    public static function globalCashMasterConfig(): array
    {
        try {
            if (! Schema::hasTable('landings') || ! Schema::hasColumn('landings', 'default_cash_fee_fixed')) {
                return ['active' => true, 'fixed' => 0, 'percent' => 0.0];
            }

            $landing = Landing::query()
                ->select(['default_cash_fee_fixed', 'default_cash_fee_percent', 'cash_payment_active'])
                ->first();

            return [
                'active' => $landing ? (bool) ($landing->cash_payment_active ?? true) : true,
                'fixed' => max(0, (int) ($landing->default_cash_fee_fixed ?? 0)),
                'percent' => max(0.0, (float) ($landing->default_cash_fee_percent ?? 0)),
            ];
        } catch (\Throwable) {
            return ['active' => true, 'fixed' => 0, 'percent' => 0.0];
        }
    }

    public function calculateCashFee(int $subtotal): int
    {
        $config = $this->effectiveCashFeeConfig();
        $fixed = $config['fixed'];
        $percent = $config['percent'];
        $percentAmount = $percent > 0 ? (int) round(($percent / 100) * $subtotal) : 0;

        return max(0, $fixed + $percentAmount);
    }

    public static function registrationModes(): array
    {
        return self::REGISTRATION_MODES;
    }

    public static function registrationModeOptions(): array
    {
        return [
            self::REGISTRATION_MODE_TICKETING => [
                'label' => 'Ticketing Biasa',
                'description' => 'Konser, festival, seminar, dan event umum.',
            ],
            self::REGISTRATION_MODE_INDIVIDUAL => [
                'label' => 'Pendaftaran Individu',
                'description' => 'Pendaftaran peserta per orang.',
            ],
            self::REGISTRATION_MODE_TEAM => [
                'label' => 'Pendaftaran Tim',
                'description' => 'Pendaftaran satu tim/kelompok.',
            ],
        ];
    }

    public static function normalizeRegistrationMode(?string $mode): string
    {
        return in_array($mode, self::REGISTRATION_MODES, true)
            ? $mode
            : self::REGISTRATION_MODE_TICKETING;
    }

    public static function registrationModeLabel(?string $mode): string
    {
        $mode = self::normalizeRegistrationMode($mode);

        return self::registrationModeOptions()[$mode]['label'];
    }

    public function getRegistrationModeAttribute($value): string
    {
        return self::normalizeRegistrationMode($value);
    }

    public function registrationModeLocked(): bool
    {
        return $this->hasRegistrationModeTicketCategories()
            || $this->hasRegistrationModeTransactions();
    }

    public function hasRegistrationModeTicketCategories(): bool
    {
        if ($this->relationLoaded('hargas')) {
            return $this->hargas->isNotEmpty();
        }

        return $this->hargas()->exists();
    }

    public function hasRegistrationModeTransactions(): bool
    {
        return $this->carts()
            ->withTrashed()
            ->exists();
    }

    /**
     * REG2 compatibility guard.
     *
     * Returns a user-facing rejection message when switching the event to the
     * requested registration mode is incompatible with the registration fields
     * currently stored for this event, or null when the change is allowed.
     *
     * The event and its registration fields are always read from the database
     * (authoritative), never from client state. Events without any field or
     * schemas without the event_registration_fields table are always allowed
     * to change, so partial test schemas remain safe.
     */
    public function registrationModeChangeViolation(string $requestedMode): ?string
    {
        if (! Schema::hasTable('event_registration_fields')) {
            return null;
        }

        $requestedMode = self::normalizeRegistrationMode($requestedMode);

        if ($requestedMode === $this->registration_mode) {
            return null;
        }

        if ($requestedMode === self::REGISTRATION_MODE_TICKETING) {
            if ($this->hasRegistrationFields()) {
                return 'hapus field pendaftaran terlebih dahulu sebelum mengubah event menjadi Ticketing Biasa.';
            }

            return null;
        }

        if ($requestedMode === self::REGISTRATION_MODE_INDIVIDUAL && $this->hasMemberScopeRegistrationField()) {
            return 'hapus/ubah field scope member terlebih dahulu.';
        }

        return null;
    }

    public function hasRegistrationFields(): bool
    {
        if ($this->relationLoaded('registrationFields')) {
            return $this->registrationFields->isNotEmpty();
        }

        return $this->registrationFields()->exists();
    }

    public function hasMemberScopeRegistrationField(): bool
    {
        if ($this->relationLoaded('registrationFields')) {
            return $this->registrationFields
                ->contains(fn (EventRegistrationField $field) => $field->scope === 'member');
        }

        return $this->registrationFields()
            ->where('scope', 'member')
            ->exists();
    }

    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id', 'id');
    }

    public function fasilitas()
    {
        return $this->belongsToMany(Fasilitas::class, 'event_fasilitas', 'event_uid', 'fasilitas_id', 'uid', 'id');
    }

    public function organizer()
    {
        return $this->hasOne(EventOrganizer::class, 'event_uid', 'uid');
    }

    public function bankAccount()
    {
        return $this->hasOne(EventBankAccount::class, 'event_uid', 'uid');
    }

    public function documents()
    {
        return $this->hasMany(EventDocument::class, 'event_uid', 'uid');
    }

    public function organizerLetter()
    {
        return $this->hasOne(EventDocument::class, 'event_uid', 'uid')
            ->where('document_type', EventDocument::TYPE_ORGANIZER_LETTER);
    }

    public function responsibleIdentityDocument()
    {
        return $this->hasOne(EventDocument::class, 'event_uid', 'uid')
            ->where('document_type', EventDocument::TYPE_RESPONSIBLE_IDENTITY);
    }

    public function agreements()
    {
        return $this->hasMany(Agreement::class, 'event_uid', 'uid');
    }

    public function currentMouAgreement()
    {
        return $this->hasOne(Agreement::class, 'event_uid', 'uid')
            ->where('type', Agreement::TYPE_MOU)
            ->where('version', 1);
    }

    public function latestCompletedAgreement(): ?Agreement
    {
        return $this->agreements()
            ->where('status', Agreement::STATUS_COMPLETED)
            ->orderByRaw("CASE WHEN type = 'addendum' THEN 2 ELSE 1 END DESC")
            ->orderByDesc('version')
            ->first();
    }

    public function activeAgreement(): ?Agreement
    {
        return $this->agreements()
            ->whereNotIn('status', [Agreement::STATUS_COMPLETED, Agreement::STATUS_CANCELLED, Agreement::STATUS_REJECTED])
            ->latest('id')
            ->first()
            ?? $this->latestCompletedAgreement();
    }

    public function harga()
    {
        return $this->hasOne(Harga::class, 'uid', 'uid')
            ->where('status', 'active')
            ->orderByRaw('CAST(harga AS UNSIGNED) ASC');
    }

    public function talents() // Ubah nama jadi plural (talents)
    {
        return $this->hasMany(Talent::class, 'uid', 'uid');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_uid', 'uid');
    }

    // Hapus method users() yang duplikat

    public function carts() // Ubah nama jadi plural (carts) dan ganti jadi hasMany
    {
        return $this->hasMany(Cart::class, 'event_uid', 'uid');
    }

    public function hargas()
    {
        return $this->hasMany(Harga::class, 'uid', 'uid');
    }

    public function registrationFields()
    {
        return $this->hasMany(EventRegistrationField::class, 'event_uid', 'uid')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function registrations()
    {
        return $this->hasMany(EventRegistration::class, 'event_uid', 'uid');
    }

    public function seats()
    {
        return $this->hasMany(EventSeat::class, 'event_uid', 'uid')
            ->orderBy('pos_y')
            ->orderBy('pos_x')
            ->orderBy('seat_number');
    }

    public function eventPaymentGateways()
    {
        return $this->hasMany(EventPaymentGateway::class);
    }

    public function paymentGateways()
    {
        return $this->belongsToMany(PaymentGateway::class, 'event_payment_gateways')
            ->withPivot(['id', 'is_active', 'fee_mode', 'fee_fixed', 'fee_percent'])
            ->withTimestamps();
    }
    // Hapus method harga_carts() dari sini. Relasinya agak aneh kalau Event langsung ke HargaCart tanpa lewat Cart.
}
