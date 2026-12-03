<?php

namespace App\Livewire\Admin;

use App\Mail\OrganizerApplicationApprovedMail;
use App\Models\OrganizerApplication;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithPagination;

class OrganizerApplicationIndex extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = 'all';

    public ?string $rejectingUid = null;

    public string $adminNotes = '';

    public function mount(): void
    {
        $this->ensureAdmin();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function markContacted(string $uid): void
    {
        $this->ensureAdmin();

        $app = OrganizerApplication::where('uid', $uid)->firstOrFail();
        if ($app->status === OrganizerApplication::STATUS_PENDING) {
            $app->update([
                'status' => OrganizerApplication::STATUS_CONTACTED,
                'reviewed_by' => Auth::user()->uid,
                'reviewed_at' => now(),
            ]);
            session()->flash('message', "Pengajuan \"{$app->event_name}\" ditandai sudah dihubungi.");
        }
    }

    public function approve(string $uid): void
    {
        $this->ensureAdmin();
        $actor = Auth::user();

        $result = DB::transaction(function () use ($uid, $actor) {
            $app = OrganizerApplication::query()
                ->where('uid', $uid)
                ->lockForUpdate()
                ->firstOrFail();

            if ($app->status === OrganizerApplication::STATUS_APPROVED) {
                return null;
            }

            $tempPassword = null;
            $user = User::whereRaw('LOWER(email) = ?', [strtolower($app->email)])->first();

            if (! $user) {
                $tempPassword = Str::password(12);
                $user = User::create([
                    'uid' => (string) Str::uuid(),
                    'name' => $app->organizer_name,
                    'email' => strtolower($app->email),
                    'password' => Hash::make($tempPassword),
                    'role' => 'penyewa',
                ]);
            } elseif (strtolower((string) $user->role) === 'user') {
                $user->role = 'penyewa';
                $user->save();
            }

            $app->update([
                'status' => OrganizerApplication::STATUS_APPROVED,
                'reviewed_by' => $actor->uid,
                'reviewed_at' => now(),
                'created_user_uid' => $user->uid,
            ]);

            return [$app->fresh(), $tempPassword];
        });

        if ($result === null) {
            session()->flash('message', 'Pengajuan ini sudah disetujui sebelumnya.');

            return;
        }

        [$approvedApp, $tempPassword] = $result;
        Mail::to($approvedApp->email)->send(new OrganizerApplicationApprovedMail($approvedApp, $tempPassword));

        session()->flash('message', "Pengajuan \"{$approvedApp->event_name}\" disetujui dan akun EO ({$approvedApp->email}) telah diaktifkan.");
    }

    public function openRejectModal(string $uid): void
    {
        $this->ensureAdmin();
        $this->rejectingUid = $uid;
        $this->adminNotes = '';
        $this->dispatch('open-modal', name: 'reject-application-modal');
    }

    public function reject(): void
    {
        $this->ensureAdmin();

        if (! $this->rejectingUid) {
            return;
        }

        $this->validate([
            'adminNotes' => ['nullable', 'string', 'max:1000'],
        ]);

        $app = OrganizerApplication::where('uid', $this->rejectingUid)->firstOrFail();
        $app->update([
            'status' => OrganizerApplication::STATUS_REJECTED,
            'admin_notes' => trim($this->adminNotes) ?: null,
            'reviewed_by' => Auth::user()->uid,
            'reviewed_at' => now(),
        ]);

        $this->rejectingUid = null;
        $this->adminNotes = '';
        $this->dispatch('close-modal', name: 'reject-application-modal');
        session()->flash('message', "Pengajuan \"{$app->event_name}\" telah ditolak.");
    }

    public function render()
    {
        $this->ensureAdmin();

        $applications = OrganizerApplication::query()
            ->when($this->statusFilter !== 'all', fn ($q) => $q->where('status', $this->statusFilter))
            ->when(trim($this->search) !== '', function ($q) {
                $term = '%'.trim($this->search).'%';
                $q->where(function ($sub) use ($term) {
                    $sub->where('organizer_name', 'like', $term)
                        ->orWhere('pic_name', 'like', $term)
                        ->orWhere('email', 'like', $term)
                        ->orWhere('event_name', 'like', $term);
                });
            })
            ->orderByDesc('created_at')
            ->paginate(10);

        return view('livewire.admin.organizer-application-index', [
            'applications' => $applications,
        ])->layout('admin.layout', ['title' => 'Pengajuan Kerja Sama']);
    }

    private function ensureAdmin(): void
    {
        $actor = Auth::user();
        abort_unless($actor && strtolower((string) $actor->role) === 'admin', 403);
    }
}
