<?php

namespace App\Http\Controllers;

use App\Mail\OrganizerApplicationAdminNotificationMail;
use App\Mail\OrganizerApplicationReceivedMail;
use App\Models\OrganizerApplication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class OrganizerPartnershipController extends Controller
{
    public const ADMIN_NOTIFICATION_EMAIL = 'gotikevent@gmail.com';

    private const CAPTCHA_QUESTION_SESSION_KEY = 'partnership_captcha_question';

    private const CAPTCHA_ANSWER_SESSION_KEY = 'partnership_captcha_answer';

    public function index(Request $request)
    {
        $left = random_int(1, 9);
        $right = random_int(1, 9);
        $question = "{$left} + {$right}";

        $request->session()->put([
            self::CAPTCHA_QUESTION_SESSION_KEY => $question,
            self::CAPTCHA_ANSWER_SESSION_KEY => (string) ($left + $right),
        ]);

        return view('frontend.page.sell-tickets', [
            'title' => 'Jual Tiket Kamu',
            'captchaQuestion' => $question,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (filled($request->input('website'))) {
            $this->clearCaptchaChallenge($request);

            return back()
                ->withErrors(['captcha_answer' => 'Verifikasi keamanan gagal. Silakan coba lagi.'])
                ->withInput($request->except(['captcha_answer', 'website']));
        }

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
            'captcha_answer' => ['required', 'string', 'max:20'],
        ], [
            'captcha_answer.required' => 'Harap isi jawaban verifikasi keamanan (CAPTCHA).',
        ]);

        $expectedAnswer = $this->pullCaptchaAnswer($request);

        if ($expectedAnswer === null || trim((string) $validated['captcha_answer']) !== $expectedAnswer) {
            return back()
                ->withErrors(['captcha_answer' => 'Jawaban CAPTCHA tidak sesuai. Silakan hitung ulang.'])
                ->withInput($request->except(['captcha_answer', 'website']));
        }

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
        Mail::to(self::ADMIN_NOTIFICATION_EMAIL)->send(new OrganizerApplicationAdminNotificationMail($application));

        return redirect()
            ->route('organizer.partnership')
            ->with('partnership_success', 'Pengajuan kerja sama Anda berhasil dikirim! Tim GoTik akan segera menghubungi Anda melalui WhatsApp/email.');
    }

    private function pullCaptchaAnswer(Request $request): ?string
    {
        $expected = $request->session()->pull(self::CAPTCHA_ANSWER_SESSION_KEY);
        $request->session()->forget(self::CAPTCHA_QUESTION_SESSION_KEY);

        if (! is_scalar($expected) || trim((string) $expected) === '') {
            return null;
        }

        return trim((string) $expected);
    }

    private function clearCaptchaChallenge(Request $request): void
    {
        $request->session()->forget([
            self::CAPTCHA_QUESTION_SESSION_KEY,
            self::CAPTCHA_ANSWER_SESSION_KEY,
        ]);
    }
}
