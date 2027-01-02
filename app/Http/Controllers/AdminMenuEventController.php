<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminMenuEventController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        abort_unless(strtolower((string) Auth::user()?->role) === 'admin', 403);

        $search = mb_substr(trim((string) $request->query('q', '')), 0, 100);
        $escaped = addcslashes($search, '\\%_');

        $events = Event::query()
            ->select(['uid', 'event', 'tanggal', 'status'])
            ->when($search !== '', function ($query) use ($escaped) {
                $query->where('event', 'like', "%{$escaped}%");
            })
            ->orderByDesc('created_at')
            ->limit(20)
            ->get();

        return response()->json(['events' => $events]);
    }
}
