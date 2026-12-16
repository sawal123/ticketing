<?php

namespace App\Livewire\Admin;

use App\Models\ActivityLog;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class ActivityIndex extends Component
{
    use WithPagination;

    public $search = '';
    public $filterUser = '';
    public $filterRole = 'all';
    public $filterImpact = 'all';
    public $filterStatus = 'all';
    public $filterCategory = 'all';

    public function mount(): void
    {
        abort_unless(strtolower((string) Auth::user()?->role) === 'admin', 403);
    }

    public function updated($propertyName)
    {
        if (in_array($propertyName, ['search', 'filterUser', 'filterRole'])) {
            $this->resetPage();
        }
    }

    public function setFilterImpact(string $value): void
    {
        $this->filterImpact = in_array($value, ['all', 'Normal', 'Sensitif', 'Berisiko Tinggi'], true)
            ? $value
            : 'all';

        $this->resetPage();
    }

    public function setFilterStatus(string $value): void
    {
        $this->filterStatus = in_array($value, ['all', 'Success', 'Failed'], true)
            ? $value
            : 'all';

        $this->resetPage();
    }

    public function setFilterCategory(string $category): void
    {
        $this->filterCategory = in_array($category, ['all', 'payment'], true)
            ? $category
            : 'all';

        $this->resetPage();
    }

    public function render()
    {
        abort_unless(strtolower((string) Auth::user()?->role) === 'admin', 403);
        $activities = ActivityLog::with(['user', 'event', 'paymentGateway'])
            ->when($this->search, function ($query) {
                $query->where(function ($searchQuery) {
                    $searchQuery->where('activity', 'like', '%' . $this->search . '%')
                        ->orWhere('description', 'like', '%' . $this->search . '%')
                        ->orWhere('ip_address', 'like', '%' . $this->search . '%')
                        ->orWhere('location', 'like', '%' . $this->search . '%')
                        ->orWhere('event_uid', 'like', '%' . $this->search . '%')
                        ->orWhere('action_key', 'like', '%' . $this->search . '%');
                });
            })
            ->when($this->filterUser, function ($query) {
                $query->whereHas('user', function ($q) {
                    $q->where('name', 'like', '%' . $this->filterUser . '%');
                });
            })
            ->when($this->filterRole !== 'all', function ($query) {
                $query->whereHas('user', function ($q) {
                    $q->where('role', $this->filterRole);
                });
            })
            ->when($this->filterImpact !== 'all', function ($query) {
                $query->where('impact_level', $this->filterImpact);
            })
            ->when($this->filterStatus !== 'all', function ($query) {
                $query->where('login_status', $this->filterStatus);
            })
            ->when($this->filterCategory !== 'all', function ($query) {
                $query->where('audit_category', $this->filterCategory);
            })
            ->latest()
            ->paginate(15);

        return view('livewire.admin.activity-index', [
            'activities' => $activities
        ])->layout('admin.layout', ['title' => 'Aktivitas Pengguna']);
    }
}
