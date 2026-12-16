<?php

namespace App\Livewire\Dashboard;

use App\Models\Cart;
use App\Models\CartVoucher;
use App\Models\Event;
use App\Models\HargaCart;
use App\Models\Voucher;
use App\Models\VoucherReservation;
use App\Models\VoucherUsage;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

class VoucherIndex extends Component
{
    use WithPagination;

    #[Layout('layouts.unified')]
    public $search = '';

    public $event_uid = '';

    // Form properties
    public $voucher_id;

    public $code;

    public $selected_event_uid;

    public $unit = 'persen'; // persen or rupiah

    public $nominal;

    public $min_beli = 0;

    public $max_disc = 0;

    public $limit = 100;

    public $status = 'active';

    public $allow_promo_tickets = false;

    public $isEditMode = false;

    public $confirmingDeletion = false;

    // Properti untuk List Transaksi
    public $selectedVoucherCode;

    public $transactions = [];

    // Stats
    public $totalVouchers = 0;

    public $activeVouchers = 0;

    public $totalUsedVouchers = 0;

    public function mount()
    {
        // Initial setup if needed
    }

    public function resetForm()
    {
        $this->reset(['voucher_id', 'code', 'selected_event_uid', 'unit', 'nominal', 'min_beli', 'max_disc', 'limit', 'status', 'allow_promo_tickets', 'isEditMode']);
        $this->allow_promo_tickets = false;
    }

    public function openCreateModal()
    {
        $this->resetForm();
        $this->isEditMode = false;
        $this->dispatch('open-modal', name: 'voucher-modal');
    }

    public function updatedUnit($value)
    {
        if ($value === 'rupiah') {
            $this->max_disc = $this->nominal;
        }
    }

    public function updatedNominal($value)
    {
        if ($value < 0) {
            $this->nominal = 0;
        }

        if ($this->unit === 'rupiah') {
            $this->max_disc = $this->nominal;
        }

        if ($this->unit === 'persen' && $value > 100) {
            $this->nominal = 100;
        }
    }

    public function updatedMinBeli($value)
    {
        if ($value < 0) {
            $this->min_beli = 0;
        }
    }

    public function updatedMaxDisc($value)
    {
        if ($value < 0) {
            $this->max_disc = 0;
        }

        if ($this->unit === 'rupiah') {
            $this->max_disc = $this->nominal;
        }
    }

    public function updatedLimit($value)
    {
        if ($value < 1) {
            $this->limit = 1;
        }
    }

    public function openEditModal($id)
    {
        $this->resetForm();
        $this->isEditMode = true;
        $voucher = $this->ownedVoucherQuery($id)->firstOrFail();

        $this->voucher_id = $voucher->id;
        $this->code = $voucher->code;
        $this->selected_event_uid = $voucher->event_uid;
        $this->unit = $voucher->unit == '%' ? 'persen' : ($voucher->unit == 'rupiah' ? 'rupiah' : $voucher->unit);
        $this->nominal = $voucher->nominal;
        $this->min_beli = $voucher->min_beli;
        $this->max_disc = $voucher->max_disc;
        $this->limit = $voucher->limit;
        $this->status = $voucher->status;
        $this->allow_promo_tickets = (bool) ($voucher->allow_promo_tickets ?? false);

        $this->dispatch('open-modal', name: 'voucher-modal');
    }

    public function save()
    {
        $this->code = $this->normalizeCode($this->code);
        $ownerId = $this->ownerId();
        $ignoreId = $this->isEditMode ? $this->voucher_id : null;

        $rules = [
            'code' => [
                'required',
                'string',
                'max:50',
                'regex:/^[A-Z0-9_-]+$/',
                Rule::unique('vouchers', 'code')
                    ->where(fn ($query) => $query->where('event_uid', $this->selected_event_uid))
                    ->ignore($ignoreId),
            ],
            'selected_event_uid' => [
                'required',
                'string',
                Rule::exists('events', 'uid')->where('user_uid', $ownerId),
            ],
            'unit' => 'required|in:persen,rupiah',
            'nominal' => 'required|numeric|min:0'.($this->unit === 'persen' ? '|max:100' : ''),
            'min_beli' => 'required|numeric|min:0',
            'max_disc' => 'nullable|numeric|min:0',
            'limit' => 'required|numeric|min:1',
            'allow_promo_tickets' => 'nullable|boolean',
        ];

        $this->validate($rules);

        if ($this->unit === 'rupiah') {
            $this->max_disc = $this->nominal;
        }

        $this->ownedEventQuery($this->selected_event_uid)->firstOrFail();

        $data = [
            'user_uid' => $ownerId,
            'event_uid' => $this->selected_event_uid,
            'code' => $this->code,
            'unit' => $this->unit,
            'nominal' => $this->nominal,
            'min_beli' => $this->min_beli,
            'max_disc' => $this->max_disc ?? 0,
            'limit' => $this->limit,
        ];

        if (Schema::hasColumn('vouchers', 'allow_promo_tickets')) {
            $data['allow_promo_tickets'] = (bool) $this->allow_promo_tickets;
        }

        try {
            if ($this->isEditMode) {
                $this->ownedVoucherQuery($this->voucher_id)->firstOrFail()->update($data);
                session()->flash('success', 'Voucher berhasil diperbarui.');
            } else {
                $data['uid'] = Str::uuid();
                $data['digunakan'] = 0;
                $data['status'] = 'active';
                Voucher::create($data);
                session()->flash('success', 'Voucher berhasil dibuat.');
            }
        } catch (QueryException $e) {
            if ($this->isDuplicateVoucherCodeException($e)) {
                $this->addError('code', 'Kode voucher sudah digunakan pada event ini.');

                return;
            }

            throw $e;
        }

        $this->dispatch('close-modal', name: 'voucher-modal');
        $this->resetForm();
    }

