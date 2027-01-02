<?php

namespace App\Livewire\Admin;

use App\Jobs\sendEmailETransaksi;
use App\Jobs\sendEmailTrnsaksi;
use App\Models\Agreement;
use App\Models\Cart;
use App\Models\Event;
use App\Models\EventPaymentGateway;
use App\Models\Harga;
use App\Models\PaymentGateway;
use App\Services\Agreements\AgreementFinalizationService;
use App\Services\Agreements\AgreementPreviewService;
use App\Services\Agreements\AgreementReviewService;
use App\Services\Agreements\AgreementSignedVerificationService;
use App\Services\Agreements\AgreementVersioningService;
use App\Services\Events\EventActivationGuardService;
use App\Services\Payments\PaymentConfigurationAuditService;
use App\Services\Reports\FinancialSnapshotService;
use App\Services\Tickets\GateTokenService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class EventDetail extends Component
{
    use WithPagination;

    #[Locked]
    public $eventUid;

    public $activeTab = 'umum'; // umum, tiket, transaksi

    public $searchTransaction = '';

    public $showFullDescription = false;

    // Filters for Transactions
    public $filterPayment = 'all'; // all, cash, non-cash

    public $filterRange; // Format: "YYYY-MM-DD to YYYY-MM-DD"

    // For Edit Ticket Modal
    public $editingHargaId;

    public $editingHarga = [
        'kategori' => '',
        'qty' => 0,
        'harga' => 0,
    ];

    // For Delete Modal
    public $deletingHargaId;

    // For Transaction Detail Modal
    public $selectedTransactionId;

    // For Resend Email Confirmation
    public $resendEmailUid;

    // For Edit Transaction Modal
    public $editingTransactionUid = null;

    public $editingTransactionInvoice = '';

    public $editingTransactionPaymentType = '';

    public $editingTransactionIsCash = false;

    public $editingTransactionName = null;

    public $editingTransactionEmail = '';

    public $editingTransactionVerification = 'unverified';

    public $paymentGatewayConfigs = [];

    public $paymentOtpEnabled = false;

    public $cashFeeMode = 'global';

    public $globalCashFeeFixed = '0';

    public $globalCashFeePercent = '0';

    public $cashFeeFixed = '0';

    public $cashFeePercent = '0';

    public $liteMaxTicketsOverride = '';

    public $liteQuotaOverrideReason = '';

    public $bankRejectionReason = '';

    public $organizerLetterRejectionReason = '';

    public $responsibleIdentityRejectionReason = '';

    public $signedMouRejectionReason = '';

    protected $queryString = [
        'activeTab' => ['except' => 'umum'],
        'searchTransaction' => ['except' => ''],
        'filterPayment' => ['except' => 'all'],
        'filterRange' => ['except' => null],
    ];

    private function allowedPaymentFilters(): array
    {
        return ['all', 'cash', 'non-cash'];
    }

    private function allowedTabs(): array
    {
        $tabs = ['umum', 'tiket', 'review-mou', 'transaksi'];

        if ($this->canManagePaymentTab()) {
            array_splice($tabs, 2, 0, ['pembayaran']);
        }

        return $tabs;
    }

    private function sanitizeFilters(): void
    {
        if (! in_array($this->filterPayment, $this->allowedPaymentFilters(), true)) {
            $this->filterPayment = 'all';
        }

        if (! in_array($this->activeTab, $this->allowedTabs(), true)) {
            $this->activeTab = 'umum';
        }

        $this->searchTransaction = mb_substr(trim((string) $this->searchTransaction), 0, 100);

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
        $this->authorizeAdminAction();
        $this->eventUid = $uid;
    }

    private function authorizeAdminAction(): void
    {
        abort_unless(strtolower((string) Auth::user()?->role) === 'admin', 403);
    }

    private function canManagePaymentTab(): bool
    {
        return strtolower((string) Auth::user()?->role) === 'admin';
    }

    private function canManageAgreementReview(): bool
    {
        return $this->canManagePaymentTab();
    }

    public function canSeePaymentTab(): bool
    {
        return $this->canManagePaymentTab();
    }

    private function authorizePaymentManagement(): void
    {
        abort_unless($this->canManagePaymentTab(), 403);
    }

    private function authorizeAgreementReview(): void
    {
        abort_unless($this->canManageAgreementReview(), 403);
    }

    protected function getEventData()
    {
        $query = Event::query()->where('uid', $this->eventUid);

        if ($this->activeTab === 'umum') {
            $query->with(['talents']);
        } elseif ($this->activeTab === 'tiket') {
            $query->with([
                'hargas' => function ($q) {
                    $q->withSum(['hargaCarts as sold_count' => function ($hc) {
                        $hc->whereHas('cart', function ($c) {
                            $c->where('status', 'SUCCESS');
                        });
                    }], 'quantity');
                },
            ]);
        }

        return $query->firstOrFail();
    }

    protected function getCurrentEventModel(): Event
    {
        return Event::where('uid', $this->eventUid)->firstOrFail();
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

            $hasMidtransFeeCol = Schema::hasColumn('carts', 'midtrans_fee_amount');
            $midtransFeeExpr = $hasMidtransFeeCol
                ? "COALESCE(SUM(CASE WHEN LOWER(COALESCE(carts.payment_type, '')) != 'cash' THEN COALESCE(carts.midtrans_fee_amount, 0) ELSE 0 END), 0)"
                : '0';

            $row = $query
                ->leftJoinSub($lineSubquery, 'line_snapshots', function ($join) {
                    $join->on('line_snapshots.uid', '=', 'carts.uid');
                })
                ->selectRaw('COUNT(carts.id) as total_transactions')
                ->selectRaw('COALESCE(SUM(COALESCE(line_snapshots.total_quantity, 0)), 0) as total_tickets')
                ->selectRaw('COALESCE(SUM('.$ownerRevenueExpr.'), 0) as total_revenue')
                ->selectRaw("COALESCE(SUM(CASE WHEN LOWER(COALESCE(carts.payment_type, '')) != 'cash' THEN (".$ownerRevenueExpr.') ELSE 0 END), 0) as online_revenue')
                ->selectRaw("COALESCE(SUM(CASE WHEN LOWER(COALESCE(carts.payment_type, '')) = 'cash' THEN (".$ownerRevenueExpr.') ELSE 0 END), 0) as cash_revenue')
                ->selectRaw('COALESCE(SUM('.$taxExpr.'), 0) as total_pajak')
                ->selectRaw("COALESCE(SUM(CASE WHEN LOWER(COALESCE(carts.payment_type, '')) != 'cash' THEN COALESCE(carts.internet_fee, 0) ELSE 0 END), 0) as total_internet_fee")
                ->selectRaw($midtransFeeExpr.' as total_midtrans_fee')
                ->selectRaw("COALESCE(SUM(CASE WHEN LOWER(COALESCE(carts.payment_type, '')) = 'cash' THEN COALESCE(carts.cash_fee_amount, 0) ELSE 0 END), 0) as total_cash_fee")
                ->selectRaw("COALESCE(SUM(CASE WHEN LOWER(COALESCE(carts.payment_type, '')) = 'cash' AND (carts.cash_fee_settled = 1 OR carts.cash_scan_allowed_at IS NOT NULL) THEN COALESCE(carts.cash_fee_amount, 0) ELSE 0 END), 0) as total_cash_fee_settled")
                ->selectRaw("COALESCE(SUM(CASE WHEN LOWER(COALESCE(carts.payment_type, '')) = 'cash' AND (carts.cash_fee_settled = 0 OR carts.cash_fee_settled IS NULL) AND carts.cash_scan_allowed_at IS NULL THEN COALESCE(carts.cash_fee_amount, 0) ELSE 0 END), 0) as total_cash_fee_unsettled")
                ->first();

            $totalInternetFee = (int) ($row->total_internet_fee ?? 0);
            $totalMidtransFee = (int) ($row->total_midtrans_fee ?? 0);

            return [
                'total_transactions' => (int) ($row->total_transactions ?? 0),
                'total_revenue' => (int) ($row->total_revenue ?? 0),
                'online_revenue' => (int) ($row->online_revenue ?? 0),
                'cash_revenue' => (int) ($row->cash_revenue ?? 0),
                'total_tickets' => (int) ($row->total_tickets ?? 0),
                'total_pajak' => (int) ($row->total_pajak ?? 0),
                'total_internet_fee' => $totalInternetFee,
                'total_midtrans_fee' => $totalMidtransFee,
                'total_internet_fee_net' => $totalInternetFee - $totalMidtransFee,
                'total_cash_fee' => (int) ($row->total_cash_fee ?? 0),
                'total_cash_fee_settled' => (int) ($row->total_cash_fee_settled ?? 0),
                'total_cash_fee_unsettled' => (int) ($row->total_cash_fee_unsettled ?? 0),
            ];
        }

        $carts = (clone $query)->with('hargaCarts')->get();
        $totalTransactions = $carts->count();
        $snapshotTotals = app(FinancialSnapshotService::class)->collectionTotals($carts);
        $totalInternetFee = $carts->filter(fn ($c) => strtolower((string) $c->payment_type) !== 'cash')->sum('internet_fee');
        $totalMidtransFee = $carts->filter(fn ($c) => strtolower((string) $c->payment_type) !== 'cash')->sum('midtrans_fee_amount');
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
            'total_midtrans_fee' => (int) $totalMidtransFee,
            'total_internet_fee_net' => (int) $totalInternetFee - (int) $totalMidtransFee,
            'total_cash_fee' => (int) $totalCashFee,
            'total_cash_fee_settled' => (int) $totalCashFeeSettled,
            'total_cash_fee_unsettled' => (int) $totalCashFeeUnsettled,
        ];
    }

    protected function authorizedTransactionQuery()
    {
        return Cart::query()
            ->where('event_uid', $this->eventUid);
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

    public function setTab($tab)
    {
        $this->authorizeAdminAction();
        $this->activeTab = $tab;
        $this->sanitizeFilters();

        if ($this->activeTab === 'pembayaran' && $this->canManagePaymentTab()) {
            $this->loadPaymentGatewayConfigs();
        }

        $this->resetPage();
    }

    protected function loadPaymentGatewayConfigs(): void
    {
        $this->authorizePaymentManagement();

        $event = $this->getCurrentEventModel();
        $this->paymentOtpEnabled = (bool) $event->payment_otp_enabled;
        $globalCash = Event::globalCashMasterConfig();
        $this->globalCashFeeFixed = (string) $globalCash['fixed'];
        $this->globalCashFeePercent = (string) $globalCash['percent'];
        $this->cashFeeMode = in_array($event->cash_fee_mode, [Event::CASH_FEE_MODE_GLOBAL, Event::CASH_FEE_MODE_MANUAL], true)
            ? $event->cash_fee_mode
            : (((int) ($event->cash_fee_fixed ?? 0) > 0 || (float) ($event->cash_fee_percent ?? 0) > 0)
                ? Event::CASH_FEE_MODE_MANUAL
                : Event::CASH_FEE_MODE_GLOBAL);
        $this->cashFeeFixed = (string) ((int) ($event->cash_fee_fixed ?? 0));
        $this->cashFeePercent = (string) ((float) ($event->cash_fee_percent ?? 0));
        $this->liteMaxTicketsOverride = $event->lite_max_tickets_override ? (string) $event->lite_max_tickets_override : '';
        $this->liteQuotaOverrideReason = (string) ($event->lite_quota_override_reason ?? '');
        $event->load(['eventPaymentGateways' => function ($query) {
            $query->select([
                'id',
                'event_id',
                'payment_gateway_id',
                'is_active',
                'fee_mode',
                'fee_fixed',
                'fee_percent',
            ]);
        }]);

        $configs = [];

        foreach (PaymentGateway::orderBy('payment')->get() as $gateway) {
            $eventGateway = $event->eventPaymentGateways->firstWhere('payment_gateway_id', $gateway->id);

            $configs[$gateway->id] = [
                'is_active' => (bool) ($eventGateway?->is_active ?? false),
                'fee_mode' => $eventGateway?->fee_mode ?? EventPaymentGateway::FEE_MODE_GLOBAL,
                'fee_fixed' => $eventGateway?->fee_fixed !== null ? (string) $eventGateway->fee_fixed : '0',
                'fee_percent' => $eventGateway?->fee_percent !== null ? (string) $eventGateway->fee_percent : '0',
            ];
        }

        $this->paymentGatewayConfigs = $configs;
    }

    protected function validatePaymentGatewayConfig(int $gatewayId): array
    {
        PaymentGateway::findOrFail($gatewayId);

        $mode = data_get($this->paymentGatewayConfigs, $gatewayId.'.fee_mode', EventPaymentGateway::FEE_MODE_GLOBAL);
        $rules = [
            'paymentGatewayConfigs.'.$gatewayId.'.fee_mode' => 'required|in:global,manual',
            'paymentGatewayConfigs.'.$gatewayId.'.is_active' => 'required|boolean',
        ];

        if ($mode === EventPaymentGateway::FEE_MODE_MANUAL) {
            $rules['paymentGatewayConfigs.'.$gatewayId.'.fee_fixed'] = [
                'required',
                'regex:/^\d{1,13}(\.\d{1,2})?$/',
            ];
            $rules['paymentGatewayConfigs.'.$gatewayId.'.fee_percent'] = [
                'required',
                'regex:/^\d{1,4}(\.\d{1,4})?$/',
            ];
        }

        return Validator::make(['paymentGatewayConfigs' => $this->paymentGatewayConfigs], $rules)->validate();
    }

    public function setPaymentFeeMode(int $gatewayId, string $mode): void
    {
        $this->authorizePaymentManagement();

        PaymentGateway::findOrFail($gatewayId);

        if (! in_array($mode, [EventPaymentGateway::FEE_MODE_GLOBAL, EventPaymentGateway::FEE_MODE_MANUAL], true)) {
            abort(422);
        }

        if (! array_key_exists($gatewayId, $this->paymentGatewayConfigs)) {
            $this->loadPaymentGatewayConfigs();
        }

        $this->paymentGatewayConfigs[$gatewayId]['fee_mode'] = $mode;
    }

    public function toggleEventPaymentGateway(int $gatewayId): void
    {
        $this->authorizePaymentManagement();

        $event = $this->getCurrentEventModel();
        $gateway = PaymentGateway::findOrFail($gatewayId);
        $actor = Auth::user();
        abort_unless($actor, 403);

        if (! array_key_exists($gatewayId, $this->paymentGatewayConfigs)) {
            $this->loadPaymentGatewayConfigs();
        }

        if (! array_key_exists($gatewayId, $this->paymentGatewayConfigs)) {
            abort(404);
        }

        $newStatus = ! (bool) $this->paymentGatewayConfigs[$gatewayId]['is_active'];

        DB::transaction(function () use ($actor, $event, $gateway, $gatewayId, $newStatus) {
            $eventPaymentGateway = EventPaymentGateway::query()
                ->where('event_id', $event->id)
                ->where('payment_gateway_id', $gatewayId)
                ->lockForUpdate()
                ->first();

            $oldValues = [
                'is_active' => (bool) ($eventPaymentGateway?->is_active ?? false),
            ];

            if (! $eventPaymentGateway) {
                $eventPaymentGateway = new EventPaymentGateway([
                    'event_id' => $event->id,
                    'payment_gateway_id' => $gatewayId,
                    'fee_mode' => EventPaymentGateway::FEE_MODE_GLOBAL,
                    'fee_fixed' => null,
                    'fee_percent' => null,
                ]);
            }

            $eventPaymentGateway->is_active = $newStatus;
            $eventPaymentGateway->save();
            $eventPaymentGateway->refresh();

            app(PaymentConfigurationAuditService::class)->record(
                $actor,
                'event_payment_gateway_status_updated',
                $oldValues,
                ['is_active' => (bool) $eventPaymentGateway->is_active],
                $event,
                $gateway
            );
        });

        $this->paymentGatewayConfigs[$gatewayId]['is_active'] = $newStatus;

        session()->flash('message', 'Status payment gateway event berhasil diperbarui.');
    }

    public function saveEventPaymentGateway(int $gatewayId): void
    {
        $this->authorizePaymentManagement();

        $validated = $this->validatePaymentGatewayConfig($gatewayId);
        $event = $this->getCurrentEventModel();
        $gateway = PaymentGateway::findOrFail($gatewayId);
        $actor = Auth::user();
        abort_unless($actor, 403);
        $config = $validated['paymentGatewayConfigs'][$gatewayId];

        $eventPaymentGateway = DB::transaction(function () use ($actor, $config, $event, $gateway, $gatewayId) {
            $eventPaymentGateway = EventPaymentGateway::query()
                ->where('event_id', $event->id)
                ->where('payment_gateway_id', $gatewayId)
                ->lockForUpdate()
                ->first();

            $oldValues = $this->eventPaymentGatewayAuditValues($eventPaymentGateway);

            if (! $eventPaymentGateway) {
                $eventPaymentGateway = new EventPaymentGateway([
                    'event_id' => $event->id,
                    'payment_gateway_id' => $gatewayId,
                ]);
            }

            $eventPaymentGateway->is_active = (bool) $config['is_active'];
            $eventPaymentGateway->fee_mode = $config['fee_mode'];
            $eventPaymentGateway->fee_fixed = $config['fee_mode'] === EventPaymentGateway::FEE_MODE_MANUAL
                ? (float) ($config['fee_fixed'] ?? 0)
                : null;
            $eventPaymentGateway->fee_percent = $config['fee_mode'] === EventPaymentGateway::FEE_MODE_MANUAL
                ? (float) ($config['fee_percent'] ?? 0)
                : null;
            $eventPaymentGateway->save();
            $eventPaymentGateway->refresh();

            app(PaymentConfigurationAuditService::class)->record(
                $actor,
                'event_payment_gateway_updated',
                $oldValues,
                $this->eventPaymentGatewayAuditValues($eventPaymentGateway),
                $event,
                $gateway
            );

            return $eventPaymentGateway;
        });

        $this->paymentGatewayConfigs[$gatewayId] = [
            'is_active' => (bool) $eventPaymentGateway->is_active,
            'fee_mode' => $eventPaymentGateway->fee_mode,
            'fee_fixed' => $eventPaymentGateway->fee_fixed !== null ? (string) $eventPaymentGateway->fee_fixed : '0',
            'fee_percent' => $eventPaymentGateway->fee_percent !== null ? (string) $eventPaymentGateway->fee_percent : '0',
        ];

        app(AgreementVersioningService::class)
            ->checkForContractualChanges($this->getCurrentEventModel(), Auth::user()?->uid);

        session()->flash('message', 'Konfigurasi pembayaran event berhasil disimpan.');
    }

    public function updatePaymentOtpSetting(): void
    {
        $this->authorizePaymentManagement();

        $event = $this->getCurrentEventModel();
        $actor = Auth::user();
        abort_unless($actor, 403);

        $event = DB::transaction(function () use ($actor, $event) {
            $event = Event::query()->lockForUpdate()->findOrFail($event->id);
            $oldValues = [
                'payment_otp_enabled' => (bool) $event->payment_otp_enabled,
            ];

            $event->update([
                'payment_otp_enabled' => (bool) $this->paymentOtpEnabled,
            ]);
            $event->refresh();

            app(PaymentConfigurationAuditService::class)->record(
                $actor,
                'event_payment_otp_updated',
                $oldValues,
                ['payment_otp_enabled' => (bool) $event->payment_otp_enabled],
                $event
            );

            return $event;
        });

        $this->paymentOtpEnabled = (bool) $event->payment_otp_enabled;

        app(AgreementVersioningService::class)
            ->checkForContractualChanges($this->getCurrentEventModel(), Auth::user()?->uid);

        session()->flash('message', 'Pengaturan OTP pembayaran event berhasil diperbarui.');
    }

    public function toggleShowOnLanding(): void
    {
        $actor = Auth::user();
        abort_unless($actor && strtolower((string) $actor->role) === 'admin', 403);

        $event = $this->getCurrentEventModel();
        $event->show_on_landing = ! $event->isVisibleOnLanding();
        $event->save();

        session()->flash(
            'message',
            $event->show_on_landing
                ? 'Event ditampilkan di halaman landing.'
                : 'Event disembunyikan dari halaman landing (URL langsung tetap dapat diakses).'
        );
    }

    public function saveCashFeeConfig(): void
    {
        $this->authorizePaymentManagement();

        $hasCashFeeModeColumn = Schema::hasColumn('events', 'cash_fee_mode');

        $this->validate([
            'cashFeeMode' => ['required', 'in:global,manual'],
            'cashFeeFixed' => [($hasCashFeeModeColumn && $this->cashFeeMode === 'global') ? 'nullable' : 'required', 'numeric', 'min:0', 'max:1000000000'],
            'cashFeePercent' => [($hasCashFeeModeColumn && $this->cashFeeMode === 'global') ? 'nullable' : 'required', 'numeric', 'min:0', 'max:100'],
        ]);

        $event = $this->getCurrentEventModel();
        $actor = Auth::user();
        abort_unless($actor, 403);

        DB::transaction(function () use ($event, $hasCashFeeModeColumn) {
            $event = Event::query()->lockForUpdate()->findOrFail($event->id);
            if (! $hasCashFeeModeColumn) {
                $event->update([
                    'cash_fee_fixed' => (int) $this->cashFeeFixed,
                    'cash_fee_percent' => (float) $this->cashFeePercent,
                ]);

                return;
            }

            $event->update([
                'cash_fee_mode' => $this->cashFeeMode,
                'cash_fee_fixed' => $this->cashFeeMode === Event::CASH_FEE_MODE_MANUAL ? (int) $this->cashFeeFixed : 0,
                'cash_fee_percent' => $this->cashFeeMode === Event::CASH_FEE_MODE_MANUAL ? (float) $this->cashFeePercent : 0,
            ]);
        });

        if ($hasCashFeeModeColumn && $this->cashFeeMode === Event::CASH_FEE_MODE_GLOBAL) {
            $this->cashFeeFixed = '0';
            $this->cashFeePercent = '0';
        } else {
            $this->cashFeeFixed = (string) (int) $this->cashFeeFixed;
            $this->cashFeePercent = (string) (float) $this->cashFeePercent;
        }

        session()->flash('message', 'Pengaturan biaya layanan transaksi tunai (cash) berhasil disimpan.');
    }

    public function saveLiteQuotaOverride(): void
    {
        $actor = Auth::user();
        abort_unless($actor && strtolower((string) $actor->role) === 'admin', 403);

        $this->validate([
            'liteMaxTicketsOverride' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'liteQuotaOverrideReason' => ['nullable', 'string', 'max:500'],
        ]);

        $event = $this->getCurrentEventModel();
        $event->update([
            'lite_max_tickets_override' => filled($this->liteMaxTicketsOverride) ? (int) $this->liteMaxTicketsOverride : null,
            'lite_quota_override_reason' => trim((string) $this->liteQuotaOverrideReason) ?: null,
        ]);

        session()->flash('message', 'Batas kuota Skema MoU Ringan khusus event berhasil disimpan.');
    }

    public function requireFullMou(): void
    {
        $actor = Auth::user();
        abort_unless($actor && strtolower((string) $actor->role) === 'admin', 403);

        $event = $this->getCurrentEventModel();
        $event->update(['mou_tier' => Event::MOU_TIER_FULL]);

        session()->flash('message', 'Event diubah ke skema Full MoU.');
    }

    public function allowCashScan(string $cartUid): void
    {
        $this->authorizePaymentManagement();

        $cart = Cart::where('uid', $cartUid)
            ->where('event_uid', $this->eventUid)
            ->where('payment_type', 'cash')
            ->firstOrFail();

        $cart->update([
            'cash_fee_settled' => true,
            'cash_scan_allowed_at' => now(),
            'cash_scan_allowed_by' => auth()->user()?->uid,
        ]);

        session()->flash('message', 'Izin scan tiket transaksi tunai berhasil diberikan.');
    }

    public function allowAllCashScan(): void
    {
        $this->authorizePaymentManagement();

        Cart::where('event_uid', $this->eventUid)
            ->where('payment_type', 'cash')
            ->where('cash_fee_settled', false)
            ->update([
                'cash_fee_settled' => true,
                'cash_scan_allowed_at' => now(),
                'cash_scan_allowed_by' => auth()->user()?->uid,
            ]);

        session()->flash('message', 'Semua tiket transaksi tunai untuk event ini telah diizinkan untuk dipindai.');
    }

    public function approveBankAccount(): void
    {
        $this->authorizeAgreementReview();

        $actor = Auth::user();
        abort_unless($actor, 403);

        $result = DB::transaction(function () use ($actor) {
            $event = Event::query()
                ->where('uid', $this->eventUid)
                ->lockForUpdate()
                ->firstOrFail();

            $bankAccount = $event->bankAccount()
                ->lockForUpdate()
                ->first();

            if (! $bankAccount) {
                return 'missing_record';
            }

            if (blank($bankAccount->bank_book_path) || ! Storage::disk('local')->exists($bankAccount->bank_book_path)) {
                return 'missing_file';
            }

            $bankAccount->status = 'verified';
            $bankAccount->verified_by = $actor->uid;
            $bankAccount->verified_at = now();
            $bankAccount->rejection_reason = null;
            $bankAccount->save();

            return 'verified';
        });

        if ($result === 'missing_record') {
            session()->flash('error', 'Data rekening event belum tersedia.');

            return;
        }

        if ($result === 'missing_file') {
            session()->flash('error', 'Buku rekening event tidak tersedia atau file fisik hilang.');

            return;
        }

        $this->bankRejectionReason = '';

        app(AgreementVersioningService::class)
            ->checkForContractualChanges($this->getCurrentEventModel(), Auth::user()?->uid);

        session()->flash('message', 'Rekening event berhasil diverifikasi.');
    }

    public function rejectBankAccount(): void
    {
        $this->authorizeAgreementReview();

        $validated = $this->validate([
            'bankRejectionReason' => 'required|string|max:1000',
        ]);

        $actor = Auth::user();
        abort_unless($actor, 403);

        $updated = DB::transaction(function () use ($actor, $validated) {
            $event = Event::query()
                ->where('uid', $this->eventUid)
                ->lockForUpdate()
                ->firstOrFail();

            $bankAccount = $event->bankAccount()
                ->lockForUpdate()
                ->first();

            if (! $bankAccount) {
                return false;
            }

            $bankAccount->status = 'rejected';
            $bankAccount->verified_by = $actor->uid;
            $bankAccount->verified_at = null;
            $bankAccount->rejection_reason = $validated['bankRejectionReason'];
            $bankAccount->save();

            return true;
        });

        if (! $updated) {
            session()->flash('error', 'Data rekening event belum tersedia.');

            return;
        }

        $this->bankRejectionReason = '';

        app(AgreementVersioningService::class)
            ->checkForContractualChanges($this->getCurrentEventModel(), Auth::user()?->uid);

        session()->flash('message', 'Rekening event ditolak.');
    }

    public function approveOrganizerLetter(): void
    {
        $this->authorizeAgreementReview();

        $actor = Auth::user();
        abort_unless($actor, 403);

        $result = DB::transaction(function () use ($actor) {
            $event = Event::query()
                ->where('uid', $this->eventUid)
                ->lockForUpdate()
                ->firstOrFail();

            $document = $event->organizerLetter()
                ->lockForUpdate()
                ->first();

            if (! $document) {
                return 'missing_record';
            }

            if (blank($document->file_path) || ! Storage::disk('local')->exists($document->file_path)) {
                return 'missing_file';
            }

            $document->status = 'verified';
            $document->verified_by = $actor->uid;
            $document->verified_at = now();
            $document->rejection_reason = null;
            $document->save();

            return 'verified';
        });

        if ($result === 'missing_record') {
            session()->flash('error', 'Surat penyelenggara belum tersedia.');

            return;
        }

        if ($result === 'missing_file') {
            session()->flash('error', 'Surat penyelenggara tidak tersedia atau file fisik hilang.');

            return;
        }

        $this->organizerLetterRejectionReason = '';

        app(AgreementVersioningService::class)
            ->checkForContractualChanges($this->getCurrentEventModel(), Auth::user()?->uid);

        session()->flash('message', 'Surat penyelenggara berhasil diverifikasi.');
    }

    public function rejectOrganizerLetter(): void
    {
        $this->authorizeAgreementReview();

        $validated = $this->validate([
            'organizerLetterRejectionReason' => 'required|string|max:1000',
        ]);

        $actor = Auth::user();
        abort_unless($actor, 403);

        $updated = DB::transaction(function () use ($actor, $validated) {
            $event = Event::query()
                ->where('uid', $this->eventUid)
                ->lockForUpdate()
                ->firstOrFail();

            $document = $event->organizerLetter()
                ->lockForUpdate()
                ->first();

            if (! $document) {
                return false;
            }

            $document->status = 'rejected';
            $document->verified_by = $actor->uid;
            $document->verified_at = null;
            $document->rejection_reason = $validated['organizerLetterRejectionReason'];
            $document->save();

            return true;
        });

        if (! $updated) {
            session()->flash('error', 'Surat penyelenggara belum tersedia.');

            return;
        }

        $this->organizerLetterRejectionReason = '';

        app(AgreementVersioningService::class)
            ->checkForContractualChanges($this->getCurrentEventModel(), Auth::user()?->uid);

        session()->flash('message', 'Surat penyelenggara ditolak.');
    }

    public function approveResponsibleIdentity(): void
    {
        $this->authorizeAgreementReview();

        $actor = Auth::user();
        abort_unless($actor, 403);

        $result = DB::transaction(function () use ($actor) {
            $event = Event::query()
                ->where('uid', $this->eventUid)
                ->lockForUpdate()
                ->firstOrFail();

            $document = $event->responsibleIdentityDocument()
                ->lockForUpdate()
                ->first();

            if (! $document) {
                return 'missing_record';
            }

            if (blank($document->file_path) || ! Storage::disk('local')->exists($document->file_path)) {
                return 'missing_file';
            }

            $document->status = 'verified';
            $document->verified_by = $actor->uid;
            $document->verified_at = now();
            $document->rejection_reason = null;
            $document->save();

            return 'verified';
        });

        if ($result === 'missing_record') {
            session()->flash('error', 'Identitas penanggung jawab belum tersedia.');

            return;
        }

        if ($result === 'missing_file') {
            session()->flash('error', 'Identitas penanggung jawab tidak tersedia atau file fisik hilang.');

            return;
        }

        $this->responsibleIdentityRejectionReason = '';

        session()->flash('message', 'Identitas penanggung jawab berhasil diverifikasi.');
    }

    public function rejectResponsibleIdentity(): void
    {
        $this->authorizeAgreementReview();

        $validated = $this->validate([
            'responsibleIdentityRejectionReason' => 'required|string|max:1000',
        ]);

        $actor = Auth::user();
        abort_unless($actor, 403);

        $updated = DB::transaction(function () use ($actor, $validated) {
            $event = Event::query()
                ->where('uid', $this->eventUid)
                ->lockForUpdate()
                ->firstOrFail();

            $document = $event->responsibleIdentityDocument()
                ->lockForUpdate()
                ->first();

            if (! $document) {
                return false;
            }

            $document->status = 'rejected';
            $document->verified_by = $actor->uid;
            $document->verified_at = null;
            $document->rejection_reason = $validated['responsibleIdentityRejectionReason'];
            $document->save();

            return true;
        });

        if (! $updated) {
            session()->flash('error', 'Identitas penanggung jawab belum tersedia.');

            return;
        }

        $this->responsibleIdentityRejectionReason = '';

        session()->flash('message', 'Identitas penanggung jawab ditolak.');
    }

    public function finalizeAgreement(): void
    {
        $this->authorizeAgreementReview();

        $actor = Auth::user();
        abort_unless($actor, 403);

        $event = $this->getCurrentEventModel();
        $activeAgreement = $event->agreements()
            ->where('status', Agreement::STATUS_DRAFT)
            ->orderByRaw("CASE WHEN type = 'addendum' THEN 2 ELSE 1 END DESC")
            ->orderByDesc('version')
            ->latest('id')
            ->first();

        try {
            $result = app(AgreementFinalizationService::class)->finalizeForEvent($event, $actor->uid, $activeAgreement?->uid);
        } catch (\Throwable $e) {
            session()->flash('error', 'Finalisasi dokumen gagal: '.$e->getMessage());

            return;
        }

        if (! ($result['ok'] ?? false)) {
            session()->flash('error', $result['message'] ?? 'Finalisasi dokumen gagal.');

            return;
        }

        $docType = $result['agreement']?->type === Agreement::TYPE_ADDENDUM ? 'Addendum' : 'MOU';
        session()->flash('message', "{$docType} berhasil difinalisasi. PDF unsigned telah disimpan.");
    }

    public function approveSignedMou(): void
    {
        $this->authorizeAgreementReview();

        $actor = Auth::user();
        abort_unless($actor, 403);

        $event = $this->getCurrentEventModel();
        $activeAgreement = $event->agreements()
            ->where('status', Agreement::STATUS_READY)
            ->orderByRaw("CASE WHEN type = 'addendum' THEN 2 ELSE 1 END DESC")
            ->orderByDesc('version')
            ->latest('id')
            ->first();

        try {
            $result = app(AgreementSignedVerificationService::class)
                ->approveForEvent($event, $actor->uid, $activeAgreement?->uid);
        } catch (\Throwable $e) {
            session()->flash('error', 'Verifikasi dokumen bertanda tangan gagal: '.$e->getMessage());

            return;
        }

        $this->signedMouRejectionReason = '';
        $docType = $result['agreement']?->type === Agreement::TYPE_ADDENDUM ? 'Addendum' : 'MOU';
        session()->flash('message', "{$docType} bertanda tangan berhasil diverifikasi.");
    }

    public function rejectSignedMou(): void
    {
        $this->authorizeAgreementReview();

        $validated = $this->validate([
            'signedMouRejectionReason' => 'required|string|max:1000',
        ]);

        $actor = Auth::user();
        abort_unless($actor, 403);

        $event = $this->getCurrentEventModel();
        $activeAgreement = $event->agreements()
            ->where('status', Agreement::STATUS_READY)
            ->orderByRaw("CASE WHEN type = 'addendum' THEN 2 ELSE 1 END DESC")
            ->orderByDesc('version')
            ->latest('id')
            ->first();

        try {
            $result = app(AgreementSignedVerificationService::class)
                ->rejectForEvent($event, $actor->uid, $validated['signedMouRejectionReason'], $activeAgreement?->uid);
        } catch (\Throwable $e) {
            session()->flash('error', 'Penolakan dokumen bertanda tangan gagal: '.$e->getMessage());

            return;
        }

        $this->signedMouRejectionReason = '';
        $docType = $result['agreement']?->type === Agreement::TYPE_ADDENDUM ? 'Addendum' : 'MOU';
        session()->flash('message', "{$docType} bertanda tangan ditolak dan menunggu upload ulang tenant.");
    }

    private function eventPaymentGatewayAuditValues(?EventPaymentGateway $eventPaymentGateway): array
    {
        return [
            'is_active' => (bool) ($eventPaymentGateway?->is_active ?? false),
            'fee_mode' => $eventPaymentGateway?->fee_mode ?? EventPaymentGateway::FEE_MODE_GLOBAL,
            'fee_fixed' => $eventPaymentGateway?->fee_fixed,
            'fee_percent' => $eventPaymentGateway?->fee_percent,
        ];
    }

    public function resetFilters()
    {
        $this->authorizeAdminAction();
        $this->filterPayment = 'all';
        $this->filterRange = null;
        $this->searchTransaction = '';
        $this->resetPage();
    }

    public function toggleDescription()
    {
        $this->showFullDescription = ! $this->showFullDescription;
    }

    public function confirmEvent(): void
    {
        $this->authorizeAdminAction();
        $event = Event::where('uid', $this->eventUid)->firstOrFail();

        if ((string) $event->konfirmasi === '1' && $event->status === 'active') {
            session()->flash('message', 'Event sudah aktif.');
            $this->dispatch('close-modal', name: 'confirm-event-modal');

            return;
        }

        try {
            app(EventActivationGuardService::class)
                ->activateForEvent($event, (string) Auth::user()?->uid, true);
        } catch (\Throwable $e) {
            session()->flash('error', $e->getMessage());
            $this->dispatch('close-modal', name: 'confirm-event-modal');

            return;
        }

        session()->flash('message', 'Event berhasil dikonfirmasi dan diaktifkan.');
        $this->dispatch('close-modal', name: 'confirm-event-modal');
    }

    public function toggleTicketStatus($id)
    {
        $this->authorizeAdminAction();
        $harga = $this->scopedHarga($id);
        $harga->status = $harga->status === 'active' ? 'inactive' : 'active';
        $harga->save();
        session()->flash('message', 'Status tiket berhasil diperbarui.');
    }

    public function confirmDeleteTicket($id)
    {
        $this->authorizeAdminAction();
        $harga = $this->scopedHarga($id);

        if ($this->hargaHasActiveOrPaidTransactions($harga)) {
            $this->dispatch('open-modal', name: 'forbidden-delete-modal');

            return;
        }

        $this->deletingHargaId = $id;
        $this->dispatch('open-modal', name: 'delete-ticket-modal');
    }

    public function deleteTicket()
    {
        $this->authorizeAdminAction();
        if ($this->deletingHargaId) {
            $harga = $this->scopedHarga($this->deletingHargaId);

            if ($this->hargaHasActiveOrPaidTransactions($harga)) {
                $this->dispatch('close-modal', name: 'delete-ticket-modal');
                $this->deletingHargaId = null;
                $this->dispatch('open-modal', name: 'forbidden-delete-modal');

                return;
            }

            $harga->delete();
            $this->dispatch('close-modal', name: 'delete-ticket-modal');
            $this->deletingHargaId = null;
            session()->flash('message', 'Tiket berhasil dihapus.');
        }
    }

    public function editTicket($id)
    {
        $this->authorizeAdminAction();
        $harga = $this->scopedHarga($id);
        $this->resetValidation();
        $this->editingHargaId = $id;
        $this->editingHarga = [
            'kategori' => $harga->kategori,
            'qty' => $harga->qty,
            'harga' => $harga->harga,
            'is_promo' => (bool) ($harga->is_promo ?? false),
            'promo_type' => $harga->promo_type ?: 'persen',
            'promo_value' => $harga->promo_value,
        ];

        $this->dispatch('open-modal', name: 'edit-ticket-modal');
    }

    public function updateTicket()
    {
        $this->authorizeAdminAction();
        $this->validate([
            'editingHarga.kategori' => 'required|string|max:255',
            'editingHarga.qty' => 'required|integer|min:0',
            'editingHarga.harga' => 'required|integer|min:0',
            'editingHarga.is_promo' => 'nullable|boolean',
            'editingHarga.promo_type' => 'nullable|in:rupiah,persen',
            'editingHarga.promo_value' => 'nullable|integer|min:0',
        ]);

        $promoPayload = $this->resolveValidatedPromoPayload($this->editingHarga, 'editingHarga');
        if ($promoPayload === null) {
            return;
        }

        $harga = $this->scopedHarga($this->editingHargaId);
        $minQty = $this->minimumLockedQty($harga);
        $requestedQty = (int) $this->editingHarga['qty'];

        if ($requestedQty < $minQty) {
            $this->addError('editingHarga.qty', "Stok tidak boleh lebih kecil dari jumlah tiket terjual atau tereservasi ({$minQty}).");

            return;
        }

        $attributes = [
            'kategori' => $this->editingHarga['kategori'],
            'qty' => $requestedQty,
            'harga' => (int) $this->editingHarga['harga'],
        ];

        if (Schema::hasColumn('hargas', 'is_promo')) {
            $attributes = array_merge($attributes, $promoPayload);
        }

        $harga->update($attributes);

        $this->dispatch('close-modal', name: 'edit-ticket-modal');
        session()->flash('message', 'Data tiket berhasil diperbarui.');
    }

    private function scopedHarga($id): Harga
    {
        return Harga::where('uid', $this->eventUid)->findOrFail($id);
    }

    private function hargaHasActiveOrPaidTransactions(Harga $harga): bool
    {
        return $harga->hargaCarts()->whereHas('cart', function ($q) {
            $q->whereIn('status', [
                Cart::STATUS_SUCCESS,
                Cart::STATUS_PENDING,
                Cart::STATUS_RESERVED,
                Cart::STATUS_PAYMENT_REVIEW,
                Cart::STATUS_UNPAID,
            ]);
        })->exists();
    }

    private function minimumLockedQty(Harga $harga): int
    {
        $cartQuantity = (int) $harga->hargaCarts()
            ->whereHas('cart', function ($q) {
                $q->whereIn('status', [
                    Cart::STATUS_SUCCESS,
                    Cart::STATUS_RESERVED,
                    Cart::STATUS_PENDING,
                    Cart::STATUS_PAYMENT_REVIEW,
                    Cart::STATUS_UNPAID,
                ]);
            })
            ->sum('quantity');

        return max((int) ($harga->sold_qty ?? 0) + (int) ($harga->reserved_qty ?? 0), $cartQuantity);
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

    public function showTransactionDetail($uid)
    {
        $this->authorizeAdminAction();
        $exists = $this->authorizedTransactionQuery()
            ->where('uid', $uid)
            ->where('status', 'SUCCESS')
            ->exists();

        if (! $exists) {
            $this->selectedTransactionId = null;
            session()->flash('error', 'Transaksi tidak ditemukan pada event ini.');

            return;
        }

        $this->selectedTransactionId = $uid;
        $this->dispatch('open-modal', name: 'transaction-detail-modal');
    }

    public function openEditTransactionModal(string $uid): void
    {
        $this->authorizeAdminAction();
        $cart = $this->authorizedTransactionQuery()
            ->with(['users', 'cashBuyer'])
            ->where('uid', $uid)
            ->where('status', 'SUCCESS')
            ->first();

        if (! $cart) {
            $this->resetEditingTransaction();
            session()->flash('error', 'Transaksi tidak ditemukan pada event ini.');

            return;
        }

        $isCash = strtolower((string) $cart->payment_type) === 'cash';
        $isVerified = filled($cart->scanned_at) || (string) $cart->konfirmasi === '1';

        $this->editingTransactionUid = $cart->uid;
        $this->editingTransactionInvoice = (string) ($cart->invoice ?? '-');
        $this->editingTransactionPaymentType = strtoupper((string) ($cart->payment_type ?? 'N/A'));
        $this->editingTransactionIsCash = $isCash;
        $this->editingTransactionName = $cart->buyerName();
        $this->editingTransactionEmail = $isCash
            ? (string) ($cart->cashBuyer?->email ?? '')
            : (string) ($cart->buyerEmail() ?? '');
        $this->editingTransactionVerification = $isVerified ? 'verified' : 'unverified';
        $this->resetErrorBag();
        $this->dispatch('open-modal', name: 'edit-transaction-modal');
    }

    public function updateTransaction(): void
    {
        $this->authorizeAdminAction();
        if (! filled($this->editingTransactionUid)) {
            session()->flash('error', 'Transaksi tidak ditemukan pada event ini.');

            return;
        }

        $cart = $this->authorizedTransactionQuery()
            ->with(['cashBuyer'])
            ->where('uid', $this->editingTransactionUid)
            ->where('status', 'SUCCESS')
            ->first();

        if (! $cart) {
            $this->resetEditingTransaction();
            $this->dispatch('close-modal', name: 'edit-transaction-modal');
            session()->flash('error', 'Transaksi tidak ditemukan pada event ini.');

            return;
        }

        $isCash = strtolower((string) $cart->payment_type) === 'cash';

        $rules = [
            'editingTransactionVerification' => ['required', 'in:unverified,verified'],
        ];

        if ($this->editingTransactionName !== null) {
            $rules['editingTransactionName'] = ['required', 'string', 'max:255'];
        }

        if ($isCash) {
            $rules['editingTransactionEmail'] = ['required', 'email:rfc', 'max:255'];
        }

        $this->validate($rules, [
            'editingTransactionName.required' => 'Nama pembeli wajib diisi.',
            'editingTransactionName.max' => 'Nama pembeli maksimal 255 karakter.',
            'editingTransactionEmail.required' => 'Email pembeli wajib diisi untuk transaksi cash.',
            'editingTransactionEmail.email' => 'Format email pembeli tidak valid.',
            'editingTransactionVerification.required' => 'Status verifikasi wajib dipilih.',
            'editingTransactionVerification.in' => 'Status verifikasi tidak valid.',
        ]);

        if ($isCash && ! $cart->cashBuyer) {
            session()->flash('error', 'Data pembeli tunai tidak ditemukan.');

            return;
        }

        DB::transaction(function () use ($cart, $isCash) {
            $trimmedName = $this->editingTransactionName !== null
                ? trim((string) $this->editingTransactionName)
                : null;

            if ($isCash) {
                if ($trimmedName !== null) {
                    $cart->cashBuyer->name = $trimmedName;
                }
                $cart->cashBuyer->email = strtolower(trim((string) $this->editingTransactionEmail));
                $cart->cashBuyer->save();
            } elseif ($trimmedName !== null && Schema::hasColumn('carts', 'ticket_holder_name')) {
                $cart->ticket_holder_name = $trimmedName;
            }

            if ($this->editingTransactionVerification === 'verified') {
                $cart->konfirmasi = '1';
            } else {
                $cart->konfirmasi = '0';
                $cart->scanned_at = null;
                if (array_key_exists('scanned_by', $cart->getAttributes())) {
                    $cart->scanned_by = null;
                }
                if (array_key_exists('scan_device_id', $cart->getAttributes())) {
                    $cart->scan_device_id = null;
                }
            }

            $cart->save();
        });

        $this->resetEditingTransaction();
        $this->dispatch('close-modal', name: 'edit-transaction-modal');
        session()->flash('message', 'Data transaksi berhasil diperbarui.');
    }

    public function saveEditedTransaction(string $uid, string $email, string $verification, ?string $name = null): void
    {
        $this->editingTransactionUid = $uid;
        $this->editingTransactionName = $name;
        $this->editingTransactionEmail = $email;
        $this->editingTransactionVerification = $verification;

        $this->updateTransaction();
    }

    private function resetEditingTransaction(): void
    {
        $this->editingTransactionUid = null;
        $this->editingTransactionInvoice = '';
        $this->editingTransactionPaymentType = '';
        $this->editingTransactionIsCash = false;
        $this->editingTransactionName = null;
        $this->editingTransactionEmail = '';
        $this->editingTransactionVerification = 'unverified';
        $this->resetErrorBag();
    }

    public function updated($propertyName)
    {
        if (in_array($propertyName, ['filterPayment', 'filterRange', 'searchTransaction', 'activeTab'])) {
            $this->sanitizeFilters();
            $this->resetPage();
        }
    }

    public function render()
    {
        $this->authorizeAdminAction();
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
                'total_midtrans_fee' => 0,
                'total_internet_fee_net' => 0,
                'total_cash_fee' => 0,
                'total_cash_fee_settled' => 0,
                'total_cash_fee_unsettled' => 0,
            ];
        $paymentGateways = collect();
        $mouPreview = null;
        $agreementReview = null;
        $commercialReview = null;
        $currentMouAgreement = null;
        $finalizeMouAvailable = false;
        $mouUnsignedAvailable = false;
        $mouSignedAvailable = false;
        $mouSignedReviewStatus = null;
        $mouSignedReviewActionable = false;

        if ($this->activeTab === 'pembayaran' && $this->canManagePaymentTab()) {
            if ($this->paymentGatewayConfigs === []) {
                $this->loadPaymentGatewayConfigs();
            }

            $paymentGateways = PaymentGateway::with(['eventPaymentGateways' => function ($query) use ($event) {
                $query->where('event_id', $event->id);
            }])->orderBy('payment')->get();
        } else {
            $this->paymentOtpEnabled = (bool) $event->payment_otp_enabled;
        }

        $agreementsHistory = [];
        $activeAgreement = null;
        $addendumPreview = null;

        if ($this->activeTab === 'review-mou' && $this->canManageAgreementReview()) {
            $mouPreview = app(AgreementPreviewService::class)->buildForEvent($event);
            $agreementReview = app(AgreementReviewService::class)->buildForEvent($event);
            $commercialReview = app(AgreementPreviewService::class)->buildCommercialSummaryForEvent($event);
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

            if ($activeAgreement?->isAddendum() && $activeAgreement->isDraft()) {
                $addendumPreview = app(AgreementVersioningService::class)
                    ->buildAddendumPreview($event, $activeAgreement);
            }

            $currentMouAgreement = $activeAgreement ?? $event->currentMouAgreement;
            $finalizeMouAvailable = $currentMouAgreement !== null
                && (bool) ($agreementReview['is_ready'] ?? false)
                && $currentMouAgreement->isDraft();
            $mouUnsignedAvailable = $currentMouAgreement !== null
                && ($currentMouAgreement->isReady() || $currentMouAgreement->isCompleted())
                && filled($currentMouAgreement->unsigned_pdf_path);
            $mouSignedAvailable = $currentMouAgreement !== null
                && filled($currentMouAgreement->signed_pdf_path);
            $mouSignedReviewStatus = $currentMouAgreement?->signed_review_status;
            $mouSignedReviewActionable = $currentMouAgreement !== null
                && $currentMouAgreement->isReady()
                && $mouSignedAvailable
                && in_array($mouSignedReviewStatus, [null, Agreement::SIGNED_REVIEW_PENDING], true);
        }

        $transactions = [];
        if ($this->activeTab === 'transaksi') {
            $transactions = $this->authorizedTransactionQuery()
                ->with(['users', 'cashBuyer', 'hargaCarts.masterHarga'])
                ->where('status', 'SUCCESS');

            $transactions = $this->applyFilters($transactions)
                ->orderBy('created_at', 'desc')
                ->paginate(10);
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

        return view('livewire.admin.event-detail', [
            'event' => $event,
            'metrics' => $metrics,
            'canSeePaymentTab' => $this->canSeePaymentTab(),
            'paymentGateways' => $paymentGateways,
            'mouPreview' => $mouPreview,
            'addendumPreview' => $addendumPreview,
            'agreementsHistory' => $agreementsHistory,
            'activeAgreement' => $activeAgreement,
            'agreementReview' => $agreementReview,
            'commercialReview' => $commercialReview,
            'currentMouAgreement' => $currentMouAgreement,
            'finalizeMouAvailable' => $finalizeMouAvailable,
            'mouUnsignedAvailable' => $mouUnsignedAvailable,
            'mouSignedAvailable' => $mouSignedAvailable,
            'mouSignedReviewStatus' => $mouSignedReviewStatus,
            'mouSignedReviewActionable' => $mouSignedReviewActionable,
            'transactions' => $transactions,
            'selectedTransaction' => $selectedTransaction,
            'discount' => $discount,
            'voucherCode' => $voucherCode,
        ])->layout('admin.layout', ['title' => 'Detail Event: '.$event->event]);
    }

    public function confirmResendEmail($uid)
    {
        $this->authorizeAdminAction();
        $this->resendEmailUid = $uid;
        $this->dispatch('open-modal', name: 'resend-email-modal');
    }

    /**
     * Resend the ticket barcode email to the buyer
     */
    public function resendEmail()
    {
        $this->authorizeAdminAction();
        $uid = $this->resendEmailUid;
        if (! $uid) {
            return;
        }

        $cart = $this->authorizedTransactionQuery()
            ->with(['users', 'cashBuyer'])
            ->where('uid', $uid)
            ->first();
        if (! $cart) {
            session()->flash('error', 'Transaksi tidak ditemukan pada event ini.');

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
                if ($user) {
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
}
