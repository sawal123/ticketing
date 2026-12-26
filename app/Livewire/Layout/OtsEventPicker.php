<?php

namespace App\Livewire\Layout;

use App\Models\Event;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

class OtsEventPicker extends Component
{
    #[On('event-status-updated')]
    public function refreshEvents(): void
    {
        //
    }

    public function render()
    {
        $user = Auth::user();
        $events = collect();

        if ($user && $user->role === 'penyewa') {
            $events = Event::query()
                ->where('user_uid', $user->uid)
                ->where('status', 'active')
                ->where('konfirmasi', '1')
                ->latest()
                ->get();
        }

        return view('livewire.layout.ots-event-picker', [
            'otsActiveEvents' => $events,
        ]);
    }
}
