<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventWaitlist;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EventWaitlistController extends Controller
{
    public function store(Request $request, string $slug): JsonResponse|RedirectResponse
    {
        $event = Event::where('slug', $slug)
            ->where('konfirmasi', '1')
            ->firstOrFail();

        $validated = $request->validate([
            'email' => ['required', 'email:rfc', 'max:191'],
        ]);

        $email = strtolower(trim($validated['email']));

        $waitlist = EventWaitlist::firstOrCreate([
            'event_uid' => $event->uid,
            'email' => $email,
        ]);

        $message = $waitlist->wasRecentlyCreated
            ? "Berhasil! Kami akan mengirim notifikasi ke {$email} saat tiket {$event->event} tersedia."
            : "Email {$email} sudah terdaftar dalam daftar pengingat untuk event {$event->event}.";

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'already_registered' => ! $waitlist->wasRecentlyCreated,
            ]);
        }

        return back()->with('waitlist_success', $message);
    }
}
