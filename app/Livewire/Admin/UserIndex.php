<?php

namespace App\Livewire\Admin;

use App\Models\ActivityLog;
use App\Models\Cart;
use App\Models\Cash;
use App\Models\Event;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithPagination;

class UserIndex extends Component
{
    use WithPagination;

    public $search = '';

    public $activeTab = 'user';

    public $editingId = null;

    public $deletingId = null;

    public $isModalOpen = false;

    // Form fields
    public $name;

    public $email;

    public $nomor;

    public $role = 'user';

    public $password;

    // History properties
    public $historyItems = [];

    public $historyUser = null;

    protected $queryString = ['search', 'activeTab'];

    public function mount(): void
    {
        $this->ensureAdmin();
    }

    public function updatedSearch()
    {
        $this->ensureAdmin();
        $this->resetPage();
    }

    public function setTab($tab)
    {
        $this->ensureAdmin();
        $this->activeTab = in_array($tab, ['user', 'penyewa', 'admin', 'staff', 'cashes', 'guest'], true) ? $tab : 'user';
        $this->resetPage();
    }

    public function openCreateModal()
    {
        $this->ensureAdmin();
        $this->resetFields();
        $this->dispatch('open-modal', name: 'user-modal');
    }

    public function resetFields()
    {
        $this->name = '';
        $this->email = '';
        $this->nomor = '';
        $this->role = in_array($this->activeTab, ['cashes', 'guest'], true) ? 'user' : $this->activeTab;
        $this->password = '';
        $this->editingId = null;
        $this->resetValidation();
    }

    public function edit($id)
    {
        $this->ensureAdmin();
        $this->resetFields();
        $this->editingId = $id;

        if ($this->activeTab === 'cashes') {
            $user = Cash::findOrFail($id);
            $this->role = 'user'; // Cash record doesn't have role
            $this->name = $user->name;
            $this->email = $user->email;
            $this->nomor = $user->nomor;
        } elseif ($this->activeTab === 'guest') {
            $cart = $this->nonCashGuestCartQuery()->findOrFail($id);
            $this->role = 'user';
            $this->name = $cart->ticket_holder_name ?? '';
            $this->email = $cart->ticket_recipient_email ?? '';
            $this->nomor = $cart->ticket_holder_phone ?? '';
        } else {
            $user = User::findOrFail($id);
            $this->role = $user->role;
            $this->name = $user->name;
            $this->email = $user->email;
            $this->nomor = $user->nomor;
        }

        $this->dispatch('open-modal', name: 'user-modal');
    }

    public function save()
    {
        $this->ensureAdmin();
        $this->email = Str::lower(trim((string) $this->email));

        $rules = [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'nomor' => 'nullable|string|max:20',
        ];

        if (! in_array($this->activeTab, ['cashes', 'guest'], true)) {
            $editingUser = $this->editingId ? User::findOrFail($this->editingId) : null;
            $allowedRoles = $editingUser && $editingUser->role === 'staff'
                ? 'user,admin,penyewa,staff'
                : 'user,admin,penyewa';

            $rules['role'] = 'required|in:'.$allowedRoles;
            $rules['email'] .= '|unique:users,email,'.$this->editingId.',id';

            if (! $this->editingId) {
                $rules['password'] = ['required', 'string', 'min:8', 'regex:/^(?=.*[A-Za-z])(?=.*\d).+$/'];
            } else {
                $rules['password'] = ['nullable', 'string', 'min:8', 'regex:/^(?=.*[A-Za-z])(?=.*\d).+$/'];
            }
        }

        $this->validate($rules, [
            'password.regex' => 'Password harus mengandung huruf dan angka.',
        ]);

        if ($this->activeTab === 'cashes') {
            $data = [
                'name' => $this->name,
                'email' => $this->email,
                'nomor' => $this->nomor,
            ];

            if ($this->editingId) {
                Cash::findOrFail($this->editingId)->update($data);
            } else {
                $data['uid'] = (string) Str::uuid();
                Cash::create($data);
            }
        } elseif ($this->activeTab === 'guest' && $this->editingId) {
            $cart = $this->nonCashGuestCartQuery()->findOrFail($this->editingId);
            $oldEmail = $cart->ticket_recipient_email;
            $updateData = [
                'ticket_holder_name' => $this->name,
                'ticket_recipient_email' => $this->email,
                'ticket_holder_phone' => $this->nomor,
            ];

            if (filled($oldEmail)) {
                $this->nonCashGuestCartQuery()
                    ->where('ticket_recipient_email', $oldEmail)
                    ->update($updateData);
            } else {
                $cart->update($updateData);
            }
        } else {
            $data = [
                'name' => $this->name,
                'email' => $this->email,
                'nomor' => $this->nomor,
                'role' => $this->role,
            ];

            if ($this->password) {
                $data['password'] = Hash::make($this->password);
            }

            if ($this->editingId) {
                $user = User::findOrFail($this->editingId);
                $oldRole = $user->role;

                if ($user->id === Auth::id() && $this->role !== 'admin') {
                    $this->addError('role', 'Anda tidak dapat menurunkan role akun admin Anda sendiri.');

                    return;
                }

                if ($oldRole === 'penyewa' && $this->role !== 'penyewa' && $this->userHasEvents($user->uid)) {
                    $this->addError(
                        'role',
                        'Role penyewa tidak dapat diubah karena akun masih memiliki event.'
                    );

                    return;
                }

                $user->update($data);

                if ($oldRole !== $this->role) {
                    ActivityLog::safeCreate([
                        'user_uid' => auth()->user()->uid,
                        'activity' => 'Privilege Escalation',
                        'login_status' => 'Success',
                        'description' => 'Admin '.auth()->user()->name." changed role of {$user->name} from {$oldRole} to {$this->role}",
                        'impact_level' => 'Berisiko Tinggi',
                        'ip_address' => request()->ip(),
                        'location' => $this->getLocation(request()->ip()),
                        'user_agent' => request()->userAgent(),
                        'session_id' => session()->getId(),
                    ]);
                }
            } else {
                $data['uid'] = (string) Str::uuid();
                User::create($data);
            }
        }

        session()->flash('message', 'Data berhasil disimpan.');
        $this->dispatch('close-modal', name: 'user-modal');
        $this->resetFields();
    }

