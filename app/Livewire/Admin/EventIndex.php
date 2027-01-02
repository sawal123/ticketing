<?php

namespace App\Livewire\Admin;

use App\Models\Event;
use App\Services\Events\EventActivationGuardService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;
use Livewire\WithPagination;

class EventIndex extends Component
{
    use WithPagination;

    public $search = '';

    public ?string $confirmingEventUid = null;

    public ?string $confirmingEventName = null;

    protected $updatesQueryString = ['search'];

    public function mount(): void
    {
        $this->ensureAdmin();
    }

    public function updatingSearch()
    {
        $this->ensureAdmin();
        $this->resetPage();
    }

    public function toggleStatus($uid)
    {
        $this->ensureAdmin();
        $event = Event::where('uid', $uid)->first();
        if ($event) {
            if ($event->status === 'active') {
                $event->status = 'close';
                $event->save();
            } else {
                try {
                    app(EventActivationGuardService::class)
                        ->activateForEvent($event, (string) auth()->user()?->uid, true);
                } catch (\Throwable $e) {
                    session()->flash('error', $e->getMessage());

                    return;
                }
            }

            $this->dispatch('event-status-updated');
        }
    }

    public function confirmEvent(string $uid): void
    {
        $this->ensureAdmin();
        $event = Event::where('uid', $uid)->firstOrFail();

        if ((string) $event->konfirmasi === '1' && $event->status === 'active') {
            session()->flash('message', 'Event sudah aktif.');

            return;
        }

        try {
            app(EventActivationGuardService::class)
                ->activateForEvent($event, (string) auth()->user()?->uid, true);
        } catch (\Throwable $e) {
            session()->flash('error', $e->getMessage());

            return;
        }

        session()->flash('message', 'Event berhasil dikonfirmasi dan diaktifkan.');
    }

    public function openConfirmEventModal(string $uid): void
    {
        $this->ensureAdmin();
        $event = Event::where('uid', $uid)->firstOrFail();

        $this->confirmingEventUid = $event->uid;
        $this->confirmingEventName = $event->event;
        $this->dispatch('open-modal', name: 'confirm-event-modal');
    }

    public function confirmSelectedEvent(): void
    {
        $this->ensureAdmin();
        if (! $this->confirmingEventUid) {
            session()->flash('message', 'Event tidak ditemukan.');
            $this->dispatch('close-modal', name: 'confirm-event-modal');

            return;
        }

        $this->confirmEvent($this->confirmingEventUid);
        $this->confirmingEventUid = null;
        $this->confirmingEventName = null;
        $this->dispatch('close-modal', name: 'confirm-event-modal');
    }

    public function toggleShowOnLanding(string $uid): void
    {
        $actor = Auth::user();
        abort_unless($actor && strtolower((string) $actor->role) === 'admin', 403);

        $event = Event::where('uid', $uid)->firstOrFail();
        $event->show_on_landing = ! $event->isVisibleOnLanding();
        $event->save();

        session()->flash(
            'message',
            $event->show_on_landing
                ? "Event \"{$event->event}\" ditampilkan di halaman landing."
                : "Event \"{$event->event}\" disembunyikan dari halaman landing (URL langsung tetap dapat diakses)."
        );
    }

    public function render()
    {
        $this->ensureAdmin();

        $hasShowOnLanding = Schema::hasColumn('events', 'show_on_landing');

        $selectColumns = [
            'events.id',
            'events.uid',
            'events.event',
            'events.cover',
            'events.tanggal',
            'events.status',
            'events.konfirmasi',
            'events.created_at',
        ];
        $groupByColumns = $selectColumns;

        if ($hasShowOnLanding) {
            $selectColumns[] = 'events.show_on_landing';
            $groupByColumns[] = 'events.show_on_landing';
        }

        $hasDiscColumn = Schema::hasColumn('harga_carts', 'disc');
        $selectColumns[] = DB::raw('COUNT(DISTINCT carts.uid) as total_transaksi');
        $selectColumns[] = DB::raw('SUM(harga_carts.quantity) as total_tiket_terjual');
        $selectColumns[] = DB::raw(
            $hasDiscColumn
                ? 'SUM((harga_carts.quantity * harga_carts.harga_ticket) - COALESCE(harga_carts.disc, 0)) as total_omset'
                : 'SUM(harga_carts.quantity * harga_carts.harga_ticket) as total_omset'
        );

        $events = Event::query()
            ->when($this->search, function ($query) {
                $query->where('event', 'like', '%'.$this->search.'%');
            })
            ->leftJoin('carts', function ($join) {
                $join->on('events.uid', '=', 'carts.event_uid')
                    ->where('carts.status', '=', 'SUCCESS')
                    ->whereNull('carts.deleted_at');
            })
            ->leftJoin('harga_carts', function ($join) {
                $join->on('carts.uid', '=', 'harga_carts.uid')
                    ->whereNull('harga_carts.deleted_at');
            })
            ->select($selectColumns)
            ->groupBy($groupByColumns)
            ->orderBy('events.created_at', 'desc')
            ->paginate(10);

        return view('livewire.admin.event-index', [
            'events' => $events,
        ])->layout('admin.layout', ['title' => 'Manajemen Event']);
    }

    private function ensureAdmin(): void
    {
        abort_unless(strtolower((string) Auth::user()?->role) === 'admin', 403);
    }
}
