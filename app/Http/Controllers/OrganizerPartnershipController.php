<?php

namespace App\Http\Controllers;

use App\Mail\OrganizerApplicationReceivedMail;
use App\Models\OrganizerApplication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class OrganizerPartnershipController extends Controller
{
    public function index()
    {
        return view('frontend.page.sell-tickets', [
            'title' => 'Jual Tiket Kamu',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'organizer_name' => ['required', 'string', 'max:150'],
            'pic_name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email:rfc', 'max:191'],
            'phone' => ['required', 'string', 'max:30'],
            'event_name' => ['required', 'string', 'max:200'],
            'event_category' => ['required', 'string', 'in:Konser & Festival,Olahraga & Lari,Seminar & Workshop,Wisata & Wahana,Kompetisi & Esports,Lainnya'],
            'event_date' => ['nullable', 'date'],
            'city' => ['required', 'string', 'max:120'],
            'estimated_tickets' => ['nullable', 'integer', 'min:1', 'max:10000000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $application = OrganizerApplication::create([
            'uid' => (string) Str::uuid(),
            'organizer_name' => trim($validated['organizer_name']),
            'pic_name' => trim($validated['pic_name']),
            'email' => strtolower(trim($validated['email'])),
            'phone' => trim($validated['phone']),
            'event_name' => trim($validated['event_name']),
            'event_category' => $validated['event_category'],
            'event_date' => $validated['event_date'] ?? null,
            'city' => trim($validated['city']),
            'estimated_tickets' => $validated['estimated_tickets'] ?? null,
            'notes' => isset($validated['notes']) ? trim($validated['notes']) : null,
            'status' => OrganizerApplication::STATUS_PENDING,
        ]);

        Mail::to($application->email)->send(new OrganizerApplicationReceivedMail($application));

        return redirect()
            ->route('organizer.partnership')
            ->with('partnership_success', 'Pengajuan kerja sama Anda berhasil dikirim! Tim GoTik akan segera menghubungi Anda melalui WhatsApp/email.');
    }
}