    public function confirmDelete($id)
    {
        $this->ensureAdmin();

        if ($this->activeTab === 'guest') {
            $this->deletingId = null;
            session()->flash('error', 'Data tamu transaksi tidak dapat dihapus dari manajemen pengguna.');

            return;
        }

        $this->deletingId = $id;
        $this->dispatch('open-modal', name: 'delete-user-modal');
    }

    public function openHistory($id)
    {
        $this->ensureAdmin();
        $this->historyUser = null;
        $this->historyItems = [];

        if ($this->activeTab === 'cashes') {
            $cash = Cash::findOrFail($id);
            $this->historyUser = $cash;

            // For Cash, we link via Cart UID matching Cash UID
            // But user wants "all history for this email"
            $this->historyItems = Cart::query()
                ->select(['id', 'uid', 'user_uid', 'event_uid', 'invoice', 'status', 'konfirmasi', 'scanned_at', 'created_at'])
                ->with([
                    'event:id,uid,event',
                    'hargaCarts:id,uid,kategori_harga,quantity,harga_ticket',
                ])
                ->whereIn('uid', Cash::where('email', $cash->email)->select('uid'))
                ->latest('created_at')
                ->get();
        } elseif ($this->activeTab === 'guest') {
            $cart = $this->nonCashGuestCartQuery()->findOrFail($id);
            $this->historyUser = (object) [
                'id' => $cart->id,
                'name' => $cart->ticket_holder_name ?: 'Guest',
                'email' => $cart->ticket_recipient_email ?: '-',
            ];

            $this->historyItems = $this->nonCashGuestCartQuery()
                ->select(['id', 'uid', 'user_uid', 'event_uid', 'invoice', 'status', 'konfirmasi', 'scanned_at', 'created_at'])
                ->with([
                    'event:id,uid,event',
                    'hargaCarts:id,uid,kategori_harga,quantity,harga_ticket',
                ])
                ->when(filled($cart->ticket_recipient_email), function ($query) use ($cart) {
                    $query->where('ticket_recipient_email', $cart->ticket_recipient_email);
                }, function ($query) use ($cart) {
                    $query->whereKey($cart->id);
                })
                ->latest('created_at')
                ->limit(20)
                ->get();
        } else {
            $user = User::findOrFail($id);
            $this->historyUser = $user;

            $this->historyItems = Cart::query()
                ->select(['id', 'uid', 'user_uid', 'event_uid', 'invoice', 'status', 'konfirmasi', 'scanned_at', 'created_at'])
                ->with([
                    'event:id,uid,event',
                    'hargaCarts:id,uid,kategori_harga,quantity,harga_ticket',
                ])
                ->where('user_uid', $user->uid)
                ->latest('created_at')
                ->limit(20)
                ->get();
        }
    }

