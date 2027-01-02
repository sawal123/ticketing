<?php

namespace App\Livewire\Admin;

use App\Models\Cart;
use App\Services\Reports\FinancialReportService;
use App\Services\Reports\SpreadsheetExportService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithPagination;

class TransaksiIndex extends Component
{
    use WithPagination;

    public $search = '';

    public $status = 'SUCCESS'; // Default to SUCCESS

    public $date = '';

    public $paymentType = 'all'; // all, cash, non-cash

    public $buyerType = 'all'; // all, member, guest

    public $eventUid = '';

    public $selectedTrx = null;

    public $discount = 0;

    public $voucherCode = null;

    protected $queryString = [
        'search' => ['except' => ''],
        'status' => ['except' => 'all'],
        'date' => ['except' => ''],
        'paymentType' => ['except' => 'all'],
        'buyerType' => ['except' => 'all'],
        'eventUid' => ['except' => ''],
    ];

    public function mount(): void
    {
        $this->ensureAdmin();
    }

    private function allowedStatuses(): array
    {
        return [
            'all',
            Cart::STATUS_SUCCESS,
            Cart::STATUS_PENDING,
            Cart::STATUS_UNPAID,
            Cart::STATUS_EXPIRED,
            'FAILED',
            Cart::STATUS_CANCELLED,
            Cart::STATUS_RESERVED,
            Cart::STATUS_PAYMENT_REVIEW,
        ];
    }

    private function allowedPaymentTypes(): array
    {
        return ['all', 'cash', 'non-cash'];
    }

    private function allowedBuyerTypes(): array
    {
        return ['all', 'member', 'guest'];
    }

    private function sanitizeFilters(): void
    {
        $this->search = mb_substr(trim((string) $this->search), 0, 100);
        $this->eventUid = mb_substr(trim((string) $this->eventUid), 0, 100);

        if (! in_array($this->status, $this->allowedStatuses(), true)) {
            $this->status = 'SUCCESS';
        }

        if (! in_array($this->paymentType, $this->allowedPaymentTypes(), true)) {
            $this->paymentType = 'all';
        }

        if (! in_array($this->buyerType, $this->allowedBuyerTypes(), true)) {
            $this->buyerType = 'all';
        }

        $this->date = trim((string) $this->date);
        if ($this->date !== '' && ! $this->validDate($this->date)) {
            $this->date = '';
            session()->flash('error', 'Filter tanggal tidak valid.');
        }
    }

