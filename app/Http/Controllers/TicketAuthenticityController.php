<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Services\Tickets\GateTokenService;
use Illuminate\Http\Request;

class TicketAuthenticityController extends Controller
{
    public function index()
    {
        return view('frontend.page.verify-ticket', [
            'title' => 'Cek Keaslian Tiket',
            'result' => null,
        ]);
    }

    public function verify(Request $request, GateTokenService $tokens)
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:255'],
        ]);

        $raw = trim((string) $validated['code']);
        $cart = null;

        if ($tokens->isValidFormat($raw)) {
            $cart = Cart::with(['event', 'hargaCarts'])
                ->where('gate_token_hash', $tokens->hash($raw))
                ->first();
        } elseif ($tokens->isValidManualCode($raw)) {
            $cart = Cart::with(['event', 'hargaCarts'])
                ->where('gate_manual_code_hash', $tokens->hashManualCode($raw))
                ->first();
        }

        if (! $cart || $cart->status !== Cart::STATUS_SUCCESS || ! $cart->event) {
            return view('frontend.page.verify-ticket', [
                'title' => 'Cek Keaslian Tiket',
                'result' => [
                    'status' => 'invalid',
                    'headline' => 'Tiket Tidak Valid atau Tidak Ditemukan',
                    'message' => 'Kode QR atau kode manual tidak terdaftar sebagai tiket lunas yang aktif di sistem GoTik.',
                ],
            ]);
        }

        $isUsed = $cart->scanned_at !== null || (string) $cart->konfirmasi === '1';

        $categories = $cart->hargaCarts->map(fn ($hc) => [
            'kategori' => $hc->kategori,
            'quantity' => (int) $hc->quantity,
        ])->values()->all();

        return view('frontend.page.verify-ticket', [
            'title' => 'Cek Keaslian Tiket',
            'result' => [
                'status' => $isUsed ? 'used' : 'valid',
                'headline' => $isUsed ? 'Tiket Asli — Sudah Digunakan (Check-in)' : 'Tiket Asli & Belum Digunakan',
                'message' => $isUsed
                    ? 'Tiket ini resmi diterbitkan GoTik, namun sudah pernah dipakai untuk check-in di venue.'
                    : 'Tiket ini resmi diterbitkan GoTik, berstatus lunas, dan belum pernah discan di venue.',
                'event_name' => $cart->event->event,
                'event_date' => $cart->event->tanggal,
                'event_location' => $cart->event->alamat,
                'scanned_at' => $cart->scanned_at?->format('d M Y, H:i'),
                'categories' => $categories,
            ],
        ]);
    }
}