    public function toggleStatus($id)
    {
        $voucher = $this->ownedVoucherQuery($id)->firstOrFail();
        $voucher->status = $voucher->status === 'active' ? 'inactive' : 'active';
        $voucher->save();
        session()->flash('success', 'Status voucher berhasil diubah.');
    }

    public function confirmDelete($id)
    {
        $this->ownedVoucherQuery($id)->firstOrFail();
        $this->voucher_id = $id;
        $this->dispatch('open-modal', name: 'delete-modal');
    }

    public function delete()
    {
        if (! $this->voucher_id) {
            return;
        }

        $voucher = $this->ownedVoucherQuery($this->voucher_id)->firstOrFail();

        $hasUsage = (int) $voucher->digunakan > 0
            || (Schema::hasTable('cart_vouchers') && CartVoucher::where('uid_vouchers', $voucher->uid)->exists())
            || (Schema::hasTable('voucher_usages') && VoucherUsage::where('voucher_id', $voucher->id)->exists())
            || (Schema::hasTable('voucher_reservations')
                && VoucherReservation::where('voucher_id', $voucher->id)->where('status', 'reserved')->exists())
            || (Schema::hasTable('harga_carts')
                && HargaCart::where('event_uid', $voucher->event_uid)
                    ->where('voucher', $voucher->code)
                    ->exists());

        if ($hasUsage) {
            $this->voucher_id = null;
            $this->dispatch('close-modal', name: 'delete-modal');
            session()->flash('error', 'Voucher tidak dapat dihapus karena sudah pernah digunakan atau sedang direservasi.');

            return;
        }

        $voucher->delete();
        $this->voucher_id = null;
        $this->dispatch('close-modal', name: 'delete-modal');
        session()->flash('success', 'Voucher berhasil dihapus.');
    }

    public function viewTransactions($id)
    {
        $voucher = $this->ownedVoucherQuery($id)->firstOrFail();
        $this->selectedVoucherCode = $voucher->code;
        $this->transactions = Cart::where('event_uid', $voucher->event_uid)
            ->whereHas('hargaCarts', function ($q) use ($voucher) {
                $q->where('voucher', $voucher->code)
                    ->where('event_uid', $voucher->event_uid);
            })
            ->where('status', 'SUCCESS')
            ->with(['users', 'hargaCarts' => function ($q) {
                $q->with('masterHarga');
            }])
            ->latest()
            ->limit(100)
            ->get();

        $this->dispatch('open-modal', name: 'transaction-modal');
    }

    public function render()
    {
        $user = Auth::user();
        $isAdmin = $user->role === 'admin';
        $ownerId = ($user->role === 'staff') ? $user->parent_uid : $user->uid;

        // Calculate Stats
        $statsQuery = Voucher::query();
        if (! $isAdmin) {
            $statsQuery->where('user_uid', $ownerId);
        }
        $this->totalVouchers = (clone $statsQuery)->count();
        $this->activeVouchers = (clone $statsQuery)->where('status', 'active')->count();

        // Total Used (Success)
        $this->totalUsedVouchers = Cart::where('status', 'SUCCESS')
            ->whereHas('hargaCarts', function ($q) use ($isAdmin, $ownerId) {
                $q->whereNotNull('voucher');
                if (! $isAdmin) {
                    $q->whereHas('event', fn ($e) => $e->where('user_uid', $ownerId));
                }
            })->count();

        $vouchersQuery = Voucher::query();
        if (! $isAdmin) {
            $vouchersQuery->where('user_uid', $ownerId);
        }

        if ($this->search) {
            $vouchersQuery->where('code', 'like', '%'.$this->search.'%');
        }

        if ($this->event_uid) {
            $vouchersQuery->where('event_uid', $this->event_uid);
        }

        $vouchers = $vouchersQuery->with(['event'])->withCount([
            'cartVoucher as cart_voucher_count' => function ($q) {
                $q->whereColumn('cart_vouchers.event_uid', 'vouchers.event_uid');
            },
            'hargaCart as success_count' => function ($q) {
                $q->whereColumn('harga_carts.event_uid', 'vouchers.event_uid')
                    ->whereHas('cart', function ($p) {
                        $p->where('status', 'SUCCESS');
                    });
            },
        ])->latest()->paginate(10);

        $eventsQuery = Event::query();
        if (! $isAdmin) {
            $eventsQuery->where('user_uid', $ownerId);
        }
        $events = $eventsQuery->get();

        return view('livewire.dashboard.voucher-index', [
            'vouchers' => $vouchers,
            'events' => $events,
        ]);
    }

    private function ownedVoucherQuery($id)
    {
        return Voucher::where('id', $id)
            ->when(Auth::user()->role !== 'admin', fn ($query) => $query->where('user_uid', $this->ownerId()));
    }

    private function ownedEventQuery(string $uid)
    {
        return Event::where('uid', $uid)
            ->when(Auth::user()->role !== 'admin', fn ($query) => $query->where('user_uid', $this->ownerId()));
    }

    private function ownerId(): string
    {
        $user = Auth::user();

        return ($user->role === 'staff') ? $user->parent_uid : $user->uid;
    }

    private function normalizeCode($code): string
    {
        return Str::upper(trim((string) $code));
    }

    private function isDuplicateVoucherCodeException(QueryException $e): bool
    {
        return str_contains($e->getMessage(), 'vouchers_event_uid_code_unique')
            || str_contains($e->getMessage(), 'UNIQUE constraint failed')
            || str_contains($e->getMessage(), 'Duplicate entry');
    }
}