    private function validDate(string $date): bool
    {
        try {
            return Carbon::createFromFormat('Y-m-d', $date)->format('Y-m-d') === $date;
        } catch (\Throwable) {
            return false;
        }
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingStatus()
    {
        $this->resetPage();
    }

    public function updatingDate()
    {
        $this->resetPage();
    }

    public function updatingPaymentType()
    {
        $this->resetPage();
    }

    public function updatingBuyerType()
    {
        $this->resetPage();
    }

    public function resetFilters()
    {
        $this->ensureAdmin();
        $this->search = '';
        $this->status = 'SUCCESS';
        $this->date = '';
        $this->paymentType = 'all';
        $this->buyerType = 'all';
        $this->resetPage();
    }

    public function openDetail($id)
    {
        $this->ensureAdmin();
        $this->selectedTrx = Cart::with(['event', 'users', 'hargaCarts'])->findOrFail($id);

        $this->discount = 0;
        $this->voucherCode = null;

        $hargaCartWithVoucher = $this->selectedTrx->hargaCarts->whereNotNull('voucher')->first();
        if ($hargaCartWithVoucher) {
            $this->voucherCode = $hargaCartWithVoucher->voucher;
        }
        $this->discount = $this->selectedTrx->hargaCarts->sum(fn ($item) => (int) ($item->disc ?? 0));
    }

    public function updateBuyerEmail(int $cartId, string $email): array
    {
        $this->ensureAdmin();

        $validated = Validator::make(
            ['email' => trim($email)],
            ['email' => ['required', 'email', 'max:255']]
        )->validate();

        $cleanEmail = $validated['email'];
        $cart = Cart::with('cashBuyer')->findOrFail($cartId);
        $isCash = strtolower((string) $cart->payment_type) === 'cash';
        $isGuest = $cart->isGuest();

        if (! $isGuest && ! $isCash) {
            throw ValidationException::withMessages([
                'email' => 'Email hanya dapat diubah untuk transaksi Guest tanpa login atau Cash.',
            ]);
        }

        if ($isCash && $cart->cashBuyer) {
            $cart->cashBuyer->update(['email' => $cleanEmail]);
        }

        if (Schema::hasColumn('carts', 'ticket_recipient_email')) {
            $cart->ticket_recipient_email = $cleanEmail;
            $cart->save();
        }

        session()->flash('message', 'Email transaksi berhasil diperbarui.');

        return [
            'ok' => true,
            'email' => $cleanEmail,
        ];
    }

    private function filteredQuery()
    {
        $this->sanitizeFilters();

        return Cart::query()
            ->with(['users', 'cashBuyer', 'event', 'hargaCarts'])
            ->when($this->status !== 'all', function ($query) {
                $query->where('status', $this->status);
            })
            ->when($this->date, function ($query) {
                $query->whereDate('created_at', $this->date);
            })
            ->when($this->eventUid, function ($query) {
                $query->where('event_uid', $this->eventUid);
            })
            ->when($this->paymentType === 'cash', function ($query) {
                $query->where('payment_type', 'cash');
            })
            ->when($this->paymentType === 'non-cash', function ($query) {
                $query->where('payment_type', '!=', 'cash');
            })
            ->when($this->buyerType === 'guest', function ($query) {
                $query->where(function ($q) {
                    $q->whereNull('user_uid')
                        ->orWhere('user_uid', '')
                        ->orWhere('is_guest', true);
                });
            })
            ->when($this->buyerType === 'member', function ($query) {
                $query->whereNotNull('user_uid')
                    ->where('user_uid', '!=', '')
                    ->where(function ($q) {
                        $q->where('is_guest', false)
                            ->orWhereNull('is_guest');
                    });
            })
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('invoice', 'like', '%'.$this->search.'%')
                        ->orWhere('ticket_recipient_email', 'like', '%'.$this->search.'%')
                        ->orWhere('ticket_holder_name', 'like', '%'.$this->search.'%')
                        ->orWhereHas('users', function ($u) {
                            $u->where('name', 'like', '%'.$this->search.'%')
                                ->orWhere('email', 'like', '%'.$this->search.'%');
                        })
                        ->orWhereHas('cashBuyer', function ($c) {
                            $c->where('name', 'like', '%'.$this->search.'%')
                                ->orWhere('email', 'like', '%'.$this->search.'%');
                        });
                });
            })
            ->latest();
    }

    public function exportXlsx()
    {
        $this->ensureAdmin();

        $sheets = app(FinancialReportService::class)->adminTransactionSheets($this->filteredQuery());
        $fileName = 'rekap-transaksi-admin-'.now()->format('YmdHis').'.xlsx';

        return app(SpreadsheetExportService::class)->downloadXlsx($fileName, $sheets);
    }

    public function exportCsv()
    {
        $this->ensureAdmin();

        $sheets = app(FinancialReportService::class)->adminTransactionSheets($this->filteredQuery());
        $sheet = $sheets[0];
        $fileName = 'transaksi-admin-'.now()->format('YmdHis').'.csv';

        return app(SpreadsheetExportService::class)->streamCsv(
            $fileName,
            $sheet['headers'],
            $sheet['rows'],
            $sheet['footer'] ?? []
        );
    }

    public function render()
    {
        $this->ensureAdmin();

        $transactions = $this->filteredQuery()->paginate(15);

        return view('livewire.admin.transaksi-index', [
            'transactions' => $transactions,
        ])->layout('admin.layout', ['title' => 'Daftar Transaksi']);
    }

    private function ensureAdmin(): void
    {
        abort_unless(strtolower((string) Auth::user()?->role) === 'admin', 403);
    }
}
