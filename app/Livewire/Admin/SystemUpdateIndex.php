<?php

namespace App\Livewire\Admin;

use Livewire\Component;

class SystemUpdateIndex extends Component
{
    public function render()
    {
        return view('livewire.admin.system-update-index')
            ->layout('admin.layout', ['title' => 'Pembaruan Sistem v2.0']);
    }
}
