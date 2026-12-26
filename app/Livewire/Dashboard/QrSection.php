<?php

namespace App\Livewire\Dashboard;

use App\Models\Event;
use App\Models\QrScan;
use Carbon\Carbon;
use Livewire\Component;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class QrSection extends Component
{
    public string $search = '';

    public function render()
    {
        $user = auth()->user();
        $ownerId = ($user->role === 'staff') ? $user->parent_uid : $user->uid;

        $eventsQuery = Event::where('user_uid', $ownerId)
            ->where('konfirmasi', '1')
            ->latest();

        $search = trim($this->search);
        if ($search !== '') {
            $eventsQuery->where('event', 'like', '%'.$search.'%');
        }

        $events = $eventsQuery->get();

        $eventUids = $events->pluck('uid')->all();

        $qrCodes = $events->mapWithKeys(function (Event $event) {
            return [
                $event->uid => QrCode::size(220)
                    ->margin(1)
                    ->generate(route('qr.scan', ['uid' => $event->uid]))
                    ->toHtml(),
            ];
        });

        $scansPerEvent = $eventUids === []
            ? collect()
            : QrScan::selectRaw('event_uid, COUNT(*) as total')
                ->whereIn('event_uid', $eventUids)
                ->groupBy('event_uid')
                ->pluck('total', 'event_uid');

        $labels = [];
        $scans = [];

        for ($i = 6; $i >= 0; $i--) {
            $day = Carbon::now()->subDays($i);

            $labels[] = $day->translatedFormat('d M');
            $scans[] = $eventUids === []
                ? 0
                : QrScan::whereIn('event_uid', $eventUids)
                    ->whereDate('created_at', $day)
                    ->count();
        }

        return view('livewire.dashboard.qr-section', [
            'events' => $events,
            'qrCodes' => $qrCodes,
            'scansPerEvent' => $scansPerEvent,
            'totalScans' => $scansPerEvent->sum(),
            'recentScansTotal' => array_sum($scans),
            'chart' => [
                'labels' => $labels,
                'scans' => $scans,
            ],
        ])->layout('layouts.unified');
    }
}
