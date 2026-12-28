<?php

namespace App\Livewire\Dashboard;

use App\Jobs\sendEmailETransaksi;
use App\Jobs\sendEmailTrnsaksi;
use App\Models\Agreement;
use App\Models\Cart;
use App\Models\Cash;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventRegistrationField;
use App\Models\EventRegistrationMember;
use App\Models\EventSeat;
use App\Models\Harga;
use App\Models\Talent;
use App\Services\Agreements\AgreementPreviewService;
use App\Services\Agreements\AgreementSignedUploadService;
use App\Services\Agreements\AgreementVersioningService;
use App\Services\Reports\FinancialReportService;
use App\Services\Reports\FinancialSnapshotService;
use App\Services\Reports\SpreadsheetExportService;
use App\Services\SecureImageStorage;
use App\Services\Tickets\EventSeatMapService;
use App\Services\Tickets\GateTokenService;
use App\Services\Tickets\TicketReservationService;
use App\Support\ExportSanitizer;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class EventDetail extends Component
{
    use WithFileUploads;
    use WithPagination;

    private const BLOCKING_TRANSACTION_STATUSES = [
        Cart::STATUS_SUCCESS,
        Cart::STATUS_PENDING,
        Cart::STATUS_RESERVED,
        Cart::STATUS_PAYMENT_REVIEW,
        Cart::STATUS_UNPAID,
    ];

    private const LOCKED_QTY_STATUSES = [
        Cart::STATUS_SUCCESS,
        Cart::STATUS_RESERVED,
        Cart::STATUS_PENDING,
        Cart::STATUS_PAYMENT_REVIEW,
        Cart::STATUS_UNPAID,
    ];

    private const PARTICIPANT_STATUSES = [
        EventRegistration::STATUS_PENDING,
        EventRegistration::STATUS_SUCCESS,
        EventRegistration::STATUS_CANCELLED,
        EventRegistration::STATUS_EXPIRED,
    ];

    #[Layout('layouts.unified')]
    #[Locked]
    public $eventUid;

    public $activeTab = 'umum'; // umum, tiket, mou, transaksi

    public $searchTransaction = '';

    public $perPage = 10;

    public $showFullDescription = false;

    // Signed MOU upload (M9)
    public $signedMou;

    // Filters for Transactions
    public $filterPayment = 'all'; // all, cash, non-cash

    public $filterRange; // Format: "YYYY-MM-DD to YYYY-MM-DD"

    // Filters for Participants (REG5)
    public $searchParticipant = '';

    public $filterParticipantStatus = 'all'; // all, PENDING, SUCCESS, CANCELLED, EXPIRED

    public $perPageParticipant = 10;

    // For Participant Detail Modal
    public $selectedRegistrationUid;

    // For Add/Edit Ticket Modal
    public $newHarga = [
        'kategori' => '',
        'qty' => 0,
        'harga' => 0,
        'max_order_qty' => 5,
        'description' => '',
        'is_promo' => false,
        'promo_type' => 'persen',
        'promo_value' => null,
        'is_bundle' => false,
        'bundle_size' => 2,
        'bundle_normal_price' => null,
        'early_bird_enabled' => false,
        'early_bird_price' => null,
        'early_bird_quota' => null,
        'early_bird_ends_at' => null,
        'flash_sale_enabled' => false,
        'flash_sale_price' => null,
        'flash_sale_starts_at' => null,
        'flash_sale_ends_at' => null,
        'flash_sale_quota' => null,
    ];

    public $editingHargaId;

    public $editingHarga = [
        'kategori' => '',
        'qty' => 0,
        'harga' => 0,
        'max_order_qty' => 5,
        'description' => '',
        'is_promo' => false,
        'promo_type' => 'persen',
        'promo_value' => null,
        'is_bundle' => false,
        'bundle_size' => 2,
        'bundle_normal_price' => null,
        'early_bird_enabled' => false,
        'early_bird_price' => null,
        'early_bird_quota' => null,
        'early_bird_ends_at' => null,
        'flash_sale_enabled' => false,
        'flash_sale_price' => null,
        'flash_sale_starts_at' => null,
        'flash_sale_ends_at' => null,
        'flash_sale_quota' => null,
    ];

    public $registrationField = ['label' => '', 'type' => 'text', 'scope' => 'registration', 'is_required' => false, 'options' => ''];

    public $editingRegistrationFieldId;

    public $team_min_members;

    public $team_max_members;

    // For Delete Modal
    public $deletingHargaId;

    public $deletingTalentId;

    // For Transaction Detail Modal
    public $selectedTransactionId;

    // For Seat Info Modal (Sold / Reserved Seat Inspection)
    public ?int $inspectedSeatId = null;

    // For Resend Email Confirmation
    public $resendEmailUid;

    // For Add/Edit Talent
    public $editingTalentId;

    public $talentName;

    public $talentLink;

    public $talentImage;

    public $existingTalentImage;

    public string $seatSection = 'VIP';

    public ?int $seatHargaId = null;

    public string $seatRows = 'A,B,C';

    public string $seatsPerRow = '10';

    public ?string $deletingSeatSection = null;

    public ?string $editingSeatOriginalSection = null;

    public ?int $editingSeatHargaId = null;

    public string $editingSeatSectionName = '';

    public string $editingSeatRows = '';

    public string $editingSeatsPerRow = '';

    protected $queryString = [
        'activeTab' => ['except' => 'umum'],
        'perPage' => ['except' => 10],
        'searchTransaction' => ['except' => ''],
        'filterPayment' => ['except' => 'all'],
        'filterRange' => ['except' => null],
        'searchParticipant' => ['except' => ''],
        'filterParticipantStatus' => ['except' => 'all'],
        'perPageParticipant' => ['except' => 10],
    ];

    private function allowedPerPage(): array
    {
        return [10, 25, 50, 100];
    }

    private function allowedPaymentFilters(): array
    {
        return ['all', 'cash', 'non-cash'];
    }

    private function allowedTabs(): array
    {
        return ['umum', 'tiket', 'seat-map', 'mou', 'transaksi', 'form-pendaftaran', 'peserta'];
    }

    private function allowedParticipantStatuses(): array
    {
        return array_merge(['all'], self::PARTICIPANT_STATUSES);
    }

    private function participantsAvailable(): bool
    {
        $mode = $this->getEventData()->registration_mode;

        return in_array($mode, [Event::REGISTRATION_MODE_INDIVIDUAL, Event::REGISTRATION_MODE_TEAM], true);
    }

    private function sanitizeFilters(): void
    {
        $this->perPage = (int) $this->perPage;
        if (! in_array($this->perPage, $this->allowedPerPage(), true)) {
            $this->perPage = 10;
        }

        if (! in_array($this->filterPayment, $this->allowedPaymentFilters(), true)) {
            $this->filterPayment = 'all';
        }

        if (! in_array($this->activeTab, $this->allowedTabs(), true)) {
            $this->activeTab = 'umum';
        }

        if ($this->activeTab === 'form-pendaftaran' && ! $this->registrationFieldsAvailable()) {
            $this->activeTab = 'umum';
        }

        if ($this->activeTab === 'peserta' && ! $this->participantsAvailable()) {
            $this->activeTab = 'umum';
        }

        $this->searchTransaction = mb_substr(trim((string) $this->searchTransaction), 0, 100);

        $this->perPageParticipant = (int) $this->perPageParticipant;
        if (! in_array($this->perPageParticipant, $this->allowedPerPage(), true)) {
            $this->perPageParticipant = 10;
        }

        if (! in_array($this->filterParticipantStatus, $this->allowedParticipantStatuses(), true)) {
            $this->filterParticipantStatus = 'all';
        }

        $this->searchParticipant = mb_substr(trim((string) $this->searchParticipant), 0, 100);

        if ($this->filterRange !== null) {
            $this->filterRange = mb_substr(trim((string) $this->filterRange), 0, 32) ?: null;
        }

        if ($this->filterRange !== null && $this->normalizedDateRange() === null) {
            $this->filterRange = null;
            session()->flash('error', 'Filter tanggal tidak valid.');
        }
    }

    private function normalizedDateRange(): ?array
    {
        if (blank($this->filterRange)) {
            return null;
        }

        $dates = explode(' to ', (string) $this->filterRange);

        if (count($dates) > 2) {
            return null;
        }

        try {
            $start = Carbon::createFromFormat('Y-m-d', trim($dates[0]))->startOfDay();
            $end = isset($dates[1])
                ? Carbon::createFromFormat('Y-m-d', trim($dates[1]))->endOfDay()
                : $start->copy()->endOfDay();
        } catch (\Throwable) {
            return null;
        }

        if ($start->format('Y-m-d') !== trim($dates[0])) {
            return null;
        }

        if (isset($dates[1]) && $end->format('Y-m-d') !== trim($dates[1])) {
            return null;
        }

        if ($end->lt($start) || $start->diffInDays($end) > 366) {
            return null;
        }

        return [$start, $end];
    }

    public function mount($uid)
    {
        $this->eventUid = $uid;

        $event = $this->getEventData();
        $this->team_min_members = $event->team_min_members;
        $this->team_max_members = $event->team_max_members;
    }

    protected function getEventData()
    {
        $user = auth()->user();
        $isAdmin = $user->role === 'admin';
        $ownerId = ($user->role === 'staff') ? $user->parent_uid : $user->uid;

        $with = [];

        if ($this->activeTab === 'umum') {
            $with[] = 'talents';
        } elseif ($this->activeTab === 'tiket' || $this->activeTab === 'seat-map') {
            app(TicketReservationService::class)->releaseExpiredForEvent((string) $this->eventUid);
            $with['hargas'] = function ($query) {
                $query->withSum(['hargaCarts as sold_count' => function ($q) {
                    $q->whereHas('cart', function ($c) {
                        $c->where('status', 'SUCCESS');
                    });
                }], 'quantity');
            };
        }

        if (in_array($this->activeTab, ['form-pendaftaran', 'peserta'], true)
            || filled($this->selectedRegistrationUid)) {
            if (Schema::hasTable('event_registration_fields')) {
                $with[] = 'registrationFields';
            }
        }

        $query = Event::query()->where('uid', $this->eventUid);
        if ($with !== []) {
            $query->with($with);
        }

        if (! $isAdmin) {
            $query->where('user_uid', $ownerId);
        }

        return $query->firstOrFail();
    }

    protected function getMetricsData()
    {
        $this->sanitizeFilters();

        $query = Cart::query()
            ->where('carts.event_uid', $this->eventUid)
            ->where('carts.status', 'SUCCESS');
        $query = $this->applyFilters($query);

        $canUseSqlAggregation = DB::getDriverName() !== 'sqlite'
            || Schema::hasColumn('carts', 'gross_amount');

        if ($canUseSqlAggregation) {
            $snapshotService = app(FinancialSnapshotService::class);
            $lineSubquery = $snapshotService->cartLineSnapshotSubquery();
            $ownerRevenueExpr = $snapshotService->ownerRevenueSqlExpression('carts', 'line_snapshots');
            $taxExpr = $snapshotService->taxSnapshotSqlExpression('carts', 'line_snapshots');

            $row = $query
                ->leftJoinSub($lineSubquery, 'line_snapshots', function ($join) {
                    $join->on('line_snapshots.uid', '=', 'carts.uid');
                })
                ->selectRaw('COUNT(carts.id) as total_transactions')
                ->selectRaw('COALESCE(SUM(COALESCE(line_snapshots.total_quantity, 0)), 0) as total_tickets')
                ->selectRaw('COALESCE(SUM(COALESCE(line_snapshots.discount_total, 0)), 0) as total_discount')
                ->selectRaw('COALESCE(SUM('.$ownerRevenueExpr.'), 0) as total_revenue')
                ->selectRaw("COALESCE(SUM(CASE WHEN LOWER(COALESCE(carts.payment_type, '')) != 'cash' THEN (".$ownerRevenueExpr.') ELSE 0 END), 0) as online_revenue')
                ->selectRaw("COALESCE(SUM(CASE WHEN LOWER(COALESCE(carts.payment_type, '')) = 'cash' THEN (".$ownerRevenueExpr.') ELSE 0 END), 0) as cash_revenue')
                ->selectRaw('COALESCE(SUM('.$taxExpr.'), 0) as total_pajak')
                ->selectRaw("COALESCE(SUM(CASE WHEN LOWER(COALESCE(carts.payment_type, '')) != 'cash' THEN COALESCE(carts.internet_fee, 0) ELSE 0 END), 0) as total_internet_fee")
                ->selectRaw("COALESCE(SUM(CASE WHEN LOWER(COALESCE(carts.payment_type, '')) = 'cash' THEN COALESCE(carts.cash_fee_amount, 0) ELSE 0 END), 0) as total_cash_fee")
                ->selectRaw("COALESCE(SUM(CASE WHEN LOWER(COALESCE(carts.payment_type, '')) = 'cash' AND (carts.cash_fee_settled = 1 OR carts.cash_scan_allowed_at IS NOT NULL) THEN COALESCE(carts.cash_fee_amount, 0) ELSE 0 END), 0) as total_cash_fee_settled")
                ->selectRaw("COALESCE(SUM(CASE WHEN LOWER(COALESCE(carts.payment_type, '')) = 'cash' AND (carts.cash_fee_settled = 0 OR carts.cash_fee_settled IS NULL) AND carts.cash_scan_allowed_at IS NULL THEN COALESCE(carts.cash_fee_amount, 0) ELSE 0 END), 0) as total_cash_fee_unsettled")
                ->first();

            return [
                'total_transactions' => (int) ($row->total_transactions ?? 0),
                'total_revenue' => (int) ($row->total_revenue ?? 0),
                'online_revenue' => (int) ($row->online_revenue ?? 0),
                'cash_revenue' => (int) ($row->cash_revenue ?? 0),
                'total_tickets' => (int) ($row->total_tickets ?? 0),
                'total_pajak' => (int) ($row->total_pajak ?? 0),
                'total_internet_fee' => (int) ($row->total_internet_fee ?? 0),
                'total_cash_fee' => (int) ($row->total_cash_fee ?? 0),
                'total_cash_fee_settled' => (int) ($row->total_cash_fee_settled ?? 0),
                'total_cash_fee_unsettled' => (int) ($row->total_cash_fee_unsettled ?? 0),
                'total_discount' => (int) ($row->total_discount ?? 0),
            ];
        }

        $carts = (clone $query)->with('hargaCarts')->get();
        $totalTransactions = $carts->count();
        $snapshotTotals = app(FinancialSnapshotService::class)->collectionTotals($carts);
        $totalInternetFee = $carts->filter(fn ($c) => strtolower((string) $c->payment_type) !== 'cash')->sum('internet_fee');
        $totalCashFee = $carts->filter(fn ($c) => strtolower((string) $c->payment_type) === 'cash')->sum('cash_fee_amount');
        $totalCashFeeSettled = $carts->filter(fn ($c) => strtolower((string) $c->payment_type) === 'cash' && ((bool) $c->cash_fee_settled || $c->cash_scan_allowed_at !== null))->sum('cash_fee_amount');
        $totalCashFeeUnsettled = $carts->filter(fn ($c) => strtolower((string) $c->payment_type) === 'cash' && ! (bool) $c->cash_fee_settled && $c->cash_scan_allowed_at === null)->sum('cash_fee_amount');

        return [
            'total_transactions' => $totalTransactions,
            'total_revenue' => $snapshotTotals['owner_revenue'],
            'online_revenue' => $snapshotTotals['online_revenue'],
            'cash_revenue' => $snapshotTotals['cash_revenue'],
            'total_tickets' => $snapshotTotals['total_quantity'],
            'total_pajak' => $snapshotTotals['tax_total'],
            'total_internet_fee' => (int) $totalInternetFee,
            'total_cash_fee' => (int) $totalCashFee,
            'total_cash_fee_settled' => (int) $totalCashFeeSettled,
            'total_cash_fee_unsettled' => (int) $totalCashFeeUnsettled,
            'total_discount' => $snapshotTotals['discount_total'],
        ];
    }

    protected function authorizedTransactionQuery()
    {
        $user = auth()->user();
        $isAdmin = $user->role === 'admin';
        $ownerId = ($user->role === 'staff') ? $user->parent_uid : $user->uid;

        $eventQuery = Event::query()->where('uid', $this->eventUid);
        if (! $isAdmin) {
            $eventQuery->where('user_uid', $ownerId);
        }
        abort_unless($eventQuery->exists(), 404);

        return Cart::query()
            ->where('event_uid', $this->eventUid);
    }

    protected function authorizedParticipantQuery()
    {
        $this->getEventData();

        return EventRegistration::query()
            ->where('event_uid', $this->eventUid)
            ->with(['user', 'cart.paymentGateway', 'members']);
    }

    protected function applyFilters($query)
    {
        $dateRange = $this->normalizedDateRange();
        $hasGuestColumns = Schema::hasColumn('carts', 'ticket_holder_name')
            && Schema::hasColumn('carts', 'ticket_recipient_email');

        return $query->when($this->filterPayment !== 'all', function ($q) {
            if ($this->filterPayment === 'cash') {
                $q->whereRaw("LOWER(COALESCE(carts.payment_type, '')) = 'cash'");
            } else {
                $q->whereRaw("LOWER(COALESCE(carts.payment_type, '')) != 'cash'");
            }
        })
            ->when($dateRange, function ($q) use ($dateRange) {
                $q->whereBetween('carts.created_at', $dateRange);
            })
            ->when($this->searchTransaction, function ($q) use ($hasGuestColumns) {
                $q->where(function ($sub) use ($hasGuestColumns) {
                    $sub->where('carts.invoice', 'like', '%'.$this->searchTransaction.'%')
                        ->orWhere(function ($online) use ($hasGuestColumns) {
                            $online->whereRaw("LOWER(COALESCE(carts.payment_type, '')) != 'cash'")
                                ->where(function ($buyerQuery) use ($hasGuestColumns) {
                                    $buyerQuery->whereHas('users', function ($u) {
                                        $u->where(function ($userQuery) {
                                            $userQuery->where('name', 'like', '%'.$this->searchTransaction.'%')
                                                ->orWhere('email', 'like', '%'.$this->searchTransaction.'%');
                                        });
                                    });

                                    if ($hasGuestColumns) {
                                        $buyerQuery->orWhere('carts.ticket_holder_name', 'like', '%'.$this->searchTransaction.'%')
                                            ->orWhere('carts.ticket_recipient_email', 'like', '%'.$this->searchTransaction.'%');
                                    }
                                });
                        })
                        ->orWhere(function ($cashCart) {
                            $cashCart->whereRaw("LOWER(COALESCE(carts.payment_type, '')) = 'cash'")
                                ->whereHas('cashBuyer', function ($cash) {
                                    $cash->where(function ($cashQuery) {
                                        $cashQuery->where('name', 'like', '%'.$this->searchTransaction.'%')
                                            ->orWhere('email', 'like', '%'.$this->searchTransaction.'%');
                                    });
                                });
                        });
                });
            });
    }

    /**
     * Optimized query for exports (CSV/Print)
     * Avoids N+1 and minimizes object hydration
     */
    protected function getExportQuery()
    {
        $this->sanitizeFilters();
        $dateRange = $this->normalizedDateRange();
        $snapshots = app(FinancialSnapshotService::class);
        $hasGuestColumns = Schema::hasColumn('carts', 'ticket_holder_name')
            && Schema::hasColumn('carts', 'ticket_recipient_email');

        $onlineBuyerNameSql = $hasGuestColumns
            ? "COALESCE(NULLIF(carts.ticket_holder_name, ''), NULLIF(users.name, ''), 'Guest')"
            : "COALESCE(NULLIF(users.name, ''), 'Guest')";
        $onlineBuyerEmailSql = $hasGuestColumns
            ? "COALESCE(NULLIF(carts.ticket_recipient_email, ''), NULLIF(users.email, ''), '-')"
            : "COALESCE(NULLIF(users.email, ''), '-')";
        $fallbackUnitPriceSql = '(CASE WHEN (COALESCE(carts.gross_amount, 0) - COALESCE(carts.internet_fee, 0) - COALESCE(carts.pajak, 0)) > 0 THEN (COALESCE(carts.gross_amount, 0) - COALESCE(carts.internet_fee, 0) - COALESCE(carts.pajak, 0)) ELSE 0 END)';

        $query = DB::table('carts')
            ->leftJoin('users', 'users.uid', '=', 'carts.user_uid')
            ->leftJoin('cashes', function ($join) {
                $join->on('cashes.uid', '=', 'carts.uid')
                    ->whereNull('cashes.deleted_at');
            })
            ->leftJoin('harga_carts', function ($join) {
                $join->on('harga_carts.uid', '=', 'carts.uid')
                    ->whereNull('harga_carts.deleted_at');
            })
            ->leftJoinSub($snapshots->cartLineSnapshotSubquery(), 'line_snapshots', function ($join) {
                $join->on('line_snapshots.uid', '=', 'carts.uid');
            });

        $query
            ->select([
                'carts.created_at',
                'carts.uid as cart_uid',
                'carts.invoice',
                DB::raw("CASE WHEN LOWER(COALESCE(carts.payment_type, '')) = 'cash' THEN COALESCE(NULLIF(cashes.name, ''), 'Data Pembeli Tidak Ditemukan') ELSE $onlineBuyerNameSql END as buyer_name"),
                DB::raw("CASE WHEN LOWER(COALESCE(carts.payment_type, '')) = 'cash' THEN COALESCE(NULLIF(cashes.email, ''), '-') ELSE $onlineBuyerEmailSql END as buyer_email"),
                DB::raw("COALESCE(harga_carts.kategori_harga, 'Pendaftaran Event') as kategori_harga"),
                DB::raw('CASE WHEN harga_carts.id IS NULL THEN 1 ELSE COALESCE(harga_carts.quantity, 0) END as quantity'),
                DB::raw("CASE WHEN harga_carts.id IS NULL THEN $fallbackUnitPriceSql ELSE COALESCE(harga_carts.harga_ticket, 0) END as harga_ticket"),
                DB::raw('COALESCE(harga_carts.disc, 0) as disc'),
                'carts.payment_type',
                'carts.konfirmasi',
                'carts.scanned_at',
                'carts.pajak',
                'carts.internet_fee',
                'carts.gross_amount',
                DB::raw($snapshots->taxSnapshotSqlExpression().' as tax_snapshot'),
            ])
            ->where('carts.event_uid', $this->eventUid)
            ->where('carts.status', 'SUCCESS')
            ->whereNull('carts.deleted_at');

        // Apply same filters as UI
        if ($this->filterPayment !== 'all') {
            if ($this->filterPayment === 'cash') {
                $query->whereRaw("LOWER(COALESCE(carts.payment_type, '')) = 'cash'");
            } else {
                $query->whereRaw("LOWER(COALESCE(carts.payment_type, '')) != 'cash'");
            }
        }

        if ($dateRange) {
            $query->whereBetween('carts.created_at', $dateRange);
        }

        if ($this->searchTransaction) {
            $query->where(function ($q) use ($hasGuestColumns) {
                $q->where('carts.invoice', 'like', '%'.$this->searchTransaction.'%')
                    ->orWhere(function ($online) use ($hasGuestColumns) {
                        $online->whereRaw("LOWER(COALESCE(carts.payment_type, '')) != 'cash'")
                            ->where(function ($user) use ($hasGuestColumns) {
                                $user->where('users.name', 'like', '%'.$this->searchTransaction.'%')
                                    ->orWhere('users.email', 'like', '%'.$this->searchTransaction.'%');
                                if ($hasGuestColumns) {
                                    $user->orWhere('carts.ticket_holder_name', 'like', '%'.$this->searchTransaction.'%')
                                        ->orWhere('carts.ticket_recipient_email', 'like', '%'.$this->searchTransaction.'%');
                                }
                            });
                    })
                    ->orWhere(function ($cash) {
                        $cash->whereRaw("LOWER(COALESCE(carts.payment_type, '')) = 'cash'")
                            ->where(function ($cashBuyer) {
                                $cashBuyer->where('cashes.name', 'like', '%'.$this->searchTransaction.'%')
                                    ->orWhere('cashes.email', 'like', '%'.$this->searchTransaction.'%');
                            });
                    });
            });
        }

        return $query->orderBy('carts.created_at', 'desc');
    }

    protected function exportSnapshotTotalsFromRows($rows): array
    {
        $cartUids = $rows->pluck('cart_uid')->filter()->unique()->values();

        if ($cartUids->isEmpty()) {
            return [
                'ticket_total' => 0,
                'discount_total' => 0,
                'total_quantity' => 0,
                'tax_total' => 0,
                'owner_revenue' => 0,
                'online_revenue' => 0,
                'cash_revenue' => 0,
            ];
        }

        $carts = Cart::with('hargaCarts')
            ->whereIn('uid', $cartUids)
            ->get();

        return app(FinancialSnapshotService::class)->collectionTotals($carts);
    }

    public function exportParticipants()
    {
        $event = $this->getEventData();
        if ($event->registration_mode === Event::REGISTRATION_MODE_TICKETING) {
            session()->flash('error', 'Export peserta tidak tersedia untuk event ticketing.');

            return null;
        }

        $this->sanitizeFilters();

        $fileName = 'peserta-event-'.Str::slug($event->event).'-'.now()->format('YmdHis').'.csv';

        $headers = [
            'Content-type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=$fileName",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $regFields = $event->registrationFields
            ->where('scope', EventRegistrationField::SCOPE_REGISTRATION)
            ->sortBy([['sort_order', 'asc'], ['id', 'asc']])
            ->values();

        $callback = function () use ($event, $regFields) {
            $file = fopen('php://output', 'w');
            fwrite($file, "\xEF\xBB\xBF");
            fwrite($file, "sep=;\r\n");

            $headers = ['Registration UID', 'Tipe', 'Tim', 'Nama Akun Pendaftar', 'Email Akun', 'Invoice', 'Metode Pembayaran', 'Status Registration', 'Jumlah Anggota', 'Kapten', 'Tanggal Pendaftaran'];
            foreach ($regFields as $field) {
                $headers[] = $field->label;
            }
            fputcsv($file, ExportSanitizer::csvRow($headers), ';');

            $this->participantExportQuery($event)->latest('created_at')->each(function ($registration) use ($file, $regFields) {
                $regUser = $registration->user;
                $regCart = $registration->cart;
                $isTeam = $registration->registration_mode === Event::REGISTRATION_MODE_TEAM;
                $memberCount = $isTeam ? $registration->members->count() : null;

                $captain = $isTeam ? $registration->members->firstWhere('is_captain', true) : null;
                $captainLabel = null;
                if ($captain) {
                    $captainIndex = $registration->members->search(fn ($member) => $member->uid === $captain->uid);
                    $captainLabel = 'Anggota '.((int) $captainIndex + 1);
                }

                if (! $regCart) {
                    $paymentLabel = '';
                } elseif ($regCart->payment_type === 'cash') {
                    $paymentLabel = 'Cash';
                } elseif ($regCart->paymentGateway) {
                    $paymentLabel = $regCart->paymentGateway->payment;
                } elseif (filled($regCart->payment_type)) {
                    $paymentLabel = ucwords(str_replace('_', ' ', (string) $regCart->payment_type));
                } else {
                    $paymentLabel = '';
                }

                $answers = $registration->answers ?? [];
                $row = [
                    $registration->uid,
                    $isTeam ? 'Tim' : 'Individu',
                    $isTeam ? ($registration->team_name ?: '') : '',
                    $regUser?->name ?? '',
                    $regUser?->email ?? '',
                    $registration->invoice ?: '',
                    $paymentLabel,
                    $registration->status ?: 'PENDING',
                    $memberCount ?? '',
                    $captainLabel ?? '',
                    $registration->created_at?->format('d M Y, H:i') ?? '',
                ];

                foreach ($regFields as $field) {
                    $value = $answers[$field->id] ?? null;
                    $row[] = is_scalar($value) && filled($value) ? (string) $value : '';
                }

                fputcsv($file, ExportSanitizer::csvRow($row), ';');
            });

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportRoster()
    {
        $event = $this->getEventData();
        if ($event->registration_mode !== Event::REGISTRATION_MODE_TEAM) {
            session()->flash('error', 'Export roster hanya tersedia untuk event pendaftaran tim.');

            return null;
        }

        $this->sanitizeFilters();

        $fileName = 'roster-event-'.Str::slug($event->event).'-'.now()->format('YmdHis').'.csv';

        $headers = [
            'Content-type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=$fileName",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $memberFields = $event->registrationFields
            ->where('scope', EventRegistrationField::SCOPE_MEMBER)
            ->sortBy([['sort_order', 'asc'], ['id', 'asc']])
            ->values();

        $callback = function () use ($event, $memberFields) {
            $file = fopen('php://output', 'w');
            fwrite($file, "\xEF\xBB\xBF");
            fwrite($file, "sep=;\r\n");

            $headers = ['Registration UID', 'Nama Tim', 'Invoice', 'Status Registration', 'Urutan Anggota', 'Kapten'];
            foreach ($memberFields as $field) {
                $headers[] = $field->label;
            }
            fputcsv($file, ExportSanitizer::csvRow($headers), ';');

            $this->rosterExportQuery($event)->each(function ($member) use ($file, $memberFields) {
                $registration = $member->registration;
                $answers = $member->answers ?? [];

                $row = [
                    $registration?->uid ?? '',
                    $registration?->team_name ?: '',
                    $registration?->invoice ?: '',
                    $registration?->status ?: 'PENDING',
                    (int) $member->sort_order,
                    $member->is_captain ? 'Ya' : 'Tidak',
                ];

                foreach ($memberFields as $field) {
                    $value = $answers[$field->id] ?? null;
                    $row[] = is_scalar($value) && filled($value) ? (string) $value : '';
                }

                fputcsv($file, ExportSanitizer::csvRow($row), ';');
            });

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Shared participant filter/query logic used by the Peserta list (REG5),
     * exportParticipants and the exportRoster registration subquery.
     *
     * Scope is always the authoritative event uid passed in — never a value
     * supplied by the client.
     */
    protected function participantRegistrationQuery(string $eventUid)
    {
        $this->sanitizeFilters();

        return EventRegistration::query()
            ->where('event_registrations.event_uid', $eventUid)
            ->when($this->filterParticipantStatus !== 'all', fn ($query) => $query->where('event_registrations.status', $this->filterParticipantStatus))
            ->when($this->searchParticipant !== '', function ($query) {
                $query->where(function ($sub) {
                    $sub->where('event_registrations.uid', 'like', '%'.$this->searchParticipant.'%')
                        ->orWhere('event_registrations.invoice', 'like', '%'.$this->searchParticipant.'%')
                        ->orWhere('event_registrations.team_name', 'like', '%'.$this->searchParticipant.'%')
                        ->orWhereHas('user', function ($userQuery) {
                            $userQuery->where(fn ($inner) => $inner->where('users.name', 'like', '%'.$this->searchParticipant.'%')
                                ->orWhere('users.email', 'like', '%'.$this->searchParticipant.'%'));
                        });
                });
            });
    }

    protected function participantExportQuery(Event $event)
    {
        $this->sanitizeFilters();

        return $this->participantRegistrationQuery($event->uid)
            ->with(['user', 'cart.paymentGateway', 'members']);
    }

    protected function rosterExportQuery(Event $event)
    {
        $this->sanitizeFilters();

        return EventRegistrationMember::query()
            ->whereIn('registration_uid', $this->participantRegistrationQuery($event->uid)->select('event_registrations.uid'))
            ->with(['registration.user', 'registration.cart.paymentGateway'])
            ->orderBy('registration_uid')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function exportExcel()
    {
        $this->sanitizeFilters();

        $fileName = 'transaksi-event-'.Str::slug($this->getEventData()->event).'-'.now()->format('YmdHis').'.csv';

        $headers = [
            'Content-type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=$fileName",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $callback = function () {
            $file = fopen('php://output', 'w');
            fwrite($file, "\xEF\xBB\xBF");
            fwrite($file, "sep=;\r\n");
            $rows = $this->getExportQuery()->get();
            $exportTotals = $this->exportSnapshotTotalsFromRows($rows);
            $seenCartTaxes = [];

            // Header Row
            fputcsv($file, ['Tanggal', 'Invoice', 'Nama Pembeli', 'Email', 'Kategori Tiket', 'Qty', 'Harga Satuan', 'Diskon', 'Pajak Snapshot', 'Total Item Snapshot', 'Status Kehadiran', 'Status Verifikasi', 'Tanggal Verifikasi', 'Waktu Verifikasi'], ';');

            // Data Rows (Optimized with cursor)
            $rows->each(function ($row) use ($file, &$seenCartTaxes) {
                $lineTotal = ((int) $row->quantity * (int) $row->harga_ticket) - (int) ($row->disc ?? 0);
                $taxSnapshot = isset($seenCartTaxes[$row->cart_uid]) ? 0 : (int) ($row->tax_snapshot ?? 0);
                $seenCartTaxes[$row->cart_uid] = true;
                $scannedAt = filled($row->scanned_at) ? Carbon::parse($row->scanned_at) : null;
                $isVerified = $scannedAt !== null || (string) $row->konfirmasi === '1';

                fputcsv($file, ExportSanitizer::csvRow([
                    $row->created_at,
                    $row->invoice,
                    $row->buyer_name,
                    $row->buyer_email,
                    $row->kategori_harga,
                    (int) $row->quantity,
                    (int) $row->harga_ticket,
                    (int) ($row->disc ?? 0),
                    $taxSnapshot,
                    $lineTotal + $taxSnapshot,
                    $row->konfirmasi == '1' ? 'Hadir' : 'Belum Hadir',
                    $isVerified ? 'Terverifikasi' : 'Belum Diverifikasi',
                    $scannedAt ? $scannedAt->format('d M Y') : 'Tidak tersedia',
                    $scannedAt ? $scannedAt->format('H:i:s') : 'Tidak tersedia',
                ]), ';');
            });

            fputcsv($file, ExportSanitizer::csvRow(['', '', '', '', '', '', '', '', 'OMZET ONLINE', (int) ($exportTotals['online_revenue'] ?? 0), '', '', '', '']), ';');
            fputcsv($file, ExportSanitizer::csvRow(['', '', '', '', '', '', '', '', 'OMZET CASH', (int) ($exportTotals['cash_revenue'] ?? 0), '', '', '', '']), ';');
            fputcsv($file, ExportSanitizer::csvRow(['', '', '', '', '', '', '', '', 'TOTAL PAJAK SELURUH DATA', (int) $exportTotals['tax_total'], '', '', '', '']), ';');
            fputcsv($file, ExportSanitizer::csvRow(['', '', '', '', '', '', '', '', 'TOTAL OMZET SELURUH DATA', (int) $exportTotals['owner_revenue'], '', '', '', '']), ';');

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportXlsx()
    {
        $this->sanitizeFilters();

        $event = $this->getEventData();
        $rows = $this->getExportQuery()->get();
        $exportTotals = $this->exportSnapshotTotalsFromRows($rows);
        $sheets = app(FinancialReportService::class)->organizerEventTransactionSheets($event, $rows, $exportTotals);
        $fileName = 'transaksi-event-'.Str::slug($event->event).'-'.now()->format('YmdHis').'.xlsx';

        return app(SpreadsheetExportService::class)->downloadXlsx($fileName, $sheets);
    }

    public function setTab($tab)
    {
        $this->activeTab = $tab;
        $this->sanitizeFilters();
        $this->resetPage();
        $this->resetPage('pesertaPage');
    }

    public function openAddRegistrationFieldModal(): void
    {
        if (! $this->registrationFieldsAvailable()) {
            $this->addError('registrationField', 'Field pendaftaran tidak tersedia untuk event ticketing.');

            return;
        }

        $this->resetValidation();
        $this->editingRegistrationFieldId = null;
        $this->registrationField = ['label' => '', 'type' => 'text', 'scope' => 'registration', 'is_required' => false, 'options' => ''];
        $this->dispatch('open-modal', name: 'registration-field-modal');
    }

    public function editRegistrationField($id): void
    {
        $field = $this->authorizedRegistrationField($id);
        $this->editingRegistrationFieldId = $field->id;
        $this->registrationField = ['label' => $field->label, 'type' => $field->type, 'scope' => $field->scope, 'is_required' => $field->is_required, 'options' => implode("\n", $field->options ?? [])];
        $this->resetValidation();
        $this->dispatch('open-modal', name: 'registration-field-modal');
    }

    public function saveRegistrationField(): void
    {
        $event = $this->authorizedRegistrationEvent();
        if (! $event) {
            return;
        }
        $validated = $this->validate(['registrationField.label' => 'required|string|max:255', 'registrationField.type' => ['required', Rule::in(EventRegistrationField::types())], 'registrationField.scope' => ['required', Rule::in(EventRegistrationField::scopes())], 'registrationField.is_required' => 'boolean', 'registrationField.options' => 'nullable|string']);
        if ($event->registration_mode === Event::REGISTRATION_MODE_INDIVIDUAL && $validated['registrationField']['scope'] === 'member') {
            $this->addError('registrationField.scope', 'Scope member hanya tersedia untuk pendaftaran tim.');

            return;
        }
        $options = $this->normalizedRegistrationFieldOptions($validated['registrationField']['type'], $validated['registrationField']['options'] ?? '');
        if ($options === false) {
            return;
        }
        $data = ['label' => trim($validated['registrationField']['label']), 'type' => $validated['registrationField']['type'], 'scope' => $validated['registrationField']['scope'], 'is_required' => (bool) $validated['registrationField']['is_required'], 'options' => $options];
        if ($this->editingRegistrationFieldId) {
            $this->authorizedRegistrationField($this->editingRegistrationFieldId)->update($data);
        } else {
            $data['event_uid'] = $event->uid;
            $data['sort_order'] = (int) $event->registrationFields()->max('sort_order') + 1;
            EventRegistrationField::create($data);
        }
        $this->dispatch('close-modal', name: 'registration-field-modal');
        session()->flash('message', 'Field pendaftaran berhasil disimpan.');
    }

    public function deleteRegistrationField($id): void
    {
        DB::transaction(function () use ($id) {
            $field = $this->authorizedRegistrationField($id);
            $event = $this->authorizedRegistrationEvent();
            if (! $event) {
                return;
            }
            $field->delete();
            $this->reindexRegistrationFields($event);
        });
    }

    public function saveTeamSettings(): void
    {
        $event = $this->authorizedTeamSettingsEvent();
        if (! $event) {
            return;
        }

        $validated = $this->validate([
            'team_min_members' => 'required|integer|min:1',
            'team_max_members' => 'required|integer|min:1',
        ]);

        $min = (int) $validated['team_min_members'];
        $max = (int) $validated['team_max_members'];

        if ($max < $min) {
            $this->addError('team_max_members', 'Maksimum anggota tidak boleh lebih kecil dari minimum anggota.');

            return;
        }

        $event->update([
            'team_min_members' => $min,
            'team_max_members' => $max,
        ]);

        session()->flash('message', 'Pengaturan tim berhasil disimpan.');
    }

    public function moveRegistrationField($id, $direction): void
    {
        DB::transaction(function () use ($id, $direction) {
            $field = $this->authorizedRegistrationField($id);
            $event = $this->authorizedRegistrationEvent();
            if (! $event || ! in_array($direction, ['up', 'down'], true)) {
                return;
            }
            $fields = $event->registrationFields()->lockForUpdate()->get();
            $index = $fields->search(fn ($item) => $item->id === $field->id);
            $other = $fields->get($direction === 'up' ? $index - 1 : $index + 1);
            if ($other) {
                $fieldOrder = $field->sort_order;
                $field->update(['sort_order' => $other->sort_order]);
                $other->update(['sort_order' => $fieldOrder]);
            }
            $this->reindexRegistrationFields($event);
        });
    }

    /**
     * Upload / replace the tenant-signed MOU PDF while the Agreement is READY.
     */
    public function uploadSignedMou()
    {
        $this->getEventData();

        // Staff may view the event but never touch legal MOU documents (M9).
        if (strtolower((string) auth()->user()->role) !== 'penyewa') {
            abort(403, 'Hanya pemilik event yang dapat mengunggah dokumen MOU.');
        }

        $validated = $this->validate([
            'signedMou' => 'required|file|mimes:pdf|max:10240',
        ]);

        $event = $this->getEventData();
        $actor = auth()->user();

        try {
            $activeAgreement = $event->agreements()
                ->where('status', Agreement::STATUS_READY)
                ->orderByRaw("CASE WHEN type = 'addendum' THEN 2 ELSE 1 END DESC")
                ->orderByDesc('version')
                ->latest('id')
                ->first();

            $result = app(AgreementSignedUploadService::class)
                ->storeForEvent($event, $actor->uid, $validated['signedMou'], $activeAgreement?->uid);

            if (! $result['ok']) {
                session()->flash('error', $result['message'] ?? 'Upload dokumen bertanda tangan gagal.');
                $this->reset('signedMou');

                return;
            }
        } catch (\Throwable $e) {
            session()->flash('error', 'Upload dokumen bertanda tangan gagal: '.$e->getMessage());
            $this->reset('signedMou');

            return;
        }

        $this->reset('signedMou');
        $docType = $result['agreement']?->type === Agreement::TYPE_ADDENDUM ? 'Addendum' : 'MOU';
        session()->flash('message', "Dokumen {$docType} bertanda tangan berhasil diunggah dan sedang menunggu verifikasi admin.");
    }

    public function resetFilters()
    {
        $this->filterPayment = 'all';
        $this->filterRange = null;
        $this->searchTransaction = '';
        $this->resetPage();
    }

    public function resetParticipantFilters()
    {
        $this->searchParticipant = '';
        $this->filterParticipantStatus = 'all';
        $this->perPageParticipant = 10;
        $this->resetPage('pesertaPage');
    }

    public function toggleDescription()
    {
        $this->showFullDescription = ! $this->showFullDescription;
    }

    public function toggleTicketStatus($id)
    {
        $harga = $this->authorizedHarga($id);
        $harga->status = $harga->status === 'active' ? 'inactive' : 'active';
        $harga->save();
        session()->flash('message', 'Status tiket berhasil diperbarui.');
    }

    public function confirmDeleteTicket($id)
    {
        $harga = $this->authorizedHarga($id);
        $hasTransactions = $this->hargaHasTransactions($harga);

        if ($hasTransactions) {
            $this->dispatch('open-modal', name: 'forbidden-delete-modal');

            return;
        }

        $this->deletingHargaId = $id;
        $this->dispatch('open-modal', name: 'delete-ticket-modal');
    }

    public function deleteTicket()
    {
        if ($this->deletingHargaId) {
            $harga = $this->authorizedHarga($this->deletingHargaId);
            if ($this->hargaHasTransactions($harga)) {
                $this->dispatch('close-modal', name: 'delete-ticket-modal');
                $this->deletingHargaId = null;
                session()->flash('error', 'Tiket tidak dapat dihapus karena sudah memiliki transaksi.');

                return;
            }

            $harga->delete();
            $this->dispatch('close-modal', name: 'delete-ticket-modal');
            $this->deletingHargaId = null;
            session()->flash('message', 'Tiket berhasil dihapus.');
        }
    }

    public function openAddTicketModal()
    {
        $this->resetValidation();
        $this->newHarga = [
            'kategori' => '',
            'qty' => 0,
            'harga' => 0,
            'max_order_qty' => 5,
            'description' => '',
            'is_promo' => false,
            'promo_type' => 'persen',
            'promo_value' => null,
            'is_bundle' => false,
            'bundle_size' => 2,
            'bundle_normal_price' => null,
            'early_bird_enabled' => false,
            'early_bird_price' => null,
            'early_bird_quota' => null,
            'early_bird_ends_at' => null,
            'flash_sale_enabled' => false,
            'flash_sale_price' => null,
            'flash_sale_starts_at' => null,
            'flash_sale_ends_at' => null,
            'flash_sale_quota' => null,
        ];

        $this->dispatch('open-modal', name: 'add-ticket-modal');
    }

    public function addTicket()
    {
        $this->getEventData();

        $validated = $this->validate([
            'newHarga.kategori' => [
                'required',
                'string',
                'max:255',
                Rule::unique('hargas', 'kategori')
                    ->where(fn ($query) => $query->where('uid', $this->eventUid)),
            ],
            'newHarga.qty' => 'required|integer|min:0',
            'newHarga.harga' => 'required|integer|min:0',
            'newHarga.max_order_qty' => 'required|integer|min:1',
            'newHarga.description' => 'nullable|string|max:2000',
            'newHarga.is_promo' => 'nullable|boolean',
            'newHarga.promo_type' => 'nullable|in:rupiah,persen',
            'newHarga.promo_value' => 'nullable|integer|min:0',
            'newHarga.is_bundle' => 'nullable|boolean',
            'newHarga.bundle_size' => 'nullable|integer|min:1|max:50',
            'newHarga.bundle_normal_price' => 'nullable|integer|min:0',
            'newHarga.early_bird_enabled' => 'nullable|boolean',
            'newHarga.early_bird_price' => 'nullable|integer|min:0',
            'newHarga.early_bird_quota' => 'nullable|integer|min:1',
            'newHarga.early_bird_ends_at' => 'nullable|date',
            'newHarga.flash_sale_enabled' => 'nullable|boolean',
            'newHarga.flash_sale_price' => 'nullable|integer|min:0',
            'newHarga.flash_sale_starts_at' => 'nullable|date',
            'newHarga.flash_sale_ends_at' => 'nullable|date',
            'newHarga.flash_sale_quota' => 'nullable|integer|min:1',
        ], [
            'newHarga.kategori.unique' => 'Nama kategori tiket sudah digunakan pada event ini.',
        ]);

        $promoPayload = $this->resolveValidatedPromoPayload($this->newHarga, 'newHarga');
        if ($promoPayload === null) {
            return;
        }

        $campaignPayload = $this->resolveValidatedCampaignAndBundlePayload($this->newHarga, 'newHarga');
        if ($campaignPayload === null) {
            return;
        }

        $quotaError = $this->liteQuotaViolationMessage((int) $validated['newHarga']['qty']);
        if ($quotaError !== null) {
            $this->addError('newHarga.qty', $quotaError);
            session()->flash('error', $quotaError);

            return;
        }

        $attributes = [
            'uid' => $this->eventUid,
            'kategori' => $validated['newHarga']['kategori'],
            'qty' => (int) $validated['newHarga']['qty'],
            'harga' => (int) $validated['newHarga']['harga'],
            'status' => 'active',
            'max_order_qty' => (int) $validated['newHarga']['max_order_qty'],
            'description' => $validated['newHarga']['description'] ?? null,
        ];

        if (Schema::hasColumn('hargas', 'is_promo')) {
            $attributes = array_merge($attributes, $promoPayload);
        }

        if (Schema::hasColumn('hargas', 'is_bundle')) {
            $attributes = array_merge($attributes, $campaignPayload);
        }

        Harga::create($attributes);

        $this->dispatch('close-modal', name: 'add-ticket-modal');
        session()->flash('message', 'Tiket berhasil ditambahkan.');
    }

    public function editTicket($id)
    {
        $harga = $this->authorizedHarga($id);
        app(TicketReservationService::class)->releaseExpiredForEvent((string) $harga->uid);
        $harga->refresh();
        $this->resetValidation();
        $this->editingHargaId = $id;
        $this->editingHarga = [
            'kategori' => $harga->kategori,
            'qty' => $harga->qty,
            'harga' => $harga->harga,
            'max_order_qty' => $harga->maxOrderQty(),
            'description' => $harga->description,
            'is_promo' => (bool) ($harga->is_promo ?? false),
            'promo_type' => $harga->promo_type ?: 'persen',
            'promo_value' => $harga->promo_value,
            'is_bundle' => (bool) ($harga->is_bundle ?? false),
            'bundle_size' => max(2, (int) ($harga->bundle_size ?? 2)),
            'bundle_normal_price' => $harga->bundle_normal_price,
            'early_bird_enabled' => (bool) ($harga->early_bird_enabled ?? false),
            'early_bird_price' => $harga->early_bird_price,
            'early_bird_quota' => $harga->early_bird_quota,
            'early_bird_ends_at' => $harga->early_bird_ends_at?->timezone('Asia/Jakarta')->format('Y-m-d\TH:i'),
            'flash_sale_enabled' => (bool) ($harga->flash_sale_enabled ?? false),
            'flash_sale_price' => $harga->flash_sale_price,
            'flash_sale_starts_at' => $harga->flash_sale_starts_at?->timezone('Asia/Jakarta')->format('Y-m-d\TH:i'),
            'flash_sale_ends_at' => $harga->flash_sale_ends_at?->timezone('Asia/Jakarta')->format('Y-m-d\TH:i'),
            'flash_sale_quota' => $harga->flash_sale_quota,
        ];

        $this->dispatch('open-modal', name: 'edit-ticket-modal');
    }

    public function updateTicket()
    {
        $this->validate([
            'editingHarga.kategori' => 'required',
            'editingHarga.qty' => 'required|integer|min:0',
            'editingHarga.harga' => 'required|integer|min:0',
            'editingHarga.max_order_qty' => 'required|integer|min:1',
            'editingHarga.description' => 'nullable|string|max:2000',
            'editingHarga.is_promo' => 'nullable|boolean',
            'editingHarga.promo_type' => 'nullable|in:rupiah,persen',
            'editingHarga.promo_value' => 'nullable|integer|min:0',
            'editingHarga.is_bundle' => 'nullable|boolean',
            'editingHarga.bundle_size' => 'nullable|integer|min:1|max:50',
            'editingHarga.bundle_normal_price' => 'nullable|integer|min:0',
            'editingHarga.early_bird_enabled' => 'nullable|boolean',
            'editingHarga.early_bird_price' => 'nullable|integer|min:0',
            'editingHarga.early_bird_quota' => 'nullable|integer|min:1',
            'editingHarga.early_bird_ends_at' => 'nullable|date',
            'editingHarga.flash_sale_enabled' => 'nullable|boolean',
            'editingHarga.flash_sale_price' => 'nullable|integer|min:0',
            'editingHarga.flash_sale_starts_at' => 'nullable|date',
            'editingHarga.flash_sale_ends_at' => 'nullable|date',
            'editingHarga.flash_sale_quota' => 'nullable|integer|min:1',
        ]);

        $promoPayload = $this->resolveValidatedPromoPayload($this->editingHarga, 'editingHarga');
        if ($promoPayload === null) {
            return;
        }

        $campaignPayload = $this->resolveValidatedCampaignAndBundlePayload($this->editingHarga, 'editingHarga');
        if ($campaignPayload === null) {
            return;
        }

        $harga = $this->authorizedHarga($this->editingHargaId);
        app(TicketReservationService::class)->releaseExpiredForEvent((string) $harga->uid);
        $harga->refresh();
        $minimumQty = $this->minimumLockedQty($harga);
        if ((int) $this->editingHarga['qty'] < $minimumQty) {
            $this->addError('editingHarga.qty', 'Qty tiket tidak boleh lebih kecil dari jumlah tiket yang sudah terjual atau sedang dipesan.');
            session()->flash('error', 'Qty tiket tidak boleh lebih kecil dari jumlah tiket yang sudah terjual atau sedang dipesan.');

            return;
        }

        $quotaError = $this->liteQuotaViolationMessage((int) $this->editingHarga['qty'], $harga->id);
        if ($quotaError !== null) {
            $this->addError('editingHarga.qty', $quotaError);
            session()->flash('error', $quotaError);

            return;
        }

        $attributes = [
            'kategori' => $this->editingHarga['kategori'],
            'qty' => (int) $this->editingHarga['qty'],
            'harga' => (int) $this->editingHarga['harga'],
            'max_order_qty' => (int) $this->editingHarga['max_order_qty'],
            'description' => $this->editingHarga['description'] ?: null,
        ];

        if (Schema::hasColumn('hargas', 'is_promo')) {
            $attributes = array_merge($attributes, $promoPayload);
        }

        if (Schema::hasColumn('hargas', 'is_bundle')) {
            $attributes = array_merge($attributes, $campaignPayload);
        }

        $harga->update($attributes);

        $this->dispatch('close-modal', name: 'edit-ticket-modal');
        session()->flash('message', 'Data tiket berhasil diperbarui.');
    }

    public function acceptLiteAgreement(): void
    {
        $event = $this->getEventData();

        if (! $event->isLiteMou()) {
            session()->flash('error', 'Event ini menggunakan skema Full MoU.');

            return;
        }

        if (! Event::globalLiteMouConfig()['enabled']) {
            session()->flash('error', 'Skema MoU Ringan sedang dinonaktifkan. Silakan upgrade ke Full MoU.');

            return;
        }

        $event->update([
            'lite_agreement_accepted_at' => now(),
            'lite_agreement_accepted_by' => (string) auth()->user()->uid,
            'lite_agreement_ip' => request()->ip(),
        ]);

        session()->flash('message', 'Persetujuan digital MoU Ringan berhasil disimpan.');
    }

    public function upgradeToFullMou(): void
    {
        $event = $this->getEventData();

        if (! $event->isLiteMou()) {
            session()->flash('message', 'Event ini sudah berada pada skema Full MoU.');

            return;
        }

        $event->update([
            'mou_tier' => Event::MOU_TIER_FULL,
        ]);

        session()->flash('message', 'Event berhasil di-upgrade ke Full MoU tanpa membuat event baru. Penjualan kuota awal tetap berjalan; silakan lengkapi dokumen & Signed MoU PDF untuk membuka batas kuota.');
    }

    private function liteQuotaViolationMessage(int $newQty, ?int $excludeHargaId = null): ?string
    {
        $event = $this->getEventData();
        $projectedTotal = $event->totalActiveTicketQuota($excludeHargaId) + $newQty;
        $maxLite = $event->effectiveLiteMaxTickets();

        if ($event->isLiteMou() && $projectedTotal > $maxLite) {
            return "Total kuota tiket ({$projectedTotal}) melebihi batas Skema MoU Ringan ({$maxLite} tiket). Silakan Upgrade ke Full MoU atau hubungi Admin GoTik.";
        }

        if (! $event->isLiteMou()
            && $event->lite_agreement_accepted_at !== null
            && ! $event->hasVerifiedFullMou()
            && $projectedTotal > $maxLite) {
            return "Event sedang dalam proses Upgrade ke Full MoU. Penambahan kuota di atas {$maxLite} tiket baru dapat dilakukan setelah Signed MoU Full diverifikasi Admin.";
        }

        return null;
    }

    private function resolveValidatedPromoPayload(array $input, string $prefix): ?array
    {
        $isPromo = filter_var($input['is_promo'] ?? false, FILTER_VALIDATE_BOOLEAN);
        if (! $isPromo) {
            return [
                'is_promo' => false,
                'promo_type' => null,
                'promo_value' => null,
            ];
        }

        $basePrice = (int) ($input['harga'] ?? 0);
        if ($basePrice <= 0) {
            $this->addError($prefix.'.harga', 'Harga normal harus lebih dari 0 untuk mengaktifkan promo.');

            return null;
        }

        $promoType = strtolower((string) ($input['promo_type'] ?? ''));
        if (! in_array($promoType, [Harga::PROMO_TYPE_RUPIAH, Harga::PROMO_TYPE_PERSEN], true)) {
            $this->addError($prefix.'.promo_type', 'Jenis promo harus Rupiah atau Persen.');

            return null;
        }

        $promoValue = filter_var($input['promo_value'] ?? null, FILTER_VALIDATE_INT);
        if ($promoValue === false || $promoValue < 1) {
            $this->addError($prefix.'.promo_value', 'Nilai promo wajib diisi minimal 1.');

            return null;
        }

        if ($promoType === Harga::PROMO_TYPE_PERSEN && $promoValue > 99) {
            $this->addError($prefix.'.promo_value', 'Promo persen maksimal 99%.');

            return null;
        }

        if ($promoType === Harga::PROMO_TYPE_RUPIAH && $promoValue >= $basePrice) {
            $this->addError($prefix.'.promo_value', 'Potongan promo Rupiah harus lebih kecil dari harga normal.');

            return null;
        }

        return [
            'is_promo' => true,
            'promo_type' => $promoType,
            'promo_value' => $promoValue,
        ];
    }

    private function resolveValidatedCampaignAndBundlePayload(array $input, string $prefix): ?array
    {
        $basePrice = (int) ($input['harga'] ?? 0);

        $isPromo = filter_var($input['is_promo'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $isBundle = filter_var($input['is_bundle'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $earlyEnabled = filter_var($input['early_bird_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $flashEnabled = filter_var($input['flash_sale_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if (((int) $isPromo + (int) $earlyEnabled + (int) $flashEnabled) > 1) {
            $this->addError($prefix.'.promo_mode', 'Pilih hanya satu skema harga antara Harga Promo, Early Bird Otomatis, atau Flash Sale Berjadwal.');

            return null;
        }

        $bundleSize = 1;
        $bundleNormalPrice = null;

        if ($isBundle) {
            $bundleSize = (int) ($input['bundle_size'] ?? 0);
            if ($bundleSize < 2 || $bundleSize > 50) {
                $this->addError($prefix.'.bundle_size', 'Jumlah tiket per paket bundling minimal 2 dan maksimal 50.');

                return null;
            }

            $rawNormalPrice = $input['bundle_normal_price'] ?? null;
            if ($rawNormalPrice !== null && $rawNormalPrice !== '') {
                $bundleNormalPrice = (int) $rawNormalPrice;
                if ($bundleNormalPrice <= $basePrice) {
                    $this->addError($prefix.'.bundle_normal_price', 'Harga normal pembanding bundling harus lebih besar dari harga paket.');

                    return null;
                }
            }
        }

        $earlyPrice = null;
        $earlyQuota = null;
        $earlyEndsAt = null;

        if ($earlyEnabled) {
            if ($basePrice <= 0) {
                $this->addError($prefix.'.harga', 'Harga normal harus lebih dari 0 untuk Early Bird.');

                return null;
            }

            $earlyPrice = (int) ($input['early_bird_price'] ?? 0);
            if ($earlyPrice < 1 || $earlyPrice >= $basePrice) {
                $this->addError($prefix.'.early_bird_price', 'Harga Early Bird harus minimal Rp 1 dan lebih rendah dari harga normal.');

                return null;
            }

            $rawEarlyQuota = $input['early_bird_quota'] ?? null;
            if ($rawEarlyQuota !== null && $rawEarlyQuota !== '') {
                $earlyQuota = (int) $rawEarlyQuota;
                if ($earlyQuota < 1) {
                    $this->addError($prefix.'.early_bird_quota', 'Kuota Early Bird minimal 1 tiket.');

                    return null;
                }
            }

            $rawEarlyEndsAt = trim((string) ($input['early_bird_ends_at'] ?? ''));
            if ($rawEarlyEndsAt !== '') {
                try {
                    $earlyEndsAt = Carbon::parse($rawEarlyEndsAt, 'Asia/Jakarta');
                } catch (\Throwable) {
                    $this->addError($prefix.'.early_bird_ends_at', 'Format waktu selesai Early Bird tidak valid.');

                    return null;
                }
            }

            if ($earlyQuota === null && $earlyEndsAt === null) {
                $this->addError($prefix.'.early_bird_quota', 'Isi minimal kuota atau batas waktu agar Early Bird dapat berpindah otomatis.');

                return null;
            }
        }

        $flashPrice = null;
        $flashStartsAt = null;
        $flashEndsAt = null;
        $flashQuota = null;

        if ($flashEnabled) {
            if ($basePrice <= 0) {
                $this->addError($prefix.'.harga', 'Harga normal harus lebih dari 0 untuk Flash Sale.');

                return null;
            }

            $flashPrice = (int) ($input['flash_sale_price'] ?? 0);
            if ($flashPrice < 1 || $flashPrice >= $basePrice) {
                $this->addError($prefix.'.flash_sale_price', 'Harga Flash Sale harus minimal Rp 1 dan lebih rendah dari harga normal.');

                return null;
            }

            $rawStarts = trim((string) ($input['flash_sale_starts_at'] ?? ''));
            $rawEnds = trim((string) ($input['flash_sale_ends_at'] ?? ''));
            if ($rawStarts === '' || $rawEnds === '') {
                $this->addError($prefix.'.flash_sale_starts_at', 'Jadwal mulai dan selesai Flash Sale wajib diisi.');

                return null;
            }

            try {
                $flashStartsAt = Carbon::parse($rawStarts, 'Asia/Jakarta');
                $flashEndsAt = Carbon::parse($rawEnds, 'Asia/Jakarta');
            } catch (\Throwable) {
                $this->addError($prefix.'.flash_sale_starts_at', 'Format tanggal & waktu Flash Sale tidak valid.');

                return null;
            }

            if ($flashEndsAt->lte($flashStartsAt)) {
                $this->addError($prefix.'.flash_sale_ends_at', 'Waktu selesai Flash Sale harus setelah waktu mulai.');

                return null;
            }

            $rawFlashQuota = $input['flash_sale_quota'] ?? null;
            if ($rawFlashQuota !== null && $rawFlashQuota !== '') {
                $flashQuota = (int) $rawFlashQuota;
                if ($flashQuota < 1) {
                    $this->addError($prefix.'.flash_sale_quota', 'Kuota Flash Sale minimal 1 tiket.');

                    return null;
                }
            }
        }

        return [
            'is_bundle' => $isBundle,
            'bundle_size' => $bundleSize,
            'bundle_normal_price' => $bundleNormalPrice,
            'early_bird_enabled' => $earlyEnabled,
            'early_bird_price' => $earlyPrice,
            'early_bird_quota' => $earlyQuota,
            'early_bird_ends_at' => $earlyEndsAt,
            'flash_sale_enabled' => $flashEnabled,
            'flash_sale_price' => $flashPrice,
            'flash_sale_starts_at' => $flashStartsAt,
            'flash_sale_ends_at' => $flashEndsAt,
            'flash_sale_quota' => $flashQuota,
        ];
    }

    public function showTransactionDetail($uid)
    {
        $exists = $this->authorizedTransactionQuery()
            ->where('uid', $uid)
            ->where('status', 'SUCCESS')
            ->exists();

        if (! $exists) {
            $this->selectedTransactionId = null;
            session()->flash('error', 'Transaksi tidak ditemukan atau bukan milik event ini.');

            return;
        }

        $this->selectedTransactionId = $uid;
        $this->dispatch('open-modal', name: 'transaction-detail-modal');
    }

    public function showParticipantDetail($uid)
    {
        $exists = $this->authorizedParticipantQuery()
            ->where('uid', $uid)
            ->exists();

        if (! $exists) {
            $this->selectedRegistrationUid = null;
            session()->flash('error', 'Pendaftaran tidak ditemukan atau bukan milik event ini.');

            return;
        }

        $this->selectedRegistrationUid = $uid;
        $this->dispatch('open-modal', name: 'participant-detail-modal');
    }

    public function updated($propertyName)
    {
        if (in_array($propertyName, ['filterPayment', 'filterRange', 'searchTransaction', 'perPage', 'activeTab'])) {
            $this->sanitizeFilters();
            $this->resetPage();
        }

        if (in_array($propertyName, ['searchParticipant', 'filterParticipantStatus', 'perPageParticipant'])) {
            $this->sanitizeFilters();
            $this->resetPage('pesertaPage');
        }
    }

    public function render()
    {
        $this->sanitizeFilters();

        $event = $this->getEventData();
        $metrics = $this->activeTab === 'transaksi'
            ? $this->getMetricsData()
            : [
                'total_transactions' => 0,
                'total_revenue' => 0,
                'online_revenue' => 0,
                'cash_revenue' => 0,
                'total_tickets' => 0,
                'total_pajak' => 0,
                'total_internet_fee' => 0,
                'total_cash_fee' => 0,
                'total_cash_fee_settled' => 0,
                'total_cash_fee_unsettled' => 0,
                'total_discount' => 0,
            ];

        $transactions = [];
        if ($this->activeTab === 'transaksi') {
            $transactions = $this->authorizedTransactionQuery()
                ->with(['users', 'cashBuyer', 'hargaCarts.masterHarga'])
                ->withSum(['hargaCarts as total_qty' => function ($q) {
                    $q->whereNull('deleted_at');
                }], 'quantity')
                ->where('status', 'SUCCESS');

            $transactions = $this->applyFilters($transactions)
                ->orderBy('created_at', 'desc')
                ->paginate($this->perPage);
        }

        $participants = [];
        if ($this->activeTab === 'peserta') {
            $participants = $this->participantRegistrationQuery($event->uid)
                ->with(['user', 'cart.paymentGateway', 'members'])
                ->latest('created_at')
                ->paginate($this->perPageParticipant, ['*'], 'pesertaPage');
        }

        $mouPreview = null;
        $addendumPreview = null;
        $mouAgreement = null;
        $activeAgreement = null;
        $agreementsHistory = [];
        $mouUnsignedAvailable = false;
        $mouSignedAvailable = false;
        $mouUploadAvailable = false;
        $mouSignedReviewStatus = null;
        $mouSignedAwaitingReview = false;
        $mouSignedRejected = false;
        $mouCompleted = false;

        if ($this->activeTab === 'mou') {
            $hasAgreementsTable = Schema::hasTable('agreements');

            $agreementsHistory = $hasAgreementsTable
                ? $event->agreements()
                    ->orderByRaw("CASE WHEN type = 'mou' THEN 1 ELSE 2 END ASC")
                    ->orderBy('version', 'asc')
                    ->get()
                : collect();

            $activeAgreement = $hasAgreementsTable
                ? ($event->agreements()
                    ->whereNotIn('status', [Agreement::STATUS_COMPLETED, Agreement::STATUS_CANCELLED])
                    ->latest('id')
                    ->first()
                    ?? $event->latestCompletedAgreement()
                    ?? $event->currentMouAgreement)
                : null;

            $mouAgreement = $activeAgreement ?? $event->currentMouAgreement;

            if ($activeAgreement?->isAddendum() && $activeAgreement->isDraft()) {
                $addendumPreview = app(AgreementVersioningService::class)
                    ->buildAddendumPreview($event, $activeAgreement);
            } else {
                $mouPreview = app(AgreementPreviewService::class)->buildForEvent($event);
            }

            $mouUnsignedAvailable = $mouAgreement !== null
                && ($mouAgreement->isReady() || $mouAgreement->isCompleted())
                && filled($mouAgreement->unsigned_pdf_path);
            $mouSignedReviewStatus = $mouAgreement?->signed_review_status;
            $mouSignedAvailable = $mouAgreement !== null
                && ($mouAgreement->isReady() || $mouAgreement->isCompleted())
                && filled($mouAgreement->signed_pdf_path);
            $mouUploadAvailable = $mouAgreement !== null
                && $mouAgreement->isReady();
            $mouSignedAwaitingReview = $mouAgreement !== null
                && $mouAgreement->isReady()
                && $mouSignedAvailable
                && in_array($mouSignedReviewStatus, [null, Agreement::SIGNED_REVIEW_PENDING], true);
            $mouSignedRejected = $mouAgreement !== null
                && $mouAgreement->isReady()
                && $mouSignedReviewStatus === Agreement::SIGNED_REVIEW_REJECTED;
            $mouCompleted = $mouAgreement !== null
                && $mouAgreement->isCompleted();
        }

        $selectedTransaction = null;
        $discount = 0;
        $voucherCode = null;

        if ($this->selectedTransactionId) {
            $selectedTransaction = $this->authorizedTransactionQuery()
                ->with(['users', 'cashBuyer', 'hargaCarts.masterHarga'])
                ->where('uid', $this->selectedTransactionId)
                ->where('status', 'SUCCESS')
                ->first();

            if ($selectedTransaction) {
                $hargaCartWithVoucher = $selectedTransaction->hargaCarts->whereNotNull('voucher')->first();
                if ($hargaCartWithVoucher) {
                    $voucherCode = $hargaCartWithVoucher->voucher;
                }
                $discount = $selectedTransaction->hargaCarts->sum(fn ($i) => (int) ($i->disc ?? 0));
            }
        }

        $selectedRegistration = null;
        if ($this->selectedRegistrationUid) {
            $selectedRegistration = $this->authorizedParticipantQuery()
                ->where('uid', $this->selectedRegistrationUid)
                ->first();
        }

        $seatHargaOptions = collect();
        $seatSections = collect();
        $seatMapToggleLocked = false;
        $inspectedSeat = null;
        if ($this->activeTab === 'seat-map') {
            $seatHargaOptions = $event->hargas->sortBy('harga')->values();
            if ($this->seatHargaId === null && $seatHargaOptions->isNotEmpty()) {
                $this->seatHargaId = (int) $seatHargaOptions->first()->id;
            }
            if (Schema::hasTable('event_seats')) {
                $seatSections = $event->seats()
                    ->with(['harga', 'cart.users', 'cart.cashBuyer'])
                    ->get()
                    ->groupBy('section');
                $seatMapToggleLocked = (bool) ($event->seat_map_enabled ?? false)
                    && app(EventSeatMapService::class)->hasLockedSeatTransactions($event);
            }
        }

        if ($this->inspectedSeatId !== null && Schema::hasTable('event_seats')) {
            $inspectedSeat = EventSeat::query()
                ->with(['harga', 'cart.users', 'cart.cashBuyer'])
                ->where('event_uid', $event->uid)
                ->whereKey($this->inspectedSeatId)
                ->first();
        }

        return view('livewire.dashboard.event-detail', [
            'event' => $event,
            'metrics' => $metrics,
            'transactions' => $transactions,
            'selectedTransaction' => $selectedTransaction,
            'participants' => $participants,
            'selectedRegistration' => $selectedRegistration,
            'discount' => $discount,
            'voucherCode' => $voucherCode,
            'mouPreview' => $mouPreview,
            'addendumPreview' => $addendumPreview,
            'agreementsHistory' => $agreementsHistory,
            'activeAgreement' => $activeAgreement,
            'mouAgreement' => $mouAgreement,
            'mouUnsignedAvailable' => $mouUnsignedAvailable,
            'mouSignedAvailable' => $mouSignedAvailable,
            'mouUploadAvailable' => $mouUploadAvailable,
            'mouSignedReviewStatus' => $mouSignedReviewStatus,
            'mouSignedAwaitingReview' => $mouSignedAwaitingReview,
            'mouSignedRejected' => $mouSignedRejected,
            'mouCompleted' => $mouCompleted,
            'seatHargaOptions' => $seatHargaOptions,
            'seatSections' => $seatSections,
            'seatMapToggleLocked' => $seatMapToggleLocked,
            'inspectedSeat' => $inspectedSeat,
            'ticketTourSteps' => $this->activeTab === 'tiket' && auth()->user()?->role === 'penyewa'
                ? $this->ticketTourSteps()
                : [],
            'transactionTourSteps' => $this->activeTab === 'transaksi' && auth()->user()?->role === 'penyewa'
                ? $this->transactionTourSteps()
                : [],
        ]);
    }

    private function ticketTourSteps(): array
    {
        return [
            [
                'target' => '[data-tour="ticket-tab"]',
                'title' => 'Manajemen Tiket',
                'description' => 'Tiket untuk event ini dikelola dari tab Manajemen Tiket.',
                'placement' => 'bottom',
            ],
            [
                'target' => '[data-tour="ticket-list"]',
                'title' => 'Daftar Tiket',
                'description' => 'Tabel ini menampilkan kategori, stok, tiket terjual, harga, dan status. Status tiket dapat diaktifkan atau dinonaktifkan dari tabel ini.',
                'placement' => 'top',
            ],
            [
                'target' => '[data-tour="ticket-add"]',
                'title' => 'Tambah Tiket',
                'description' => 'Gunakan tombol ini untuk membuka form kategori, qty atau stok, dan harga tiket.',
                'placement' => 'bottom',
            ],
        ];
    }

    private function transactionTourSteps(): array
    {
        return [
            [
                'target' => '[data-tour="transaction-tab"]',
                'title' => 'Tab Transaksi',
                'description' => 'Kelola dan pantau transaksi event dari tab ini.',
                'placement' => 'bottom',
            ],
            [
                'target' => '[data-tour="transaction-filters"]',
                'title' => 'Filter dan Pencarian',
                'description' => 'Gunakan pencarian dan filter untuk menemukan transaksi berdasarkan invoice, pembeli, metode pembayaran, atau periode.',
                'placement' => 'bottom',
            ],
            [
                'target' => '[data-tour="transaction-list"]',
                'title' => 'Daftar Transaksi',
                'description' => 'Daftar ini menampilkan transaksi event yang tersedia pada halaman ini. Buka detail transaksi untuk melihat informasi pembeli dan tiket.',
                'placement' => 'top',
            ],
            [
                'target' => '[data-tour="transaction-list"]',
                'title' => 'Flow Scanner dan Verifikasi',
                'description' => 'Setelah tiket siap digunakan, petugas melakukan check-in melalui aplikasi scanner. QR/barcode dibaca terlebih dahulu, data tiket ditampilkan, lalu petugas menekan Verifikasi untuk menyelesaikan check-in. Hasil verifikasi kemudian tercatat pada transaksi/laporan.',
                'placement' => 'top',
            ],
            [
                'target' => '[data-tour="transaction-export"]',
                'title' => 'Export Laporan',
                'description' => 'Export mengikuti filter transaksi yang sedang aktif dan dapat digunakan untuk kebutuhan laporan event. Data verifikasi tiket ikut tersedia pada laporan sesuai data transaksi.',
                'placement' => 'top',
            ],
        ];
    }

    public function confirmResendEmail($uid)
    {
        $this->resendEmailUid = $uid;
        $this->dispatch('open-modal', name: 'resend-email-modal');
    }

    /**
     * Resend the ticket barcode email to the buyer
     */
    public function resendEmail()
    {
        $uid = $this->resendEmailUid;
        if (! $uid) {
            return;
        }

        $cart = $this->authorizedTransactionQuery()
            ->with(['users', 'cashBuyer'])
            ->where('uid', $uid)
            ->first();
        if (! $cart) {
            session()->flash('error', 'Transaksi tidak ditemukan atau bukan milik event ini.');

            return;
        }

        if ($cart->status !== 'SUCCESS') {
            session()->flash('error', 'Email hanya dapat dikirim ulang untuk transaksi yang sukses.');

            return;
        }

        if ($cart->scanned_at || (string) $cart->konfirmasi === '1') {
            session()->flash('error', 'Tiket sudah digunakan dan tidak dapat dikirim ulang.');

            return;
        }

        try {
            if ($cart->payment_type === 'cash') {
                $cash = $cart->cashBuyer;
                if ($cash) {
                    if (! filter_var($cash->email, FILTER_VALIDATE_EMAIL)) {
                        session()->flash('error', 'Email pembeli cash tidak valid atau kosong.');

                        return;
                    }

                    dispatch(new sendEmailTrnsaksi($cash->email, $cash->name, $cart->uid, true));
                } else {
                    session()->flash('error', 'Data pembeli tunai tidak ditemukan.');

                    return;
                }
            } else {
                $user = $cart->users;
                if ($user || $cart->isGuest()) {
                    if (! sendEmailETransaksi::resolveRecipient($user, $cart)) {
                        session()->flash('error', 'Email penerima tiket tidak valid atau kosong.');

                        return;
                    }

                    app(GateTokenService::class)->ensureTicketAccessReady($cart);
                    $cart->refresh();
                    dispatch(new sendEmailETransaksi($user, $cart, true));
                } else {
                    session()->flash('error', 'Data pembeli tidak ditemukan.');

                    return;
                }
            }

            $this->dispatch('close-modal', name: 'resend-email-modal');
            $this->resendEmailUid = null;
            session()->flash('message', 'Email barcode telah dijadwalkan untuk dikirim.');
        } catch (\Exception $e) {
            session()->flash('error', 'Gagal mengirim email: '.$e->getMessage());
        }
    }

    public function addTalent()
    {
        $this->getEventData();

        if ($this->editingTalentId) {
            return $this->updateTalent();
        }

        $this->validate([
            'talentName' => 'required|string|max:255',
            'talentImage' => SecureImageStorage::rules(true),
            'talentLink' => 'nullable|url',
        ]);

        $imageName = app(SecureImageStorage::class)->storeBasename($this->talentImage, 'talent');

        $talent = Talent::create([
            'uid' => $this->eventUid,
            'talent' => $this->talentName,
            'gambar' => $imageName,
            'link' => $this->talentLink,
        ]);

        $this->reset(['talentName', 'talentLink', 'talentImage', 'editingTalentId', 'existingTalentImage']);
        $this->dispatch('close-modal', name: 'add-talent-modal');

        session()->flash('success', 'Talent berhasil ditambahkan!');
    }

    public function openAddTalentModal()
    {
        $this->reset(['talentName', 'talentLink', 'talentImage', 'editingTalentId', 'existingTalentImage']);
        $this->dispatch('open-modal', name: 'add-talent-modal');
    }

    public function editTalent($id)
    {
        $this->reset(['talentName', 'talentLink', 'talentImage', 'editingTalentId', 'existingTalentImage']);
        $this->editingTalentId = $id; // Set this first to show loading state if needed

        $talent = $this->authorizedTalent($id);
        $this->talentName = $talent->talent;
        $this->talentLink = $talent->link;
        $this->existingTalentImage = $talent->gambar;

        $this->dispatch('open-modal', name: 'add-talent-modal');
    }

    public function updateTalent()
    {
        $this->validate([
            'talentName' => 'required|string|max:255',
            'talentImage' => SecureImageStorage::rules(),
            'talentLink' => 'nullable|url',
        ]);

        $talent = $this->authorizedTalent($this->editingTalentId);

        $data = [
            'talent' => $this->talentName,
            'link' => $this->talentLink,
        ];

        $oldImage = null;
        if ($this->talentImage) {
            $oldImage = $talent->gambar;
            $data['gambar'] = app(SecureImageStorage::class)
                ->storeBasename($this->talentImage, 'talent');
        }

        $talent->update($data);
        app(SecureImageStorage::class)->delete('talent', $oldImage);

        $this->reset(['talentName', 'talentLink', 'talentImage', 'editingTalentId', 'existingTalentImage']);
        $this->dispatch('close-modal', name: 'add-talent-modal');

        session()->flash('success', 'Talent berhasil diperbarui!');
    }

    public function confirmDeleteTalent($id)
    {
        $this->authorizedTalent($id);
        $this->deletingTalentId = $id;
        $this->dispatch('open-modal', name: 'delete-talent-modal');
    }

    public function deleteTalent()
    {
        $talent = $this->authorizedTalent($this->deletingTalentId);

        app(SecureImageStorage::class)->delete('talent', $talent->gambar);
        $talent->delete();
        $this->dispatch('close-modal', name: 'delete-talent-modal');
        $this->deletingTalentId = null;
        session()->flash('success', 'Talent berhasil dihapus!');
    }

    private function authorizedHarga($id): Harga
    {
        $this->getEventData();

        return Harga::where('id', $id)
            ->where('uid', $this->eventUid)
            ->firstOrFail();
    }

    private function registrationFieldsAvailable(): bool
    {
        return $this->getEventData()->registration_mode !== Event::REGISTRATION_MODE_TICKETING;
    }

    private function authorizedRegistrationEvent(): ?Event
    {
        $event = $this->getEventData();
        if ($event->registration_mode === Event::REGISTRATION_MODE_TICKETING) {
            $this->addError('registrationField', 'Field pendaftaran tidak tersedia untuk event ticketing.');

            return null;
        }

        return $event;
    }

    private function authorizedTeamSettingsEvent(): ?Event
    {
        $event = $this->getEventData();
        if ($event->registration_mode !== Event::REGISTRATION_MODE_TEAM) {
            $this->addError('team_min_members', 'Pengaturan tim hanya tersedia untuk event pendaftaran tim.');

            return null;
        }

        return $event;
    }

    private function authorizedRegistrationField($id): EventRegistrationField
    {
        $event = $this->authorizedRegistrationEvent();
        if (! $event) {
            abort(403);
        }

        return EventRegistrationField::where('id', $id)->where('event_uid', $event->uid)->firstOrFail();
    }

    private function normalizedRegistrationFieldOptions(string $type, string $options): array|false|null
    {
        if ($type !== 'select') {
            return null;
        }
        $normalized = array_values(array_unique(array_filter(array_map('trim', preg_split('/\R/', $options)))));
        if (count($normalized) < 2) {
            $this->addError('registrationField.options', 'Pilihan select minimal dua opsi.');

            return false;
        }
        if (count($normalized) > 50 || collect($normalized)->contains(fn ($option) => mb_strlen($option) > 100)) {
            $this->addError('registrationField.options', 'Pilihan select tidak valid.');

            return false;
        }

        return $normalized;
    }

    private function reindexRegistrationFields(Event $event): void
    {
        $event->registrationFields()->lockForUpdate()->get()->values()->each(fn ($field, $index) => $field->update(['sort_order' => $index + 1]));
    }

    private function authorizedTalent($id): Talent
    {
        $this->getEventData();

        return Talent::where('id', $id)
            ->where('uid', $this->eventUid)
            ->firstOrFail();
    }

    private function hargaHasTransactions(Harga $harga): bool
    {
        return $harga->hargaCarts()
            ->whereHas('cart', fn ($query) => $query->whereIn('status', self::BLOCKING_TRANSACTION_STATUSES))
            ->exists();
    }

    private function minimumLockedQty(Harga $harga): int
    {
        $cartQuantity = (int) $harga->hargaCarts()
            ->whereHas('cart', function ($query) {
                $query->whereIn('status', self::LOCKED_QTY_STATUSES)
                    ->where(function ($activeQuery) {
                        $activeQuery->whereNotIn('status', Cart::ACTIVE_RESERVATION_STATUSES)
                            ->orWhereNull('expires_at')
                            ->orWhere('expires_at', '>', now());
                    });
            })
            ->sum('quantity');

        return max((int) $harga->sold_qty + (int) $harga->reserved_qty, $cartQuantity);
    }

    public function toggleSeatMapEnabled(): void
    {
        $event = $this->getEventData();

        if (! Schema::hasColumn('events', 'seat_map_enabled')) {
            session()->flash('error', 'Skema denah kursi belum dimigrasi.');

            return;
        }

        $currentState = (bool) ($event->seat_map_enabled ?? false);
        $nextState = ! $currentState;

        if (! $nextState && app(EventSeatMapService::class)->hasLockedSeatTransactions($event)) {
            session()->flash(
                'error',
                'Denah kursi tidak dapat dinonaktifkan kembali ke tiket biasa karena sudah ada transaksi pada kategori denah kursi.'
            );

            return;
        }

        $event->update(['seat_map_enabled' => $nextState]);

        session()->flash(
            'message',
            $nextState
                ? 'Denah kursi interaktif diaktifkan untuk event ini.'
                : 'Denah kursi interaktif dinonaktifkan (kembali ke mode pilih jumlah tiket).'
        );
    }

    public function generateSeatMapSection(EventSeatMapService $seatMapService): void
    {
        $event = $this->getEventData();

        if (! Schema::hasTable('event_seats')) {
            session()->flash('error', 'Tabel denah kursi belum tersedia.');

            return;
        }

        $validated = $this->validate([
            'seatHargaId' => ['required', 'integer'],
            'seatSection' => ['required', 'string', 'max:64'],
            'seatRows' => ['required', 'string', 'max:255'],
            'seatsPerRow' => ['required', 'string', 'max:255'],
        ], [
            'seatHargaId.required' => 'Pilih kategori tiket untuk zona kursi ini.',
            'seatSection.required' => 'Nama zona/section harus diisi.',
            'seatRows.required' => 'Daftar baris kursi harus diisi (contoh: A,B,C).',
            'seatsPerRow.required' => 'Jumlah kursi per baris wajib diisi (contoh: 10 atau 5,10).',
        ]);

        $harga = Harga::where('id', (int) $validated['seatHargaId'])
            ->where('uid', $event->uid)
            ->firstOrFail();

        $parsed = $this->parseSeatRowsAndCountsInput(
            (string) $validated['seatRows'],
            (string) $validated['seatsPerRow'],
            'seatRows',
            'seatsPerRow'
        );
        if ($parsed === null) {
            return;
        }

        try {
            $created = $seatMapService->generateSectionSeats(
                $event,
                $harga,
                (string) $validated['seatSection'],
                $parsed['rows'],
                $parsed['counts']
            );

            if (! ($event->seat_map_enabled ?? false) && Schema::hasColumn('events', 'seat_map_enabled')) {
                $event->update(['seat_map_enabled' => true]);
            }

            session()->flash('message', "Berhasil menambahkan {$created} kursi pada zona ".strtoupper(trim($validated['seatSection'])).'.');
        } catch (ValidationException $e) {
            $this->flashSeatValidationErrors($e, [
                'seatsPerRow' => 'seatsPerRow',
                'rows' => 'seatRows',
                'section' => 'seatSection',
                'harga_id' => 'seatHargaId',
            ], 'seatSection', 'Gagal membuat kursi.');
        }
    }

    public function editSeatSection(string $section): void
    {
        $event = $this->getEventData();

        if (! Schema::hasTable('event_seats')) {
            return;
        }

        $seats = $event->seats()->where('section', $section)->get();
        if ($seats->isEmpty()) {
            session()->flash('error', 'Zona kursi tidak ditemukan.');

            return;
        }

        $this->resetValidation();
        $rowsGrouped = $seats->groupBy('row_label');
        $rowCounts = $rowsGrouped->map(fn ($group) => $group->count())->values();
        $uniqueCounts = $rowCounts->unique();

        $this->editingSeatOriginalSection = $section;
        $this->editingSeatHargaId = (int) ($seats->first()?->harga_id ?? 0);
        $this->editingSeatSectionName = $section;
        $this->editingSeatRows = $rowsGrouped->keys()->implode(',');
        $this->editingSeatsPerRow = $uniqueCounts->count() === 1
            ? (string) $uniqueCounts->first()
            : $rowCounts->implode(',');

        $this->dispatch('open-modal', name: 'edit-seat-section-modal');
    }

    public function updateSeatSection(EventSeatMapService $seatMapService): void
    {
        $event = $this->getEventData();

        if (! Schema::hasTable('event_seats') || ! filled($this->editingSeatOriginalSection)) {
            $this->dispatch('close-modal', name: 'edit-seat-section-modal');

            return;
        }

        $validated = $this->validate([
            'editingSeatHargaId' => ['required', 'integer'],
            'editingSeatSectionName' => ['required', 'string', 'max:64'],
            'editingSeatRows' => ['required', 'string', 'max:255'],
            'editingSeatsPerRow' => ['required', 'string', 'max:255'],
        ], [
            'editingSeatHargaId.required' => 'Pilih kategori tiket untuk zona kursi ini.',
            'editingSeatSectionName.required' => 'Nama zona/section harus diisi.',
            'editingSeatRows.required' => 'Daftar baris kursi harus diisi (contoh: A,B,C).',
            'editingSeatsPerRow.required' => 'Jumlah kursi per baris wajib diisi (contoh: 10 atau 5,10).',
        ]);

        $harga = Harga::where('id', (int) $validated['editingSeatHargaId'])
            ->where('uid', $event->uid)
            ->firstOrFail();

        $parsed = $this->parseSeatRowsAndCountsInput(
            (string) $validated['editingSeatRows'],
            (string) $validated['editingSeatsPerRow'],
            'editingSeatRows',
            'editingSeatsPerRow'
        );
        if ($parsed === null) {
            return;
        }

        try {
            $result = $seatMapService->updateSectionSeats(
                $event,
                (string) $this->editingSeatOriginalSection,
                $harga,
                (string) $validated['editingSeatSectionName'],
                $parsed['rows'],
                $parsed['counts']
            );

            $updatedName = strtoupper(trim((string) $validated['editingSeatSectionName']));
            $this->editingSeatOriginalSection = null;
            $this->dispatch('close-modal', name: 'edit-seat-section-modal');
            session()->flash('message', "Zona {$updatedName} berhasil diperbarui (total {$result['total']} kursi).");
        } catch (ValidationException $e) {
            $this->flashSeatValidationErrors($e, [
                'seatsPerRow' => 'editingSeatsPerRow',
                'rows' => 'editingSeatRows',
                'section' => 'editingSeatSectionName',
                'harga_id' => 'editingSeatHargaId',
            ], 'editingSeatSectionName', 'Gagal memperbarui zona kursi.');
        }
    }

    /**
     * @return array{rows: array<int, string>, counts: array<int, int>}|null
     */
    private function parseSeatRowsAndCountsInput(string $rowsInput, string $perRowInput, string $rowsField, string $perRowField): ?array
    {
        $rowLabels = collect(preg_split('/[\s,;]+/', $rowsInput) ?: [])
            ->map(fn ($label) => Str::upper(trim((string) $label)))
            ->filter()
            ->unique()
            ->values()
            ->all();

        if ($rowLabels === []) {
            $this->addError($rowsField, 'Minimal 1 label baris kursi wajib diisi.');

            return null;
        }

        $seatCountTokens = preg_split('/[\s,;]+/', trim($perRowInput), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $seatCountsPerRow = [];

        foreach ($seatCountTokens as $token) {
            if (preg_match('/^\d+$/', $token) !== 1) {
                $this->addError($perRowField, 'Kursi per baris harus berupa angka 1-50 (pisahkan dengan koma untuk tiap baris, contoh: 5,10).');

                return null;
            }

            $count = (int) $token;
            if ($count < 1 || $count > 50) {
                $this->addError($perRowField, 'Jumlah kursi setiap baris harus antara 1 sampai 50.');

                return null;
            }

            $seatCountsPerRow[] = $count;
        }

        if ($seatCountsPerRow === []) {
            $this->addError($perRowField, 'Jumlah kursi per baris wajib diisi.');

            return null;
        }

        return [
            'rows' => $rowLabels,
            'counts' => $seatCountsPerRow,
        ];
    }

    /**
     * @param  array<string, string>  $fieldMap
     */
    private function flashSeatValidationErrors(ValidationException $e, array $fieldMap, string $fallbackField, string $fallbackMessage): void
    {
        foreach ($e->errors() as $field => $messages) {
            $targetField = $fieldMap[$field] ?? $fallbackField;
            $this->addError($targetField, (string) ($messages[0] ?? $fallbackMessage));
        }
        $message = collect($e->errors())->flatten()->first() ?? $fallbackMessage;
        session()->flash('error', $message);
    }

    public function toggleSeatDisabled(int $seatId, EventSeatMapService $seatMapService): void
    {
        $event = $this->getEventData();

        if (! Schema::hasTable('event_seats')) {
            return;
        }

        try {
            $seat = $seatMapService->toggleSeatAvailability($event, $seatId);
            $label = $seat->status === EventSeat::STATUS_DISABLED ? 'dinonaktifkan' : 'diaktifkan kembali';
            session()->flash('message', "Kursi {$seat->seat_code} {$label}.");
        } catch (ValidationException $e) {
            session()->flash('error', collect($e->errors())->flatten()->first() ?? 'Kursi tidak dapat diubah.');
        }
    }

    public function inspectSeat(int $seatId): void
    {
        $event = $this->getEventData();

        if (! Schema::hasTable('event_seats')) {
            return;
        }

        $seat = EventSeat::query()
            ->where('event_uid', $event->uid)
            ->whereKey($seatId)
            ->firstOrFail();

        if (! in_array($seat->status, [EventSeat::STATUS_SOLD, EventSeat::STATUS_RESERVED], true)) {
            $this->inspectedSeatId = null;
            session()->flash('message', "Kursi {$seat->seat_code} berstatus ".strtoupper((string) $seat->status).'.');

            return;
        }

        $this->inspectedSeatId = $seat->id;
        $this->dispatch('open-modal', name: 'seat-info-modal');
    }

    public function openTransactionFromSeat(string $cartUid): void
    {
        $this->dispatch('close-modal', name: 'seat-info-modal');
        $this->inspectedSeatId = null;
        $this->showTransactionDetail($cartUid);
    }

    public function confirmClearSeatSection(string $section): void
    {
        $this->getEventData();
        $this->deletingSeatSection = $section;

        $this->dispatch(
            'open-modal',
            name: 'delete-seat-section-modal',
            title: 'Hapus Zona Kursi?',
            message: "Hapus seluruh kursi pada zona {$section}?"
        );
    }

    public function clearSeatSection(?string $section = null): void
    {
        $event = $this->getEventData();
        $targetSection = $section ?? $this->deletingSeatSection;
        $this->deletingSeatSection = null;

        if (! Schema::hasTable('event_seats') || ! filled($targetSection)) {
            $this->dispatch('close-modal', name: 'delete-seat-section-modal');

            return;
        }

        try {
            $deleted = app(EventSeatMapService::class)->clearSectionSeats($event, (string) $targetSection);
            session()->flash('message', "Berhasil menghapus {$deleted} kursi pada zona {$targetSection}.");
        } catch (ValidationException $e) {
            session()->flash('error', collect($e->errors())->flatten()->first() ?? 'Zona tidak dapat dihapus.');
        }

        $this->dispatch('close-modal', name: 'delete-seat-section-modal');
    }
}
