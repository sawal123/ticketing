<?php

namespace App\Livewire\Admin;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class SystemUpdateIndex extends Component
{
    public function mount(): void
    {
        abort_unless(strtolower((string) Auth::user()?->role) === 'admin', 403);
    }

    public function render()
    {
        abort_unless(strtolower((string) Auth::user()?->role) === 'admin', 403);

        return view('livewire.admin.system-update-index')
            ->layout('admin.layout', ['title' => 'Pembaruan Sistem v2.0']);
    }
}
