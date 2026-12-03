<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\Http\Request;

class BuyerHelpController extends Controller
{
    public function index()
    {
        return view('frontend.page.help', [
            'title' => 'Pusat Bantuan Pembeli',
        ]);
    }

    public function verifyEvent(Request $request)
    {
        $queryText = trim((string) $request->query('q', ''));
        $results = collect();

        if ($queryText !== '') {
            $results = Event::with('user')
                ->where('konfirmasi', '1')
                ->visibleOnLanding()
                ->where(function ($q) use ($queryText) {
                    $q->where('event', 'LIKE', "%{$queryText}%")
                        ->orWhere('slug', 'LIKE', "%{$queryText}%")
                        ->orWhereHas('user', fn ($uq) => $uq->where('name', 'LIKE', "%{$queryText}%"));
                })
                ->orderByDesc('created_at')
                ->limit(12)
                ->get();
        }

        return view('frontend.page.verify-event', [
            'title' => 'Verifikasi Event Resmi',
            'queryText' => $queryText,
            'results' => $results,
        ]);
    }
}