    public function delete()
    {
        $this->ensureAdmin();

        if ($this->activeTab === 'guest') {
            $this->dispatch('close-modal', name: 'delete-user-modal');
            $this->deletingId = null;
            session()->flash('error', 'Data tamu transaksi tidak dapat dihapus dari manajemen pengguna.');

            return;
        }

        if ($this->deletingId) {
            if ($this->activeTab === 'cashes') {
                Cash::findOrFail($this->deletingId)->delete();
            } else {
                $user = User::findOrFail($this->deletingId);

                if ($user->id === Auth::id()) {
                    session()->flash('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
                    $this->dispatch('close-modal', name: 'delete-user-modal');
                    $this->deletingId = null;

                    return;
                }

                if ($user->role === 'penyewa' && $this->userHasEvents($user->uid)) {
                    session()->flash('error', 'Penyewa tidak dapat dihapus karena masih memiliki event.');
                    $this->dispatch('close-modal', name: 'delete-user-modal');
                    $this->deletingId = null;

                    return;
                }

                if (Schema::hasTable('personal_access_tokens')) {
                    $user->tokens()->delete();
                }
                $user->delete();
            }
            $this->dispatch('close-modal', name: 'delete-user-modal');
            $this->deletingId = null;
            session()->flash('message', 'Data berhasil dihapus.');
        }
    }

    private function ensureAdmin(): void
    {
        abort_unless(strtolower((string) Auth::user()?->role) === 'admin', 403);
    }

    private function userHasEvents(string $uid): bool
    {
        return Event::where('user_uid', $uid)->exists();
    }

    protected function getLocation($ip)
    {
        if ($ip === '127.0.0.1' || $ip === '::1') {
            return 'Localhost';
        }
        try {
            $response = Http::timeout(2)->get("https://ip-api.com/json/{$ip}?fields=city,country");
            if ($response->successful()) {
                $data = $response->json();

                return ($data['city'] ?? 'Unknown').', '.($data['country'] ?? 'Unknown');
            }
        } catch (\Exception $e) {
        }

        return 'Unknown';
    }

    private function nonCashGuestCartQuery()
    {
        return Cart::query()
            ->where(function ($q) {
                $q->whereNull('user_uid')
                    ->orWhere('user_uid', '')
                    ->orWhere('is_guest', true);
            })
            ->where(function ($q) {
                $q->whereNull('payment_type')
                    ->orWhereRaw('LOWER(payment_type) != ?', ['cash']);
            });
    }

    public function render()
    {
        $this->ensureAdmin();

        if ($this->activeTab === 'cashes') {
            $latestCashes = Cash::query()
                ->selectRaw('MAX(id) as latest_id')
                ->groupBy('email');

            $query = Cash::query()
                ->select('cashes.*')
                ->joinSub($latestCashes, 'latest_cashes', function ($join) {
                    $join->on('cashes.id', '=', 'latest_cashes.latest_id');
                });
        } elseif ($this->activeTab === 'guest') {
            $latestGuests = $this->nonCashGuestCartQuery()
                ->whereNotNull('ticket_recipient_email')
                ->where('ticket_recipient_email', '!=', '')
                ->selectRaw('MAX(id) as latest_id')
                ->groupBy('ticket_recipient_email');

            $query = Cart::query()
                ->select([
                    'carts.id',
                    'carts.uid',
                    DB::raw("COALESCE(NULLIF(carts.ticket_holder_name, ''), 'Guest') as name"),
                    'carts.ticket_recipient_email as email',
                    'carts.ticket_holder_phone as nomor',
                    'carts.created_at',
                ])
                ->joinSub($latestGuests, 'latest_guests', function ($join) {
                    $join->on('carts.id', '=', 'latest_guests.latest_id');
                });
        } else {
            $query = User::where('role', $this->activeTab);
        }

        if ($this->search) {
            if ($this->activeTab === 'guest') {
                $query->where(function ($q) {
                    $q->where('ticket_holder_name', 'like', '%'.$this->search.'%')
                        ->orWhere('ticket_recipient_email', 'like', '%'.$this->search.'%')
                        ->orWhere('ticket_holder_phone', 'like', '%'.$this->search.'%');
                });
            } else {
                $query->where(function ($q) {
                    $q->where('name', 'like', '%'.$this->search.'%')
                        ->orWhere('email', 'like', '%'.$this->search.'%')
                        ->orWhere('nomor', 'like', '%'.$this->search.'%');
                });
            }
        }

        $users = $query->latest()->paginate(10);
        $preloadedHistories = $this->buildPreloadedHistories($users->getCollection());

        return view('livewire.admin.user-index', [
            'users' => $users,
            'preloadedHistories' => $preloadedHistories,
        ])->layout('admin.layout', ['title' => 'Manajemen Pengguna']);
    }

    private function buildPreloadedHistories($pageItems): array
    {
        if ($this->activeTab === 'penyewa' || $pageItems->isEmpty()) {
            return [];
        }

        if (DB::getDriverName() === 'sqlite'
            && ! Schema::hasTable('carts')) {
            return [];
        }

        $formatCart = static function (Cart $cart): array {
            $isVerified = filled($cart->scanned_at) || (string) $cart->konfirmasi === '1';

            return [
                'event' => $cart->event->event ?? 'N/A',
                'status' => $cart->status ?? '-',
                'isVerified' => $isVerified,
                'invoice' => $cart->invoice ?? '-',
                'time' => $cart->created_at ? $cart->created_at->format('d/m/Y H:i') : '-',
                'items' => $cart->hargaCarts->map(fn ($hc) => [
                    'name' => $hc->kategori_harga ?? '-',
                    'qty' => (int) $hc->quantity,
                    'total' => (int) $hc->harga_ticket * (int) $hc->quantity,
                ])->values()->all(),
            ];
        };

        $histories = [];

        if ($this->activeTab === 'cashes') {
            $emails = $pageItems->pluck('email')->filter()->unique()->values();
            $cashRecords = Cash::query()
                ->select(['uid', 'email'])
                ->whereIn('email', $emails)
                ->get();
            $uidsByEmail = $cashRecords->groupBy('email')->map(fn ($rows) => $rows->pluck('uid')->all());
            $allUids = $cashRecords->pluck('uid')->unique()->values();

            $cartsByUid = $allUids->isEmpty()
                ? collect()
                : Cart::query()
                    ->select(['id', 'uid', 'user_uid', 'event_uid', 'invoice', 'status', 'konfirmasi', 'scanned_at', 'created_at'])
                    ->with([
                        'event:id,uid,event',
                        'hargaCarts:id,uid,kategori_harga,quantity,harga_ticket',
                    ])
                    ->whereIn('uid', $allUids)
                    ->latest('created_at')
                    ->get()
                    ->keyBy('uid');

            foreach ($pageItems as $cashUser) {
                $matchedUids = $uidsByEmail->get($cashUser->email, []);
                $items = collect($matchedUids)
                    ->map(fn ($uid) => $cartsByUid->get($uid))
                    ->filter()
                    ->sortByDesc('created_at')
                    ->values()
                    ->map($formatCart)
                    ->all();

                $histories[$cashUser->id] = [
                    'name' => $cashUser->name,
                    'email' => $cashUser->email,
                    'items' => $items,
                ];
            }

            return $histories;
        }

        if ($this->activeTab === 'guest') {
            $emails = $pageItems->pluck('email')->filter()->unique()->values();
            $cartsByEmail = $emails->isEmpty()
                ? collect()
                : $this->nonCashGuestCartQuery()
                    ->select(['id', 'uid', 'user_uid', 'event_uid', 'invoice', 'status', 'konfirmasi', 'scanned_at', 'ticket_recipient_email', 'created_at'])
                    ->with([
                        'event:id,uid,event',
                        'hargaCarts:id,uid,kategori_harga,quantity,harga_ticket',
                    ])
                    ->whereIn('ticket_recipient_email', $emails)
                    ->latest('created_at')
                    ->get()
                    ->groupBy('ticket_recipient_email');

            foreach ($pageItems as $guestUser) {
                $items = ($cartsByEmail->get($guestUser->email) ?? collect())
                    ->take(20)
                    ->map($formatCart)
                    ->values()
                    ->all();

                $histories[$guestUser->id] = [
                    'name' => $guestUser->name,
                    'email' => $guestUser->email,
                    'items' => $items,
                ];
            }

            return $histories;
        }

        $userUids = $pageItems->pluck('uid')->filter()->unique()->values();
        $cartsByUserUid = $userUids->isEmpty()
            ? collect()
            : Cart::query()
                ->select(['id', 'uid', 'user_uid', 'event_uid', 'invoice', 'status', 'konfirmasi', 'scanned_at', 'created_at'])
                ->with([
                    'event:id,uid,event',
                    'hargaCarts:id,uid,kategori_harga,quantity,harga_ticket',
                ])
                ->whereIn('user_uid', $userUids)
                ->latest('created_at')
                ->get()
                ->groupBy('user_uid');

        foreach ($pageItems as $user) {
            $items = ($cartsByUserUid->get($user->uid) ?? collect())
                ->take(20)
                ->map($formatCart)
                ->values()
                ->all();

            $histories[$user->id] = [
                'name' => $user->name,
                'email' => $user->email,
                'items' => $items,
            ];
        }

        return $histories;
    }
}
